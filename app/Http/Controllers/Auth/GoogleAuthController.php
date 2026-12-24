<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeviceLimitController;
use App\Http\Middleware\RecordVisit;
use App\Models\Plan;
use App\Models\User;
use App\Services\DeviceGuard;
use App\Services\Referrals;
use App\Services\SubscriptionService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * "Continue with Google" (2026-12-24): a student logs in, or makes an account, with a Google account
 * whose email Google has confirmed. A new account has no package yet, so it goes to the checkout
 * (with the plan chosen on the sign-up page); an existing student is linked by the same email. Staff
 * accounts keep their password. The device limit and the one-device-at-a-time rule apply as on the
 * login form. Off until GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set.
 */
class GoogleAuthController extends Controller
{
    private const PLAN = 'google.plan';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): SymfonyResponse
    {
        abort_unless(self::enabled(), 404);
        $plan = filter_var($request->query('plan'), FILTER_VALIDATE_INT);
        $request->session()->put(self::PLAN, $plan === false ? null : $plan);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, Referrals $referrals): SymfonyResponse
    {
        abort_unless(self::enabled(), 404);
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->failed('Google sign-in did not finish. Please try again.');
        }
        $email = Str::lower(trim((string) $google->getEmail()));
        $raw = is_array($google->user ?? null) ? $google->user : [];
        $verified = filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOL);
        if ($email === '' || ! $verified) {
            return $this->failed('Your Google account has no confirmed email address. Please sign up with your email instead.');
        }

        $googleId = (string) $google->getId();
        $user = User::where('google_id', $googleId)->first() ?? User::where('email', $email)->first();
        if ($user !== null && $user->isStaff()) {
            return $this->failed('Staff accounts log in with their email and password.');
        }

        $new = $user === null;
        if ($user === null) {
            $user = DB::transaction(function () use ($request, $google, $email, $googleId, $referrals): User {
                $user = User::create([
                    'name' => Str::limit(trim((string) ($google->getName() ?: Str::before($email, '@'))), 250, ''),
                    'email' => $email,
                    'password' => Hash::make(Str::random(40)),
                ]);
                $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()]);
                $first = $request->session()->get(RecordVisit::SESSION_FIRST);
                if (is_array($first)) {
                    $user->forceFill(['signup_country' => $first['country'] ?? null, 'signup_source' => $first['source'] ?? null]);
                }
                $user->save();
                $user->assignRole(Role::findOrCreate('student', 'web'));
                $referrals->attach($user, $request);

                return $user;
            });
            event(new Registered($user));
        } else {
            // Google has confirmed this address, so it is the same person: link the account.
            $user->forceFill(['google_id' => $user->google_id ?? $googleId, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        }

        Auth::login($user);
        if (! app(DeviceGuard::class)->check($request, $user, login: true)) {
            DeviceLimitController::signOut($request, $user);

            return redirect()->route('devices.limit');
        }
        $request->session()->regenerate();
        AuthenticatedSessionController::endOtherDevices($request);

        $plan = $request->session()->pull(self::PLAN);
        if (! app(SubscriptionService::class)->hasAnyAccess($user)) {
            $chosen = is_int($plan) && Plan::whereKey($plan)->where('is_active', true)->whereNotNull('qbank_id')->exists() ? $plan : null;

            return redirect()->route('subscription.index', $chosen === null ? [] : ['plan' => $chosen])
                ->with('status', $new ? 'Your account is ready. Choose your Qbank to start revising.' : null);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
