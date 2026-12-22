<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DeviceGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page a student sees when the account is already used on all its devices (App\Services\DeviceGuard):
 * the devices, and with the password one of them can be removed to use this one instead.
 */
class DeviceLimitController extends Controller
{
    private const PENDING = 'device-limit.user';

    /** How long the page may act for the account after the sign-in was blocked. */
    private const PENDING_MINUTES = 15;

    /** Sign the browser out and remember, for a few minutes, whose devices to show. */
    public static function signOut(Request $request, User $user): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::PENDING, ['id' => $user->id, 'until' => now()->addMinutes(self::PENDING_MINUTES)->getTimestamp()]);
    }

    public function show(Request $request, DeviceGuard $devices): Response|RedirectResponse
    {
        $user = $this->pending($request);
        if ($user === null) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/DeviceLimit', [
            'limit' => $devices->limit(),
            'devices' => $devices->devices($request, $user),
            'removalsLeft' => $devices->removalsLeft($user),
            'email' => $user->email,
        ]);
    }

    public function update(Request $request, DeviceGuard $devices): RedirectResponse
    {
        $user = $this->pending($request);
        if ($user === null) {
            return redirect()->route('login');
        }
        $data = $request->validate(['device' => ['required', 'integer'], 'password' => ['required', 'string']]);
        if (! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['password' => 'The password is not correct.']);
        }
        if (! $devices->removeByStudent($user, (int) $data['device'])) {
            throw ValidationException::withMessages(['device' => 'This device cannot be removed now. Contact us and we will help.']);
        }
        $request->session()->forget(self::PENDING);

        return redirect()->route('login')->with('status', 'The device was removed. Log in again to use this one.');
    }

    private function pending(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);
        if (! is_array($pending) || ($pending['until'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return User::find($pending['id'] ?? 0);
    }
}
