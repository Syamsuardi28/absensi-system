<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_active_user_can_login_and_receive_token_and_qr(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'siswa@sekolah.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['token', 'user' => ['id', 'name', 'email', 'roles']],
            ]);

        $user = User::where('email', 'siswa@sekolah.test')->first();
        $this->assertNotNull($user->qr_token);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::where('email', 'siswa@sekolah.test')->first();
        $user->update(['status' => UserStatus::Inactive]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'siswa@sekolah.test',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_invalid_credentials_return_401(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'siswa@sekolah.test',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_bearer_token_user_can_fetch_me_and_logout(): void
    {
        $user = User::where('email', 'admin@sekolah.test')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'admin@sekolah.test');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_stateful_sanctum_user_can_logout_without_crash(): void
    {
        $user = User::where('email', 'guru@sekolah.test')->first();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
