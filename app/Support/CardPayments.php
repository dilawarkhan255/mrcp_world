<?php

namespace App\Support;

use App\Services\PayfastCheckout;
use App\Services\StripeCheckout;

/**
 * Which card payment service is on: "stripe", "payfast" or null (manual only).
 * PAYMENT_CARD_PROVIDER picks one when both are configured; otherwise Stripe
 * comes first, then PayFast.
 */
final class CardPayments
{
    public const STRIPE = 'stripe';

    public const PAYFAST = 'payfast';

    public static function provider(): ?string
    {
        $stripe = app(StripeCheckout::class)->enabled();
        $payfast = app(PayfastCheckout::class)->enabled();

        return match (true) {
            config('services.card_provider') === self::PAYFAST && $payfast => self::PAYFAST,
            config('services.card_provider') === self::STRIPE && $stripe => self::STRIPE,
            $stripe => self::STRIPE,
            $payfast => self::PAYFAST,
            default => null,
        };
    }
}
