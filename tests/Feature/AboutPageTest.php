<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Services\HelpChat;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(ExamSeeder::class);
});

it('shows the About us page with real totals, the exams and the contact email', function () {
    config(['legal.email' => 'hello@example.test']);
    $exam = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    $category = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    Question::create(['exam_id' => $exam->contentId(), 'category_id' => $category->id, 'code' => 'ABOUT-1', 'is_published' => true,
        'body' => 'Case', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Because.']);

    $this->get('/about')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/About')
            ->where('stats.questions', 1)
            ->where('exams.0.name', $exam->name)
            ->where('exams.0.questions', 1)
            ->where('email', 'hello@example.test'));

    // Text for search engines in the first HTML, an indexable page in the sitemap.

    $html = $this->get('/about')->getContent();
    expect($html)->toContain('is an online question bank for the MRCP Part 1 and MRCP Part 2')
        ->toContain('1 MCQs with full explanations')
        ->toContain('<title inertia>About us - ')
        ->toContain('index, follow');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('about'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'About us', href: '/about' }");
});

it('shows how to subscribe in four steps, with the real plans, linked from the top bar and the sign-up page', function () {
    $this->seed(PlanSeeder::class);

    $this->get('/how-to-subscribe')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/HowToSubscribe')->has('plans', 2)->where('demoSlug', fn ($slug) => is_string($slug)));
    $html = $this->get('/how-to-subscribe')->getContent();
    expect($html)->toContain('<title inertia>How to subscribe - ')->toContain('Confirm your email')->toContain('3 months for £8')->toContain('index, follow');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('how-to-subscribe'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'How to buy', href: '/how-to-subscribe' }")->toContain("{ label: 'About', href: '/about' }")->not->toContain("{ label: 'FAQ'")
        // Only the cards we know are on.
        ->and(file_get_contents(resource_path('js/components/PaymentMethods.vue')))->toContain('<AcceptedCards')->not->toContain("'American Express'")
        ->and(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')))->toContain('<JourneySkeleton />')
        ->and(file_get_contents(resource_path('js/pages/auth/Register.vue')))->toContain('/how-to-subscribe')
        ->and(file_get_contents(resource_path('js/pages/Welcome.vue')))->toContain('<SubscribeSteps :plans="plans" />');
});

it('names the owner in the Terms, the Privacy notice, the Refund policy and the About page', function () {
    config(['legal.owner' => 'MRCPWORLD LTD, a company registered in England and Wales (company number 1)', 'legal.owner_person' => 'Dr. Tanveer Ahmed']);

    $this->get('/terms')->assertInertia(fn (Assert $page) => $page->where('sections.0.body', fn (string $body) => str_contains($body, 'run by MRCPWORLD LTD') && str_contains($body, 'The owner is Dr. Tanveer Ahmed.')));
    $this->get('/privacy')->assertInertia(fn (Assert $page) => $page->where('sections.0.title', 'Who is responsible')
        ->where('sections.0.body', fn (string $body) => str_contains($body, 'The owner is Dr. Tanveer Ahmed.')));
    expect($this->get('/refund-policy')->getContent())->toContain('The owner is Dr. Tanveer Ahmed.');
    $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('owner', ['person' => 'Dr. Tanveer Ahmed', 'company' => 'MRCPWORLD LTD']));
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
        // How to subscribe: the journey already shows the existing-account road and Contact us.
        ->and(substr_count(file_get_contents(resource_path('js/pages/Legal/HowToSubscribe.vue')), 'Already have an account?'))->toBe(0)
        ->and(file_get_contents(resource_path('js/pages/Legal/About.vue')))->not->toContain('Every MCQ has a full explanation')
        ->and($this->get('/secure-payment')->getContent())->toContain('You press the payment button');
});
