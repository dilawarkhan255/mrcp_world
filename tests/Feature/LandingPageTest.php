<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\ImportQuestionsFromPdf;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\User;
use App\Support\PublicCache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->exam = Exam::factory()->create(['name' => 'MRCP Part 1', 'slug' => 'mrcp-part-1', 'code' => 'MP1', 'description' => 'Part one questions', 'is_active' => true, 'sort_order' => 1]);
    $this->hiddenExam = Exam::factory()->create(['name' => 'Hidden exam', 'slug' => 'hidden-exam', 'is_active' => false, 'sort_order' => 2]);
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id]);
});

it('shows the landing page to guests', function () {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Welcome')
        ->where('appName', config('app.name'))
        ->has('exams', 1)
        ->has('plans')
        ->missing('histogram')
    );
});

it('sends a signed in student to the dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/dashboard');
});

it('passes only active exams in display order', function () {
    Exam::factory()->create(['name' => 'Second exam', 'slug' => 'second-exam', 'is_active' => true, 'sort_order' => 0]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('exams', 2)
        ->where('exams.0.slug', 'second-exam')
        ->where('exams.1.slug', 'mrcp-part-1')
        ->where('exams.1.code', 'MP1')
        ->where('exams.1.description', 'Part one questions')
    );
});

it('lists the subjects of each exam that have published MCQs', function () {
    $this->category->update(['name' => 'Cardiology', 'sort_order' => 2]);
    $first = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Respiratory', 'sort_order' => 1]);
    $empty = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Empty subject']);
    $unsorted = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Unsorted (PDF import)']);
    foreach ([$this->category, $first, $unsorted] as $index => $category) {
        Question::create(['exam_id' => $this->exam->id, 'category_id' => $category->id, 'code' => 'SUBJ-'.$index, 'body' => 'Q', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    }
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $empty->id, 'code' => 'SUBJ-D', 'body' => 'Q', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => false]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('exams.0.subjects', ['Respiratory', 'Cardiology']));
});

it('counts the published questions of an exam', function () {
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'LAND-1', 'body' => 'Landing question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'LAND-2', 'body' => 'Draft question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => false]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('exams.0.question_count', 1));
});

it('passes only active plans, one group per Qbank', function () {
    Plan::create(['name' => '1 month access', 'duration_days' => 30, 'price' => 2500, 'currency' => 'PKR', 'is_active' => true, 'sort_order' => 1]);
    Plan::create(['name' => 'Hidden plan', 'duration_days' => 60, 'price' => 100, 'currency' => 'PKR', 'is_active' => false]);
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('plans', 1)
        ->where('plans.0.qbank', null)
        ->where('plans.0.plans.0.duration_days', 30)
        ->where('plans.0.plans.0.name', '1 month access')
        ->where('plans.0.plans.0.price', 'PKR 2,500')
        ->where('plans.0.plans.0.amount', '2,500')
        ->where('plans.0.plans.0.currency', 'PKR')
    );
});

it('sends an empty plan list and a placeholder price when no plans exist', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('plans', 0));
    expect(file_get_contents(base_path('resources/js/content/landing.ts')))
        ->toContain('[PRICE]')
        // The landing copy is written; no placeholder paragraphs are left.
        ->not->toContain('[YOUR COPY HERE]');
});

it('serves a sitemap that lists the landing page, the exams and the pricing', function () {
    // An exam's demo is listed once it has a published demo MCQ.
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'MAP-1', 'body' => 'Q', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true]);
    $response = $this->get('/sitemap.xml')->assertOk();
    expect($response->headers->get('content-type'))->toContain('xml');
    expect($response->getContent())
        ->toContain(route('home'))
        ->toContain(route('landing.demo', 'mrcp-part-1'))
        ->toContain(route('legal.terms'))
        ->toContain(route('legal.privacy'))
        // A #fragment is not a page of its own for search engines.
        ->not->toContain('#pricing');
});

