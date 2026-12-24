<?php

namespace App\Services;

use App\Mail\PaymentReminder;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

/**
 * Students who signed up but have not bought a Qbank get at most two emails (owner's choice
 * 2026-12-24): the first a day after sign-up, the last four days after it. Only accounts made in
 * the last WINDOW_DAYS days; never staff, never after a subscription was activated or while a
 * manual request waits for the team, and never after the student pressed "Stop these reminders".
 * Sent by the daily `subscriptions:remind` command.
 */
class PaymentReminders
{
    public const MAX = 2;

    public const WINDOW_DAYS = 14;

    /** Days after sign-up for each reminder (index = reminders already sent). */
    private const AFTER_DAYS = [1, 4];

    /** The last reminder comes at least this many days after the first. */
    private const GAP_DAYS = 2;

    public function send(): int
    {
        $count = 0;
        $this->candidates()->with(['roles.permissions', 'permissions'])->chunkById(200, function ($users) use (&$count): void {
            foreach ($users as $user) {
                $sent = (int) $user->payment_reminders_sent;
                $tooSoon = $user->created_at === null || $user->created_at->gt(now()->subDays(self::AFTER_DAYS[$sent]))
                    || ($user->payment_reminded_at !== null && $user->payment_reminded_at->gt(now()->subDays(self::GAP_DAYS)));
                if ($tooSoon || $user->isStaff()) {
                    continue;
                }
                // Claim the reminder first, so two runs at once never send it twice.
                $claimed = User::whereKey($user->id)->where('payment_reminders_sent', $sent)
                    ->update(['payment_reminders_sent' => $sent + 1, 'payment_reminded_at' => now()]);
                if ($claimed === 1) {
                    Mail::to($user)->queue(new PaymentReminder($user, $sent + 1));
                    $count++;
                }
            }
        });

        return $count;
    }

    /** @return Builder<User> */
    private function candidates(): Builder
    {
        return User::query()
            ->role('student')
            ->whereNull('reminders_off_at')
            ->where('payment_reminders_sent', '<', self::MAX)
            ->where('created_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->where('created_at', '<=', now()->subDays(self::AFTER_DAYS[0]))
            ->whereDoesntHave('subscriptions', fn (Builder $query) => $query
                ->whereNotNull('activated_at')->orWhere('status', Subscription::STATUS_PENDING));
    }
}
