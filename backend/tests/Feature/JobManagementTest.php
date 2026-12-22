<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AiModelAndScoringSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, AiModelAndScoringSeeder::class]);
    }

    public function test_recruiter_can_create_and_publish_job(): void
    {
        $role = Role::where('slug', 'recruiter')->firstOrFail();
        $recruiter = User::create([
            'role_id' => $role->id,
            'name' => 'Alex Recruiter',
            'email' => 'alex@talentiq.test',
            'password' => 'StrongPass!123',
            'is_active' => true,
        ]);

        $response = $this->actingAs($recruiter, 'sanctum')->postJson('/api/jobs', [
            'title' => 'Senior Backend Engineer',
            'department' => 'Engineering',
            'description' => 'Build scalable PHP Laravel APIs and Python FastAPI microservices backed by MySQL and Redis.',
            'required_skills' => ['PHP', 'Laravel', 'MySQL'],
            'preferred_skills' => ['Python', 'Redis'],
            'min_experience_years' => 4,
            'status' => 'published',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Senior Backend Engineer')
            ->assertJsonPath('data.status', 'published');
    }

    public function test_candidate_cannot_create_job(): void
    {
        $role = Role::where('slug', 'candidate')->firstOrFail();
        $candidate = User::create([
            'role_id' => $role->id,
            'name' => 'Sam Candidate',
            'email' => 'sam@talentiq.test',
            'password' => 'StrongPass!123',
            'is_active' => true,
        ]);

        $this->actingAs($candidate, 'sanctum')->postJson('/api/jobs', [
            'title' => 'Unauthorized Role',
            'description' => 'Attempting to create a job without recruiter permissions.',
        ])->assertForbidden();
    }
}
