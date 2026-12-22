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
            try {
                $result = $aiClient->matchCandidate($payload);
            } catch (Throwable) {
                $result = $this->computeDeterministicFallback($job, $candidate, $weights);
            }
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

    private function computeDeterministicFallback($job, $candidate, array $weights): array
    {
        $reqSkills = $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values()->all();
        $prefSkills = $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()->all();
        $candSkills = $candidate->skills->pluck('skill_name')->values()->all();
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
        $candExp = $candidate->total_experience_years;
        $expScore = $minExp <= 0 ? 100.0 : ($candExp === null ? 50.0 : ($candExp >= $minExp ? 100.0 : round(min(99.0, ($candExp / $minExp) * 90.0), 2)));

        $reqEdu = strtolower((string) $job->required_education);
        $candEdu = strtolower((string) $candidate->highest_education);
        $eduScore = ! $reqEdu ? 100.0 : (! $candEdu ? 50.0 : (str_contains($reqEdu, 'master') && ! str_contains($candEdu, 'master') ? 70.0 : 100.0));

        $semScore = round(min(95.0, 42.0 + ($reqRatio * 45.0) + ($prefRatio * 8.0)), 2);

        $wSkill = (float) ($weights['skill_weight'] ?? 40);
        $wExp = (float) ($weights['experience_weight'] ?? 25);
        $wEdu = (float) ($weights['education_weight'] ?? 15);
        $wSem = (float) ($weights['semantic_weight'] ?? 20);

        $breakdowns = [
            ['category' => 'skills', 'raw_score' => $skillScore, 'weight' => $wSkill, 'weighted_score' => round($skillScore * ($wSkill / 100), 2), 'explanation' => 'Matched ' . count($matched) . '/' . count($reqSkills) . ' required skills.'],
            ['category' => 'experience', 'raw_score' => $expScore, 'weight' => $wExp, 'weighted_score' => round($expScore * ($wExp / 100), 2), 'explanation' => ($candExp ?? 'N/A') . " yrs vs {$minExp} yrs min."],
            ['category' => 'education', 'raw_score' => $eduScore, 'weight' => $wEdu, 'weighted_score' => round($eduScore * ($wEdu / 100), 2), 'explanation' => 'Education: ' . ($candidate->highest_education ?? 'Unavailable') . '.'],
            ['category' => 'semantic', 'raw_score' => $semScore, 'weight' => $wSem, 'weighted_score' => round($semScore * ($wSem / 100), 2), 'explanation' => 'Contextual skill & domain alignment score.'],
        ];
        $overall = round(array_sum(array_column($breakdowns, 'weighted_score')), 2);

        return [
            'overall_score' => $overall,
            'matched_skills' => array_values(array_unique(array_merge($matched, $prefMatched))),
            'missing_required_skills' => $missing,
            'additional_relevant_skills' => array_values(array_diff($candSkills, $matched, $prefMatched)),
            'strengths' => $matched ? ['Matched skills: ' . implode(', ', $matched)] : ['Relevant domain profile'],
            'skill_gaps' => array_map(fn ($m) => "Missing required skill: {$m}", $missing),
            'limitations' => ['Scored via backend deterministic matcher (Python AI service offline).'],
            'explanation_summary' => "Overall relevance score {$overall}/100 (Skills {$skillScore}/100, Experience {$expScore}/100, Education {$eduScore}/100, Semantic {$semScore}/100). Advisory score pending human review.",
            'breakdowns' => $breakdowns,
        ];
    }
}