it('writes search and preview tags into the first HTML and keeps private pages out of search', function () {
    $home = $this->get('/')->assertOk()->getContent();
    // The brand first and short, as Google shows it; a real favicon for the search result.
    expect($home)->toContain('<title inertia>MRCP World - MRCP Part 1 &amp; Part 2 Question Bank</title>')
        ->toContain('<link rel="icon" href="'.asset('favicon.ico').'" sizes="48x48">')
        ->toContain('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">');
    expect(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(file_get_contents(resource_path('js/content/landing.ts')))->toContain('title: `${APP_NAME} - MRCP Part 1 & Part 2 Question Bank`');
    expect($home)
        ->toContain('<meta name="description" content="Exam-style MCQs for the MRCP Part 1 and MRCP Part 2 written exams')
        ->toContain('" inertia="description">')
        ->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<link rel="canonical" href="'.rtrim(config('app.url'), '/').'/">')
        ->toContain('<meta property="og:title"')->toContain('<meta property="og:image"')
        ->toContain('<script type="application/ld+json">')->toContain('"@type":"Organization"')->toContain('"@type":"WebSite"');

    expect($this->get('/terms')->getContent())->toContain('<title inertia>Terms of use - MRCP World</title>')->toContain('index, follow')
        ->not->toContain('application/ld+json');
    expect($this->get('/exams/mrcp-part-1/demo')->getContent())->toContain('<title inertia>Free MRCP Part 1 demo - practise in the real app | MRCP World</title>');
    expect($this->get('/login')->getContent())->toContain('<meta name="robots" content="noindex, nofollow">');
    expect(file_get_contents(public_path('robots.txt')))->toContain('Sitemap: https://mrcpworld.com/sitemap.xml')->toContain('Disallow: /admin');
});

it('shows the demo questions of an exam to guests and hides the rest', function () {
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-1', 'body' => 'Demo question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Demo explanation', 'is_published' => true, 'is_demo' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'PAID-1', 'body' => 'Paid question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    $this->get('/exams/mrcp-part-1/demo')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('ExamDemo')
        ->has('questions', 1)
        ->where('questions.0.body', 'Demo question')
        // The answer is not on the page until the visitor chooses.
        ->missing('questions.0.correct_option')
        ->missing('questions.0.explanation')
    );
    $this->actingAs(User::factory()->create())->get('/exams/mrcp-part-1/demo')->assertRedirect('/dashboard');
});

it('shows the legal placeholder pages', function () {
    $this->get('/terms')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legal/Terms'));
    $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legal/Privacy'));
});

it('keeps the public pages light when the visitor uses dark mode', function () {
    // Regression: html.dark gave the light landing page dark borders and navy badges.
    expect(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))->toContain('force-light')
        ->and(file_get_contents(resource_path('css/app.css')))->toMatch('/:root,\s*\.force-light\s*\{/');
});

it('uses the logo colours on the landing page instead of navy buttons and bars', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toContain('--teal: #15803d')->not->toContain('--teal: #0b2a6f');
    // The top bar and the footer are no longer navy, so the green Log in button stands out.
    expect(file_get_contents(resource_path('js/components/landing/TopBar.vue')))->not->toContain('bg-ink')
        ->and(file_get_contents(resource_path('js/components/landing/SiteFooter.vue')))->not->toContain('bg-ink');
});

it('shows the terms of use with the owner details from the legal config', function () {
    config(['legal.owner' => 'Example Medical Ltd', 'legal.email' => 'help@example.test', 'legal.governing_law' => 'England and Wales']);

    $this->get('/terms')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Legal/Terms')
        ->where('sections.0.title', 'Who we are')
        ->where('sections.0.body', fn (string $body) => str_contains($body, 'Example Medical Ltd') && str_contains($body, 'help@example.test'))
        ->where('sections.15.body', fn (string $body) => str_contains($body, 'England and Wales'))
        ->has('updated'));
    $this->get('/privacy')->assertInertia(fn (Assert $page) => $page
        ->where('sections.0.body', fn (string $body) => str_contains($body, 'Example Medical Ltd') && ! str_contains($body, ':owner')));
});

it('shows the refund policy with the owner details and links it from the site', function () {
    config(['legal.owner' => 'Example Medical Ltd', 'legal.email' => 'help@example.test', 'legal.governing_law' => 'England and Wales']);

    $this->get('/refund-policy')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Legal/Refunds')
        ->where('sections.0.title', 'One-off payments, no automatic renewal')
        ->where('sections', fn ($sections) => collect($sections)->every(fn (array $s) => ! str_contains($s['body'], ':email') && ! str_contains($s['body'], ':owner')))
        ->where('sections.3.body', fn (string $body) => str_contains($body, 'help@example.test') && str_contains($body, '14 days'))
        ->where('sections.9.body', fn (string $body) => str_contains($body, 'Example Medical Ltd'))
        ->has('updated'));

    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("href: '/refund-policy'")
        ->and(file_get_contents(resource_path('js/pages/Subscription.vue')))->toContain('href="/refund-policy"')
        ->and(file_get_contents(resource_path('js/layouts/auth/AuthSimpleLayout.vue')))->toContain("route('legal.refunds')")
        ->and($this->get('/sitemap.xml')->getContent())->toContain(route('legal.refunds'));
});

