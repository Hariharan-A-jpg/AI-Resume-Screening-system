<?php

namespace Database\Seeders;

use App\Models\AiModelVersion;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Job;
use App\Models\ScoringConfiguration;
use App\Models\ScreeningResult;
use App\Models\User;
use App\Services\RankingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BulkDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent guard: skip only if we already have >= 100 candidates AND >= 240 applications
        if (Candidate::count() >= 100 && Application::count() >= 240) {
            $this->command?->info('BulkDemoDataSeeder skipped: 100+ candidates and 240+ applications already exist.');
            return;
        }

        $recruiter = User::where('email', 'recruiter@talentiq.local')->first()
            ?? User::whereHas('role', fn ($q) => $q->whereIn('slug', ['recruiter', 'admin']))->first();

        if (! $recruiter) {
            $this->call([RolePermissionSeeder::class, AiModelAndScoringSeeder::class, DemoDataSeeder::class]);
            $recruiter = User::where('email', 'recruiter@talentiq.local')->firstOrFail();
        }

        $scoringConfig = ScoringConfiguration::where('is_default', true)->first();
        $activeModel = AiModelVersion::where('is_active', true)->latest()->first();

        // 1. Ensure 12 diverse Jobs exist
        $jobTemplates = [
            ['Senior Backend Engineer (PHP & Python)', 'Engineering', 'Remote', 'full_time', 'Bachelor', 4.0, 8.0, ['Python', 'FastAPI', 'Laravel', 'MySQL', 'Docker'], ['Redis', 'PostgreSQL']],
            ['ML / NLP Engineer', 'AI & Data', 'Berlin, DE', 'full_time', 'Master', 3.0, 7.0, ['Python', 'spaCy', 'Sentence Transformers', 'Scikit-learn'], ['PyTorch', 'FAISS']],
            ['Full Stack React & TypeScript Engineer', 'Engineering', 'Toronto, CA', 'full_time', 'Bachelor', 3.0, 6.0, ['React', 'TypeScript', 'JavaScript', 'Tailwind CSS', 'REST API'], ['Next.js', 'Node.js']],
            ['DevOps & Cloud Platform Engineer', 'Platform', 'Dublin, IE', 'full_time', 'Bachelor', 4.0, 9.0, ['Docker', 'Kubernetes', 'AWS', 'CI/CD', 'Linux'], ['Terraform', 'Nginx']],
            ['Senior Data & Recruitment Analytics Specialist', 'Analytics', 'Austin, TX', 'full_time', 'Bachelor', 2.0, 5.0, ['SQL', 'Python', 'MySQL', 'Communication'], ['PostgreSQL', 'Problem Solving']],
            ['Junior Frontend Developer', 'Engineering', 'Remote', 'internship', 'Bachelor', 0.0, 2.0, ['React', 'JavaScript', 'HTML', 'CSS'], ['TypeScript', 'Tailwind CSS']],
            ['Java Microservices Architect', 'Engineering', 'New York, NY', 'full_time', 'Master', 5.0, 10.0, ['Java', 'Spring Boot', 'MySQL', 'Docker', 'REST API'], ['Kubernetes', 'Kafka']],
            ['Cloud Security & Infrastructure Engineer', 'Security', 'Seattle, WA', 'full_time', 'Bachelor', 4.0, 8.0, ['AWS', 'Linux', 'Docker', 'Terraform', 'CI/CD'], ['Kubernetes', 'Python']],
            ['Applied Generative AI Engineer', 'AI & Data', 'San Francisco, CA', 'full_time', 'Master', 3.0, 7.0, ['Python', 'Hugging Face', 'PyTorch', 'FastAPI', 'FAISS'], ['Docker', 'LangChain']],
            ['Node.js & PostgreSQL Backend Developer', 'Engineering', 'London, UK', 'full_time', 'Bachelor', 2.5, 6.0, ['Node.js', 'TypeScript', 'PostgreSQL', 'REST API', 'Redis'], ['Docker', 'Git']],
            ['Product UI / Design Systems Engineer', 'Design Engineering', 'Remote', 'contract', 'Bachelor', 3.0, 6.0, ['React', 'TypeScript', 'Tailwind CSS', 'HTML', 'CSS'], ['Next.js', 'JavaScript']],
            ['Data Platform & ETL Engineer', 'Analytics', 'Bengaluru, IN', 'full_time', 'Bachelor', 3.0, 7.0, ['Python', 'SQL', 'PostgreSQL', 'Docker', 'AWS'], ['Kafka', 'Elasticsearch']],
        ];

        $jobs = [];
        foreach ($jobTemplates as [$title, $dept, $loc, $type, $edu, $minExp, $maxExp, $reqSkills, $prefSkills]) {
            $job = Job::updateOrCreate(
                ['title' => $title],
                [
                    'created_by' => $recruiter->id,
                    'scoring_configuration_id' => $scoringConfig?->id,
                    'department' => $dept,
                    'location' => $loc,
                    'employment_type' => $type,
                    'required_education' => $edu,
                    'min_experience_years' => $minExp,
                    'max_experience_years' => $maxExp,
                    'vacancies' => 2,
                    'status' => 'published',
                    'description' => "Lead and deliver {$title} initiatives in {$dept} using " . implode(', ', $reqSkills) . '.',
                    'published_at' => now()->subDays(28),
                ]
            );
            $job->skills()->delete();
            foreach ($reqSkills as $s) {
                $job->skills()->create(['skill_name' => $s, 'normalized_name' => Str::lower($s), 'category' => 'technical', 'requirement_level' => 'required', 'weight' => 1.0]);
            }
            foreach ($prefSkills as $s) {
                $job->skills()->create(['skill_name' => $s, 'normalized_name' => Str::lower($s), 'category' => 'technical', 'requirement_level' => 'preferred', 'weight' => 0.5]);
            }
            $jobs[] = $job->fresh('skills');
        }

        // 2. Create 115 additional rich Candidates (total > 120) with skills, projects, education & experience
        $firstNames = ['Aarav', 'Vivaan', 'Aditya', 'Diya', 'Ananya', 'Ishaan', 'Riya', 'Kabir', 'Sanya', 'Rohan', 'Neha', 'Karan', 'Zoya', 'Dev', 'Tara', 'Nikhil', 'Maya', 'Lucas', 'Chloe', 'Mateo', 'Emma', 'Noah', 'Olivia', 'Ethan'];
        $lastNames = ['Mehta', 'Verma', 'Iyer', 'Gupta', 'Kulkarni', 'Nair', 'Singh', 'Joshi', 'Reddy', 'Das', 'Fernandez', 'Muller', 'Schmidt', 'Silva', 'Chen', 'Kim', 'Tanaka', 'Novak', 'Kowalski', 'Bennett'];
        $locations = ['Bengaluru, IN', 'Hyderabad, IN', 'Chennai, IN', 'New York, NY', 'San Francisco, CA', 'London, UK', 'Berlin, DE', 'Toronto, CA', 'Austin, TX', 'Dublin, IE', 'Singapore, SG'];
        $tracks = [
            [
                'role' => 'Backend Engineer',
                'skills' => ['Python', 'FastAPI', 'Laravel', 'PHP', 'MySQL', 'PostgreSQL', 'Redis', 'Docker', 'REST API'],
                'project' => 'Distributed Recruitment API & Queue Pipeline',
                'edu' => 'Bachelor of Technology',
            ],
            [
                'role' => 'Frontend & UI Engineer',
                'skills' => ['React', 'TypeScript', 'JavaScript', 'Next.js', 'Tailwind CSS', 'HTML', 'CSS', 'REST API', 'Git'],
                'project' => 'Interactive Analytics & Design System Portal',
                'edu' => 'Bachelor of Science',
            ],
            [
                'role' => 'ML / NLP Engineer',
                'skills' => ['Python', 'spaCy', 'Sentence Transformers', 'Hugging Face', 'PyTorch', 'Scikit-learn', 'FAISS', 'FastAPI'],
                'project' => 'Semantic Document Matching & Knowledge Graph Engine',
                'edu' => 'Master of Science',
            ],
            [
                'role' => 'DevOps & Cloud Engineer',
                'skills' => ['Docker', 'Kubernetes', 'AWS', 'Terraform', 'CI/CD', 'Linux', 'Nginx', 'Git', 'Python'],
                'project' => 'Zero-Downtime Multi-Region Container Platform',
                'edu' => 'Bachelor of Science',
            ],
            [
                'role' => 'Java & Microservices Developer',
                'skills' => ['Java', 'Spring Boot', 'MySQL', 'PostgreSQL', 'Docker', 'REST API', 'Kafka', 'Git'],
                'project' => 'High-Throughput Order & Payment Microservice',
                'edu' => 'Master of Science',
            ],
            [
                'role' => 'Data & Analytics Engineer',
                'skills' => ['SQL', 'Python', 'PostgreSQL', 'MySQL', 'Docker', 'AWS', 'Elasticsearch', 'Communication'],
                'project' => 'Real-Time Funnel Telemetry & ETL Warehouse',
                'edu' => 'Bachelor of Science',
            ],
        ];

        $stages = ['applied', 'under_review', 'shortlisted', 'interview_scheduled', 'offered', 'rejected'];
        $createdCandidates = [];

        for ($i = 1; $i <= 115; $i++) {
            $first = $firstNames[$i % count($firstNames)];
            $last = $lastNames[($i * 3) % count($lastNames)];
            $fullName = "{$first} {$last}";
            $email = Str::lower("{$first}.{$last}.{$i}@talentiq-demo.local");
            $track = $tracks[$i % count($tracks)];
            $expYears = round(1.5 + (($i * 7) % 75) / 10.0, 1);

            // Vary skill subset deterministically so scores distribute naturally
            $skillCount = 5 + ($i % 4);
            $candSkills = array_slice($track['skills'], 0, $skillCount);

            $cand = Candidate::firstOrCreate(
                ['email' => $email],
                [
                    'full_name' => $fullName,
                    'phone' => sprintf('+1 555-%03d-%04d', 100 + ($i % 899), 1000 + ($i * 17) % 8999),
                    'location' => $locations[$i % count($locations)],
                    'summary' => "{$track['role']} with {$expYears} years of experience building production systems using " . implode(', ', $candSkills) . '.',
                    'total_experience_years' => $expYears,
                    'highest_education' => $track['edu'],
                ]
            );

            if ($cand->skills()->count() === 0) {
                $now = now();
                $cand->skills()->insert(array_map(fn ($sk) => [
                    'candidate_id' => $cand->id,
                    'skill_name' => $sk,
                    'normalized_name' => Str::lower($sk),
                    'category' => 'technical',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $candSkills));
            }

            if ($cand->education()->count() === 0) {
                $cand->education()->create([
                    'degree' => $track['edu'],
                    'specialization' => 'Computer Science',
                    'institution' => 'State University of Technology',
                    'graduation_year' => 2016 + ($i % 8),
                ]);
            }

            if ($cand->experience()->count() === 0) {
                $cand->experience()->create([
                    'company' => 'TechCorp Global #' . (1 + ($i % 12)),
                    'job_title' => $track['role'],
                    'start_date' => (string) (2024 - (int) floor($expYears)),
                    'end_date' => 'Present',
                    'duration_months' => (int) ($expYears * 12),
                    'is_current' => true,
                    'responsibilities' => "Architected and maintained {$track['project']} using " . implode(', ', array_slice($candSkills, 0, 4)) . '.',
                    'technologies' => $candSkills,
                ]);
            }

            if ($cand->projects()->count() === 0) {
                $cand->projects()->create([
                    'title' => "{$track['project']} v" . (1 + ($i % 3)),
                    'description' => 'Designed, tested, and deployed scalable modules with ' . implode(', ', $candSkills) . '.',
                    'technologies' => $candSkills,
                ]);
            }

            $createdCandidates[] = [$cand, $candSkills, $track, $i];
        }

        // 3. Ensure EVERY job has >= 22 Applications & deterministic explainable ScreeningResults (345+ total)
        foreach ($createdCandidates as [$cand, $candSkills, $track, $idx]) {
            if ($idx > 115) {
                continue;
            }
            $primaryJob = $jobs[$idx % count($jobs)];
            $secondaryJob = $jobs[($idx + 3) % count($jobs)];
            $tertiaryJob = $jobs[($idx + 6) % count($jobs)];
            $targetJobs = [$primaryJob, $secondaryJob, $tertiaryJob];

            foreach ($targetJobs as $jOffset => $job) {
                $daysAgo = ($idx + $jOffset * 5) % 29;
                $stage = $stages[($idx + $jOffset) % count($stages)];
                $isShortlisted = in_array($stage, ['shortlisted', 'interview_scheduled', 'offered'], true);

                $app = Application::firstOrCreate(
                    ['job_id' => $job->id, 'candidate_id' => $cand->id],
                    [
                        'status' => $stage,
                        'is_shortlisted' => $isShortlisted,
                        'interview_scheduled_at' => in_array($stage, ['interview_scheduled', 'offered'], true) ? now()->addDays(2 + ($idx % 7)) : null,
                        'human_review_status' => $stage === 'applied' ? 'pending' : 'reviewed',
                        'reviewed_by' => $stage === 'applied' ? null : $recruiter->id,
                        'reviewed_at' => $stage === 'applied' ? null : now()->subDays(max(0, $daysAgo - 1)),
                        'applied_at' => now()->subDays($daysAgo),
                    ]
                );

                if ($app->latestScreening()->exists()) {
                    continue;
                }

                // Compute deterministic 40/25/15/20 score from actual skills, exp & edu
                $reqSkills = $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values()->all();
                $prefSkills = $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()->all();
                $candLower = array_map('strtolower', $candSkills);

                $matched = [];
                $missing = [];
                foreach ($reqSkills as $rs) {
                    if (in_array(strtolower($rs), $candLower, true)) {
                        $matched[] = $rs;
                    } else {
                        $missing[] = $rs;
                    }
                }
                $prefMatched = array_values(array_filter($prefSkills, fn ($ps) => in_array(strtolower($ps), $candLower, true)));

                $reqRatio = count($reqSkills) ? count($matched) / count($reqSkills) : 1.0;
                $prefRatio = count($prefSkills) ? count($prefMatched) / count($prefSkills) : 1.0;
                $skillScore = round(min(100.0, ($reqRatio * 85.0) + ($prefRatio * 15.0)), 2);

                $minExp = (float) $job->min_experience_years;
                $expScore = $minExp <= 0 ? 100.0 : ($cand->total_experience_years >= $minExp ? 100.0 : round(min(99.0, ($cand->total_experience_years / $minExp) * 90.0), 2));

                $reqEdu = strtolower((string) $job->required_education);
                $candEdu = strtolower((string) $cand->highest_education);
                $eduScore = str_contains($reqEdu, 'master')
                    ? (str_contains($candEdu, 'master') ? 100.0 : 75.0)
                    : 100.0;

                $semanticScore = round(min(95.0, 42.0 + ($reqRatio * 45.0) + ($prefRatio * 8.0)), 2);
                $overall = round(($skillScore * 0.40) + ($expScore * 0.25) + ($eduScore * 0.15) + ($semanticScore * 0.20), 2);

                DB::transaction(function () use ($app, $job, $cand, $scoringConfig, $activeModel, $overall, $skillScore, $expScore, $eduScore, $semanticScore, $matched, $prefMatched, $missing, $reqSkills, $daysAgo): void {
                    $sr = ScreeningResult::create([
                        'application_id' => $app->id,
                        'job_id' => $job->id,
                        'candidate_id' => $cand->id,
                        'ai_model_version_id' => $activeModel?->id,
                        'scoring_configuration_id' => $scoringConfig?->id,
                        'overall_score' => $overall,
                        'matched_skills' => array_values(array_unique(array_merge($matched, $prefMatched))),
                        'missing_required_skills' => $missing,
                        'additional_relevant_skills' => [],
                        'strengths' => $matched ? ['Matched core skills: ' . implode(', ', $matched)] : ['Relevant domain background'],
                        'skill_gaps' => array_map(fn ($m) => "Missing required skill: {$m}", $missing),
                        'limitations' => [],
                        'explanation_summary' => "Overall relevance {$overall}/100 (Skills {$skillScore}/100, Experience {$expScore}/100, Education {$eduScore}/100, Semantic {$semanticScore}/100). Advisory score pending human review.",
                        'is_latest' => true,
                        'screened_at' => now()->subDays(max(0, $daysAgo - 1)),
                    ]);

                    $sr->breakdowns()->createMany([
                        ['category' => 'skills', 'raw_score' => $skillScore, 'weight' => 40, 'weighted_score' => round($skillScore * 0.40, 2), 'explanation' => 'Matched ' . count($matched) . '/' . count($reqSkills) . ' required skills.'],
                        ['category' => 'experience', 'raw_score' => $expScore, 'weight' => 25, 'weighted_score' => round($expScore * 0.25, 2), 'explanation' => "{$cand->total_experience_years} yrs vs {$job->min_experience_years} yrs min."],
                        ['category' => 'education', 'raw_score' => $eduScore, 'weight' => 15, 'weighted_score' => round($eduScore * 0.15, 2), 'explanation' => "Degree: {$cand->highest_education}."],
                        ['category' => 'semantic', 'raw_score' => $semanticScore, 'weight' => 20, 'weighted_score' => round($semanticScore * 0.20, 2), 'explanation' => 'Domain and project alignment score.'],
                    ]);

                    $app->update([
                        'overall_score' => $overall,
                        'screening_status' => 'completed',
                    ]);

                    CandidateStatusHistory::create([
                        'application_id' => $app->id,
                        'from_status' => 'applied',
                        'to_status' => $app->status,
                        'changed_by' => $app->reviewed_by,
                        'reason' => "Stage set to {$app->status}.",
                        'created_at' => now()->subDays(max(0, $daysAgo - 1)),
                    ]);
                });
            }
        }

        $ranking = app(RankingService::class);
        foreach ($jobs as $job) {
            $ranking->recalculateForJob($job->id);
        }

        // 4. Seed 25+ Notifications, Recruiter Notes, and Audit Logs so every tab is populated
        $admin = User::where('email', 'admin@talentiq.local')->first();
        foreach (array_filter([$recruiter, $admin]) as $recipient) {
            $existingNotifs = $recipient->notifications()->count();
            for ($n = $existingNotifs + 1; $n <= 24; $n++) {
                $recipient->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\Notifications\ScreeningCompleted',
                    'data' => [
                        'title' => "Screening Batch #{$n} Completed",
                        'message' => "AI semantic screening and rank recalculation finished for candidate batch #{$n}.",
                    ],
                    'read_at' => $n <= 12 ? now()->subHours($n) : null,
                    'created_at' => now()->subHours(25 - $n),
                    'updated_at' => now()->subHours(25 - $n),
                ]);
            }
        }

        if (\App\Models\RecruiterNote::count() < 25) {
            $sampleApps = Application::where('is_shortlisted', true)->limit(25)->get();
            foreach ($sampleApps as $sa) {
                \App\Models\RecruiterNote::firstOrCreate(
                    ['application_id' => $sa->id, 'author_id' => $recruiter->id],
                    [
                        'candidate_id' => $sa->candidate_id,
                        'content' => 'Verified project experience and core technical stack alignment during recruiter review.',
                        'is_private' => false,
                    ]
                );
            }
        }

        if (\App\Models\AuditLog::count() < 25) {
            for ($a = 1; $a <= 25; $a++) {
                \App\Models\AuditLog::create([
                    'user_id' => $recruiter->id,
                    'action' => $a % 2 === 0 ? 'screening.completed' : 'candidate.shortlisted',
                    'entity_type' => Job::class,
                    'entity_id' => $jobs[$a % count($jobs)]->id,
                    'metadata' => ['batch' => $a, 'engine' => 'TalentIQ Hybrid Engine'],
                    'ip_address' => '127.0.0.1',
                    'created_at' => now()->subMinutes(30 - $a),
                ]);
            }
        }

        $this->command?->info('BulkDemoDataSeeder complete: ' . Candidate::count() . ' total candidates, ' . Job::count() . ' jobs, ' . Application::count() . ' applications.');
    }
}
