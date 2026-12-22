<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_candidate_can_register_and_fetch_profile(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'password' => 'StrongPass!123',
            'password_confirmation' => 'StrongPass!123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'email', 'role']]);

        $token = $response->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role.slug', 'candidate');
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $role = Role::where('slug', 'recruiter')->firstOrFail();
        User::create([
            'role_id' => $role->id,
            'name' => 'Inactive Recruiter',
            'email' => 'inactive@example.com',
            'password' => 'StrongPass!123',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'StrongPass!123',
        ])->assertForbidden();
    }

    public function test_login_rate_limits_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'missing@example.com',
                'password' => 'WrongPass!123',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'missing@example.com',
            'password' => 'WrongPass!123',
        ])->assertTooManyRequests();
    }
}
