<?php

namespace App\Support;

use App\Mail\PaymentAlert;
use App\Models\Subscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the site owners about purchases: the site's contact email
 * (LEGAL_CONTACT_EMAIL) and every address in PAYMENT_ALERT_EMAILS
 * (comma separated). A mail problem is logged and never undoes the payment.
 */
final class PaymentAlerts
{
    /** @return list<string> */
    public static function recipients(): array
    {
        $addresses = array_merge([(string) config('legal.email')], explode(',', (string) config('mail.payment_alerts')));
        $valid = [];
        foreach ($addresses as $address) {
            $address = strtolower(trim($address));
            if (filter_var($address, FILTER_VALIDATE_EMAIL) !== false) {
                $valid[$address] = $address;
            }
        }

        return array_values($valid);
    }

    public static function send(Subscription $subscription, string $headline, string $note): void
    {
        foreach (self::recipients() as $address) {
            try {
                Mail::to($address)->queue(new PaymentAlert($subscription, $headline, $note));
            } catch (Throwable $exception) {
                Log::warning('Payment alert email failed', ['subscription' => $subscription->id, 'error' => $exception->getMessage()]);
            }
        }
    }
}
