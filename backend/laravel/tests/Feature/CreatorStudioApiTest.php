<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorStudioApiTest extends TestCase
{
    use RefreshDatabase;

    private const MEDIA_ENDPOINT = '/api/creator/studio/media';

    public function test_creator_can_manage_media_in_creator_studio(): void
    {
        $creator = User::factory()->create(['role' => 'creator']);
        $media = Media::create([
            'title' => 'Existing Studio Media',
            'type' => 'anime',
            'year' => 2024,
        ]);

        $this->actingAs($creator, 'api')
            ->getJson(self::MEDIA_ENDPOINT)
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Existing Studio Media');

        $created = $this->postJson(self::MEDIA_ENDPOINT, [
            'title' => 'New Studio Media',
            'type' => 'anime',
            'year' => 2025,
        ])->assertCreated()
            ->assertJsonPath('data.title', 'New Studio Media');

        $createdId = $created->json('data.id');

        $this->getJson(self::MEDIA_ENDPOINT.'/'.$createdId)
            ->assertOk()
            ->assertJsonPath('data.title', 'New Studio Media');

        $this->patchJson(self::MEDIA_ENDPOINT.'/'.$createdId, [
            'genre' => 'Fantasy',
        ])->assertOk()
            ->assertJsonPath('data.genre', 'Fantasy');

        $this->deleteJson(self::MEDIA_ENDPOINT.'/'.$createdId)
            ->assertNoContent();

        $this->assertDatabaseMissing('media', ['id' => $createdId]);
        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }

    public function test_regular_user_cannot_access_creator_studio_crud_endpoints(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $media = Media::create([
            'title' => 'Protected Studio Media',
            'type' => 'anime',
            'year' => 2024,
        ]);

        $this->actingAs($user, 'api')
            ->getJson(self::MEDIA_ENDPOINT)
            ->assertForbidden();

        $this->getJson(self::MEDIA_ENDPOINT.'/'.$media->id)
            ->assertForbidden();

        $this->postJson(self::MEDIA_ENDPOINT, [
            'title' => 'User Created Media',
            'type' => 'anime',
            'year' => 2025,
        ])->assertForbidden();

        $this->patchJson(self::MEDIA_ENDPOINT.'/'.$media->id, [
            'genre' => 'Fantasy',
        ])->assertForbidden();

        $this->deleteJson(self::MEDIA_ENDPOINT.'/'.$media->id)
            ->assertForbidden();
    }

    public function test_creator_studio_requires_authentication(): void
    {
        $this->getJson(self::MEDIA_ENDPOINT)
            ->assertUnauthorized();

        $this->postJson(self::MEDIA_ENDPOINT, [
            'title' => 'Guest Media',
            'type' => 'anime',
            'year' => 2025,
        ])->assertUnauthorized();
    }

    public function test_creator_can_upload_and_replace_a_media_thumbnail(): void
    {
        Storage::fake('public');
        $creator = User::factory()->create(['role' => 'creator']);

        $created = $this->actingAs($creator, 'api')
            ->post(self::MEDIA_ENDPOINT, [
                'title' => 'Media With Thumbnail',
                'type' => 'anime',
                'year' => 2025,
                'thumbnail' => $this->fakePng('cover.png'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Media With Thumbnail');

        $createdPath = $created->json('data.thumbnail_path');
        $this->assertIsString($createdPath);
        $this->assertStringContainsString('/storage/'.$createdPath, $created->json('data.thumbnail_url'));
        Storage::disk('public')->assertExists($createdPath);

        $updated = $this->patch(self::MEDIA_ENDPOINT.'/'.$created->json('data.id'), [
            'thumbnail' => $this->fakePng('new-cover.png'),
        ], ['Accept' => 'application/json'])
            ->assertOk();

        $updatedPath = $updated->json('data.thumbnail_path');
        $this->assertNotSame($createdPath, $updatedPath);
        Storage::disk('public')->assertExists($updatedPath);
        Storage::disk('public')->assertMissing($createdPath);
    }

    public function test_thumbnail_upload_rejects_non_images_and_files_over_ten_megabytes(): void
    {
        Storage::fake('public');
        $creator = User::factory()->create(['role' => 'creator']);

        $this->actingAs($creator, 'api')
            ->post(self::MEDIA_ENDPOINT, [
                'title' => 'Non Image Upload',
                'type' => 'anime',
                'year' => 2025,
                'thumbnail' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['thumbnail']);

        $this->actingAs($creator, 'api')
            ->post(self::MEDIA_ENDPOINT, [
                'title' => 'Oversized Thumbnail',
                'type' => 'anime',
                'year' => 2025,
                'thumbnail' => $this->fakePng('large.png', 10 * 1024 * 1024 + 1),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['thumbnail']);
    }

    private function fakePng(string $name, int $paddingBytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true);

        if (! is_string($png)) {
            throw new \RuntimeException('Unable to decode the PNG test fixture.');
        }

        return UploadedFile::fake()->createWithContent(
            $name,
            $png.str_repeat('x', $paddingBytes)
        );
    }
}
