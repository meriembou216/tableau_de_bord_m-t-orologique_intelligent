<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function gestionnaire(): array
    {
        $user  = User::factory()->create(['role' => 'gestionnaire']);
        $token = $user->createToken('test')->plainTextToken;
        return [$user, $token];
    }

    private function client(): array
    {
        $user  = User::factory()->create(['role' => 'client']);
        $token = $user->createToken('test')->plainTextToken;
        return [$user, $token];
    }

    // ── Accès liste utilisateurs ──────────────────────────────────────────────

    public function test_gestionnaire_can_list_users(): void
    {
        [, $token] = $this->gestionnaire();
        User::factory(3)->create(['role' => 'client']);

        $this->withToken($token)
             ->getJson('/api/admin/users')
             ->assertOk()
             ->assertJsonCount(3);
    }

    public function test_client_cannot_access_admin_routes(): void
    {
        [, $token] = $this->client();

        $this->withToken($token)
             ->getJson('/api/admin/users')
             ->assertStatus(403);
    }

    // ── Toggle actif/inactif ──────────────────────────────────────────────────

    public function test_gestionnaire_can_toggle_client(): void
    {
        [, $token]  = $this->gestionnaire();
        [$client,]  = $this->client();

        $this->withToken($token)
             ->patchJson("/api/admin/users/{$client->id}/toggle")
             ->assertOk()
             ->assertJsonFragment(['is_active' => false]);

        $this->assertDatabaseHas('users', ['id' => $client->id, 'is_active' => false]);
    }

    public function test_gestionnaire_cannot_toggle_another_gestionnaire(): void
    {
        [, $token]     = $this->gestionnaire();
        $otherGest     = User::factory()->create(['role' => 'gestionnaire']);

        $this->withToken($token)
             ->patchJson("/api/admin/users/{$otherGest->id}/toggle")
             ->assertStatus(422);
    }

    // ── Statistiques ──────────────────────────────────────────────────────────

    public function test_gestionnaire_can_get_stats(): void
    {
        [, $token] = $this->gestionnaire();
        User::factory(2)->create(['role' => 'client', 'is_active' => true]);
        User::factory(1)->create(['role' => 'client', 'is_active' => false]);

        $this->withToken($token)
             ->getJson('/api/admin/stats')
             ->assertOk()
             ->assertJsonFragment(['total' => 3, 'active' => 2, 'inactive' => 1]);
    }
}