it('names the card provider that is on in the terms, privacy notice and refund policy', function () {
    $body = fn (string $url, string $title): string => collect($this->get($url)->viewData('page')['props']['sections'])->firstWhere('title', $title)['body'];
    config(['legal.email' => 'help@example.test']);

    // Stripe.
    config(['services.stripe.secret' => 'sk_test']);
    expect($body('/terms', 'Subscriptions and payment'))->toContain('our payment provider, Stripe')->not->toContain(':payment')
        ->and($body('/privacy', 'Payments'))->toContain('handled by Stripe')
        ->and($body('/refund-policy', 'How the refund is paid'))->toContain('through our payment provider, Stripe');

    // No card provider: the manual wording, with no placeholder left.
    config(['services.stripe.secret' => null]);
    expect($body('/terms', 'Subscriptions and payment'))->toContain('enter your payment reference')->not->toContain(':payment')
        ->and($body('/refund-policy', 'How the refund is paid'))->toStartWith('If you paid another way');
});

it('shows clear placeholders until the owner details are set', function () {
    config(['legal.owner' => '[OWNER OR COMPANY NAME]']);
    $this->get('/terms')->assertInertia(fn (Assert $page) => $page
        ->where('sections.0.body', fn (string $body) => str_contains($body, '[OWNER OR COMPANY NAME]')));
});

it('links the logo to the home page and the sections from every public page', function () {
    $topBar = file_get_contents(resource_path('js/components/landing/TopBar.vue'));
    // The logo goes home; there is no inline login form (students log in after subscribing).
    expect($topBar)->toContain('<a href="/" class="flex shrink-0 items-center"')->not->toContain('href="#top"')
        ->not->toContain('type="password"')->toContain('href="/login"')->toContain('href="/#pricing"')
        ->and(file_get_contents(resource_path('js/content/public-nav.ts')))
        ->toContain("{ label: 'Home', href: '/' }")->not->toContain("label: 'Exams'")->toContain("href: '/#features'")->toContain("href: '/#subjects'")->toContain("href: '/#pricing'")
        ->toContain("href: '/terms'")->toContain("href: '/privacy'")->toContain("href: '/contact'")->toContain("href: '/cookie-settings'");
    // The sections the links point at exist on the landing page.
    expect(file_get_contents(resource_path('js/pages/Welcome.vue')))->not->toContain('FeatureSplit')
        ->and(file_get_contents(resource_path('js/components/landing/WhyUs.vue')))->toContain('id="features"')
        ->and(file_get_contents(resource_path('js/components/landing/ExamGrid.vue')))->toContain('id="subjects"')
        ->and(file_get_contents(resource_path('js/components/landing/PricingPlans.vue')))->toContain('id="pricing"');
});

it('shows a real contact page and cookie list', function () {
    config(['legal.email' => 'help@example.test', 'legal.address' => '1 Example Street', 'services.community.whatsapp_url' => 'https://chat.whatsapp.com/example']);
    $this->get('/contact')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Legal/Contact')->where('email', 'help@example.test')->where('address', '1 Example Street')
        ->where('whatsapp', 'https://chat.whatsapp.com/example'));
    $this->get('/cookie-settings')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Legal/Cookies')->where('sections.0.title', 'Session cookie')
        ->where('summary', fn (string $summary) => ! str_contains($summary, ':service')));
    $this->get('/sitemap.xml')->assertOk()->assertSee(route('contact'), false)->assertDontSee(route('cookie-settings'), false);
});

