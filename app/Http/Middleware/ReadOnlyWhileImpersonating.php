<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * While an admin views the student app as a student, nothing can be changed in
 * that student's name: answers, notes, payments, settings and AI questions are
 * blocked. Only "Return to the admin panel" and logging out still work.
 */
class ReadOnlyWhileImpersonating
{
    private const ALLOWED = ['impersonation.stop', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || ! Impersonation::active($request) || in_array($request->route()?->getName(), self::ALLOWED, true)) {
            // "Log out" during a visit ends the visit instead of logging the admin out too.
            if ($request->route()?->getName() === 'logout' && Impersonation::active($request) && Impersonation::stop($request) !== null) {
                return Inertia::location('/admin/users');
            }

            return $next($request);
        }
        $message = 'You are viewing the app as this student, read-only. Return to the admin panel to make changes.';
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => $message], 403);
        }

        return back(303)->with('status', $message);
    }
}
