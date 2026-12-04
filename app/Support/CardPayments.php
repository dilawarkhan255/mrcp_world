<?php

namespace App\Support;

use App\Services\StripeCheckout;

/**
 * Which card payment service is on: "stripe" when STRIPE_SECRET is set, or null
 * (manual payments only).
 */
final class CardPayments
{
    public const STRIPE = 'stripe';

    public static function provider(): ?string
    {
        return app(StripeCheckout::class)->enabled() ? self::STRIPE : null;
    }
}
