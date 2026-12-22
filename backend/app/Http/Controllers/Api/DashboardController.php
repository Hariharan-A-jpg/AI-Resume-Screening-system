<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CandidateSkill;
use App\Models\Job;
use App\Models\Resume;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $jobFilter = $request->integer('job_id') ?: null;
        $department = $request->string('department')->trim()->toString() ?: null;

        $jobsQuery = Job::query();
        if ($department) {
            $jobsQuery->where('department', $department);
        }
        if ($jobFilter) {
            $jobsQuery->where('id', $jobFilter);
        }
        $jobIds = $jobsQuery->pluck('id');

        $appsQuery = Application::whereIn('job_id', $jobIds);

        $totalJobs = $jobIds->count();
        $totalApplicants = (clone $appsQuery)->count();
        $resumesProcessed = Resume::where('processing_status', 'completed')->count();
        $pendingScreenings = (clone $appsQuery)->whereIn('screening_status', ['pending', 'queued', 'processing'])->count();
        $shortlisted = (clone $appsQuery)->where('is_shortlisted', true)->count();
        $interviewsScheduled = (clone $appsQuery)->whereNotNull('interview_scheduled_at')->count();
        $awaitingReview = (clone $appsQuery)->where('human_review_status', 'pending')->count();
        $averageScore = round((float) ((clone $appsQuery)->whereNotNull('overall_score')->avg('overall_score') ?? 0), 1);

        $funnel = (clone $appsQuery)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => ['stage' => $row->status, 'count' => (int) $row->count]);

        $scoreBuckets = [
            ['range' => '0–49', 'count' => (clone $appsQuery)->whereBetween('overall_score', [0, 49.99])->count()],
            ['range' => '50–69', 'count' => (clone $appsQuery)->whereBetween('overall_score', [50, 69.99])->count()],
            ['range' => '70–84', 'count' => (clone $appsQuery)->whereBetween('overall_score', [70, 84.99])->count()],
            ['range' => '85–100', 'count' => (clone $appsQuery)->whereBetween('overall_score', [85, 100])->count()],
        ];

        $jobDistribution = Job::whereIn('id', $jobIds)
            ->withCount('applications')
            ->orderByDesc('applications_count')
            ->limit(8)
            ->get(['id', 'title'])
            ->map(fn ($j) => ['job' => $j->title, 'applicants' => (int) $j->applications_count]);

        $topSkills = CandidateSkill::select('skill_name', DB::raw('COUNT(*) as count'))
            ->groupBy('skill_name')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => ['skill' => $row->skill_name, 'count' => (int) $row->count]);

        $trends = (clone $appsQuery)
            ->where('applied_at', '>=', now()->subDays(30))
            ->select(DB::raw('DATE(applied_at) as day'), DB::raw('COUNT(*) as count'))
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => ['date' => (string) $row->day, 'applications' => (int) $row->count]);

        return response()->json([
            'kpis' => [
                'total_jobs' => $totalJobs,
                'total_applicants' => $totalApplicants,
                'resumes_processed' => $resumesProcessed,
                'pending_screenings' => $pendingScreenings,
                'shortlisted_candidates' => $shortlisted,
                'interviews_scheduled' => $interviewsScheduled,
                'awaiting_review' => $awaitingReview,
                'average_match_score' => $averageScore,
            ],
            'charts' => [
                'funnel' => $funnel,
                'score_distribution' => $scoreBuckets,
                'job_distribution' => $jobDistribution,
                'top_skills' => $topSkills,
                'application_trends' => $trends,
            ],
        ]);
    }
}
