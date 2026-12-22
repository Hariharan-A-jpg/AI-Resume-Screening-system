<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\ScreeningResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function jobRanking(Job $job): JsonResponse
    {
        $applications = Application::with(['candidate:id,full_name,email,total_experience_years,highest_education', 'latestScreening.breakdowns'])
            ->where('job_id', $job->id)
            ->orderByDesc('overall_score')
            ->get();

        return response()->json([
            'job' => ['id' => $job->id, 'title' => $job->title, 'department' => $job->department],
            'generated_at' => now()->toIso8601String(),
            'data' => $applications,
        ]);
    }

    public function candidateReport(Candidate $candidate): JsonResponse
    {
        $results = ScreeningResult::with(['job:id,title,department', 'breakdowns', 'aiModelVersion', 'scoringConfiguration'])
            ->where('candidate_id', $candidate->id)
            ->where('is_latest', true)
            ->latest('screened_at')
            ->get();

        return response()->json([
            'candidate' => $candidate->only(['id', 'full_name', 'email', 'location', 'total_experience_years', 'highest_education']),
            'generated_at' => now()->toIso8601String(),
            'screenings' => $results,
        ]);
    }

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $type = $request->string('type', 'job_ranking')->toString();
        $jobId = $request->integer('job_id') ?: null;

        $filename = "talentiq_{$type}_".now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($type, $jobId): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if ($type === 'skill_gap') {
                fputcsv($out, ['Skill', 'Missing Count']);
                $counts = [];
                $results = ScreeningResult::where('is_latest', true)
                    ->when($jobId, fn ($q) => $q->where('job_id', $jobId))
                    ->get(['missing_required_skills']);
                foreach ($results as $res) {
                    foreach ($res->missing_required_skills ?? [] as $skill) {
                        $counts[$skill] = ($counts[$skill] ?? 0) + 1;
                    }
                }
                arsort($counts);
                foreach ($counts as $skill => $count) {
                    fputcsv($out, [$skill, $count]);
                }
            } else {
                fputcsv($out, ['Rank', 'Job', 'Candidate', 'Email', 'Overall Score', 'Status', 'Shortlisted', 'Screened At']);
                $apps = Application::with(['job:id,title', 'candidate:id,full_name,email', 'latestScreening'])
                    ->when($jobId, fn ($q) => $q->where('job_id', $jobId))
                    ->when($type === 'shortlisted', fn ($q) => $q->where('is_shortlisted', true))
                    ->orderByDesc('overall_score')
                    ->get();

                foreach ($apps as $app) {
                    fputcsv($out, [
                        $app->rank_position ?? '',
                        $app->job?->title ?? '',
                        $app->candidate?->full_name ?? 'Unavailable',
                        $app->candidate?->email ?? '',
                        $app->overall_score ?? '',
                        $app->status,
                        $app->is_shortlisted ? 'Yes' : 'No',
                        $app->latestScreening?->screened_at?->toIso8601String() ?? '',
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
