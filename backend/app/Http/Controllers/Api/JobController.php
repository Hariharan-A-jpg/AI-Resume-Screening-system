<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Job\StoreJobRequest;
use App\Http\Requests\Job\UpdateJobRequest;
use App\Http\Resources\JobResource;
use App\Models\Job;
use App\Models\ScoringConfiguration;
use App\Services\AiClientService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JobController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly AiClientService $aiClient,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Job::query()
            ->with(['skills', 'creator:id,name'])
            ->withCount('applications');

        if ($user->isCandidate()) {
            $query->where('status', 'published');
        } elseif ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('department')) {
            $query->where('department', $request->string('department')->toString());
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        $perPage = min(max((int) $request->input('per_page', 12), 1), 100);
        $jobs = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => JobResource::collection($jobs->items()),
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
                'per_page' => $jobs->perPage(),
                'total' => $jobs->total(),
            ],
        ]);
    }

    public function store(StoreJobRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $defaultConfig = ScoringConfiguration::where('is_default', true)->first();

        $job = DB::transaction(function () use ($user, $data, $defaultConfig): Job {
            $status = $data['status'] ?? 'draft';
            $job = Job::create([
                'created_by' => $user->id,
                'scoring_configuration_id' => $defaultConfig?->id,
                'title' => $data['title'],
                'department' => $data['department'] ?? null,
                'description' => $data['description'],
                'required_education' => $data['required_education'] ?? null,
                'min_experience_years' => $data['min_experience_years'] ?? 0,
                'max_experience_years' => $data['max_experience_years'] ?? null,
                'employment_type' => $data['employment_type'] ?? 'full_time',
                'location' => $data['location'] ?? null,
                'salary_min' => $data['salary_min'] ?? null,
                'salary_max' => $data['salary_max'] ?? null,
                'salary_currency' => strtoupper($data['salary_currency'] ?? 'USD'),
                'vacancies' => $data['vacancies'] ?? 1,
                'application_deadline' => $data['application_deadline'] ?? null,
                'status' => $status,
                'published_at' => $status === 'published' ? now() : null,
            ]);

            $this->syncSkills($job, $data['required_skills'] ?? [], 'required');
            $this->syncSkills($job, $data['preferred_skills'] ?? [], 'preferred');

            return $job;
        });

        $job->load(['skills', 'creator:id,name'])->loadCount('applications');
        $this->audit->record('job.created', $user, Job::class, $job->id, ['title' => $job->title], $request);

        return response()->json([
            'message' => 'Job opening created successfully.',
            'data' => new JobResource($job),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, Job $job): JsonResponse
    {
        if (! $request->user()->can('view', $job)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $job->load(['skills', 'creator:id,name'])->loadCount('applications');

        return response()->json([
            'data' => new JobResource($job),
        ]);
    }

    public function update(UpdateJobRequest $request, Job $job): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('update', $job)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();

        DB::transaction(function () use ($job, $data): void {
            $fields = collect($data)->except(['required_skills', 'preferred_skills'])->toArray();
            if (($fields['status'] ?? null) === 'published' && $job->published_at === null) {
                $fields['published_at'] = now();
            }
            if (! empty($fields)) {
                $job->update($fields);
            }

            if (array_key_exists('required_skills', $data)) {
                $job->skills()->where('requirement_level', 'required')->delete();
                $this->syncSkills($job, $data['required_skills'] ?? [], 'required');
            }

            if (array_key_exists('preferred_skills', $data)) {
                $job->skills()->where('requirement_level', 'preferred')->delete();
                $this->syncSkills($job, $data['preferred_skills'] ?? [], 'preferred');
            }
        });

        $job->load(['skills', 'creator:id,name'])->loadCount('applications');
        $this->audit->record('job.updated', $user, Job::class, $job->id, ['status' => $job->status], $request);

        return response()->json([
            'message' => 'Job opening updated successfully.',
            'data' => new JobResource($job),
        ]);
    }

    public function destroy(Request $request, Job $job): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('delete', $job)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $job->delete();
        $this->audit->record('job.deleted', $user, Job::class, $job->id, ['title' => $job->title], $request);

        return response()->json(['message' => 'Job opening deleted successfully.']);
    }

    public function analyzeDescription(Request $request, Job $job): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('update', $job)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        try {
            $analysis = $this->aiClient->analyzeJobDescription($job->title, $job->description);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'AI analysis service unavailable. You can still edit requirements manually.',
                'detail' => $e->getMessage(),
            ], Response::HTTP_BAD_GATEWAY);
        }

        $job->update(['extracted_requirements' => $analysis]);
        $this->audit->record('job.description_analyzed', $user, Job::class, $job->id, [], $request);

        return response()->json([
            'message' => 'Job description analyzed successfully.',
            'data' => $analysis,
        ]);
    }

    private function syncSkills(Job $job, array $skills, string $level): void
    {
        $seen = [];
        foreach ($skills as $raw) {
            $name = trim($raw);
            if ($name === '') {
                continue;
            }
            $normalized = Str::lower(preg_replace('/\s+/', ' ', $name) ?? $name);
            if (isset($seen[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;

            $job->skills()->create([
                'skill_name' => $name,
                'normalized_name' => $normalized,
                'category' => 'technical',
                'requirement_level' => $level,
                'weight' => $level === 'required' ? 1.00 : 0.50,
            ]);
        }
    }
}
