<?php

namespace App\Http\Middleware;

use App\Http\Controllers\NotificationController;
use App\Services\AiTutor;
use App\Services\HelpChat;
use App\Support\CardPayments;
use App\Support\ContactDetails;
use App\Support\CurrentExam;
use App\Support\ExamPage;
use App\Support\Impersonation;
use App\Support\LegalText;
use App\Support\PurchaseWelcome;
use App\Support\ResumePrompt;
use App\Support\SeasonalThemes;
use App\Support\Seo;
use App\Support\SocialLinks;
use App\Support\StudentNavigation;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $exams = $request->user()
            // Only the exams the student may select: those of the Qbanks they bought.
            ? CurrentExam::available($request)
                ->leftJoin('qbanks', 'qbanks.id', '=', 'exams.qbank_id')
                ->orderByRaw('CASE WHEN qbanks.sort_order IS NULL THEN 1 ELSE 0 END')
                ->orderBy('qbanks.sort_order')->orderBy('exams.sort_order')->orderBy('exams.id')
                ->get(['exams.id', 'exams.name', 'exams.slug', 'qbanks.name as qbank'])
            : collect();
        $current = null;
        $content = null;
        $access = null;
        if ($exams->isNotEmpty()) {
            $current = CurrentExam::selected($request);
            $content = CurrentExam::content($request);
            $access = CurrentExam::hasAccess($request);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // The public pages' title and description (App\Support\Seo, components/SeoHead.vue).
            'seo' => fn (): array => Seo::meta($request),
            'auth' => [
                'user' => $request->user(),
                'canManageContent' => $request->user()?->isStaff() ?? false,
                // Admins see small Delete buttons in the student app.
                'isAdmin' => (bool) $request->user()?->hasRole('admin'),
                // Settings → Devices is shown only while the device limit is on (App\Services\DeviceGuard).
                'deviceLimit' => (bool) config('student.devices.enabled'),
                // The admin viewing the app as this student (read-only), for the banner.
                'impersonator' => Impersonation::impersonatorName($request),
            ],
            'exams' => $exams,
            'currentExam' => $current?->only(['id', 'name', 'slug']),
            'navigation' => fn () => $request->user() ? StudentNavigation::for($content, $access === false) : [],
            'access' => fn () => $current === null ? null : [
                'has_access' => (bool) $access,
                'qbank' => $current->qbank?->name,
            ],
            'flash' => ['status' => fn () => $request->session()->get('status'), 'welcome' => fn () => $request->session()->get('welcome') ?? PurchaseWelcome::take($request)],
            // "Continue where you left off?" once after a login or a return to the site (App\Support\ResumePrompt).
            'resumePrompt' => fn () => ResumePrompt::props($request),
            'protection' => fn () => $this->protection($request),
            'ai' => fn () => ['enabled' => $request->user() !== null && app(AiTutor::class)->enabled()],
            // The visitor help chat on the public pages (components/landing/HelpChat.vue).
            'helpChat' => fn () => app(HelpChat::class)->enabled(),
            // Card payments are on when the Stripe key is set (App\Support\CardPayments).
            'payments' => fn () => ['card' => CardPayments::provider() !== null, 'provider' => CardPayments::provider()],
            'notifications' => fn () => $request->user() ? ['unread' => NotificationController::unread($request->user())] : null,
            'links' => [
                'whatsapp' => config('services.community.whatsapp_url') ?: null,
                'play_store' => config('services.community.play_store_url') ?: null,
                'whatsapp_chat' => self::whatsappChat(),
            ],
            // Contact details for the public footer (config/legal.php); unset ones stay hidden.
            // Only the office address is shown: no company name, number or place of registration.
            // Today's seasonal look of the public pages (components/landing/SeasonalTheme.vue), or null.
            'season' => fn () => SeasonalThemes::current(),
            // The exam pages that exist, so the public footer never links to a 404 (one cached read).
            'publicPages' => fn (): array => ExamPage::links(),
            'company' => fn () => [
                'address' => self::officeAddress(),
                'email' => self::legal('email'),
                'phone' => ContactDetails::internationalPhone(self::legal('phone')),
                // Footer icons; an unset link is left out (App\Support\SocialLinks).
                'social' => SocialLinks::all(),
            ],
        ];
    }

    /** The office address (LEGAL_ADDRESS) without a "Registered office:" label, or null while unset. */
    public static function officeAddress(): ?string
    {
        $address = self::legal('address');
        if ($address === null) {
            return null;
        }

        return LegalText::address() ?: null;
    }

    /**
     * The wa.me chat link for the floating WhatsApp button: WHATSAPP_NUMBER, else the
     * company phone; a local number (leading 0) gets the configured country code.
     * Without a number the community group link is used; null hides the button.
     */
    public static function whatsappChat(): ?string
    {
        $raw = trim((string) (config('services.community.whatsapp_number') ?: self::legal('phone')));
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if (str_starts_with($raw, '00')) {
            $digits = substr($digits, 2);
        } elseif (! str_starts_with($raw, '+') && str_starts_with($digits, '0')) {
            $digits = preg_replace('/\D/', '', (string) config('services.community.whatsapp_country_code')).substr($digits, 1);
        }

        if (strlen($digits) >= 8) {
            return 'https://wa.me/'.$digits;
        }

        return config('services.community.whatsapp_url') ?: null;
    }

    /** A legal detail from config/legal.php, or null while it is unset or still a placeholder. */
    private static function legal(string $key): ?string
    {
        $value = trim((string) config('legal.'.$key));

        return $value === '' || str_starts_with($value, '[') ? null : $value;
    }

    /**
     * Copy protection for students and guests; content staff are exempt.
     *
     * @return array{enabled: bool, watermark: string|null}
     */
    private function protection(Request $request): array
    {
        $user = $request->user();
        // Off on the subscription and payment pages: they hold no MCQ content, and the
        // screenshot shield would cover a payment provider's checkout frame the moment
        // the student clicks into it (focus moves to the frame and the page "blurs").
        $enabled = (bool) config('student.protection.enabled') && ! ($user?->can('content.questions.view') ?? false)
            && ! $request->routeIs('subscription.*');

        return [
            'enabled' => $enabled,
            'watermark' => $enabled && $user !== null && config('student.protection.watermark') ? $user->email.' · ID '.$user->id : null,
        ];
    }
}
