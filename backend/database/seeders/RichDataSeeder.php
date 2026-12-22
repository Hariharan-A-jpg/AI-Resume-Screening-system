<?php

namespace Database\Seeders;

use App\Models\AiModelVersion;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\AssistantConversation;
use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Job;
use App\Models\RecruiterNote;
use App\Models\ScoringConfiguration;
use App\Models\ScreeningResult;
use App\Models\User;
use App\Services\AiClientService;
use App\Services\RankingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RichDataSeeder extends Seeder
{
    public function run(): void
    {
        $recruiter = User::where('email', 'recruiter@talentiq.local')->first()
            ?? User::whereHas('role', fn ($q) => $q->whereIn('slug', ['recruiter', 'admin']))->firstOrFail();
        $maya = User::where('email', 'maya.hr@talentiq.local')->first() ?? $recruiter;
        $daniel = User::where('email', 'daniel.hr@talentiq.local')->first() ?? $recruiter;
        $nadia = User::where('email', 'nadia.hr@talentiq.local')->first() ?? $recruiter;

        $scoringConfig = ScoringConfiguration::where('is_default', true)->first();
        $activeModel = AiModelVersion::where('is_active', true)->latest()->first();

        // 1. Seed 6 realistic Jobs across departments
        $jobDefinitions = [
            [
                'created_by' => $recruiter->id,
                'title' => 'Senior Backend Engineer (PHP & Python)',
                'department' => 'Engineering',
                'location' => 'Remote / New York, NY',
                'employment_type' => 'full_time',
                'required_education' => 'Bachelor',
                'min_experience_years' => 4.0,
                'max_experience_years' => 8.0,
                'salary_min' => 130000,
                'salary_max' => 170000,
                'vacancies' => 2,
                'status' => 'published',
                'description' => 'Design and build scalable Laravel REST APIs and Python FastAPI microservices backed by relational databases (MySQL/PostgreSQL), Redis queues, and Docker.',
                'required_skills' => ['Python', 'FastAPI', 'Laravel', 'Relational Database', 'Docker'],
                'preferred_skills' => ['Redis', 'PostgreSQL', 'CI/CD'],
            ],
            [
                'created_by' => $nadia->id,
                'title' => 'ML / NLP Engineer',
                'department' => 'AI & Data',
                'location' => 'Berlin, DE / Hybrid',
                'employment_type' => 'full_time',
                'required_education' => 'Master',
                'min_experience_years' => 3.0,
                'max_experience_years' => 7.0,
                'salary_min' => 115000,
                'salary_max' => 155000,
                'vacancies' => 1,
                'status' => 'published',
                'description' => 'Build explainable resume parsing, semantic embedding pipelines, and vector search using spaCy, Sentence Transformers, Hugging Face, Scikit-learn, and FAISS.',
                'required_skills' => ['Python', 'spaCy', 'Sentence Transformers', 'Scikit-learn'],
                'preferred_skills' => ['PyTorch', 'FAISS', 'Hugging Face', 'Docker'],
            ],
            [
                'created_by' => $daniel->id,
                'title' => 'Full Stack React & TypeScript Engineer',
                'department' => 'Engineering',
                'location' => 'Toronto, CA / Remote',
                'employment_type' => 'full_time',
                'required_education' => 'Bachelor',
                'min_experience_years' => 3.0,
                'max_experience_years' => 6.0,
                'salary_min' => 110000,
                'salary_max' => 145000,
                'vacancies' => 2,
                'status' => 'published',
                'description' => 'Develop modern SaaS interfaces with React, TypeScript, Tailwind CSS, and REST APIs. Collaborate closely with backend and design teams.',
                'required_skills' => ['React', 'TypeScript', 'JavaScript', 'Tailwind CSS', 'REST API'],
                'preferred_skills' => ['Next.js', 'Node.js', 'PostgreSQL', 'Git'],
            ],
            [
                'created_by' => $recruiter->id,
                'title' => 'DevOps & Cloud Platform Engineer',
                'department' => 'Platform',
                'location' => 'Dublin, IE / Hybrid',
                'employment_type' => 'full_time',
                'required_education' => 'Bachelor',
                'min_experience_years' => 4.0,
                'max_experience_years' => 9.0,
                'salary_min' => 120000,
                'salary_max' => 160000,
                'vacancies' => 1,
                'status' => 'published',
                'description' => 'Own container orchestration, cloud infrastructure, CI/CD pipelines, Nginx gateways, and observability across AWS using Docker, Kubernetes, and Terraform.',
                'required_skills' => ['Docker', 'Kubernetes', 'AWS', 'CI/CD', 'Linux'],
                'preferred_skills' => ['Terraform', 'Nginx', 'Git'],
            ],
            [
                'created_by' => $maya->id,
                'title' => 'Senior Data & Recruitment Analytics Specialist',
                'department' => 'Analytics',
                'location' => 'Austin, TX',
                'employment_type' => 'full_time',
                'required_education' => 'Bachelor',
                'min_experience_years' => 2.0,
                'max_experience_years' => 5.0,
                'salary_min' => 85000,
                'salary_max' => 115000,
                'vacancies' => 1,
                'status' => 'published',
                'description' => 'Analyze hiring funnels, skills gaps, and operational KPIs using SQL, Python, and relational databases. Present insights to leadership.',
                'required_skills' => ['SQL', 'Python', 'Relational Database', 'Communication'],
                'preferred_skills' => ['PostgreSQL', 'Problem Solving'],
            ],
            [
                'created_by' => $maya->id,
                'title' => 'Junior Frontend Developer',
                'department' => 'Engineering',
                'location' => 'Remote',
                'employment_type' => 'internship',
                'required_education' => 'Bachelor',
                'min_experience_years' => 0.0,
                'max_experience_years' => 2.0,
                'salary_min' => 55000,
                'salary_max' => 70000,
                'vacancies' => 2,
                'status' => 'draft',
                'description' => 'Assist in building responsive web components with React, TypeScript, HTML, CSS, and Git.',
                'required_skills' => ['React', 'JavaScript', 'HTML', 'CSS'],
                'preferred_skills' => ['TypeScript', 'Tailwind CSS', 'Git'],
            ],
        ];

        $jobs = [];
        foreach ($jobDefinitions as $def) {
            $job = Job::updateOrCreate(
                ['title' => $def['title']],
                [
                    'created_by' => $def['created_by'],
                    'scoring_configuration_id' => $scoringConfig?->id,
                    'department' => $def['department'],
                    'location' => $def['location'],
                    'employment_type' => $def['employment_type'],
                    'required_education' => $def['required_education'],
                    'min_experience_years' => $def['min_experience_years'],
                    'max_experience_years' => $def['max_experience_years'],
                    'salary_min' => $def['salary_min'],
                    'salary_max' => $def['salary_max'],
                    'salary_currency' => 'USD',
                    'vacancies' => $def['vacancies'],
                    'status' => $def['status'],
                    'description' => $def['description'],
                    'published_at' => $def['status'] === 'published' ? now()->subDays(25) : null,
                ]
            );

            $job->skills()->delete();
            foreach ($def['required_skills'] as $skill) {
                $job->skills()->create([
                    'skill_name' => $skill,
                    'normalized_name' => Str::lower($skill),
                    'category' => 'technical',
                    'requirement_level' => 'required',
                    'weight' => 1.0,
                ]);
            }
            foreach ($def['preferred_skills'] as $skill) {
                $job->skills()->create([
                    'skill_name' => $skill,
                    'normalized_name' => Str::lower($skill),
                    'category' => 'technical',
                    'requirement_level' => 'preferred',
                    'weight' => 0.5,
                ]);
            }
            $jobs[] = $job->fresh('skills');
        }

        // 2. Add 4 extra standalone candidate records (total = 10 candidates)
        $extraCandidates = [
            [
                'full_name' => 'Aisha Rahman',
                'email' => 'aisha.rahman@example.com',
                'phone' => '+1 555-301-4421',
                'location' => 'San Jose, CA',
                'summary' => 'Senior backend and distributed systems engineer with deep expertise in Python, FastAPI, PostgreSQL, Redis, Docker, and Kubernetes.',
                'total_experience_years' => 6.5,
                'highest_education' => 'Master of Science',
                'skills' => ['Python', 'FastAPI', 'PostgreSQL', 'Redis', 'Docker', 'Kubernetes', 'AWS', 'CI/CD'],
                'degree' => 'Master of Science',
                'institution' => 'Stanford University',
                'graduation_year' => 2020,
                'company' => 'CloudScale Systems',
                'job_title' => 'Senior Backend Engineer',
            ],
            [
                'full_name' => 'Vikram Rao',
                'email' => 'vikram.rao@example.com',
                'phone' => '+91 98400 22114',
                'location' => 'Hyderabad, IN',
                'summary' => 'Applied NLP engineer focused on Hugging Face, spaCy, PyTorch, Sentence Transformers, Scikit-learn, and Python production APIs.',
                'total_experience_years' => 3.5,
                'highest_education' => 'Bachelor of Technology',
                'skills' => ['Python', 'spaCy', 'Hugging Face', 'PyTorch', 'Scikit-learn', 'FastAPI', 'Docker'],
                'degree' => 'Bachelor of Technology',
                'institution' => 'IIIT Hyderabad',
                'graduation_year' => 2022,
                'company' => 'VectorMind AI',
                'job_title' => 'NLP Engineer',
            ],
            [
                'full_name' => 'Hannah Lindholm',
                'email' => 'hannah.lindholm@example.com',
                'phone' => '+46 70 123 4567',
                'location' => 'Stockholm, SE',
                'summary' => 'Product-focused frontend engineer experienced with React, TypeScript, Next.js, Tailwind CSS, JavaScript, and HTML/CSS.',
                'total_experience_years' => 4.0,
                'highest_education' => 'Bachelor of Science',
                'skills' => ['React', 'TypeScript', 'Next.js', 'Tailwind CSS', 'JavaScript', 'HTML', 'CSS', 'Git'],
                'degree' => 'Bachelor of Science',
                'institution' => 'KTH Royal Institute',
                'graduation_year' => 2021,
                'company' => 'Nordic SaaS Labs',
                'job_title' => 'Frontend Engineer',
            ],
            [
                'full_name' => 'Omar Hassan',
                'email' => 'omar.hassan@example.com',
                'phone' => '+44 7700 900112',
                'location' => 'Manchester, UK',
                'summary' => 'Data engineer and analyst working with SQL, MySQL, PostgreSQL, Python, Docker, and BI reporting.',
                'total_experience_years' => 5.0,
                'highest_education' => 'Master of Science',
                'skills' => ['SQL', 'MySQL', 'PostgreSQL', 'Python', 'Docker', 'Communication', 'Leadership'],
                'degree' => 'Master of Science',
                'institution' => 'University of Manchester',
                'graduation_year' => 2020,
                'company' => 'FinData Corp',
                'job_title' => 'Senior Data Analyst',
            ],
        ];

        foreach ($extraCandidates as $ec) {
            $cand = Candidate::updateOrCreate(
                ['email' => $ec['email']],
                [
                    'full_name' => $ec['full_name'],
                    'phone' => $ec['phone'],
                    'location' => $ec['location'],
                    'summary' => $ec['summary'],
                    'total_experience_years' => $ec['total_experience_years'],
                    'highest_education' => $ec['highest_education'],
                ]
            );

            foreach ($ec['skills'] as $sk) {
                $cand->skills()->updateOrCreate(
                    ['normalized_name' => Str::lower($sk)],
                    ['skill_name' => $sk, 'category' => 'technical']
                );
            }
            if ($cand->education()->count() === 0) {
                $cand->education()->create([
                    'degree' => $ec['degree'],
                    'institution' => $ec['institution'],
                    'graduation_year' => $ec['graduation_year'],
                ]);
            }
            if ($cand->experience()->count() === 0) {
                $cand->experience()->create([
                    'company' => $ec['company'],
                    'job_title' => $ec['job_title'],
                    'start_date' => '2021',
                    'end_date' => 'Present',
                    'duration_months' => (int) ($ec['total_experience_years'] * 12),
                    'is_current' => true,
                    'responsibilities' => $ec['summary'],
                    'technologies' => $ec['skills'],
                ]);
            }
        }

        // Enrich existing demo candidates with education/experience if empty
        foreach (Candidate::with('skills')->get() as $cand) {
            if ($cand->education()->count() === 0 && $cand->highest_education) {
                $cand->education()->create([
                    'degree' => $cand->highest_education,
                    'institution' => 'Accredited University',
                    'graduation_year' => 2020,
                ]);
            }
            if ($cand->experience()->count() === 0 && $cand->total_experience_years) {
                $cand->experience()->create([
                    'company' => 'Previous Tech Corp',
                    'job_title' => 'Software Professional',
                    'start_date' => '2021',
                    'end_date' => 'Present',
                    'duration_months' => (int) ($cand->total_experience_years * 12),
                    'is_current' => true,
                    'responsibilities' => $cand->summary,
                    'technologies' => $cand->skills->pluck('skill_name')->values()->all(),
                ]);
            }
        }

        // 3. Map realistic applications across jobs & stages over the last 28 days
        $byEmail = Candidate::with(['skills', 'experience', 'certifications'])->get()->keyBy('email');

        $applicationPlan = [
            // Job 0: Senior Backend Engineer
            [0, 'priya.sharma@talentiq.local', 'shortlisted', true, 22, true],
            [0, 'aisha.rahman@example.com', 'interview_scheduled', true, 18, true],
            [0, 'arjun.patel@talentiq.local', 'under_review', false, 14, false],
            [0, 'omar.hassan@example.com', 'applied', false, 7, false],
            // Job 1: ML / NLP Engineer
            [1, 'elena.rostova@talentiq.local', 'interview_scheduled', true, 20, true],
            [1, 'vikram.rao@example.com', 'shortlisted', true, 15, true],
            [1, 'priya.sharma@talentiq.local', 'under_review', false, 10, false],
            // Job 2: Full Stack React & TS
            [2, 'carlos.mendez@talentiq.local', 'offered', true, 24, true],
            [2, 'hannah.lindholm@example.com', 'shortlisted', true, 16, true],
            [2, 'arjun.patel@talentiq.local', 'interview_scheduled', true, 11, true],
            [2, 'meera.nair@talentiq.local', 'rejected', false, 9, false],
            // Job 3: DevOps & Cloud Platform
            [3, 'liam.oconnor@talentiq.local', 'shortlisted', true, 19, true],
            [3, 'aisha.rahman@example.com', 'under_review', false, 12, false],
            [3, 'priya.sharma@talentiq.local', 'applied', false, 5, false],
            // Job 4: Data & Recruitment Analytics
            [4, 'omar.hassan@example.com', 'shortlisted', true, 17, true],
            [4, 'meera.nair@talentiq.local', 'interview_scheduled', true, 13, true],
            [4, 'elena.rostova@talentiq.local', 'under_review', false, 4, false],
            [4, 'arjun.patel@talentiq.local', 'applied', false, 2, false],
        ];

        $aiClient = app(AiClientService::class);
        $ranking = app(RankingService::class);

        $weights = [
            'skill_weight' => $scoringConfig?->skill_weight ?? 40.0,
            'experience_weight' => $scoringConfig?->experience_weight ?? 25.0,
            'education_weight' => $scoringConfig?->education_weight ?? 15.0,
            'semantic_weight' => $scoringConfig?->semantic_weight ?? 20.0,
        ];

        $screenedCount = 0;

        foreach ($applicationPlan as [$jobIdx, $candEmail, $status, $shortlisted, $daysAgo, $hasInterview]) {
            $job = $jobs[$jobIdx] ?? null;
            $cand = $byEmail->get($candEmail);
            if (! $job || ! $cand) {
                continue;
            }

            $appliedAt = now()->subDays($daysAgo);
            $app = Application::updateOrCreate(
                ['job_id' => $job->id, 'candidate_id' => $cand->id],
                [
                    'status' => $status,
                    'is_shortlisted' => $shortlisted,
                    'interview_scheduled_at' => $status === 'interview_scheduled' || $hasInterview && $status === 'offered'
                        ? now()->addDays(rand(2, 7))
                        : null,
                    'human_review_status' => in_array($status, ['shortlisted', 'interview_scheduled', 'offered', 'rejected'], true) ? 'reviewed' : 'pending',
                    'reviewed_by' => in_array($status, ['shortlisted', 'interview_scheduled', 'offered', 'rejected'], true) ? $recruiter->id : null,
                    'reviewed_at' => in_array($status, ['shortlisted', 'interview_scheduled', 'offered', 'rejected'], true) ? now()->subDays(max(1, $daysAgo - 2)) : null,
                    'rejection_reason' => $status === 'rejected' ? 'Missing required frontend framework experience for this level.' : null,
                    'applied_at' => $appliedAt,
                ]
            );

            // Real AI screening call (no fake/random scores)
            if ($app->latestScreening()->exists()) {
                continue;
            }

            $expText = $cand->experience
                ->map(fn ($e) => trim(($e->job_title ?? '').' '.($e->responsibilities ?? '')))
                ->filter()
                ->implode("\n");

            $payload = [
                'job' => [
                    'title' => $job->title,
                    'description' => $job->description,
                    'required_skills' => $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values()->all(),
                    'preferred_skills' => $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()->all(),
                    'min_experience_years' => (float) $job->min_experience_years,
                    'max_experience_years' => $job->max_experience_years !== null ? (float) $job->max_experience_years : null,
                    'required_education' => $job->required_education,
                ],
                'candidate' => [
                    'skills' => $cand->skills->pluck('skill_name')->values()->all(),
                    'summary' => $cand->summary,
                    'experience_text' => $expText ?: null,
                    'total_experience_years' => $cand->total_experience_years !== null ? (float) $cand->total_experience_years : null,
                    'highest_education' => $cand->highest_education,
                    'certifications' => [],
                ],
                'weights' => $weights,
            ];

            try {
                $result = $aiClient->matchCandidate($payload);
                DB::transaction(function () use ($app, $job, $cand, $scoringConfig, $activeModel, $result, $daysAgo): void {
                    ScreeningResult::where('application_id', $app->id)->update(['is_latest' => false]);
                    $sr = ScreeningResult::create([
                        'application_id' => $app->id,
                        'job_id' => $job->id,
                        'candidate_id' => $cand->id,
                        'ai_model_version_id' => $activeModel?->id,
                        'scoring_configuration_id' => $scoringConfig?->id,
                        'overall_score' => $result['overall_score'],
                        'matched_skills' => $result['matched_skills'] ?? [],
                        'missing_required_skills' => $result['missing_required_skills'] ?? [],
                        'additional_relevant_skills' => $result['additional_relevant_skills'] ?? [],
                        'strengths' => $result['strengths'] ?? [],
                        'skill_gaps' => $result['skill_gaps'] ?? [],
                        'limitations' => $result['limitations'] ?? [],
                        'explanation_summary' => $result['explanation_summary'] ?? null,
                        'is_latest' => true,
                        'screened_at' => now()->subDays(max(0, $daysAgo - 1)),
                    ]);

                    foreach ($result['breakdowns'] ?? [] as $item) {
                        $sr->breakdowns()->create([
                            'category' => $item['category'],
                            'raw_score' => $item['raw_score'],
                            'weight' => $item['weight'],
                            'weighted_score' => $item['weighted_score'],
                            'explanation' => $item['explanation'] ?? null,
                            'details' => $item['details'] ?? null,
                        ]);
                    }

                    $app->update([
                        'overall_score' => $result['overall_score'],
                        'screening_status' => 'completed',
                    ]);
                });
                $screenedCount++;
            } catch (Throwable $e) {
                $app->update(['screening_status' => 'pending']);
            }

            if ($app->statusHistory()->count() === 0) {
                CandidateStatusHistory::create([
                    'application_id' => $app->id,
                    'from_status' => 'applied',
                    'to_status' => $status,
                    'changed_by' => $recruiter->id,
                    'reason' => "Workflow stage updated to {$status}.",
                    'created_at' => $appliedAt->copy()->addDay(),
                ]);
            }

            if ($shortlisted && $app->notes()->count() === 0) {
                RecruiterNote::create([
                    'application_id' => $app->id,
                    'candidate_id' => $cand->id,
                    'author_id' => $recruiter->id,
                    'content' => 'Strong technical alignment confirmed during human screening review.',
                    'is_private' => false,
                ]);
            }
        }

        // Recalculate ranks for every job
        foreach ($jobs as $job) {
            $ranking->recalculateForJob($job->id);
        }

        // 4. Sample in-app notifications for recruiter & admin
        $admin = User::where('email', 'admin@talentiq.local')->first();
        foreach (array_filter([$recruiter, $admin]) as $recipient) {
            if ($recipient->notifications()->count() === 0) {
                $recipient->notifications()->createMany([
                    [
                        'id' => (string) Str::uuid(),
                        'type' => 'App\Notifications\ScreeningCompleted',
                        'data' => [
                            'title' => 'AI Screening Batch Completed',
                            'message' => "{$screenedCount} applications screened using TalentIQ hybrid matching engine.",
                        ],
                        'created_at' => now()->subHours(3),
                        'updated_at' => now()->subHours(3),
                    ],
                    [
                        'id' => (string) Str::uuid(),
                        'type' => 'App\Notifications\NewApplication',
                        'data' => [
                            'title' => 'New Shortlisted Candidates',
                            'message' => 'Candidates have been manually reviewed and shortlisted for upcoming interviews.',
                        ],
                        'created_at' => now()->subHours(1),
                        'updated_at' => now()->subHours(1),
                    ],
                ]);
            }
        }

        // 5. Audit logs & sample AI Assistant conversation
        if (AuditLog::count() < 5) {
            AuditLog::create([
                'user_id' => $recruiter->id,
                'action' => 'screening.batch_completed',
                'entity_type' => Job::class,
                'entity_id' => $jobs[0]->id ?? null,
                'metadata' => ['screened_count' => $screenedCount, 'engine' => 'TalentIQ Hybrid Engine 1.0.0'],
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subMinutes(30),
            ]);
        }

        if (AssistantConversation::where('user_id', $recruiter->id)->count() === 0) {
            $conv = AssistantConversation::create([
                'user_id' => $recruiter->id,
                'job_id' => $jobs[0]->id ?? null,
                'title' => 'Top Backend Candidates',
            ]);
            $conv->messages()->createMany([
                [
                    'sender' => 'user',
                    'content' => 'Which candidates have the highest matching scores?',
                    'created_at' => now()->subMinutes(20),
                ],
                [
                    'sender' => 'assistant',
                    'content' => 'Run any question above to query your live ranked candidates directly from MySQL!',
                    'query_metadata' => ['grounded' => true, 'advisory_only' => true],
                    'created_at' => now()->subMinutes(20),
                ],
            ]);
        }

        $this->command?->info("RichDataSeeder complete: {$screenedCount} applications scored via live AI service.");
    }
}
