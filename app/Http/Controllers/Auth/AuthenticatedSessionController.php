<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeviceLimitController;
use App\Http\Controllers\LandingController;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Exam;
use App\Models\User;
use App\Services\DeviceGuard;
use App\Services\SubscriptionService;
use App\Support\CurrentExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        // Each exam has its own login link (/login?exam=mrcp-part-2-written): the page names the
        // exam, and the student lands in that exam after logging in.
        $exam = Exam::where('slug', $request->string('exam')->toString())->where('is_active', true)->first(['id', 'name', 'slug']);

        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
            'exam' => $exam?->only(['name', 'slug']),
            // A visitor sent here after choosing a plan sees why they must log in first.
            'subscribing' => str_contains((string) $request->session()->get('url.intended', ''), '/subscription'),
            'google' => GoogleAuthController::enabled(),
            // The showcase beside the form: one free-demo MCQ to try (its answer is public in the demo anyway) and real totals.
            'sample' => app(LandingController::class)->sample(),
            'totals' => LandingController::totals(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        $request->authenticate();

        // One account, one person: a further device is stopped here, before the other device's
        // session is ended, and shown the device limit page (App\Services\DeviceGuard).
        $user = $request->user();
        if ($user instanceof User && ! app(DeviceGuard::class)->check($request, $user, login: true)) {
            DeviceLimitController::signOut($request, $user);

            return $request->header('X-Inertia') ? Inertia::location(route('devices.limit')) : redirect()->route('devices.limit');
        }

        $request->session()->regenerate();
        self::endOtherDevices($request, $request->boolean('remember'));

        $examId = CurrentExam::available($request)->where('slug', (string) $request->input('exam', ''))->value('exams.id');
        if ($examId !== null) {
            CurrentExam::choose($request, (int) $examId);
        }

        // Staff go to the panel; a student without a package buys one first.
        $default = match (true) {
            (bool) $request->user()?->isStaff() => '/admin',
            app(SubscriptionService::class)->hasAnyAccess($request->user()) => route('dashboard', absolute: false),
            default => route('subscription.index', absolute: false),
        };
        $destination = $request->session()->pull('url.intended', $default);

        // The admin panel is a plain HTML page, not an Inertia page. An Inertia request must make a full
        // browser visit to it; a normal redirect would render the panel inside the student app.
        if ($request->header('X-Inertia')) {
            return Inertia::location($destination);
        }

        return redirect($destination);
    }

    /**
     * A student account works on one device at a time: logging in ends the
     * student's sessions elsewhere and makes the remember-me cookie of any
     * other device useless. Staff accounts are left alone.
     */
    public static function endOtherDevices(Request $request, bool $remember = false): void
    {
        $user = $request->user();
        if ($user === null || $user->isStaff() || config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getAuthIdentifier())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        // A new remember token; this device gets a fresh cookie when it asked to be remembered.
        $user->setRememberToken(Str::random(60));
        $user->save();
        if ($remember) {
            Auth::guard('web')->login($user, true);
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
