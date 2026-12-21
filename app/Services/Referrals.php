<?php

namespace App\Services;

use App\Models\ReferralReward;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refer a friend: every student has a link (/register?ref=CODE). A visitor who opens it keeps the
 * code in the session; the account made in that visit remembers who sent it. When that student
 * pays by card for the first time, the sender gets config('student.referrals.days') free days
 * (one reward per friend). The friend pays the full price.
 */
class Referrals
{
    public const SESSION_KEY = 'referral.code';

    /** Letters and digits that cannot be mistaken for each other (no 0/O, 1/I/L). */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function enabled(): bool
    {
        return (bool) config('student.referrals.enabled', true) && $this->days() > 0;
    }

    public function days(): int
    {
        return (int) config('student.referrals.days', 30);
    }

    /** The student's own code, made the first time it is needed. */
    public function codeFor(User $user): string
    {
        if (is_string($user->referral_code) && $user->referral_code !== '') {
            return $user->referral_code;
        }
        for ($try = 0; ; $try++) {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            try {
                // Only set when still empty, so two requests at once keep one code.
                User::whereKey($user->id)->whereNull('referral_code')->update(['referral_code' => $code]);
            } catch (QueryException $exception) {
                if ($try < 5) {
                    continue; // The same code was given to someone else: try another.
                }
                throw $exception;
            }

            return (string) $user->refresh()->referral_code;
        }
    }

    /** The address a student shares. */
    public function linkFor(User $user): string
    {
        return route('register', ['ref' => $this->codeFor($user)]);
    }

    /** A visitor opened a shared link: keep the code for the account they may make in this visit. */
    public function remember(Request $request): void
    {
        $code = Str::upper(trim((string) $request->query('ref', '')));
        if ($this->enabled() && $request->user() === null && $request->hasSession() && preg_match('/^[A-Z0-9]{6,12}$/', $code) === 1) {
            $request->session()->put(self::SESSION_KEY, $code);
        }
    }

    /** A new account: remember who sent the link, if anyone (never the account itself). */
    public function attach(User $user, Request $request): void
    {
        $code = $request->hasSession() ? $request->session()->pull(self::SESSION_KEY) : null;
        if (! $this->enabled() || ! is_string($code) || $code === '') {
            return;
        }
        $sender = User::where('referral_code', $code)->whereKeyNot($user->id)->first(['id']);
        if ($sender !== null) {
            $user->forceFill(['referred_by_id' => $sender->id])->save();
        }
    }

    /**
     * A card payment was confirmed: reward the student who sent the payer's link, once per friend.
     * The free days extend the sender's running Qbank (the one that ends last), or open the Qbank the
     * friend bought when the sender has none running.
     */
    public function reward(Subscription $paid): ?ReferralReward
    {
        $friend = $paid->user;
        if (! $this->enabled() || $friend === null || $friend->referred_by_id === null) {
            return null;
        }
        $sender = User::find($friend->referred_by_id);
        if ($sender === null || $sender->isStaff() || ReferralReward::where('friend_id', $friend->id)->exists()) {
            return null;
        }
        $days = $this->days();

        $reward = DB::transaction(function () use ($friend, $sender, $paid, $days): ?ReferralReward {
            try {
                $reward = ReferralReward::create(['referrer_id' => $sender->id, 'friend_id' => $friend->id, 'days' => $days]);
            } catch (QueryException) {
                return null; // Another request rewarded this friend a moment ago.
            }
            $running = Subscription::where('user_id', $sender->id)->current()->orderByDesc('ends_at')->first(['qbank_id']);
            $gift = Subscription::create([
                'user_id' => $sender->id, 'qbank_id' => $running->qbank_id ?? $paid->qbank_id, 'plan_id' => null,
                'status' => Subscription::STATUS_PENDING, 'amount' => 0, 'currency' => $paid->currency ?? 'GBP',
                'payment_reference' => 'Referral reward',
                'admin_note' => $days.' free days: '.$friend->name.' subscribed with this student\'s link.',
            ]);
            $this->subscriptions->activate($gift, null, $days);
            $reward->update(['subscription_id' => $gift->id]);

            return $reward;
        }, 3);

        if ($reward !== null) {
            Notify::student($sender, 'A friend joined: '.$days.' days free',
                'Thank you for sharing '.config('app.name').'. A friend you invited subscribed, so we added '.$days.' free days to your access.',
                '/subscription', 'Gift', 'success');
        }

        return $reward;
    }

    /**
     * What the student sees on the Subscription page.
     *
     * @return array{link: string, days: int, joined: int, rewarded: int}|null
     */
    public function summary(User $user): ?array
    {
        if (! $this->enabled() || $user->isStaff()) {
            return null;
        }

        return [
            'link' => $this->linkFor($user),
            'days' => $this->days(),
            'joined' => User::where('referred_by_id', $user->id)->count(),
            'rewarded' => ReferralReward::where('referrer_id', $user->id)->count(),
        ];
    }
}
