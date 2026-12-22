<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Services\AiClientService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateCandidateSkillGraphJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];
    public int $timeout = 90;

    public function __construct(
        public readonly int $candidateId,
        public readonly ?int $resumeId = null,
    ) {
    }

    public function handle(AiClientService $aiClient): array
    {
        $candidate = Candidate::with([
            'skills',
            'projects',
            'certifications',
            'experience',
        ])->find($this->candidateId);

        if (! $candidate) {
            return [];
        }

        $expTech = $candidate->experience
            ->flatMap(fn ($e) => $e->technologies ?? [])
            ->filter()
            ->values()
            ->all();

        $projects = $candidate->projects->map(fn ($p) => [
            'title' => $p->title,
            'description' => $p->description,
            'technologies' => $p->technologies ?? [],
            'url' => $p->url,
        ])->values()->all();

        return $aiClient->generateSkillGraph([
            'candidate_id' => $candidate->id,
            'full_name' => $candidate->full_name,
            'summary' => $candidate->summary,
            'total_experience_years' => $candidate->total_experience_years !== null
                ? (float) $candidate->total_experience_years
                : null,
            'highest_education' => $candidate->highest_education,
            'explicit_skills' => $candidate->skills->pluck('skill_name')->values()->all(),
            'projects' => $projects,
            'certifications' => $candidate->certifications->pluck('name')->values()->all(),
            'experience_technologies' => $expTech,
            'resume_id' => $this->resumeId,
        ]);
    }
}
