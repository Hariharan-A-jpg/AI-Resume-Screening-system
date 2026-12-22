<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AssistantController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CandidateController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ResumeController;
use App\Http\Controllers\Api\ScreeningController;
use App\Http\Controllers\Api\SkillGraphController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Public health check
Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'TalentIQ API',
    'timestamp' => now()->toIso8601String(),
]));

// Authentication routes (public + rate limited)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Authenticated auth routes
    Route::middleware(['auth:sanctum', EnsureActiveUser::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
    });
});

// Protected role-scoped route groups (populated in subsequent phases)
Route::middleware(['auth:sanctum', EnsureActiveUser::class])->group(function () {
    // Admin routes
    Route::prefix('admin')->middleware([EnsureRole::class.':admin'])->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
        Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
    });

    // Authenticated job viewing (candidates see published only)
    Route::get('/jobs', [JobController::class, 'index']);
    Route::get('/jobs/{job}', [JobController::class, 'show']);

    // Resume upload & authorized management
    Route::get('/resumes', [ResumeController::class, 'index']);
    Route::post('/resumes/upload', [ResumeController::class, 'upload'])->middleware('throttle:30,1');
    Route::get('/resumes/{resume}', [ResumeController::class, 'show'])->name('resumes.show');
    Route::get('/resumes/{resume}/download', [ResumeController::class, 'download']);
    Route::delete('/resumes/{resume}', [ResumeController::class, 'destroy']);

    // Authenticated notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    // Recruiter & Admin routes
    Route::middleware([EnsureRole::class.':admin,recruiter'])->group(function () {
        Route::post('/jobs', [JobController::class, 'store']);
        Route::put('/jobs/{job}', [JobController::class, 'update']);
        Route::delete('/jobs/{job}', [JobController::class, 'destroy']);
        Route::post('/jobs/{job}/analyze-description', [JobController::class, 'analyzeDescription']);

        Route::post('/resumes/bulk-upload', [ResumeController::class, 'bulkUpload'])->middleware('throttle:10,1');
        Route::post('/resumes/{resume}/reprocess', [ResumeController::class, 'reprocess']);

        Route::post('/screening/start', [ScreeningController::class, 'start']);
        Route::get('/screening/{screeningResult}', [ScreeningController::class, 'show']);
        Route::post('/screening/{screeningResult}/recalculate', [ScreeningController::class, 'recalculate']);
        Route::get('/jobs/{job}/rankings', [ScreeningController::class, 'jobRankings']);
        Route::get('/candidates/{candidate}/match-details', [ScreeningController::class, 'candidateMatchDetails']);
        Route::post('/scoring-configurations', [ScreeningController::class, 'updateScoringWeights']);
        Route::get('/reports/overview', [DashboardController::class, 'overview']);
        Route::get('/reports/job-ranking/{job}', [ReportController::class, 'jobRanking']);
        Route::get('/reports/candidate/{candidate}', [ReportController::class, 'candidateReport']);
        Route::get('/reports/export', [ReportController::class, 'export']);

        Route::get('/candidates', [CandidateController::class, 'index']);
        Route::get('/candidates/{candidate}', [CandidateController::class, 'show']);
        Route::put('/candidates/{candidate}', [CandidateController::class, 'update']);
        Route::post('/candidates/{candidate}/shortlist', [CandidateController::class, 'shortlist']);
        Route::post('/candidates/{candidate}/status', [CandidateController::class, 'updateStatus']);

        Route::get('/assistant/conversations', [AssistantController::class, 'conversations']);
        Route::post('/assistant/ask', [AssistantController::class, 'ask']);

        // TalentIQ SkillGraph routes
        Route::prefix('skillgraph')->middleware('throttle:60,1')->group(function () {
            Route::get('/candidates/{candidate}', [SkillGraphController::class, 'showCandidate']);
            Route::get('/candidates/{candidate}/skills', [SkillGraphController::class, 'candidateSkills']);
            Route::get('/candidates/{candidate}/projects', [SkillGraphController::class, 'candidateProjects']);
            Route::get('/candidates/{candidate}/relationships', [SkillGraphController::class, 'candidateRelationships']);
            Route::get('/candidates/{candidate}/recommendations', [SkillGraphController::class, 'candidateRecommendations']);
            Route::post('/candidates/{candidate}/generate', [SkillGraphController::class, 'generate']);
            Route::get('/jobs/{job}/requirements', [SkillGraphController::class, 'jobRequirements']);
            Route::get('/jobs/{job}/skill-gaps/{candidate}', [SkillGraphController::class, 'jobSkillGaps']);
            Route::post('/relationships/verify', [SkillGraphController::class, 'verifyRelationship']);
            Route::post('/relationships/reject', [SkillGraphController::class, 'rejectRelationship']);
        });
    });
});
