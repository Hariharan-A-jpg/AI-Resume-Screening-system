<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Job;
use App\Models\Resume;
use App\Models\Role;
use App\Models\ScreeningResult;
use App\Models\User;
use App\Services\AiClientService;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdminController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly AiClientService $aiClient,
    ) {
    }

    public function dashboard(): JsonResponse
    {
        $aiHealth = ['status' => 'unreachable'];
        try {
            $aiHealth = $this->aiClient->health();
        } catch (Throwable) {
            $aiHealth = ['status' => 'unreachable'];
        }

        $recruiterRoleId = Role::where('slug', 'recruiter')->value('id');

        return response()->json([
            'kpis' => [
                'total_users' => User::count(),
                'active_recruiters' => User::where('role_id', $recruiterRoleId)->where('is_active', true)->count(),
                'total_candidates' => Candidate::count(),
                'total_jobs' => Job::count(),
                'total_resumes' => Resume::count(),
                'total_screenings' => ScreeningResult::count(),
                'processing_failures' => Resume::where('processing_status', 'failed')->count(),
            ],
            'ai_health' => $aiHealth,
            'recent_logs' => AuditLog::with('user:id,name,email')
                ->latest('created_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $query = User::with(['role', 'profile']);
        if ($request->filled('role')) {
            $slug = $request->string('role')->toString();
            $query->whereHas('role', fn ($q) => $q->where('slug', $slug));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->trim()->toString().'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        $users = $query->latest()->paginate(20);

        return response()->json([
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()->symbols()],
            'role_slug' => ['required', 'in:admin,recruiter,candidate'],
            'department' => ['nullable', 'string', 'max:100'],
        ]);

        $role = Role::where('slug', $data['role_slug'])->firstOrFail();
        $user = User::create([
            'role_id' => $role->id,
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->profile()->create(['department' => $data['department'] ?? null]);
        $user->load(['role', 'profile']);

        $this->audit->record('admin.user_created', $request->user(), User::class, $user->id, [
            'role' => $role->slug,
        ], $request);

        return response()->json([
            'message' => 'User account created.',
            'data' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'role_slug' => ['sometimes', 'in:admin,recruiter,candidate'],
        ]);

        if (isset($data['role_slug'])) {
            $data['role_id'] = Role::where('slug', $data['role_slug'])->value('id');
            unset($data['role_slug']);
        }

        $user->update($data);
        $user->load(['role', 'profile']);

        $this->audit->record('admin.user_updated', $request->user(), User::class, $user->id, $data, $request);

        return response()->json([
            'message' => 'User account updated.',
            'data' => new UserResource($user),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::with('user:id,name,email');
        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.$request->string('action')->toString().'%');
        }

        $logs = $query->latest('created_at')->paginate(30);

        return response()->json([
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'total' => $logs->total(),
            ],
        ]);
    }
}
