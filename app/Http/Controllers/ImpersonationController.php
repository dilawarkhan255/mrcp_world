<?php

namespace App\Http\Controllers;

use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Ends "View as student" (it is started from the admin panel's Users list). */
class ImpersonationController extends Controller
{
    public function stop(Request $request): RedirectResponse
    {
        $admin = Impersonation::stop($request);

        return $admin === null ? redirect()->route('dashboard') : redirect('/admin/users');
    }
}
