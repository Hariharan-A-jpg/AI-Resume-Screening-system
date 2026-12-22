<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => 'admin', 'description' => 'Full platform governance, user management, and audit access.'],
            ['name' => 'HR / Recruiter', 'slug' => 'recruiter', 'description' => 'Manage jobs, upload/screen resumes, review and shortlist candidates.'],
            ['name' => 'Candidate', 'slug' => 'candidate', 'description' => 'Manage own profile, resumes, and job applications.'],
        ];

        $roleModels = [];
        foreach ($roles as $data) {
            $roleModels[$data['slug']] = Role::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $permissions = [
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'module' => 'admin'],
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'module' => 'admin'],
            ['name' => 'Manage System Settings', 'slug' => 'settings.manage', 'module' => 'admin'],
            ['name' => 'Create & Edit Jobs', 'slug' => 'jobs.manage', 'module' => 'jobs'],
            ['name' => 'View Jobs', 'slug' => 'jobs.view', 'module' => 'jobs'],
            ['name' => 'Upload Resumes', 'slug' => 'resumes.upload', 'module' => 'resumes'],
            ['name' => 'Manage Own Resumes', 'slug' => 'resumes.own', 'module' => 'resumes'],
            ['name' => 'Run AI Screening', 'slug' => 'screening.run', 'module' => 'screening'],
            ['name' => 'View Screening Results', 'slug' => 'screening.view', 'module' => 'screening'],
            ['name' => 'Configure Scoring Weights', 'slug' => 'scoring.configure', 'module' => 'screening'],
            ['name' => 'Manage Candidates', 'slug' => 'candidates.manage', 'module' => 'candidates'],
            ['name' => 'View Reports & Export', 'slug' => 'reports.export', 'module' => 'reports'],
            ['name' => 'Use AI Assistant', 'slug' => 'assistant.use', 'module' => 'assistant'],
            ['name' => 'Apply to Jobs', 'slug' => 'applications.create', 'module' => 'applications'],
        ];

        $permissionIds = [];
        foreach ($permissions as $perm) {
            $model = Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
            $permissionIds[$perm['slug']] = $model->id;
        }

        $roleModels['admin']->permissions()->sync(array_values($permissionIds));

        $recruiterSlugs = [
            'jobs.manage', 'jobs.view', 'resumes.upload', 'screening.run',
            'screening.view', 'scoring.configure', 'candidates.manage',
            'reports.export', 'assistant.use',
        ];
        $roleModels['recruiter']->permissions()->sync(
            array_map(fn (string $slug) => $permissionIds[$slug], $recruiterSlugs)
        );

        $candidateSlugs = ['jobs.view', 'resumes.own', 'applications.create'];
        $roleModels['candidate']->permissions()->sync(
            array_map(fn (string $slug) => $permissionIds[$slug], $candidateSlugs)
        );
    }
}
