<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Services\HelpChat;
use App\Support\AboutDetails;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(ExamSeeder::class);
});

it('shows the About us page: who runs it, how MCQs are checked, the exams and the contact email', function () {
    config(['legal.email' => 'hello@example.test']);
    $exam = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    $category = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    Question::create(['exam_id' => $exam->contentId(), 'category_id' => $category->id, 'code' => 'ABOUT-1', 'is_published' => true,
        'body' => 'Case', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Because.']);

    $this->get('/about')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/About')
            ->missing('stats')
            ->where('exams.0.name', $exam->name)
            ->where('exams.0.page', '/mrcp-part-1')
            ->where('team', [])
            ->where('email', 'hello@example.test'));

    // Text for search engines in the first HTML, an indexable page in the sitemap.

    $html = $this->get('/about')->getContent();
    expect($html)->toContain('is an online question bank for the MRCP Part 1 and MRCP Part 2')
        ->toContain('How MCQs are written and checked')
        ->not->toContain('MCQs with full explanations')
        ->toContain('<title inertia>About us - ')
        ->toContain('index, follow');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('about'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'About us', href: '/about' }");

    // The content team shows only once the owner adds real people.
    config(['legal.content_team' => [['name' => 'Dr. A Example', 'role' => 'MRCP(UK), writes Cardiology MCQs'], ['name' => ' ']]]);
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('team', [['name' => 'Dr. A Example', 'role' => 'MRCP(UK), writes Cardiology MCQs']]));
    expect($this->get('/about')->getContent())->toContain('Dr. A Example, MRCP(UK), writes Cardiology MCQs');
});

