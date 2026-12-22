<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\Candidate;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $candidateRole = Role::where('slug', 'candidate')->firstOrFail();

        $user = DB::transaction(function () use ($request, $candidateRole): User {
            $user = User::create([
                'role_id' => $candidateRole->id,
                'name' => $request->string('name')->trim()->toString(),
                'email' => Str::lower($request->string('email')->trim()->toString()),
                'password' => Hash::make($request->string('password')->toString()),
                'is_active' => true,
            ]);

            $user->profile()->create([
                'phone' => $request->input('phone'),
                'location' => $request->input('location'),
            ]);

            Candidate::create([
                'user_id' => $user->id,
                'full_name' => $user->name,
                'email' => $user->email,
                'phone' => $request->input('phone'),
                'location' => $request->input('location'),
            ]);

            return $user;
        });

        event(new Registered($user));

        $token = $user->createToken('web-auth')->plainTextToken;
        $user->load(['role.permissions', 'profile']);

        $this->audit->record('auth.registered', $user, User::class, $user->id, [], $request);

        return response()->json([
            'message' => 'Registration successful. Please verify your email address.',
            'token' => $token,
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $email = Str::lower($request->string('email')->trim()->toString());
        $throttleKey = $email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $user = User::with(['role.permissions', 'profile'])
            ->where('email', $email)
            ->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->record('auth.login_failed', null, null, null, ['email' => $email], $request);

            return response()->json([
                'message' => 'Invalid email or password.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->is_active) {
            $this->audit->record('auth.login_blocked_inactive', $user, User::class, $user->id, [], $request);

            return response()->json([
                'message' => 'Your account is deactivated. Contact an administrator.',
            ], Response::HTTP_FORBIDDEN);
        }

        RateLimiter::clear($throttleKey);
        $user->forceFill(['last_login_at' => now()])->save();

        $deviceName = $request->input('device_name', 'web-auth');
        $token = $user->createToken($deviceName)->plainTextToken;

        $this->audit->record('auth.login_success', $user, User::class, $user->id, [], $request);

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        $this->audit->record('auth.logout', $user, User::class, $user?->id, [], $request);

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role.permissions', 'profile']);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            if (array_key_exists('name', $data)) {
                $user->update(['name' => $data['name']]);
            }

            $profileFields = array_intersect_key($data, array_flip([
                'phone', 'department', 'job_title', 'location', 'bio', 'timezone', 'notification_preferences',
            ]));

            if (! empty($profileFields)) {
                $user->profile()->updateOrCreate(['user_id' => $user->id], $profileFields);
            }
        });

        $user->load(['role.permissions', 'profile']);
        $this->audit->record('auth.profile_updated', $user, User::class, $user->id, [], $request);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($user),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        // Always return generic message to avoid user enumeration
        return response()->json([
            'message' => 'If an account matches that email address, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();
                event(new PasswordReset($user));
                $this->audit->record('auth.password_reset', $user, User::class, $user->id, [], $request);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => 'Password reset successful. Please sign in again.']);
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return response()->json(['message' => 'Invalid verification link.'], Response::HTTP_FORBIDDEN);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
            $this->audit->record('auth.email_verified', $user, User::class, $user->id, [], $request);
        }

        return response()->json(['message' => 'Email verified successfully.']);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email is already verified.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification email sent.']);
    }
}
