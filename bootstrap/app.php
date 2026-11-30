<?php

use App\Http\Middleware\EnsureQbankAccess;
use App\Http\Middleware\EnsureSubscribed;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReadOnlyWhileImpersonating;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Every response, including the admin panel, JSON and the webhook.
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['qbank' => EnsureQbankAccess::class, 'subscribed' => EnsureSubscribed::class]);
        // Stripe and Paddle sign their webhooks instead (StripeWebhookController, PaddleWebhookController).
        $middleware->validateCsrfTokens(except: ['stripe/webhook', 'paddle/webhook']);
        $middleware->web(append: [
            // "View as student" is read-only (App\Support\Impersonation).
            ReadOnlyWhileImpersonating::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Card details typed for PayFast are never flashed back into the session after a validation error.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'card_number', 'cvv', 'expiry_month', 'expiry_year', 'otp']);
    })->create();
