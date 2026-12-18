<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * "View as student": an admin opens the student app as a chosen student, to see
 * exactly what that student sees, without knowing or changing their password.
 * The visit is read-only (App\Http\Middleware\ReadOnlyWhileImpersonating), shown
 * in a banner, written to the log, and ended with "Return to the admin panel".
 */
final class Impersonation
{
    private const KEY = 'impersonator_id';

    /** Only the admin role may view as a student, and only as a student (never as staff). */
    public static function allowed(?User $admin, User $target): bool
    {
        return $admin !== null && $admin->hasRole('admin') && $admin->id !== $target->id && ! $target->isStaff();
    }

    /**
     * Where the admin panel's "View as student" button sends the browser. The switch of account
     * happens in that full page load, not inside the panel's Livewire request: the Users table
     * reloads itself after an action, and a reload sent as the student answered "This page has
     * expired" and then 403. Signed, short-lived and bound to the admin who asked.
     */
    public static function startUrl(User $admin, User $student): string
    {
        return URL::temporarySignedRoute('impersonation.start', now()->addMinutes(2), ['user' => $student->id, 'by' => $admin->id]);
    }

    public static function start(Request $request, User $admin, User $student): void
    {
        if (! self::allowed($admin, $student) || self::active($request)) {
            throw ValidationException::withMessages(['user' => 'You can only view the student app as a student account.']);
        }
        Log::notice('Admin started viewing as a student.', ['admin_id' => $admin->id, 'admin_email' => $admin->email, 'student_id' => $student->id, 'student_email' => $student->email, 'ip' => $request->ip()]);
        Auth::guard('web')->login($student);
        session()->put(self::KEY, $admin->id);
        self::rememberPassword($request, $student);
    }

    /** Back to the admin's own account. Returns the admin, or null when no visit was running. */
    public static function stop(Request $request): ?User
    {
        $adminId = session()->pull(self::KEY);
        $admin = is_int($adminId) ? User::find($adminId) : null;
        if ($admin === null) {
            return null;
        }
        Log::notice('Admin stopped viewing as a student.', ['admin_id' => $admin->id, 'student_id' => $request->user()?->id]);
        Auth::guard('web')->login($admin);
        self::rememberPassword($request, $admin);

        return $admin;
    }

    public static function active(Request $request): bool
    {
        return session()->isStarted() && session()->has(self::KEY);
    }

    /** The admin's name while a visit is running, for the banner. */
    public static function impersonatorName(Request $request): ?string
    {
        if (! self::active($request)) {
            return null;
        }
        $id = session()->get(self::KEY);

        return is_int($id) ? User::whereKey($id)->value('name') : null;
    }

    /** Keeps AuthenticateSession (used by the admin panel) from logging the new account out. */
    private static function rememberPassword(Request $request, User $user): void
    {
        session()->put('password_hash_web', $user->getAuthPassword());
    }
}
