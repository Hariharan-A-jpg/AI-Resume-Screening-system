<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateCandidateSkillGraphJob;
use App\Models\Candidate;
use App\Models\Job;
use App\Services\AiClientService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SkillGraphController extends Controller
{
    public function __construct(
        private readonly AiClientService $aiClient,
        private readonly AuditLogService $audit,
    ) {
    }

    public function showCandidate(Request $request, Candidate $candidate): JsonResponse
    {
        $view = $request->string('view', 'complete')->toString();
        if (! in_array($view, ['complete', 'skills', 'projects', 'recommendations'], true)) {
            $view = 'complete';
        }

        try {
            $graph = $this->aiClient->getCandidateSkillGraph($candidate->id, $view);

            // If graph hasn't been generated yet for this candidate, generate synchronously once
            if (empty($graph['nodes'])) {
                $graph = (new GenerateCandidateSkillGraphJob($candidate->id))->handle($this->aiClient);
            }

            return response()->json([
                'candidate' => $candidate->only(['id', 'full_name', 'email', 'location', 'total_experience_years', 'highest_education']),
                'data' => $graph,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'SkillGraph service unavailable.',
                'detail' => $e->getMessage(),
            ], Response::HTTP_BAD_GATEWAY);
        }
    }

    public function candidateSkills(Candidate $candidate): JsonResponse
    {
        $candidate->load('skills');
        return response()->json(['data' => $candidate->skills]);
    }

    public function candidateProjects(Candidate $candidate): JsonResponse
    {
        $candidate->load('projects');
        return response()->json(['data' => $candidate->projects]);
    }

    public function candidateRelationships(Candidate $candidate): JsonResponse
    {
        $graph = $this->aiClient->getCandidateSkillGraph($candidate->id, 'complete');
        return response()->json(['data' => $graph['edges'] ?? []]);
    }

    public function candidateRecommendations(Candidate $candidate): JsonResponse
    {
        $graph = (new GenerateCandidateSkillGraphJob($candidate->id))->handle($this->aiClient);
        return response()->json([
            'hidden_capabilities' => $graph['hidden_capabilities'] ?? [],
            'recommendations' => $graph['recommendations'] ?? [],
        ]);
    }

    public function jobRequirements(Job $job): JsonResponse
    {
        $job->load('skills');
        return response()->json([
            'job' => $job->only(['id', 'title', 'department', 'min_experience_years', 'required_education']),
            'required_skills' => $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values(),
            'preferred_skills' => $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values(),
        ]);
    }

    public function jobSkillGaps(Job $job, Candidate $candidate): JsonResponse
    {
        $job->load('skills');
        $candidate->load(['skills', 'projects']);

        $candSkills = $candidate->skills->pluck('skill_name')
            ->merge($candidate->projects->flatMap(fn ($p) => $p->technologies ?? []))
            ->unique()
            ->values()
            ->all();

        $result = $this->aiClient->getCandidateSkillGaps($candidate->id, [
            'job' => [
                'job_id' => $job->id,
                'job_title' => $job->title,
                'required_skills' => $job->skills->where('requirement_level', 'required')->pluck('skill_name')->values()->all(),
                'preferred_skills' => $job->skills->where('requirement_level', 'preferred')->pluck('skill_name')->values()->all(),
            ],
            'candidate_skills' => $candSkills,
        ]);

        return response()->json(['data' => $result]);
    }

    public function generate(Request $request, Candidate $candidate): JsonResponse
    {
        $async = $request->boolean('async', false);
        if ($async) {
            GenerateCandidateSkillGraphJob::dispatch($candidate->id);
            return response()->json(['message' => 'SkillGraph generation queued.'], Response::HTTP_ACCEPTED);
        }

        $graph = (new GenerateCandidateSkillGraphJob($candidate->id))->handle($this->aiClient);
        $this->audit->record('skillgraph.generated', $request->user(), Candidate::class, $candidate->id, [], $request);

        return response()->json([
            'message' => 'Candidate SkillGraph generated successfully.',
            'data' => $graph,
        ]);
    }

    public function verifyRelationship(Request $request): JsonResponse
    {
        return $this->handleDecision($request, 'verified');
    }

    public function rejectRelationship(Request $request): JsonResponse
    {
        return $this->handleDecision($request, 'rejected');
    }

    private function handleDecision(Request $request, string $decision): JsonResponse
    {
        $data = $request->validate([
            'candidate_id' => ['required', 'integer', 'exists:candidates,id'],
            'target_normalized_name' => ['required', 'string', 'max:180'],
            'relationship' => ['required', 'string', 'max:80'],
        ]);

        $res = $this->aiClient->verifySkillGraphEdge(array_merge($data, ['decision' => $decision]));
        $this->audit->record("skillgraph.relationship_{$decision}", $request->user(), Candidate::class, (int) $data['candidate_id'], $data, $request);

        return response()->json([
            'message' => "Relationship marked as {$decision}.",
            'data' => $res,
        ]);
    }
}
