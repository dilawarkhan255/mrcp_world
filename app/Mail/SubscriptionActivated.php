<?php

namespace App\Mail;

use App\Models\Subscription;
use App\Services\Referrals;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The welcome email a student gets when a subscription is activated (card
 * payment, admin activation or Give access). Queued after the commit, so a
 * rolled-back activation sends nothing.
 */
class SubscriptionActivated extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Subscription $subscription)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        $contact = (string) config('legal.email');

        return new Envelope(
            subject: 'Welcome to '.config('app.name').': your '.($this->subscription->qbank->name ?? 'Qbank').' access is active',
            replyTo: str_contains($contact, '@') ? [new Address($contact, (string) config('app.name'))] : [],
        );
    }

    public function content(): Content
    {
        $contact = (string) config('legal.email');
        $user = $this->subscription->user;
        $referrals = app(Referrals::class);
        $invite = $user !== null && $referrals->enabled() && ! $user->isStaff()
            ? ['link' => $referrals->linkFor($user), 'days' => $referrals->days()] : null;

        return new Content(markdown: 'mail.subscription-activated', with: [
            'name' => $this->subscription->user->name ?? 'there',
            'qbank' => $this->subscription->qbank->name ?? 'your Qbank',
            'plan' => $this->subscription->plan?->durationLabel(),
            'endsAt' => $this->subscription->ends_at?->toFormattedDateString(),
            'contact' => str_contains($contact, '@') ? $contact : null,
            'invite' => $invite,
        ]);
    }
}
