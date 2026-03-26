<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_endpoint_returns_bearer_token_for_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'api-user@example.test',
            'password' => 'correct-password',
        ]);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'api-user@example.test',
            'password' => 'correct-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']]);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_token_endpoint_returns_401_for_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'api-user@example.test',
            'password' => 'correct-password',
        ]);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'api-user@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_token_endpoint_returns_401_for_unknown_email(): void
    {
        $response = $this->postJson('/api/auth/token', [
            'email' => 'nobody@example.test',
            'password' => 'any',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_token_endpoint_returns_422_when_credentials_missing(): void
    {
        $response = $this->postJson('/api/auth/token', []);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}
