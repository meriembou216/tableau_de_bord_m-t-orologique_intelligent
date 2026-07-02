<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // ── Register ──────────────────────────────────────────────────────────────

    public function test_client_can_register(): void
    {
        $res = $this->postJson('/api/auth/register', [
            'name'                  => 'Jean Dupont',
            'email'                 => 'jean@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertStatus(201)
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'token']);

        $this->assertDatabaseHas('users', ['email' => 'jean@test.com', 'role' => 'client']);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'duplicate@test.com']);

        $this->postJson('/api/auth/register', [
            'name'                  => 'Test',
            'email'                 => 'duplicate@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422);
    }

    public function test_register_fails_with_short_password(): void
    {
        $this->postJson('/api/auth/register', [
            'name'                  => 'Test',
            'email'                 => 'test@test.com',
            'password'              => '123',
            'password_confirmation' => '123',
        ])->assertStatus(422);
    }

    // ── Login ─────────────────────────────────────────────────────────────────

    public function test_user_can_login(): void
    {
        User::factory()->create(['email' => 'login@test.com', 'password' => 'password123']);

        $res = $this->postJson('/api/auth/login', [
            'email'    => 'login@test.com',
            'password' => 'password123',
        ]);

        $res->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'wrong@test.com', 'password' => 'correct_pass']);

        $this->postJson('/api/auth/login', [
            'email'    => 'wrong@test.com',
            'password' => 'wrong_pass',
        ])->assertStatus(422);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email'     => 'inactive@test.com',
            'password'  => 'password123',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'inactive@test.com',
            'password' => 'password123',
        ])->assertStatus(403);
    }

    // ── Logout / Me ───────────────────────────────────────────────────────────

    public function test_authenticated_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->postJson('/api/auth/logout')
             ->assertOk();
    }

    public function test_me_returns_user(): void
    {
        $user  = User::factory()->create(['role' => 'client']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->getJson('/api/auth/me')
             ->assertOk()
             ->assertJsonFragment(['email' => $user->email, 'role' => 'client']);
    }

    public function test_unauthenticated_access_is_rejected(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }
}
