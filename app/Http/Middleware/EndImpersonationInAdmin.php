<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opening the admin panel during a "View as student" visit (a reload, another tab,
 * the browser's Back button) ends the visit and shows the panel as the admin,
 * instead of a 403 page for the student account.
 */
class EndImpersonationInAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && Impersonation::active($request) && Impersonation::stop($request) !== null) {
            return redirect($request->fullUrl());
        }

        return $next($request);
    }
}
