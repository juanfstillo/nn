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

    public function test_login_sets_httponly_auth_cookie(): void
    {
        User::factory()->create(['email' => 'cookie@example.test', 'password' => 'secret123']);

        $response = $this->postJson('/api/auth/token', [
            'email' => 'cookie@example.test',
            'password' => 'secret123',
        ]);

        $response->assertOk();
        $cookie = $response->getCookie('auth_token', false);
        $this->assertNotNull($cookie, 'Debe setear la cookie auth_token');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));
        $this->assertSame($response->json('token'), $cookie->getValue());
    }

    public function test_request_authenticates_via_cookie_without_authorization_header(): void
    {
        $user = User::factory()->create(['email' => 'cookie2@example.test', 'password' => 'secret123']);
        $token = $user->createToken('api')->plainTextToken;

        // Sin header Authorization, sólo la cookie cruda (como la setea el backend).
        $response = $this->call('GET', '/api/me', [], ['auth_token' => $token], [], ['HTTP_ACCEPT' => 'application/json']);

        $response->assertOk();
        $this->assertSame('cookie2@example.test', $response->json('data.email'));
    }

    public function test_logout_clears_cookie_and_revokes_token(): void
    {
        $user = User::factory()->create(['email' => 'cookie3@example.test', 'password' => 'secret123']);
        $newToken = $user->createToken('api');
        $plain = $newToken->plainTextToken;
        $tokenId = $newToken->accessToken->getKey();

        $logout = $this->call('POST', '/api/auth/logout', [], ['auth_token' => $plain], [], ['HTTP_ACCEPT' => 'application/json']);
        $logout->assertOk();

        $cookie = $logout->getCookie('auth_token', false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->getValue() === '' || $cookie->getExpiresTime() < time(), 'La cookie debe quedar expirada/vacía');

        // El token quedó revocado en la DB (se verifica directo para evitar el
        // caché del guard de Auth entre llamadas dentro del mismo test).
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }
}