it('shows the main bank demo questions before the past paper ones, with their mnemonic', function () {
    $paper = PastPaper::create(['exam_id' => $this->exam->id, 'year' => 2025, 'title' => 'Paper 1', 'slug' => 'paper-1', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'past_paper_id' => $paper->id, 'code' => 'DEMO-P', 'body' => 'Paper question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => "**Why A is correct**\n\nBecause.", 'is_published' => true, 'is_demo' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-M', 'body' => 'Bank question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'B', 'mnemonics' => 'Two is **true**.', 'is_published' => true, 'is_demo' => true]);

    $this->get('/exams/mrcp-part-1/demo')->assertInertia(fn (Assert $page) => $page
        ->has('questions', 2)
        ->where('questions.0.body', 'Bank question')
        ->where('questions.0.source', 'Main MCQ bank')
        ->where('questions.1.source', 'Past paper')
        ->where('questions.0.labels.subject', $this->category->name)
    );
    $bank = Question::where('code', 'DEMO-M')->value('id');
    $paperQuestion = Question::where('code', 'DEMO-P')->value('id');
    $this->postJson("/exams/mrcp-part-1/demo/{$bank}/answer", ['choice' => 'B'])->assertOk()
        ->assertJson(['correct_option' => 'B', 'is_correct' => true, 'mnemonics_html' => '<p>Two is <strong>true</strong>.</p>'])
        // The same result a subscriber sees: labels, references and the resources sidebar.
        ->assertJsonStructure(['key_points_html', 'references', 'image_searches', 'resources' => ['textbook', 'atlas', 'web']]);
    $this->postJson("/exams/mrcp-part-1/demo/{$paperQuestion}/answer", ['choice' => 'B'])->assertOk()
        ->assertJson(['correct_option' => 'A', 'is_correct' => false, 'explanation_html' => "<h4 class=\"mw-exp-h mw-exp-h--correct\">Why A is correct</h4>\n<p>Because.</p>"]);
});

it('gives the answer of demo questions only, and only for a real option', function () {
    $demo = Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-1', 'body' => 'Demo question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true]);
    $paid = Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'PAID-1', 'body' => 'Paid question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);

    $this->postJson("/exams/mrcp-part-1/demo/{$paid->id}/answer", ['choice' => 'A'])->assertNotFound();
    $this->postJson("/exams/mrcp-part-1/demo/{$demo->id}/answer", ['choice' => 'E'])->assertUnprocessable();
    $this->postJson("/exams/no-such-exam/demo/{$demo->id}/answer", ['choice' => 'A'])->assertNotFound();
});

it('shows real totals and per-exam numbers on the landing page', function () {
    $paper = PastPaper::create(['exam_id' => $this->exam->id, 'year' => 2025, 'title' => 'Paper 1', 'slug' => 'paper-1', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'ST-1', 'body' => 'One', 'options' => ['A' => 'x', 'B' => 'y'], 'correct_option' => 'A', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'past_paper_id' => $paper->id, 'code' => 'ST-2', 'body' => 'Two', 'options' => ['A' => 'x', 'B' => 'y'], 'correct_option' => 'A', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'ST-3', 'body' => 'Draft', 'options' => ['A' => 'x', 'B' => 'y'], 'correct_option' => 'A', 'is_published' => false]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('stats.questions', 2)
        ->where('stats.papers', 1)
        ->where('stats.paper_questions', 1)
        ->where('exams.0.question_count', 2)
        ->where('exams.0.subject_count', 1)
        ->where('exams.0.paper_count', 1)
        ->where('exams.0.paper_question_count', 1));

    // An MCQ of an unpublished paper is not a past paper MCQ students can open.
    $paper->update(['is_published' => false]);
    PublicCache::flush();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('stats.paper_questions', 0)->where('exams.0.paper_question_count', 0));
});

it('builds the floating WhatsApp chat link from the configured number or the company phone', function () {
    config(['services.community.whatsapp_number' => null, 'services.community.whatsapp_country_code' => '92', 'legal.phone' => '0313 4488339', 'services.community.whatsapp_url' => null]);
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('links.whatsapp_chat', 'https://wa.me/923134488339'));

    config(['services.community.whatsapp_number' => '+44 7700 900123']);
    expect(HandleInertiaRequests::whatsappChat())->toBe('https://wa.me/447700900123');
    config(['services.community.whatsapp_number' => '0044 7700 900123']);
    expect(HandleInertiaRequests::whatsappChat())->toBe('https://wa.me/447700900123');

    // No number: the community group link, else no button.
    config(['services.community.whatsapp_number' => null, 'legal.phone' => '', 'services.community.whatsapp_url' => 'https://chat.whatsapp.com/example']);
    expect(HandleInertiaRequests::whatsappChat())->toBe('https://chat.whatsapp.com/example');
    config(['services.community.whatsapp_url' => null]);
    expect(HandleInertiaRequests::whatsappChat())->toBeNull();
});

