<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile(): void
    {
        $user  = User::factory()->create(['name' => 'Ancien Nom']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->putJson('/api/profile', [
                 'name'  => 'Nouveau Nom',
                 'email' => $user->email,
             ])
             ->assertOk()
             ->assertJsonFragment(['message' => 'Profil mis à jour.']);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nouveau Nom']);
    }

    public function test_user_can_change_password(): void
    {
        $user  = User::factory()->create(['password' => 'ancienmdp123']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->putJson('/api/profile/password', [
                 'current_password'      => 'ancienmdp123',
                 'password'              => 'nouveaumdp456',
                 'password_confirmation' => 'nouveaumdp456',
             ])
             ->assertOk()
             ->assertJsonFragment(['message' => 'Mot de passe modifié avec succès.']);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user  = User::factory()->create(['password' => 'bonmotdepasse']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
             ->putJson('/api/profile/password', [
                 'current_password'      => 'mauvaismdp',
                 'password'              => 'nouveaumdp456',
                 'password_confirmation' => 'nouveaumdp456',
             ])
             ->assertStatus(422);
    }
}
