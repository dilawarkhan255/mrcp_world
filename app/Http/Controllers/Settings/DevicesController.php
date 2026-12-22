<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DeviceGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Devices: the browsers the account is used on, and removing one (App\Services\DeviceGuard). */
class DevicesController extends Controller
{
    public function edit(Request $request, DeviceGuard $devices): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Devices', [
            'enabled' => $devices->applies($request, $user),
            'limit' => $devices->limit(),
            'devices' => $devices->devices($request, $user),
            'removalsLeft' => $devices->removalsLeft($user),
        ]);
    }

    public function destroy(Request $request, int $device, DeviceGuard $devices): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $current = collect($devices->devices($request, $user))->firstWhere('current', true);
        if (($current['id'] ?? null) === $device) {
            return back()->withErrors(['device' => 'This is the device you are using now. Remove it from another device, or log out.']);
        }
        if (! $devices->removeByStudent($user, $device)) {
            return back()->withErrors(['device' => 'You have used your device changes for this month. Contact us and we will help.']);
        }

        return back()->with('status', 'Device removed.');
    }
}
