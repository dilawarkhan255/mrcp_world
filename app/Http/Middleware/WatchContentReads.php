<?php

namespace App\Http\Middleware;

use App\Models\ProtectionEvent;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\Notify;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scraping detection on the pages that show content (MCQs, mocks, review, notes, bookmarks,
 * textbook, tutor): it counts each student's page loads per hour and per day. Over the
 * hourly number (config student.protection.reads_per_hour) reading is paused for
 * pause_minutes; over the daily number, until the end of the day (UTC). Each pause is
 * logged in the Content protection log and the staff are told in the panel bell, so they
 * can look at the account. Staff and "View as student" visits are not counted.
 */
class WatchContentReads
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $user->isStaff() || Impersonation::active($request)) {
            return $next($request);
        }

        $pausedUntil = Cache::get(self::pauseKey($user));
        if (is_int($pausedUntil) && $pausedUntil > now()->getTimestamp()) {
            return self::paused($request, $pausedUntil);
        }

        $now = now()->utc();
        $hourKey = 'content-reads:h:'.$user->id.':'.$now->format('YmdH');
        $dayKey = 'content-reads:d:'.$user->id.':'.$now->format('Ymd');
        Cache::add($hourKey, 0, now()->addHours(2));
        Cache::add($dayKey, 0, now()->addDays(2));
        $hour = (int) Cache::increment($hourKey);
        $day = (int) Cache::increment($dayKey);

        $perHour = (int) config('student.protection.reads_per_hour', 600);
        $perDay = (int) config('student.protection.reads_per_day', 2000);
        if (($perHour > 0 && $hour > $perHour) || ($perDay > 0 && $day > $perDay)) {
            $overDay = $perDay > 0 && $day > $perDay;
            $until = $overDay ? $now->copy()->endOfDay() : $now->copy()->addMinutes(max(1, (int) config('student.protection.pause_minutes', 30)));
            Cache::put(self::pauseKey($user), $until->getTimestamp(), $until);
            // The next hour starts again from zero; the daily count stays until the day ends.
            Cache::forget($hourKey);
            self::report($request, $user, $overDay ? $day.' pages today' : $hour.' pages in an hour', $until);

            return self::paused($request, $until->getTimestamp());
        }

        return $next($request);
    }

    public static function pauseKey(User $user): string
    {
        return 'content-reads:pause:'.$user->id;
    }

    private static function report(Request $request, User $user, string $count, Carbon $until): void
    {
        ProtectionEvent::create(['user_id' => $user->id, 'type' => 'scraping', 'page' => mb_substr($request->path().' ('.$count.')', 0, 255)]);
        Log::warning('Content reading paused', ['user' => $user->id, 'count' => $count, 'until' => $until->toIso8601String()]);
        Notify::staffWith(
            'billing.users.view',
            'Unusual reading paused',
            $user->email.' (ID '.$user->id.') opened '.$count.'. Reading is paused until '.$until->format('H:i').' UTC'.($until->isToday() ? '' : ' '.$until->format('j M')).'. Check the account in the Content protection log.',
            '/admin/protection-events',
            'heroicon-o-shield-exclamation',
            'danger',
        );
    }

    private static function paused(Request $request, int $until): Response
    {
        $minutes = max(1, (int) ceil(($until - now()->getTimestamp()) / 60));
        $wait = $minutes >= 60 ? 'until tomorrow' : 'for about '.$minutes.' minute'.($minutes === 1 ? '' : 's');

        return Inertia::render('Error', [
            'status' => 429,
            'title' => 'Reading paused for a while',
            'text' => 'Your account opened an unusual number of pages in a short time, so reading is paused '.$wait.'. This protects the question bank from automated copying. If you were simply revising, please contact us and we will look at it.',
        ])->toResponse($request)->setStatusCode(429);
    }
}
