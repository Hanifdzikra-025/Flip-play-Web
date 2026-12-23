<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_api_requests_return_json_401(): void
    {
        $this->get('/api/auth/me')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        $this->post('/api/auth/logout')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_can_register_and_retrieve_their_profile_with_jwt(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Dina',
            'email' => 'dina@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('message', 'User registered successfully')
            ->assertJsonPath('user.email', 'dina@example.test')
            ->assertJsonMissingPath('token');

        $login = $this->postJson('/api/auth/login', [
            'email' => 'dina@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('message', 'Login successfully')
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->withToken($login->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'dina@example.test');
    }

    public function test_user_can_login_and_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'dina@example.test',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'dina@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('message', 'Login successfully')
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $this->postJson('/api/auth/login', [
            'email' => 'dina@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid email or password');
    }

    public function test_logout_invalidates_the_current_token(): void
    {
        User::factory()->create([
            'email' => 'dina@example.test',
            'password' => 'password123',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'dina@example.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('message', 'Login successfully')
            ->json('token');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Successfully logged out');
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }
}
