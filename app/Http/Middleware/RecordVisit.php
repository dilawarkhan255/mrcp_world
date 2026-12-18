<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\VisitorCountry;
use App\Support\VisitSource;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts visitors for the admin panel (Users and billing → Visitors): once per visitor a day, the
 * country (from the IP address, on our own server), where they came from, the first page and the
 * device. The IP address is not stored: the visitor is a code that changes every day. Staff, bots,
 * the admin panel and background requests are not counted. The first visit's country and source
 * stay in the session, and registration keeps them on the new account.
 */
class RecordVisit
{
    public const SESSION_DAY = 'visit.day';

    public const SESSION_FIRST = 'visit.first';

    private const SKIP_PATHS = '#^/(admin|livewire|filament|up$|stripe/|build/|storage/|protection/|notifications|sitemap|robots|llms|favicon|staff/|impersonation/)#';

    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|httpclient|headless|lighthouse|pingdom|facebookexternalhit|whatsapp\/|scrapy|go-http|java\/|axios|node-fetch|okhttp|uptime/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->counts($request, $response)) {
                $this->record($request);
            }
        } catch (\Throwable $e) {
            // Statistics never break a page.
            Log::warning('Visit not recorded.', ['error' => $e->getMessage()]);
        }

        return $response;
    }

    private function counts(Request $request, Response $response): bool
    {
        if (! config('visitors.enabled') || ! $request->isMethod('GET') || ! $request->hasSession() || $response->getStatusCode() >= 400) {
            return false;
        }
        if (preg_match(self::SKIP_PATHS, '/'.ltrim($request->path(), '/')) === 1) {
            return false;
        }
        if (($request->expectsJson() && ! $request->header('X-Inertia')) || $request->header('X-Inertia-Partial-Data')) {
            return false;
        }
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOTS, $agent) === 1) {
            return false;
        }
        $user = $request->user();

        return ! ($user instanceof User && $user->isStaff()) && ! Impersonation::active($request);
    }

    private function record(Request $request): void
    {
        $session = $request->session();
        $today = now()->toDateString();
        $userId = $request->user()?->getAuthIdentifier();
        $seen = $session->get(self::SESSION_DAY);
        if (is_array($seen) && ($seen['day'] ?? null) === $today && ($userId === null || ($seen['user'] ?? null) === $userId)) {
            return;
        }

        $visitor = substr(hash_hmac('sha256', $today.'|'.$request->ip().'|'.$request->userAgent(), (string) config('app.key')), 0, 20);
        $visit = SiteVisit::query()->where('visited_on', $today)->where('visitor', $visitor)->first();
        if ($visit === null) {
            $from = VisitSource::from($request->headers->get('referer'), $request->query('utm_source') !== null ? (string) $request->query('utm_source') : null, $request->getHost());
            $visit = new SiteVisit([
                'visited_on' => $today,
                'visitor' => $visitor,
                'country' => VisitorCountry::of($request->ip()),
                'source' => $from['source'],
                'referrer_host' => $from['referrer_host'],
                'utm_campaign' => $request->query('utm_campaign') !== null ? mb_substr((string) $request->query('utm_campaign'), 0, 80) : null,
                'landing_path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 190),
                'device' => $this->device((string) $request->userAgent()),
                'user_id' => $userId,
            ]);
            try {
                $visit->save();
            } catch (UniqueConstraintViolationException) {
                return; // Two tabs at once: the other request counted it.
            }
        } elseif ($userId !== null && $visit->user_id === null) {
            $visit->forceFill(['user_id' => $userId])->save();
        }

        $session->put(self::SESSION_DAY, ['day' => $today, 'user' => $userId]);
        if (! $session->has(self::SESSION_FIRST)) {
            $session->put(self::SESSION_FIRST, ['country' => $visit->country, 'source' => $visit->source]);
        }
    }

    private function device(string $agent): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $agent) === 1) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $agent) === 1 ? 'phone' : 'computer';
    }
}
