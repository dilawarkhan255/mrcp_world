<?php

namespace App\Mail;

use App\Http\Controllers\LandingController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Support\ExamPage;
use App\Support\SampleQuestions;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * "One step left": a student signed up but has not bought a Qbank (App\Services\PaymentReminders).
 * $number is 1 (a day after sign-up) or 2 (the last one). Prices and links are real; every email
 * carries a link that stops these reminders.
 */
class PaymentReminder extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public User $user, public int $number) {}

    public function envelope(): Envelope
    {
        $contact = (string) config('legal.email');

        return new Envelope(
            subject: $this->number === 1
                ? 'Your '.config('app.name').' account is ready: one step left'
                : 'Still revising for the MRCP? Your account is waiting',
            replyTo: str_contains($contact, '@') ? [new Address($contact, (string) config('app.name'))] : [],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->stopUrl().'>']);
    }

    public function content(): Content
    {
        $contact = (string) config('legal.email');
        $samples = [];
        foreach (ExamPage::PAGES as $page => $config) {
            if (SampleQuestions::data($page) !== null) {
                $samples[] = ['label' => 'MRCP '.$config['part'], 'url' => url('/'.$page.'/sample-questions')];
            }
        }
        $prices = [];
        foreach (LandingController::plans() as $group) {
            $cheapest = collect($group['plans'])->sortBy('duration_days')->first();
            if ($group['qbank'] !== null && $cheapest !== null) {
                $prices[] = $group['qbank'].': from '.$cheapest['price'].' for '.$cheapest['duration'];
            }
        }

        return new Content(markdown: 'mail.payment-reminder', with: [
            'name' => self::firstName((string) $this->user->name),
            'last' => $this->number >= 2,
            'prices' => $prices,
            'samples' => $samples,
            'whatsapp' => HandleInertiaRequests::whatsappChat(),
            'stopUrl' => $this->stopUrl(),
            'contact' => str_contains($contact, '@') ? $contact : null,
        ]);
    }

    private function stopUrl(): string
    {
        return URL::signedRoute('reminders.stop', ['user' => $this->user->id]);
    }

    /** The first name, without a title such as Dr or Prof (like lib/names.ts). */
    private static function firstName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        while ($words !== [] && preg_match('/^(dr|prof|professor|mr|mrs|ms|miss|mx|sir)\.?$/i', $words[0]) === 1) {
            array_shift($words);
        }

        return $words[0] ?? 'there';
    }
}