it('shows how to subscribe in four steps, with the real plans, linked from the top bar and the sign-up page', function () {
    $this->seed(PlanSeeder::class);

    $this->get('/how-to-subscribe')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/HowToSubscribe')->has('plans', 2)->where('demoSlug', null));
    // No exam has demo MCQs here, so no demo button leads to an empty demo.
    $html = $this->get('/how-to-subscribe')->getContent();
    expect($html)->toContain('<title inertia>How to subscribe - ')->toContain('Confirm your email')->toContain('3 months for £8')->toContain('index, follow')
        ->toContain('<h1>How to subscribe in 4 easy steps</h1>')->toContain('Already have an account?')->toContain('Payment cancelled or declined?');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('how-to-subscribe'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'How to subscribe', href: '/how-to-subscribe' }")->not->toContain('How to buy')->toContain("{ label: 'About', href: '/about' }")->not->toContain("{ label: 'FAQ'")
        // Only the cards we know are on.
        ->and(file_get_contents(resource_path('js/components/PaymentMethods.vue')))->toContain('<AcceptedCards')->not->toContain("'American Express'")
        // The four steps once; the journey diagram that told the same story is gone.
        ->and(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')))->toContain('<SubscribeSteps :plans="plans" />')->not->toContain('JourneySkeleton')
        ->and(file_get_contents(resource_path('js/pages/auth/Register.vue')))->toContain('/how-to-subscribe')
        // The home page has one line and a link, not the steps again.
        ->and(file_get_contents(resource_path('js/pages/Welcome.vue')))->not->toContain('<SubscribeSteps')->toContain('href="/how-to-subscribe"');
});

it('names the owner in the Terms, the Privacy notice, the Refund policy and the About page', function () {
    config(['legal.owner' => 'MRCPWORLD LTD, a company registered in England and Wales (company number 1)', 'legal.owner_person' => 'Dr. Tanveer Ahmed']);

    $this->get('/terms')->assertInertia(fn (Assert $page) => $page->where('sections.0.body', fn (string $body) => str_contains($body, 'run by MRCPWORLD LTD') && str_contains($body, 'The owner is Dr. Tanveer Ahmed.')));
    $this->get('/privacy')->assertInertia(fn (Assert $page) => $page->where('sections.0.title', 'Who is responsible')
        ->where('sections.0.body', fn (string $body) => str_contains($body, 'The owner is Dr. Tanveer Ahmed.')));
    expect($this->get('/refund-policy')->getContent())->toContain('The owner is Dr. Tanveer Ahmed.');
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('owner', ['person' => 'Dr. Tanveer Ahmed', 'company' => 'MRCPWORLD LTD', 'qualifications' => '']));
    expect($this->get('/about')->getContent())->toContain('is owned by Dr. Tanveer Ahmed and run by MRCPWORLD LTD.');

    // No person set: no sentence.
    config(['legal.owner_person' => '']);
    $this->get('/terms')->assertInertia(fn (Assert $page) => $page->where('sections.0.body', fn (string $body) => ! str_contains($body, 'The owner is')));
});

it('explains paying safely on its own page and links it from the checkout, how-to, footer, FAQ and help chat', function () {
    $this->seed(PlanSeeder::class);
    $this->get('/secure-payment')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/SecurePayment')->has('plans', 2)->has('card'));
    $html = $this->get('/secure-payment')->getContent();
    expect($html)->toContain('Paying safely with Stripe')->toContain('checkout.stripe.com')->toContain('index, follow')
        ->and($this->get('/sitemap.xml')->getContent())->toContain(route('secure-payment'))
        ->and(file_get_contents(resource_path('js/pages/Subscription.vue')))->toContain('href="/secure-payment"')
        // The home page links it once, from the FAQ (not again under the plans).
        ->and(file_get_contents(resource_path('js/components/landing/PricingPlans.vue')))->not->toContain('href="/secure-payment"')
        ->and(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')))->toContain('href="/secure-payment"')
        ->and(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'Paying safely', href: '/secure-payment' }")
        ->and(file_get_contents(resource_path('js/content/landing-copy.json')))->toContain('"href": "/secure-payment"')
        ->and(app(HelpChat::class)->facts())->toContain('/secure-payment');
});

it('says each thing once on the static pages', function () {
    // Paying safely names no button a new student never sees, and says "Stripe only" once in its FAQ-free hero.
    expect(file_get_contents(resource_path('js/pages/Legal/SecurePayment.vue')))->not->toContain('After <strong>Continue to secure payment</strong>')
        ->not->toContain("'Card details go to Stripe only'")->not->toContain('Is it safe to pay by card here?')
        // How to subscribe: the existing-account help once.
        ->and(substr_count(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')), 'Already have an account?'))->toBe(1)
        // Payment logos only in the footer and at real payment points; Stripe details only on /secure-payment.
        ->and(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')))->not->toContain('AcceptedCards')
        ->and(file_get_contents(resource_path('js/pages/ExamPage.vue')))->not->toContain('AcceptedCards')->not->toContain('What you get')
        ->and(file_get_contents(resource_path('js/pages/Legal/About.vue')))->not->toContain('mw-stats-band grid')->not->toContain('What you get')
        ->and(file_get_contents(resource_path('js/pages/Legal/About.vue')))->not->toContain('Every MCQ has a full explanation')
        ->and($this->get('/secure-payment')->getContent())->toContain('You press the payment button');
});

it('says the same true thing about when access opens on every page: after payment, once the email is confirmed', function () {
    // The student app needs a confirmed email (verified middleware), which comes after the payment.
    $copy = file_get_contents(resource_path('js/content/landing-copy.json'));
    expect($copy)->toContain('Access opens once you pay and confirm your email')->not->toContain('as soon as you pay');
    foreach (['js/components/landing/SubscribeSteps.vue', 'js/pages/auth/Login.vue', 'views/mail/payment-reminder.blade.php', 'views/prerender/how-to-subscribe.blade.php'] as $file) {
        expect(file_get_contents(resource_path($file)))->not->toContain('as soon as you pay')->not->toContain('opens at once')
            ->not->toContain('as soon as the payment is confirmed');
    }
    expect(file_get_contents(resource_path('js/pages/ExamPage.vue')))->not->toContain('Access opens as soon as you pay');
});

it('shows the owner\'s qualifications and the MCQ reviewers saved in admin, and nothing while empty (audit 2026-12-31)', function () {
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('owner.qualifications', '')->where('team', []))
        ->assertDontSee('MCQ reviewers');

    AboutDetails::save('MBBS, FCPS', [['name' => 'Dr. B Reviewer', 'role' => 'Consultant physician'], ['name' => '', 'role' => 'ignored']]);

    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('owner.qualifications', 'MBBS, FCPS')
        ->where('team', [['name' => 'Dr. B Reviewer', 'role' => 'Consultant physician']]))
        ->assertSee('MCQ reviewers')->assertSee('Dr. B Reviewer');

    AboutDetails::save('', []);
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('team', []));
});