it('gives the landing page a theme switch, a WhatsApp button and a back-to-top button', function () {
    expect(file_get_contents(resource_path('js/pages/Welcome.vue')))->toContain('<FloatingActions />')->toContain('allow-dark')
        ->and(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))->toContain(':allow-dark="allowDark"')
        ->and(file_get_contents(resource_path('js/components/landing/TopBar.vue')))->toContain('<ThemeToggle v-if="props.allowDark"')
        ->and(file_get_contents(resource_path('js/components/landing/FloatingActions.vue')))->toContain('Back to top')->not->toContain('whatsapp_chat')
        // One help button: the chat and WhatsApp in one menu (audit 2026-12-31).
        ->and(file_get_contents(resource_path('js/components/landing/HelpChat.vue')))->toContain('whatsapp_chat')->toContain('Ask a question')->toContain('WhatsApp us')
        ->and(file_get_contents(resource_path('js/layouts/PublicLayout.vue')))->toContain('page.props.helpChat || page.props.links?.whatsapp_chat')
        // Exam cards show the exam's name ("MRCP 1"), not a short code.
        ->and(file_get_contents(resource_path('js/components/landing/ExamGrid.vue')))->toContain('{{ badge(exam) }}')->toContain('qbank')
        // The hero shows the real totals (MCQs, past papers, chapters, Image Atlas pictures).
        ->and(file_get_contents(resource_path('js/pages/Welcome.vue')))->toContain('<Hero :demo-slug="demoSlug" :stats="stats" :samples-href="samplesHref" />')
        // Four true promises under the hero buttons, and the exam cards get the real plans for "From £8".
        ->and(file_get_contents(resource_path('js/components/landing/Hero.vue')))->toContain('copy.trust')
        ->and(file_get_contents(resource_path('js/pages/Welcome.vue')))->toContain('<ExamGrid :exams="exams" :plans="plans" />')
        ->and(file_get_contents(resource_path('js/components/landing/Hero.vue')))->toContain('landingCopy.stats.images')->toContain('rounded(figure.value)')->toContain('mw-stats-band')
        // The blue closing banner after the FAQ.
        ->and(file_get_contents(resource_path('js/pages/Welcome.vue')))->toContain('<FinalCta :plans="plans" :demo-slug="demoSlug" />');
});

it('writes the landing page text, FAQ and plans into the first HTML for crawlers', function () {
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'SEO-1', 'body' => 'Q', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true]);
    $plan = Plan::create(['name' => 'Three months', 'duration_days' => 90, 'price' => 8, 'currency' => 'GBP', 'is_active' => true]);
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<div class="mw-prerender">')
        ->toContain('<h1>Revise smarter. Walk into the exam knowing your score.</h1>')
        ->toContain('Frequently asked questions')->toContain('What is in each Qbank?')
        ->toContain('Try free MRCP Part 1 demo questions')
        ->toContain('"@type":"FAQPage"')
        ->toContain('og-image.png')
        // The Inertia page data stays on the same element, so the app still starts.
        ->toContain('<div id="app" data-page="');
});

it('describes each Qbank on sale as a product with its real plans', function () {
    $qbank = Qbank::create(['name' => 'Test Qbank', 'slug' => 'test-qbank', 'description' => 'MRCP 1', 'is_active' => true, 'sort_order' => 1]);
    Plan::create(['name' => 'Three months', 'qbank_id' => $qbank->id, 'duration_days' => 90, 'price' => 8, 'currency' => 'GBP', 'is_active' => true]);

    expect($this->get('/')->getContent())->toContain('"@type":"Product"')->toContain('"name":"Test Qbank (MRCP 1)"')
        ->toContain('"price":"8.00"')->toContain('"priceCurrency":"GBP"');
});

