<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $recruiterRole = Role::where('slug', 'recruiter')->firstOrFail();
        $candidateRole = Role::where('slug', 'candidate')->firstOrFail();

        $accounts = [
            // Administrators (2)
            [
                'role_id' => $adminRole->id,
                'name' => 'Alex Rivera (Admin)',
                'email' => 'admin@talentiq.local',
                'password' => 'AdminPass!123',
                'department' => 'Platform Operations',
                'job_title' => 'System Administrator',
                'location' => 'San Francisco, CA',
            ],
            [
                'role_id' => $adminRole->id,
                'name' => 'Sophia Brooks (Admin)',
                'email' => 'sophia.admin@talentiq.local',
                'password' => 'AdminPass!123',
                'department' => 'Security & Governance',
                'job_title' => 'IT Security Admin',
                'location' => 'Seattle, WA',
            ],
            // HR / Recruiters (4)
            [
                'role_id' => $recruiterRole->id,
                'name' => 'Jordan Lee',
                'email' => 'recruiter@talentiq.local',
                'password' => 'RecruiterPass!123',
                'department' => 'Talent Acquisition',
                'job_title' => 'Senior Technical Recruiter',
                'location' => 'New York, NY',
            ],
            [
                'role_id' => $recruiterRole->id,
                'name' => 'Maya Chen',
                'email' => 'maya.hr@talentiq.local',
                'password' => 'RecruiterPass!123',
                'department' => 'People & Hiring',
                'job_title' => 'HR Manager',
                'location' => 'Austin, TX',
            ],
            [
                'role_id' => $recruiterRole->id,
                'name' => 'Daniel Kim',
                'email' => 'daniel.hr@talentiq.local',
                'password' => 'RecruiterPass!123',
                'department' => 'Engineering Hiring',
                'job_title' => 'Engineering Recruiter',
                'location' => 'Chicago, IL',
            ],
            [
                'role_id' => $recruiterRole->id,
                'name' => 'Nadia Kapoor',
                'email' => 'nadia.hr@talentiq.local',
                'password' => 'RecruiterPass!123',
                'department' => 'AI & Data Hiring',
                'job_title' => 'Lead Data Science Recruiter',
                'location' => 'London, UK',
            ],
            // Candidates (6)
            [
                'role_id' => $candidateRole->id,
                'name' => 'Priya Sharma',
                'email' => 'priya.sharma@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'Senior Backend Engineer',
                'location' => 'Bengaluru, IN',
                'candidate' => [
                    'summary' => 'Backend engineer experienced in Python, FastAPI, PHP Laravel, MySQL, PostgreSQL, Redis, and Docker.',
                    'total_experience_years' => 5.5,
                    'highest_education' => 'Bachelor of Technology',
                    'skills' => ['Python', 'FastAPI', 'Laravel', 'MySQL', 'PostgreSQL', 'Redis', 'Docker'],
                ],
            ],
            [
                'role_id' => $candidateRole->id,
                'name' => 'Arjun Patel',
                'email' => 'arjun.patel@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'Full Stack Developer',
                'location' => 'Toronto, CA',
                'candidate' => [
                    'summary' => 'Full-stack developer building React, TypeScript, Node.js, and PostgreSQL web applications.',
                    'total_experience_years' => 3.5,
                    'highest_education' => 'Bachelor of Science',
                    'skills' => ['React', 'TypeScript', 'JavaScript', 'Node.js', 'PostgreSQL', 'Tailwind CSS', 'Git'],
                ],
            ],
            [
                'role_id' => $candidateRole->id,
                'name' => 'Elena Rostova',
                'email' => 'elena.rostova@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'ML / NLP Engineer',
                'location' => 'Berlin, DE',
                'candidate' => [
                    'summary' => 'Machine learning engineer specializing in NLP, spaCy, Sentence Transformers, Scikit-learn, PyTorch, and FAISS.',
                    'total_experience_years' => 4.0,
                    'highest_education' => 'Master of Science',
                    'skills' => ['Python', 'spaCy', 'Hugging Face', 'Sentence Transformers', 'Scikit-learn', 'PyTorch', 'FAISS'],
                ],
            ],
            [
                'role_id' => $candidateRole->id,
                'name' => 'Liam OConnor',
                'email' => 'liam.oconnor@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'DevOps Engineer',
                'location' => 'Dublin, IE',
                'candidate' => [
                    'summary' => 'DevOps specialist focused on Docker, Kubernetes, AWS, CI/CD, Linux, and Terraform.',
                    'total_experience_years' => 6.0,
                    'highest_education' => 'Bachelor of Science',
                    'skills' => ['Docker', 'Kubernetes', 'AWS', 'CI/CD', 'Linux', 'Terraform', 'Nginx'],
                ],
            ],
            [
                'role_id' => $candidateRole->id,
                'name' => 'Meera Nair',
                'email' => 'meera.nair@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'Data Analyst',
                'location' => 'Chennai, IN',
                'candidate' => [
                    'summary' => 'Data analyst skilled in SQL, Python, MySQL, PostgreSQL, and stakeholder communication.',
                    'total_experience_years' => 2.5,
                    'highest_education' => 'Bachelor of Science',
                    'skills' => ['SQL', 'Python', 'MySQL', 'PostgreSQL', 'Communication', 'Problem Solving'],
                ],
            ],
            [
                'role_id' => $candidateRole->id,
                'name' => 'Carlos Mendez',
                'email' => 'carlos.mendez@talentiq.local',
                'password' => 'CandidatePass!123',
                'department' => null,
                'job_title' => 'Senior Frontend Engineer',
                'location' => 'Madrid, ES',
                'candidate' => [
                    'summary' => 'Senior UI engineer specializing in React, TypeScript, Next.js, Tailwind CSS, and REST APIs.',
                    'total_experience_years' => 7.0,
                    'highest_education' => 'Master of Science',
                    'skills' => ['React', 'TypeScript', 'Next.js', 'Tailwind CSS', 'JavaScript', 'REST API', 'Git'],
                ],
            ],
        ];

        foreach ($accounts as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'role_id' => $data['role_id'],
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'department' => $data['department'],
                    'job_title' => $data['job_title'],
                    'location' => $data['location'],
                ]
            );

            if (isset($data['candidate'])) {
                $candData = $data['candidate'];
                $candidate = Candidate::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'full_name' => $data['name'],
                        'email' => $data['email'],
                        'location' => $data['location'],
                        'summary' => $candData['summary'],
                        'total_experience_years' => $candData['total_experience_years'],
                        'highest_education' => $candData['highest_education'],
                    ]
                );

                foreach ($candData['skills'] as $skill) {
                    $candidate->skills()->updateOrCreate(
                        ['normalized_name' => strtolower($skill)],
                        [
                            'skill_name' => $skill,
                            'category' => 'technical',
                        ]
                    );
                }
            }
        }
    }
}
