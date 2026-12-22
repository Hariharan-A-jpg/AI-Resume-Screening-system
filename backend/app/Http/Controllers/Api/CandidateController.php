<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidateController extends Controller
{
    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Candidate::with([
            'skills',
            'applications.job:id,title',
            'applications.latestScreening',
        ]);

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        if ($request->filled('skill')) {
            $skill = mb_strtolower($request->string('skill')->trim()->toString());
            $query->whereHas('skills', fn ($q) => $q->where('normalized_name', 'like', "%{$skill}%"));
        }

        if ($request->filled('min_experience')) {
            $query->where('total_experience_years', '>=', (float) $request->input('min_experience'));
        }

        if ($request->boolean('shortlisted_only')) {
            $query->whereHas('applications', fn ($q) => $q->where('is_shortlisted', true));
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $candidates = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $candidates->items(),
            'meta' => [
                'current_page' => $candidates->currentPage(),
                'last_page' => $candidates->lastPage(),
                'per_page' => $candidates->perPage(),
                'total' => $candidates->total(),
            ],
        ]);
    }

    public function show(Candidate $candidate): JsonResponse
    {
        $candidate->load([
            'skills',
            'education',
            'experience',
            'projects',
            'certifications',
            'resumes:id,original_filename,processing_status,is_duplicate,created_at',
            'applications.job:id,title,department',
            'applications.latestScreening.breakdowns',
            'applications.statusHistory.actor:id,name',
            'notes.author:id,name',
        ]);

        return response()->json(['data' => $candidate]);
    }

    public function update(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['sometimes', 'nullable', 'string', 'max:180'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'location' => ['sometimes', 'nullable', 'string', 'max:180'],
            'summary' => ['sometimes', 'nullable', 'string'],
            'total_experience_years' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:60'],
            'highest_education' => ['sometimes', 'nullable', 'string', 'max:180'],
        ]);

        $candidate->update($data);
        $this->audit->record('candidate.updated', $request->user(), Candidate::class, $candidate->id, array_keys($data), $request);

        return response()->json([
            'message' => 'Candidate profile updated.',
            'data' => $candidate->fresh(['skills', 'education', 'experience']),
        ]);
    }

    public function shortlist(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $request->validate([
            'application_id' => ['required', 'integer', 'exists:applications,id'],
            'shortlisted' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $application = Application::where('id', $data['application_id'])
            ->where('candidate_id', $candidate->id)
            ->firstOrFail();

        DB::transaction(function () use ($application, $data, $request): void {
            $oldStatus = $application->status;
            $newStatus = $data['shortlisted'] ? 'shortlisted' : 'under_review';
            $application->update([
                'is_shortlisted' => $data['shortlisted'],
                'status' => $newStatus,
                'human_review_status' => 'reviewed',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            CandidateStatusHistory::create([
                'application_id' => $application->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'changed_by' => $request->user()->id,
                'reason' => $data['note'] ?? ($data['shortlisted'] ? 'Manually shortlisted by recruiter.' : 'Removed from shortlist.'),
                'created_at' => now(),
            ]);
        });

        $this->audit->record('candidate.shortlist_toggled', $request->user(), Application::class, $application->id, [
            'is_shortlisted' => $data['shortlisted'],
        ], $request);

        return response()->json([
            'message' => $data['shortlisted'] ? 'Candidate shortlisted.' : 'Candidate removed from shortlist.',
            'data' => $application->fresh(),
        ]);
    }

    public function updateStatus(Request $request, Candidate $candidate): JsonResponse
    {
        $data = $request->validate([
            'application_id' => ['required', 'integer', 'exists:applications,id'],
            'status' => ['required', 'in:applied,under_review,shortlisted,interview_scheduled,offered,hired,rejected'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'interview_scheduled_at' => ['nullable', 'date'],
        ]);

        $application = Application::where('id', $data['application_id'])
            ->where('candidate_id', $candidate->id)
            ->firstOrFail();

        $oldStatus = $application->status;

        DB::transaction(function () use ($application, $oldStatus, $data, $request): void {
            $application->update([
                'status' => $data['status'],
                'is_shortlisted' => $data['status'] === 'shortlisted' ? true : $application->is_shortlisted,
                'interview_scheduled_at' => $data['interview_scheduled_at'] ?? $application->interview_scheduled_at,
                'rejection_reason' => $data['status'] === 'rejected' ? ($data['reason'] ?? 'Human recruiter decision.') : $application->rejection_reason,
                'human_review_status' => 'reviewed',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            CandidateStatusHistory::create([
                'application_id' => $application->id,
                'from_status' => $oldStatus,
                'to_status' => $data['status'],
                'changed_by' => $request->user()->id,
                'reason' => $data['reason'] ?? "Stage updated from {$oldStatus} to {$data['status']}.",
                'created_at' => now(),
            ]);
        });

        $this->audit->record('candidate.status_updated', $request->user(), Application::class, $application->id, [
            'from' => $oldStatus,
            'to' => $data['status'],
        ], $request);

        return response()->json([
            'message' => 'Recruitment stage updated.',
            'data' => $application->fresh('statusHistory'),
        ]);
    }
}