it('writes the text of the demo, legal and contact pages into the first HTML', function () {
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'SEO-D', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true, 'body' => 'A **demo** stem about asthma']);

    expect($this->get('/exams/mrcp-part-1/demo')->getContent())->toContain('<h1>Free MRCP Part 1 demo</h1>')->toContain('A demo stem about asthma')
        ->and($this->get('/terms')->getContent())->toContain('<h1>Terms of use</h1>')
        ->and($this->get('/contact')->getContent())->toContain('<h1>Contact '.config('app.name').'</h1>');
    // App pages keep the plain Inertia element.
    expect($this->get('/login')->getContent())->not->toContain('mw-prerender"><');
});

it('serves llms.txt with the real totals, exams and plans', function () {
    foreach ([1, 2, 3] as $n) {
        Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'SEO-L'.$n, 'body' => 'Q', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    }
    Plan::create(['name' => 'Three months', 'duration_days' => 90, 'price' => 8, 'currency' => 'GBP', 'is_active' => true]);

    $response = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    expect($response->getContent())->toStartWith('# '.config('app.name'))
        ->toContain('3 exam-style MCQs')->toContain('### MRCP Part 1')->toContain('/exams/mrcp-part-1/demo')
        ->toContain('3 months £8')->toContain('**Can I try it before paying?**');
});

it('shows the demo questions with a picture first', function () {
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-TXT', 'body' => 'Text question', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-ECG', 'body' => "ECG question\n\n![ECG](/storage/question-diagrams/".str_repeat('c', 40).'.svg)', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true, 'is_demo' => true]);

    $this->get('/exams/mrcp-part-1/demo')->assertInertia(fn (Assert $page) => $page
        ->where('questions.0.body', fn (string $body): bool => str_starts_with($body, 'ECG question'))
        ->where('questions.1.body', 'Text question'));
});

it('lists the hero promises in the server HTML', function () {
    $this->get('/')->assertSee('Secure card payment by Stripe')->assertDontSee('Explanations cite NICE and WHO guidance');
});

it('shows a real free-demo MCQ with its answer and the start of its explanation', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('sample', null));

    $make = fn (string $code, array $extra) => Question::create(array_merge([
        'exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => $code, 'is_published' => true,
        'body' => 'A case for '.$code, 'options' => ['A' => 'First', 'B' => 'Second'], 'correct_option' => 'B',
    ], $extra));
    // Not in the demo: never shown, however good its explanation.
    $make('HIDDEN', ['is_demo' => false, 'explanation' => 'Hidden NICE explanation. Why the other options are wrong.', 'references' => [['source' => 'NICE', 'title' => 'NICE NG1']]]);
    $make('PLAIN', ['is_demo' => true, 'explanation' => 'A plain explanation.']);
    $best = $make('BEST', ['is_demo' => true,
        'explanation' => "The answer is B because of the guidance.\n\n**Why the other options are wrong**\n\n- **A. First**: not this one.\n\n**Summary table**\n\n| a | b |\n| --- | --- |\n| 1 | 2 |",
        'references' => [['source' => 'NICE', 'title' => 'NICE CG150 Headaches in over 12s'], ['source' => 'Other', 'title' => '']]]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('sample.id', $best->id)
        ->where('sample.correct_option', 'B')
        ->where('sample.options', ['A' => 'First', 'B' => 'Second'])
        ->where('sample.more', true)
        ->where('sample.references', [['source' => 'NICE', 'title' => 'NICE CG150 Headaches in over 12s', 'url' => null, 'year' => null]])
        ->where('sample.explanation_html', fn (string $html): bool => str_contains($html, 'because of the guidance') && str_contains($html, 'not this one') && ! str_contains($html, 'Summary table') && ! str_contains($html, '<table')));
    // The server HTML carries it too; the hidden MCQ's explanation never appears.
    $this->get('/')->assertSee('NICE CG150 Headaches in over 12s')->assertDontSee('Hidden NICE explanation');
});

