<?php

use App\Http\Middleware\EnsureKnownDevice;
use App\Http\Middleware\EnsureQbankAccess;
use App\Http\Middleware\EnsureSubscribed;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReadOnlyWhileImpersonating;
use App\Http\Middleware\RecordVisit;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\WatchContentReads;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Every response, including the admin panel, JSON and the webhook.
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['qbank' => EnsureQbankAccess::class, 'subscribed' => EnsureSubscribed::class, 'content.guard' => WatchContentReads::class, 'device' => EnsureKnownDevice::class]);
        // Stripe signs its webhook instead (StripeWebhookController).
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);
        $middleware->web(append: [
            // "View as student" is read-only (App\Support\Impersonation).
            ReadOnlyWhileImpersonating::class,
            HandleInertiaRequests::class,
            // Visitor statistics for the admin panel (no IP address stored).
            RecordVisit::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation']);
        // Students and visitors get the site's own error page (pages/Error.vue). The admin panel,
        // Livewire, JSON and the webhook keep Laravel's responses; with APP_DEBUG a 500 keeps the stack trace.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            if (! in_array($status, [403, 404, 419, 429, 500, 503], true)
                || $request->expectsJson()
                || $request->is('admin', 'admin/*', 'livewire/*', 'stripe/*')
                || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            // An expired form (CSRF token) goes back to the form with a message instead of a dead end.
            if ($status === 419 && ! $request->isMethod('GET')) {
                return back()->with('status', 'The page expired, so nothing was saved. Please try again.');
            }

            return Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status);
        });
    })->create();
