<?php

namespace App\Http\Middleware;

use App\Http\Controllers\DeviceLimitController;
use App\Models\User;
use App\Services\DeviceGuard;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The student app runs only on the account's own devices (App\Services\DeviceGuard): a session on a
 * further device, or on one the student removed, is signed out and sent to the device limit page.
 */
class EnsureKnownDevice
{
    public function __construct(private readonly DeviceGuard $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $this->devices->check($request, $user)) {
            return $next($request);
        }
        DeviceLimitController::signOut($request, $user);
        $url = route('devices.limit');
        if ($request->header('X-Inertia')) {
            return Inertia::location($url);
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'This account is already used on its devices.', 'redirect' => $url], 409);
        }

        return redirect($url);
    }
}
