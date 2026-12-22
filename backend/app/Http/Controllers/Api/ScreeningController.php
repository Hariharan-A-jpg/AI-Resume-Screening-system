<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ScreenApplicationJob;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\ScoringConfiguration;
use App\Models\ScreeningResult;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScreeningController extends Controller
{
    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => ['required', 'integer', 'exists:jobs,id'],
            'application_id' => ['nullable', 'integer', 'exists:applications,id'],
        ]);

        $query = Application::where('job_id', $validated['job_id']);
        if (! empty($validated['application_id'])) {
            $query->where('id', $validated['application_id']);
        }

        $applications = $query->get();
        if ($applications->isEmpty()) {
            return response()->json([
                'message' => 'No applications found to screen for this job.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        foreach ($applications as $app) {
            $app->update(['screening_status' => 'queued']);
            ScreenApplicationJob::dispatch($app->id);
        }

        $this->audit->record('screening.started', $request->user(), Job::class, (int) $validated['job_id'], [
            'queued_count' => $applications->count(),
        ], $request);

        return response()->json([
            'message' => "Queued AI screening for {$applications->count()} application(s).",
            'queued_count' => $applications->count(),
        ], Response::HTTP_ACCEPTED);
    }

    public function show(ScreeningResult $screeningResult): JsonResponse
    {
        $screeningResult->load([
            'breakdowns',
            'aiModelVersion',
            'scoringConfiguration',
            'candidate:id,full_name,email,total_experience_years,highest_education',
            'job:id,title,department',
        ]);

        return response()->json(['data' => $screeningResult]);
    }

    public function jobRankings(Request $request, Job $job): JsonResponse
    {
        $query = Application::with([
            'candidate.skills',
            'latestScreening.breakdowns',
            'latestScreening.aiModelVersion',
        ])->where('job_id', $job->id);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('screening_status')) {
            $query->where('screening_status', $request->string('screening_status')->toString());
        }

        if ($request->filled('min_experience')) {
            $minExp = (float) $request->input('min_experience');
            $query->whereHas('candidate', fn ($q) => $q->where('total_experience_years', '>=', $minExp));
        }

        if ($request->filled('skill')) {
            $skill = mb_strtolower($request->string('skill')->trim()->toString());
            $query->whereHas('candidate.skills', fn ($q) => $q->where('normalized_name', 'like', "%{$skill}%"));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->whereHas('candidate', function ($q) use ($term) {
                $q->where('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $rankings = $query
            ->orderByRaw('overall_score IS NULL ASC')
            ->orderByDesc('overall_score')
            ->paginate($perPage);

        return response()->json([
            'job' => ['id' => $job->id, 'title' => $job->title],
            'data' => $rankings->items(),
            'meta' => [
                'current_page' => $rankings->currentPage(),
                'last_page' => $rankings->lastPage(),
                'per_page' => $rankings->perPage(),
                'total' => $rankings->total(),
            ],
        ]);
    }

    public function candidateMatchDetails(Request $request, Candidate $candidate): JsonResponse
    {
        $query = ScreeningResult::with(['breakdowns', 'job:id,title,department', 'aiModelVersion', 'scoringConfiguration'])
            ->where('candidate_id', $candidate->id)
            ->where('is_latest', true);

        if ($request->filled('job_id')) {
            $query->where('job_id', $request->integer('job_id'));
        }

        return response()->json(['data' => $query->latest('screened_at')->get()]);
    }

    public function recalculate(Request $request, ScreeningResult $screeningResult): JsonResponse
    {
        $screeningResult->application?->update(['screening_status' => 'queued']);
        ScreenApplicationJob::dispatch($screeningResult->application_id);

        $this->audit->record('screening.recalculate_requested', $request->user(), ScreeningResult::class, $screeningResult->id, [], $request);

        return response()->json([
            'message' => 'Screening recalculation queued.',
        ], Response::HTTP_ACCEPTED);
    }

    public function updateScoringWeights(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'skill_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'experience_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'education_weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'semantic_weight' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $total = round(
            $data['skill_weight'] + $data['experience_weight'] + $data['education_weight'] + $data['semantic_weight'],
            2
        );

        if (abs($total - 100.0) > 0.01) {
            return response()->json([
                'message' => "Scoring weights must total 100% (received {$total}%).",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $config = ScoringConfiguration::create(array_merge($data, [
            'version' => now()->format('Ymd.His'),
            'is_default' => false,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]));

        $this->audit->record('scoring_config.created', $request->user(), ScoringConfiguration::class, $config->id, $data, $request);

        return response()->json([
            'message' => 'Scoring configuration saved.',
            'data' => $config,
        ], Response::HTTP_CREATED);
    }
}
