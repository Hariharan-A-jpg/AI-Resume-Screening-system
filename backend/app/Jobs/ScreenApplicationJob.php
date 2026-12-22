<?php

namespace App\Jobs;

use App\Models\AiModelVersion;
use App\Models\Application;
use App\Models\ScoringConfiguration;
use App\Models\ScreeningResult;
use App\Services\AiClientService;
use App\Services\RankingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class ScreenApplicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];
    public int $timeout = 120;

    public function __construct(public readonly int $applicationId)
    {
    }

    public function handle(AiClientService $aiClient, RankingService $ranking): void
    {
        $application = Application::with([
            'job.skills',
            'job.scoringConfiguration',
            'candidate.skills',
            'candidate.experience',
            'candidate.certifications',
        ])->find($this->applicationId);

        if (! $application || ! $application->job || ! $application->candidate) {
            return;
        }

        $application->update(['screening_status' => 'processing']);

        $job = $application->job;
        $candidate = $application->candidate;
        $config = $job->scoringConfiguration
            ?? ScoringConfiguration::where('is_default', true)->first();

        $weights = [
            'skill_weight' => $config?->skill_weight ?? 40.0,
            'experience_weight' => $config?->experience_weight ?? 25.0,
            'education_weight' => $config?->education_weight ?? 15.0,
            'semantic_weight' => $config?->semantic_weight ?? 20.0,
        ];

        $experienceText = $candidate->experience
            ->map(fn ($e) => trim(($e->job_title ?? '').' '.($e->responsibilities ?? '')))
            ->filter()
            ->implode("\n");

        // Intentionally excludes protected attributes (name, gender, age, photo, nationality, etc.)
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
                'skills' => $candidate->skills->pluck('skill_name')->values()->all(),
                'summary' => $candidate->summary,
                'experience_text' => $experienceText ?: null,
                'total_experience_years' => $candidate->total_experience_years !== null ? (float) $candidate->total_experience_years : null,
                'highest_education' => $candidate->highest_education,
                'certifications' => $candidate->certifications->pluck('name')->values()->all(),
            ],
            'weights' => $weights,
        ];

        try {
            $result = $aiClient->matchCandidate($payload);
            $activeModel = AiModelVersion::where('is_active', true)->latest()->first();

            DB::transaction(function () use ($application, $job, $candidate, $config, $activeModel, $result): void {
                ScreeningResult::where('application_id', $application->id)->update(['is_latest' => false]);

                $screening = ScreeningResult::create([
                    'application_id' => $application->id,
                    'job_id' => $job->id,
                    'candidate_id' => $candidate->id,
                    'resume_id' => $application->resume_id,
                    'ai_model_version_id' => $activeModel?->id,
                    'scoring_configuration_id' => $config?->id,
                    'overall_score' => $result['overall_score'] ?? 0,
                    'matched_skills' => $result['matched_skills'] ?? [],
                    'missing_required_skills' => $result['missing_required_skills'] ?? [],
                    'additional_relevant_skills' => $result['additional_relevant_skills'] ?? [],
                    'strengths' => $result['strengths'] ?? [],
                    'skill_gaps' => $result['skill_gaps'] ?? [],
                    'limitations' => $result['limitations'] ?? [],
                    'explanation_summary' => $result['explanation_summary'] ?? null,
                    'is_latest' => true,
                    'screened_at' => now(),
                ]);

                foreach ($result['breakdowns'] ?? [] as $item) {
                    $screening->breakdowns()->create([
                        'category' => $item['category'],
                        'raw_score' => $item['raw_score'],
                        'weight' => $item['weight'],
                        'weighted_score' => $item['weighted_score'],
                        'explanation' => $item['explanation'] ?? null,
                        'details' => $item['details'] ?? null,
                    ]);
                }

                $application->update([
                    'overall_score' => $result['overall_score'] ?? 0,
                    'screening_status' => 'completed',
                ]);
            });

            $ranking->recalculateForJob($job->id);
        } catch (Throwable $e) {
            $application->update(['screening_status' => 'failed']);
            throw $e;
        }
    }
}
