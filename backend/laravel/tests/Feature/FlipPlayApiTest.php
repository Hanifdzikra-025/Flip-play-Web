<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_crud_search_and_detail_include_collecting_users(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $user = User::factory()->create();
        $mediaResponse = $this->actingAs($creator, 'api')->postJson('/api/media', [
            'title' => 'Frieren',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'year' => 2023,
            'episodes' => 28,
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Frieren');
        $media = Media::findOrFail($mediaResponse->json('data.id'));
        $user->media()->attach($media);

        $this->getJson('/api/media')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/media?search=frie')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Frieren');
        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id]);

        $this->getJson('/api/media/'.$media->id)
            ->assertOk()
            ->assertJsonPath('data.users.0.id', $user->id)
            ->assertJsonPath('data.users.0.name', $user->name);

        $this->actingAs($creator, 'api')
            ->patchJson('/api/media/'.$media->id, ['genre' => 'Fantasy, Drama'])
            ->assertOk()
            ->assertJsonPath('data.genre', 'Fantasy, Drama');

        $this->actingAs($creator, 'api')
            ->deleteJson('/api/media/'.$media->id)
            ->assertNoContent();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_media_creation_requires_a_unique_title(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        Media::create([
            'title' => 'Frieren',
            'type' => 'anime',
            'year' => 2023,
        ]);

        $payload = ['type' => 'anime', 'year' => 2024];
        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->actingAs($creator, 'api')
            ->postJson('/api/media', $payload + ['title' => 'Frieren'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    public function test_user_can_manage_a_collection_and_duplicate_media_is_rejected(): void
    {
        $user = User::factory()->create();
        $media = Media::create([
            'title' => 'One Piece',
            'type' => 'manga',
            'year' => 1997,
            'author' => 'Eiichiro Oda',
        ]);

        $this->actingAs($user, 'api')
            ->postJson('/api/users/'.$user->id.'/collection', ['media_id' => $media->id])
            ->assertCreated()
            ->assertJsonPath('data.title', 'One Piece');

        $this->actingAs($user, 'api')
            ->getJson('/api/users/'.$user->id)
            ->assertOk()
            ->assertJsonPath('data.collection.0.id', $media->id);

        $this->actingAs($user, 'api')
            ->postJson('/api/users/'.$user->id.'/collection', ['media_id' => $media->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);

        $this->actingAs($user, 'api')
            ->deleteJson('/api/users/'.$user->id.'/collection/'.$media->id)
            ->assertNoContent();

        $this->actingAs($user, 'api')
            ->getJson('/api/users/'.$user->id.'/collection')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_collection_rejects_unknown_media_and_returning_uncollected_media(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->postJson('/api/users/'.$user->id.'/collection', ['media_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);

        $media = Media::create([
            'title' => 'Dune',
            'type' => 'novel',
            'year' => 1965,
        ]);

        $this->actingAs($user, 'api')
            ->deleteJson('/api/users/'.$user->id.'/collection/'.$media->id)
            ->assertNotFound();
    }
}
