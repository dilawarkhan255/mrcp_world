<?php

namespace App\Support;

use App\Services\PaddleCheckout;
use App\Services\PayfastCheckout;
use App\Services\StripeCheckout;

/**
 * Which card payment service is on: "stripe", "paddle", "payfast" or null (manual
 * only). PAYMENT_CARD_PROVIDER picks one when more than one is configured;
 * otherwise Stripe comes first, then Paddle, then PayFast.
 */
final class CardPayments
{
    public const STRIPE = 'stripe';

    public const PADDLE = 'paddle';

    public const PAYFAST = 'payfast';

    public static function provider(): ?string
    {
        $configured = array_filter([
            self::STRIPE => app(StripeCheckout::class)->enabled(),
            self::PADDLE => app(PaddleCheckout::class)->enabled(),
            self::PAYFAST => app(PayfastCheckout::class)->enabled(),
        ]);
        $chosen = config('services.card_provider');

        return is_string($chosen) && isset($configured[$chosen]) ? $chosen : array_key_first($configured);
    }
}
