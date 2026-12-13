<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the site owners about a purchase: a card payment, a manual request
 * waiting for activation or a refund. Sent by App\Support\PaymentAlerts.
 */
class PaymentAlert extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Subscription $subscription, public string $headline, public string $note)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline.': '.($this->subscription->qbank->name ?? 'Qbank').' · '.($this->subscription->user->name ?? 'a student'));
    }

    public function content(): Content
    {
        $subscription = $this->subscription;
        $plan = $subscription->plan;

        return new Content(markdown: 'mail.payment-alert', with: [
            'headline' => $this->headline,
            'note' => $this->note,
            'student' => $subscription->user->name ?? '—',
            'email' => $subscription->user->email ?? '—',
            'qbank' => $subscription->qbank->name ?? '—',
            'plan' => $plan?->durationLabel(),
            'amount' => $plan !== null ? $plan->moneyLabel((float) $subscription->amount) : trim($subscription->amount.' '.$subscription->currency),
            'status' => $subscription->stateLabel(),
            'endsAt' => $subscription->ends_at?->toFormattedDateString(),
            'reference' => $subscription->payment_reference,
            'url' => url('/admin/subscriptions'),
        ]);
    }
}
