<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Models\Resume;
use App\Services\AiClientService;
use App\Services\ResumeStorageService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ProcessResumeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];
    public int $timeout = 150;

    public function __construct(public readonly int $resumeId)
    {
    }

    public function handle(AiClientService $aiClient, ResumeStorageService $storage): void
    {
        $resume = Resume::find($this->resumeId);
        if (! $resume) {
            return;
        }

        $resume->update([
            'processing_status' => 'processing',
            'processing_error' => null,
        ]);

        try {
            $parsed = $aiClient->parseResume(
                $storage->absolutePath($resume),
                $resume->original_filename
            );

            DB::transaction(function () use ($resume, $parsed): void {
                $resume->update([
                    'processing_status' => 'completed',
                    'extracted_text' => $parsed['raw_text'] ?? null,
                    'parsed_data' => $parsed,
                    'parsing_limitations' => $parsed['limitations'] ?? [],
                    'processed_at' => now(),
                ]);

                $this->syncCandidateProfile($resume, $parsed);
            });

            if ($resume->fresh()?->candidate_id) {
                GenerateCandidateSkillGraphJob::dispatch($resume->fresh()->candidate_id, $resume->id);
            }
        } catch (Throwable $e) {
            $resume->update([
                'processing_status' => 'failed',
                'processing_error' => Str::limit($e->getMessage(), 1000),
            ]);
            throw $e;
        }
    }

    private function syncCandidateProfile(Resume $resume, array $parsed): void
    {
        $personal = $parsed['personal'] ?? [];
        $candidate = $resume->candidate;

        if (! $candidate) {
            $candidate = Candidate::create([
                'full_name' => $personal['full_name'] ?? null,
                'email' => $personal['email'] ?? null,
                'phone' => $personal['phone'] ?? null,
                'location' => $personal['location'] ?? null,
                'professional_links' => $personal['professional_links'] ?? [],
                'portfolio_url' => $personal['portfolio_url'] ?? null,
                'summary' => $parsed['summary'] ?? null,
                'total_experience_years' => $parsed['total_experience_years'] ?? null,
                'highest_education' => $parsed['highest_education'] ?? null,
            ]);
            $resume->update(['candidate_id' => $candidate->id]);
        } else {
            $candidate->update(array_filter([
                'summary' => $parsed['summary'] ?? $candidate->summary,
                'total_experience_years' => $parsed['total_experience_years'] ?? $candidate->total_experience_years,
                'highest_education' => $parsed['highest_education'] ?? $candidate->highest_education,
            ], fn ($v) => $v !== null));
        }

        foreach ($parsed['skills'] ?? [] as $skillName) {
            $clean = trim((string) $skillName);
            if ($clean === '') {
                continue;
            }
            $normalized = Str::lower($clean);
            $candidate->skills()->updateOrCreate(
                ['normalized_name' => $normalized],
                [
                    'resume_id' => $resume->id,
                    'skill_name' => $clean,
                    'category' => 'technical',
                ]
            );
        }

        foreach ($parsed['education'] ?? [] as $edu) {
            $candidate->education()->create([
                'resume_id' => $resume->id,
                'degree' => $edu['degree'] ?? null,
                'specialization' => $edu['specialization'] ?? null,
                'institution' => $edu['institution'] ?? null,
                'graduation_year' => $edu['graduation_year'] ?? null,
                'details' => $edu['details'] ?? null,
            ]);
        }

        foreach ($parsed['experience'] ?? [] as $exp) {
            $candidate->experience()->create([
                'resume_id' => $resume->id,
                'company' => $exp['company'] ?? null,
                'job_title' => $exp['job_title'] ?? null,
                'start_date' => $exp['start_date'] ?? null,
                'end_date' => $exp['end_date'] ?? null,
                'duration_months' => $exp['duration_months'] ?? null,
                'is_current' => (bool) ($exp['is_current'] ?? false),
                'responsibilities' => $exp['responsibilities'] ?? null,
                'technologies' => $exp['technologies'] ?? [],
            ]);
        }
    }
}
