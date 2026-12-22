<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResumeResource;
use App\Jobs\ProcessResumeJob;
use App\Models\Application;
use App\Models\Resume;
use App\Services\AuditLogService;
use App\Services\ResumeStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    public function __construct(
        private readonly ResumeStorageService $storage,
        private readonly AuditLogService $audit,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Resume::query();

        if ($user->isCandidate()) {
            $query->where('uploaded_by', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('processing_status', $request->string('status')->toString());
        }

        if ($request->boolean('duplicates_only')) {
            $query->where('is_duplicate', true);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $resumes = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => ResumeResource::collection($resumes->items()),
            'meta' => [
                'current_page' => $resumes->currentPage(),
                'last_page' => $resumes->lastPage(),
                'per_page' => $resumes->perPage(),
                'total' => $resumes->total(),
            ],
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'resume' => ['required', 'file'],
            'job_id' => ['nullable', 'integer', 'exists:jobs,id'],
        ]);

        try {
            $meta = $this->storage->validateAndStore($request->file('resume'));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $request->user();
        $resume = Resume::create(array_merge($meta, [
            'candidate_id' => $user->isCandidate() ? $user->candidate?->id : null,
            'uploaded_by' => $user->id,
            'processing_status' => $meta['is_duplicate'] ? 'duplicate_flagged' : 'queued',
        ]));

        if ($request->filled('job_id') && $resume->candidate_id) {
            Application::firstOrCreate(
                ['job_id' => $request->integer('job_id'), 'candidate_id' => $resume->candidate_id],
                ['resume_id' => $resume->id, 'status' => 'applied', 'screening_status' => 'pending']
            );
        }

        if (! $resume->is_duplicate) {
            ProcessResumeJob::dispatch($resume->id);
        }

        $this->audit->record('resume.uploaded', $user, Resume::class, $resume->id, [
            'is_duplicate' => $resume->is_duplicate,
            'sha256_hash' => $resume->sha256_hash,
        ], $request);

        return response()->json([
            'message' => $resume->is_duplicate
                ? 'Duplicate resume detected and flagged for review.'
                : 'Resume uploaded and queued for AI processing.',
            'data' => new ResumeResource($resume),
        ], Response::HTTP_CREATED);
    }

    public function bulkUpload(Request $request): JsonResponse
    {
        $request->validate([
            'resumes' => ['required', 'array', 'min:1', 'max:50'],
            'resumes.*' => ['file'],
        ]);

        $user = $request->user();
        $results = [];

        foreach ($request->file('resumes') as $file) {
            try {
                $meta = $this->storage->validateAndStore($file);
                $resume = Resume::create(array_merge($meta, [
                    'uploaded_by' => $user->id,
                    'processing_status' => $meta['is_duplicate'] ? 'duplicate_flagged' : 'queued',
                ]));

                if (! $resume->is_duplicate) {
                    ProcessResumeJob::dispatch($resume->id);
                }

                $results[] = [
                    'filename' => $resume->original_filename,
                    'status' => $resume->is_duplicate ? 'duplicate' : 'queued',
                    'resume_id' => $resume->id,
                ];
            } catch (InvalidArgumentException $e) {
                $results[] = [
                    'filename' => $file->getClientOriginalName(),
                    'status' => 'rejected',
                    'reason' => $e->getMessage(),
                ];
            }
        }

        $this->audit->record('resume.bulk_uploaded', $user, null, null, ['count' => count($results)], $request);

        return response()->json([
            'message' => 'Bulk resume upload processed.',
            'results' => $results,
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, Resume $resume): JsonResponse
    {
        if (! $this->canAccess($request, $resume)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => new ResumeResource($resume)]);
    }

    public function download(Request $request, Resume $resume): StreamedResponse|JsonResponse
    {
        if (! $this->canAccess($request, $resume)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $path = $this->storage->absolutePath($resume);
        if (! is_file($path)) {
            return response()->json(['message' => 'File not found in storage.'], Response::HTTP_NOT_FOUND);
        }

        $this->audit->record('resume.downloaded', $request->user(), Resume::class, $resume->id, [], $request);

        return response()->streamDownload(function () use ($path): void {
            readfile($path);
        }, $resume->original_filename, [
            'Content-Type' => $resume->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function reprocess(Request $request, Resume $resume): JsonResponse
    {
        $resume->update([
            'processing_status' => 'queued',
            'processing_error' => null,
        ]);

        ProcessResumeJob::dispatch($resume->id);
        $this->audit->record('resume.reprocess_queued', $request->user(), Resume::class, $resume->id, [], $request);

        return response()->json([
            'message' => 'Resume queued for reprocessing.',
            'data' => new ResumeResource($resume),
        ]);
    }

    public function destroy(Request $request, Resume $resume): JsonResponse
    {
        if (! $this->canAccess($request, $resume)) {
            return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
        }

        $this->storage->deleteFile($resume);
        $resume->delete();
        $this->audit->record('resume.deleted', $request->user(), Resume::class, $resume->id, [], $request);

        return response()->json(['message' => 'Resume deleted successfully.']);
    }

    private function canAccess(Request $request, Resume $resume): bool
    {
        $user = $request->user();
        return $user->isAdmin() || $user->isRecruiter() || $resume->uploaded_by === $user->id;
    }
}