it('keeps the search title and description after Vue starts, and keeps forms out of Google', function () {
    // The public pages get the server's title and description as a shared prop (components/SeoHead.vue),
    // so the title Google reads after the JavaScript is the one written for search, with one description.
    $this->get('/terms')->assertInertia(fn (Assert $page) => $page->where('seo.title', 'Terms of use - MRCP World')
        ->where('seo.description', fn (string $text) => str_contains($text, 'terms that apply')));
    $this->get('/exams/mrcp-part-1/demo')->assertInertia(fn (Assert $page) => $page
        ->where('seo.title', 'Free MRCP Part 1 demo - practise in the real app | MRCP World'));
    foreach (['pages/Welcome.vue', 'pages/ExamPage.vue', 'pages/ExamDemo.vue', 'pages/Legal/About.vue', 'pages/Legal/Contact.vue', 'pages/Legal/HowToSubscribe.vue', 'components/legal/LegalDocument.vue'] as $file) {
        expect(file_get_contents(resource_path('js/'.$file)))->toContain('<SeoHead')->not->toContain('<Head');
    }
    expect(file_get_contents(resource_path('js/components/SeoHead.vue')))->toContain('head-key="description"');

    // The sign-up form and the cookie page are not search results (Google listed /register?exam=mrcp2).
    expect($this->get('/register?exam=mrcp-part-2-written')->getContent())->toContain('<meta name="robots" content="noindex, nofollow">');
    expect($this->get('/cookie-settings')->getContent())->toContain('<meta name="robots" content="noindex, nofollow">')
        ->toContain('<title inertia>Cookie settings - MRCP World</title>');
    $this->get('/sitemap.xml')->assertOk()->assertDontSee(route('register'), false)->assertSee(route('about'), false);
});

it('says each thing once on the home page', function () {
    // The visible text (the server HTML inside #app), not the meta tags.
    $html = (string) strstr((string) $this->get('/')->assertOk()->getContent(), '<div class="mw-prerender">');

    // One "how" section (How to subscribe), no feature splits, the plan cards named once.
    expect($html)->not->toContain('From your first free question to exam day')
        ->not->toContain('A textbook that follows the syllabus')
        ->not->toContain('How long does a subscription last?')
        ->not->toContain('MRCP 1 is in the MRCP 1 Qbank')
        ->and(substr_count($html, 'NICE and WHO'))->toBeLessThanOrEqual(2);
});

it('lists only subjects with a main-bank MCQ, not one that holds a past paper alone', function () {
    $paper = PastPaper::create(['exam_id' => $this->exam->id, 'title' => 'MRCP 1 September 2026', 'slug' => 'sept-2026', 'year' => 2026, 'is_published' => true]);
    $cardiology = Category::create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology-main']);
    $paperOnly = Category::create(['exam_id' => $this->exam->id, 'name' => 'MRCP 1 September 2026 past paper', 'slug' => 'sept-2026-subject']);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $cardiology->id, 'code' => 'MAIN-1', 'body' => 'Q', 'options' => ['A' => 'a', 'B' => 'b'], 'correct_option' => 'A', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $paperOnly->id, 'past_paper_id' => $paper->id, 'code' => 'PAPER-1', 'body' => 'Q', 'options' => ['A' => 'a', 'B' => 'b'], 'correct_option' => 'A', 'is_published' => true]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('exams.0.subjects', ['Cardiology'])
        ->where('exams.0.subject_count', 1)
        // The paper's MCQs still count in the totals.
        ->where('exams.0.question_count', 2));
    expect($this->get('/llms.txt')->getContent())->toContain('in 1 subjects: Cardiology')->not->toContain('September 2026 past paper');
});

it('leaves hidden subjects (test subjects, the upload bin) out of every list and count', function () {
    $test = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Dummy MCQs (local test)', 'slug' => 'dummy', 'is_hidden' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'HS-1', 'body' => 'Real', 'options' => ['A' => 'x', 'B' => 'y'], 'correct_option' => 'A', 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $test->id, 'code' => 'HS-2', 'body' => 'Test', 'options' => ['A' => 'x', 'B' => 'y'], 'correct_option' => 'A', 'is_published' => true]);

    expect(Question::published()->pluck('code')->all())->toBe(['HS-1'])
        ->and(Category::shown()->pluck('id')->all())->not->toContain($test->id);
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('stats.questions', 1)
        ->where('exams.0.question_count', 1)
        ->where('exams.0.subject_count', 1)
        ->where('exams.0.subjects', [$this->category->name]));
    expect($this->get('/llms.txt')->getContent())->not->toContain('Dummy MCQs');

    // The new PDF upload bin starts hidden.
    expect((new ReflectionClass(ImportQuestionsFromPdf::class))->getFileName())->toBeFile()
        ->and(file_get_contents((new ReflectionClass(ImportQuestionsFromPdf::class))->getFileName()))->toContain("'Unsorted (PDF import)', 'is_hidden' => true");
});
