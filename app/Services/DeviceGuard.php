<?php

namespace App\Services;

use App\Models\DeviceLogin;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\Impersonation;
use App\Support\Notify;
use App\Support\VisitorCountry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * One account, one person (the owner's choice, 2026-12-22). Each browser gets a long-lived device
 * cookie (only its hash is stored). A student account may be used on config('student.devices.limit')
 * devices, one at a time (a new login still ends the other sessions); a further device is blocked
 * until the student removes one, which they may do removals_per_month times in 30 days (admins can
 * reset the devices). Sign-ins are recorded with the country only, and an account that looks shared
 * (several countries, repeated blocked devices, all removals used) is flagged for the staff.
 * Staff accounts and View-as-student visits are not limited.
 */
class DeviceGuard
{
    public const COOKIE = 'mw_device';

    /** How often the last-seen time of a device is written (not on every request). */
    private const TOUCH_MINUTES = 10;

    public function enabled(): bool
    {
        return (bool) config('student.devices.enabled', true) && $this->limit() > 0;
    }

    public function limit(): int
    {
        return (int) config('student.devices.limit', 2);
    }

    public function applies(Request $request, ?User $user): bool
    {
        return $user !== null && $this->enabled() && ! $user->isStaff() && ! Impersonation::active($request);
    }

    /**
     * May this browser be used for the account? Registers a new device while a place is free. On a
     * login (the password was just typed), a device the student removed earlier may come back if a
     * place is free; an open session of a removed device may not.
     */
    public function check(Request $request, User $user, bool $login = false): bool
    {
        if (! $this->applies($request, $user)) {
            return true;
        }
        $token = $this->token($request);
        $device = UserDevice::where('user_id', $user->id)->where('token_hash', hash('sha256', $token))->first();

        if ($device !== null && $device->removed_at === null) {
            if ($login) {
                $this->record($request, $user, $device, false);
            }
            if ($device->last_seen_at === null || $device->last_seen_at->lt(now()->subMinutes(self::TOUCH_MINUTES))) {
                $device->forceFill(['last_seen_at' => now()])->save();
            }

            return true;
        }

        $free = UserDevice::where('user_id', $user->id)->active()->count() < $this->limit();
        if ($free && ($device === null || $login)) {
            $country = VisitorCountry::of($request->ip());
            $device ??= new UserDevice(['user_id' => $user->id, 'token_hash' => hash('sha256', $token)]);
            $device->fill(['name' => self::deviceName((string) $request->userAgent()), 'country' => $country, 'last_seen_at' => now(), 'removed_at' => null, 'removed_by' => null])->save();
            $this->record($request, $user, $device, false);

            return true;
        }

        $this->record($request, $user, $device, true);

        return false;
    }

    /**
     * The student's devices for a list, newest first.
     *
     * @return list<array{id: int, name: string, country: string|null, last_seen: string|null, added: string|null, current: bool}>
     */
    public function devices(Request $request, User $user): array
    {
        $current = $request->cookie(self::COOKIE);
        $currentHash = is_string($current) && $current !== '' ? hash('sha256', $current) : null;

        return UserDevice::where('user_id', $user->id)->active()->orderByDesc('last_seen_at')->orderByDesc('id')->get()
            ->map(fn (UserDevice $device): array => [
                'id' => (int) $device->id,
                'name' => $device->name,
                'country' => $device->country === null ? null : VisitorCountry::name($device->country),
                'last_seen' => $device->last_seen_at?->toIso8601String(),
                'added' => $device->created_at?->toIso8601String(),
                'current' => $currentHash !== null && hash_equals($device->token_hash, $currentHash),
            ])->values()->all();
    }

    /** Devices the student may still remove in the last 30 days. */
    public function removalsLeft(User $user): int
    {
        $used = UserDevice::where('user_id', $user->id)->where('removed_by', 'student')->where('removed_at', '>=', now()->subDays(30))->count();

        return max(0, (int) config('student.devices.removals_per_month', 2) - $used);
    }

    /** The student removes one of their devices (it is signed out on its next page). */
    public function removeByStudent(User $user, int $deviceId): bool
    {
        $left = $this->removalsLeft($user);
        if ($left < 1) {
            return false;
        }
        $removed = UserDevice::where('user_id', $user->id)->active()->whereKey($deviceId)->update(['removed_at' => now(), 'removed_by' => 'student']) > 0;
        if ($removed && $left === 1) {
            $this->flag($user, 'Used all '.config('student.devices.removals_per_month', 2).' device changes in 30 days.');
        }

        return $removed;
    }

    /** An admin clears every device of the account (it does not count as the student's change). */
    public function resetByAdmin(User $user): int
    {
        return UserDevice::where('user_id', $user->id)->active()->update(['removed_at' => now(), 'removed_by' => 'admin']);
    }

    /** "Chrome on Windows" from the browser's user agent. */
    public static function deviceName(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') || str_contains($agent, 'FxiOS') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'A browser',
        };
        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') || str_contains($agent, 'Macintosh') => 'Mac',
            str_contains($agent, 'CrOS') => 'Chromebook',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return $system === null ? $browser : $browser.' on '.$system;
    }

    /** Delete sign-in records and removed devices older than KEEP_MONTHS (stats:refresh). */
    public static function prune(): int
    {
        $before = now()->subMonths(UserDevice::KEEP_MONTHS);

        return DeviceLogin::where('created_at', '<', $before)->delete()
            + UserDevice::whereNotNull('removed_at')->where('removed_at', '<', $before)->delete();
    }

    /** The browser's device token: read from its cookie, or a new one queued on the response. */
    private function token(Request $request): string
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || strlen($token) < 32) {
            $token = $request->attributes->get(self::COOKIE) ?? Str::random(40);
            $request->attributes->set(self::COOKIE, $token);
            // Five years, only over HTTPS in production, never readable by scripts.
            Cookie::queue(Cookie::make(self::COOKIE, $token, 60 * 24 * 365 * 5, null, null, null, true, false, 'lax'));
        }

        return $token;
    }

    private function record(Request $request, User $user, ?UserDevice $device, bool $blocked): void
    {
        DeviceLogin::create([
            'user_id' => $user->id, 'user_device_id' => $device?->id,
            'country' => VisitorCountry::of($request->ip()), 'blocked' => $blocked,
        ]);
        $this->review($user);
    }

    /** Flag an account that looks shared: sign-ins from several countries, or repeated blocked devices. */
    private function review(User $user): void
    {
        if ($user->suspicious_at !== null) {
            return;
        }
        $countries = DeviceLogin::where('user_id', $user->id)->where('created_at', '>=', now()->subDays(30))->whereNotNull('country')
            ->distinct()->pluck('country');
        if ($countries->count() >= (int) config('student.devices.flag_countries', 3)) {
            $this->flag($user, 'Signed in from '.$countries->count().' countries in 30 days ('.$countries->map(fn (string $code): string => VisitorCountry::name($code))->join(', ').').');

            return;
        }
        $blocked = DeviceLogin::where('user_id', $user->id)->where('blocked', true)->where('created_at', '>=', now()->subDays(7))->count();
        if ($blocked >= (int) config('student.devices.flag_blocked', 3)) {
            $this->flag($user, $blocked.' sign-ins from a further device were blocked in 7 days.');
        }
    }

    private function flag(User $user, string $reason): void
    {
        if ($user->suspicious_at !== null) {
            return;
        }
        $user->forceFill(['suspicious_at' => now(), 'suspicious_reason' => mb_substr($reason, 0, 255)])->save();
        Notify::staffWith(
            'billing.users.view',
            'Account may be shared',
            $user->email.' (ID '.$user->id.'): '.$reason.' Check the devices on the account in Users.',
            '/admin/users/'.$user->id,
            'heroicon-o-users',
            'warning',
        );
    }
}
