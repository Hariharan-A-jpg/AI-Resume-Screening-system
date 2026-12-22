<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Facades\DB;

class RankingService
{
    /**
     * Recompute rank_position for all screened applications on a job.
     */
    public function recalculateForJob(int $jobId): void
    {
        DB::transaction(function () use ($jobId): void {
            $applications = Application::where('job_id', $jobId)
                ->whereNotNull('overall_score')
                ->orderByDesc('overall_score')
                ->orderBy('applied_at')
                ->get(['id', 'overall_score', 'rank_position']);

            $rank = 1;
            foreach ($applications as $app) {
                if ((int) $app->rank_position !== $rank) {
                    $app->update(['rank_position' => $rank]);
                }
                $rank++;
            }
        });
    }
}
