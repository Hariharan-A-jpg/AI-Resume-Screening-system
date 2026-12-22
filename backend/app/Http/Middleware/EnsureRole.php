<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->hasRole(...$roles)) {
            return response()->json([
                'message' => 'Forbidden. You do not have the required role for this action.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
