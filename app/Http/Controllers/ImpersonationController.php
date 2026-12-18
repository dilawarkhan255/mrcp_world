<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** "View as student": started from the admin panel's Users list (a signed link), ended from the yellow bar. */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        abort_unless($request->integer('by') === $admin->id && Impersonation::allowed($admin, $user), 403);
        Impersonation::start($request, $admin, $user);

        return redirect('/dashboard');
    }

    /** The admin panel is not an Inertia page: the browser loads it in full (no window over the student app). */
    public function stop(Request $request): Response
    {
        $admin = Impersonation::stop($request);

        return $admin === null ? redirect()->route('dashboard') : Inertia::location('/admin/users');
    }
}
