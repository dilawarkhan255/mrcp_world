<?php

use App\Mail\PaymentAlert;
use App\Mail\SubscriptionActivated;
use App\Models\Exam;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\ReferralReward;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Referrals;
use App\Services\StripeCheckout;
use App\Services\SubscriptionService;
use App\Support\CurrentExam;
use App\Support\PaymentAlerts;
use App\Support\PurchaseWelcome;
use App\Support\StripeWebhookHealth;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/** Stripe's API replaced by an in-memory one; the webhook signature check stays real. */
class FakeStripeCheckout extends StripeCheckout
{
    /** @var list<array<string, mixed>> */
    public array $created = [];

    /** @var array<string, array<string, mixed>> */
    public array $sessions = [];

    protected function createSession(array $params): array
    {
        $this->created[] = $params;
        $id = 'cs_test_'.count($this->created);

        return ['id' => $id, 'url' => 'https://checkout.stripe.com/c/pay/'.$id];
    }

    protected function retrieveSession(string $sessionId): array
    {
        return $this->sessions[$sessionId] ?? ['id' => $sessionId, 'payment_status' => 'unpaid'];
    }
}

const WEBHOOK_SECRET = 'whsec_test_secret';

/** Posts a webhook event signed the way Stripe signs it. */
function stripeWebhook(string $type, array $session, ?string $secret = null): TestResponse
{
    $payload = json_encode(['id' => 'evt_test', 'object' => 'event', 'type' => $type, 'data' => ['object' => ['object' => 'checkout.session', ...$session]]], JSON_THROW_ON_ERROR);
    $time = time();
    $signature = 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$payload, $secret ?? WEBHOOK_SECRET);

    return test()->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload);
}

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    config(['services.stripe.secret' => 'sk_test_fake', 'services.stripe.webhook_secret' => WEBHOOK_SECRET]);
    $this->stripe = new FakeStripeCheckout(app(SubscriptionService::class));
    $this->app->instance(StripeCheckout::class, $this->stripe);
    $this->qbank1 = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $this->threeMonths = $this->qbank1->plans()->where('duration_days', 90)->firstOrFail();
    $this->fiveMonths = $this->qbank1->plans()->where('duration_days', 150)->firstOrFail();
});

it('refuses a purchase until the student accepts immediate access, and records when they did', function () {
    $student = User::factory()->create();

    // Card payment without the box: no Stripe session, no subscription row.
    $this->actingAs($student)->post('/subscription/checkout', ['plan_id' => $this->threeMonths->id])->assertSessionHasErrors('immediate_access');
    $this->post('/subscription/checkout', ['plan_id' => $this->threeMonths->id, 'immediate_access' => false])->assertSessionHasErrors('immediate_access');
    expect($this->stripe->created)->toBeEmpty()->and(Subscription::count())->toBe(0);

    // Manual request without the box.
    $this->post('/subscription', ['plan_id' => $this->threeMonths->id, 'payment_reference' => 'TXN-1'])->assertSessionHasErrors('immediate_access');
    expect(Subscription::count())->toBe(0);

    // Registration without the box creates no account.
    auth()->logout();
    $this->post('/register', ['name' => 'No Consent', 'email' => 'noconsent@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'plan_id' => $this->threeMonths->id])
        ->assertSessionHasErrors('immediate_access');
    expect(User::where('email', 'noconsent@example.com')->exists())->toBeFalse();

    // With the box: the time is saved on the row, for card and manual purchases.
    $this->freezeSecond();
    $this->actingAs($student)->post('/subscription/checkout', ['plan_id' => $this->threeMonths->id, 'immediate_access' => true]);
    expect(Subscription::where('payment_provider', Subscription::PROVIDER_STRIPE)->firstOrFail()->immediate_access_accepted_at?->equalTo(now()))->toBeTrue();
    config(['services.stripe.secret' => null]);
    $other = Qbank::where('slug', 'qbank-2')->firstOrFail()->plans()->firstOrFail();
    $this->post('/subscription', ['plan_id' => $other->id, 'payment_reference' => 'TXN-2', 'immediate_access' => true])->assertSessionHas('status');
    expect(Subscription::where('status', Subscription::STATUS_PENDING)->firstOrFail()->immediate_access_accepted_at?->equalTo(now()))->toBeTrue();

    // The pages show the box.
    $page = file_get_contents(resource_path('js/pages/Subscription.vue'));
    // Shop layout: one card per Qbank with its own plans on the left, the order summary on the right with the consent right
    // above the one payment button; a left or cancelled payment is a short note above the summary.
    expect(strpos($page, 'id="pick-qbank"'))->toBeLessThan(strpos($page, 'id="order-summary"'))
        ->and(strpos($page, 'id="consent"'))->toBeGreaterThan(strpos($page, 'id="order-summary"'))
        ->and(strpos($page, 'id="consent"'))->toBeLessThan(strpos($page, '@click="payByCard"'))
        ->and($page)->toContain("'Payment cancelled'")->toContain("'Payment not finished'")->not->toContain('PaymentTrust');
    expect(file_get_contents(resource_path('js/pages/Subscription.vue')))->toContain('<ImmediateAccessConsent')
        ->and(file_get_contents(resource_path('js/pages/auth/Register.vue')))->toContain('<ImmediateAccessConsent');
});

it('creates the account and sends a new student straight to Stripe Checkout', function () {
    $response = $this->post('/register', ['immediate_access' => true,
        'name' => 'Card Student', 'email' => 'card@example.test', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $this->threeMonths->id,
    ]);

    $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
    $user = User::where('email', 'card@example.test')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    $subscription = Subscription::where('user_id', $user->id)->firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_CHECKOUT)
        ->and($subscription->payment_provider)->toBe('stripe')
        ->and($subscription->amount)->toBe('8.00')
        ->and($subscription->stripe_session_id)->toBe('cs_test_1')
        ->and(app(SubscriptionService::class)->hasAccess($user, $this->qbank1->id))->toBeFalse();

    $params = $this->stripe->created[0];
    expect($params['mode'])->toBe('payment')
        ->and($params['customer_email'])->toBe('card@example.test')
        ->and($params['client_reference_id'])->toBe((string) $subscription->id)
        ->and($params['line_items'][0]['price_data']['currency'])->toBe('gbp')
        ->and($params['line_items'][0]['price_data']['unit_amount'])->toBe(800)
        ->and($params['line_items'][0]['price_data']['product_data']['name'])->toBe('MRCP 1 Qbank — 3 months')
        ->and($params['success_url'])->toContain('/subscription/checkout/success?session_id={CHECKOUT_SESSION_ID}');
});

it('opens the Qbank when Stripe confirms the payment, once', function () {
    $student = User::factory()->unverified()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->fiveMonths->id])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
    $this->app['auth']->forgetGuards();

    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 1200, 'currency' => 'gbp', 'payment_intent' => 'pi_123'])
        ->assertOk();

    $subscription = Subscription::where('user_id', $student->id)->firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($subscription->activated_by)->toBeNull()
        ->and($subscription->paid_at)->not->toBeNull()
        ->and($subscription->payment_reference)->toBe('pi_123')
        ->and($subscription->ends_at->diffInDays($subscription->starts_at, true))->toEqualWithDelta(150, 0.01)
        ->and(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeTrue();

    // Stripe may send the same event again: nothing changes.
    $endsAt = $subscription->ends_at;
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 1200, 'currency' => 'gbp'])->assertOk();
    expect($subscription->fresh()->ends_at->equalTo($endsAt))->toBeTrue();
});

it('refuses a webhook with a wrong signature', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);

    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp'], 'whsec_wrong')
        ->assertStatus(400);
    expect(Subscription::firstOrFail()->status)->toBe(Subscription::STATUS_CHECKOUT);
});

it('does not open access when the paid amount does not match the plan', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);

    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 100, 'currency' => 'gbp'])->assertOk();
    $subscription = Subscription::firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_CHECKOUT)->and($subscription->admin_note)->toContain('did not match');
});

it('checks the payment with Stripe when the student comes back', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);

    // Not paid yet: the student waits on the subscription page.
    $this->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/subscription');
    expect(Subscription::firstOrFail()->status)->toBe(Subscription::STATUS_CHECKOUT);

    $this->stripe->sessions['cs_test_1'] = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_9'];
    $this->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/dashboard')->assertSessionHas('status');
    expect(Subscription::firstOrFail()->isCurrent())->toBeTrue();

    // Another student cannot use someone else's session.
    $this->actingAs(User::factory()->create())->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/subscription');
});

it('reuses an unfinished card payment and closes it when Checkout expires', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    $this->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->fiveMonths->id]);

    expect(Subscription::count())->toBe(1);
    $subscription = Subscription::firstOrFail();
    expect($subscription->amount)->toBe('12.00')->and($subscription->stripe_session_id)->toBe('cs_test_2');

    stripeWebhook('checkout.session.expired', ['id' => 'cs_test_2', 'payment_status' => 'unpaid'])->assertOk();
    expect($subscription->fresh()->status)->toBe(Subscription::STATUS_CANCELLED);
});

it('shows card payment on the pages and keeps the manual request when Stripe is off', function () {
    $student = User::factory()->unverified()->create();
    // The subscription page works before the email is verified, so a new student can pay.
    $this->actingAs($student)->get('/subscription?checkout=cancelled')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('payments.card', true)->where('checkoutCancelled', true));

    config(['services.stripe.secret' => null]);
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('payments.card', false));
    $this->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id])->assertNotFound();
    auth()->logout();
    $this->post('/register', ['immediate_access' => true,
        'name' => 'Manual', 'email' => 'manual@example.test', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $this->threeMonths->id,
    ])->assertSessionHasErrors('payment_reference');
});

it('ignores a plan that is not on sale', function () {
    $this->threeMonths->update(['is_active' => false]);
    $this->actingAs(User::factory()->create())->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id])->assertSessionHasErrors('plan_id');
    expect(Plan::whereKey($this->threeMonths->id)->value('is_active'))->toBeFalse()->and(Subscription::count())->toBe(0);
});

/** A student who paid the 3-month plan by card (pi_paid). */
function paidByCard(object $test): User
{
    $student = User::factory()->create();
    $test->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $test->threeMonths->id]);
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_paid'])->assertOk();
    expect(app(SubscriptionService::class)->hasAccess($student, $test->qbank1->id))->toBeTrue();

    return $student;
}

it('closes the access automatically when the payment is fully refunded in Stripe', function () {
    $student = paidByCard($this);

    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_paid', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp'])
        ->assertOk();

    $subscription = Subscription::firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_CANCELLED)
        ->and($subscription->admin_note)->toContain('Refunded in Stripe (8.00 GBP)')
        ->and(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeFalse()
        ->and($student->notifications()->where('data->title', 'Your payment was refunded')->count())->toBe(1);

    // The same event again changes nothing and sends no second notice.
    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_paid', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp'])
        ->assertOk();
    expect($student->notifications()->where('data->title', 'Your payment was refunded')->count())->toBe(1);
});

it('keeps the access on a partial refund and leaves a note for an admin', function () {
    $student = paidByCard($this);

    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_paid', 'amount' => 800, 'amount_refunded' => 300, 'refunded' => false, 'currency' => 'gbp'])
        ->assertOk();

    $subscription = Subscription::firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($subscription->admin_note)->toContain('Partly refunded in Stripe (3.00 GBP)')
        ->and(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeTrue();
});

it('ignores a refund of a payment that is not ours', function () {
    $student = paidByCard($this);

    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_9', 'payment_intent' => 'pi_other', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp'])
        ->assertOk();
    expect(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeTrue();
});

it('never opens access when the refund arrives before the payment is confirmed', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);

    // Stripe sends the refund first…
    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_early', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp'])
        ->assertOk();
    expect(Subscription::firstOrFail()->status)->toBe(Subscription::STATUS_CHECKOUT);

    // …then the payment confirmation: the subscription is closed, not opened.
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_early'])
        ->assertOk();

    $subscription = Subscription::firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_CANCELLED)
        ->and($subscription->starts_at)->toBeNull()
        ->and($subscription->admin_note)->toContain('before the payment was confirmed')
        ->and(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeFalse()
        ->and($student->notifications()->where('data->title', 'Your subscription is active')->count())->toBe(0)
        ->and($student->notifications()->where('data->title', 'Your payment was refunded')->count())->toBe(1);

    // The student coming back from Checkout does not open it either.
    $this->stripe->sessions['cs_test_1'] = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_early'];
    $this->actingAs($student)->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/subscription');
    expect(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeFalse();
});

it('opens access with a note when a partial refund arrives before the payment is confirmed', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);

    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_part', 'amount' => 800, 'amount_refunded' => 200, 'refunded' => false, 'currency' => 'gbp']);
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_part']);

    $subscription = Subscription::firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($subscription->admin_note)->toContain('Partly refunded in Stripe (2.00 GBP)')
        ->and(app(SubscriptionService::class)->hasAccess($student, $this->qbank1->id))->toBeTrue();

    // Refunding the rest later closes it.
    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_part', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp']);
    expect($subscription->fresh()->status)->toBe(Subscription::STATUS_CANCELLED)
        ->and(DB::table('stripe_refunds')->where('payment_intent', 'pi_part')->value('fully_refunded'))->toBeTruthy();
});

it('explains the webhook address when it is opened in a browser', function () {
    config(['services.stripe.secret' => null, 'services.stripe.webhook_secret' => null]);
    $this->get('/stripe/webhook')->assertOk()
        ->assertSee('receives payment events from Stripe')
        ->assertDontSee('sk_test')->assertDontSee('whsec');
});

it('logs every signed webhook event for the admins, and counts the retries of the same event', function () {
    stripeWebhook('checkout.session.expired', ['id' => 'cs_test_gone'])->assertOk();
    stripeWebhook('checkout.session.expired', ['id' => 'cs_test_gone'])->assertOk();
    $event = StripeEvent::where('event_id', 'evt_test')->firstOrFail();
    expect($event->type)->toBe('checkout.session.expired')
        ->and($event->status)->toBe(StripeEvent::STATUS_PROCESSED)
        ->and($event->object_id)->toBe('cs_test_gone')
        ->and($event->attempts)->toBe(2);

    // A badly signed request changes nothing in that row; it gets its own "rejected" row.
    stripeWebhook('checkout.session.expired', ['id' => 'cs_x'], 'whsec_wrong')->assertStatus(400);
    expect($event->fresh()->attempts)->toBe(2)
        ->and(StripeEvent::where('status', StripeEvent::STATUS_REJECTED)->count())->toBe(1);
});

it('logs a delivery with a wrong signature as rejected, but never junk requests', function () {
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_9', 'payment_status' => 'paid'], 'whsec_wrong')->assertStatus(400);

    $rejected = StripeEvent::firstOrFail();
    expect($rejected->status)->toBe(StripeEvent::STATUS_REJECTED)
        ->and($rejected->event_id)->toBe('rejected:evt_test')
        ->and($rejected->type)->toBe('checkout.session.completed')
        ->and($rejected->object_id)->toBe('cs_test_9')
        ->and($rejected->message)->toContain('STRIPE_WEBHOOK_SECRET');

    // A body that is not a Stripe event is answered 400 and not logged.
    $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't=1,v1=x', 'CONTENT_TYPE' => 'application/json'], '{"hello":"world"}')->assertStatus(400);
    expect(StripeEvent::count())->toBe(1);
});

it('tells the admins whether the webhook works', function () {
    expect(StripeWebhookHealth::check()['state'])->toBe(StripeWebhookHealth::WAITING);

    // The admin's own test event does not count as an event from Stripe.
    [$payload, $signature] = StripeWebhookHealth::signedTestEvent(WEBHOOK_SECRET);
    $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();
    expect(StripeEvent::firstOrFail()->type)->toBe(StripeEvent::TEST_TYPE)
        ->and(StripeWebhookHealth::check()['state'])->toBe(StripeWebhookHealth::WAITING)
        ->and(StripeWebhookHealth::check()['last_test'])->not->toBeNull();

    stripeWebhook('checkout.session.expired', ['id' => 'cs_unknown']);
    expect(StripeWebhookHealth::check()['state'])->toBe(StripeWebhookHealth::WORKING);

    $this->travel(1)->minutes();
    stripeWebhook('checkout.session.expired', ['id' => 'cs_unknown'], 'whsec_wrong');
    expect(StripeWebhookHealth::check()['state'])->toBe(StripeWebhookHealth::REJECTED);

    config(['services.stripe.webhook_secret' => null]);
    expect(StripeWebhookHealth::check()['state'])->toBe(StripeWebhookHealth::OFF);
});

it('sends the test event to the webhook URL and reports the answer', function () {
    Http::fake(['*/stripe/webhook' => Http::sequence()->push(['received' => true])->push('Forbidden', 403)]);
    expect(StripeWebhookHealth::sendTest())->toMatchArray(['ok' => true]);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/stripe/webhook')
        && str_starts_with($request->header('Stripe-Signature')[0] ?? '', 't=')
        && str_contains($request->body(), StripeEvent::TEST_TYPE));

    expect(StripeWebhookHealth::sendTest())->toMatchArray(['ok' => false]);
});

it('opens the bought Qbank after payment, not the demo of the exam selected before', function () {
    $qbank2 = Qbank::where('slug', 'qbank-2')->firstOrFail();
    $plan = $qbank2->plans()->where('duration_days', 90)->firstOrFail();
    $exam2 = Exam::where('qbank_id', $qbank2->id)->where('is_active', true)->orderBy('sort_order')->firstOrFail();
    $first = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    expect($first->qbank_id)->not->toBe($qbank2->id);

    $student = User::factory()->create();
    $this->actingAs($student)->withSession(['exam_id' => $first->id])
        ->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $plan->id]);
    $this->stripe->sessions['cs_test_1'] = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => (int) round($plan->price * 100), 'currency' => strtolower($plan->currency), 'payment_intent' => 'pi_q2'];

    $this->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/dashboard')->assertSessionHas('exam_id', $exam2->id);
    expect($student->fresh()->last_exam_id)->toBe($exam2->id);
});

it('selects an exam of a bought Qbank when the student has chosen none', function () {
    $qbank2 = Qbank::where('slug', 'qbank-2')->firstOrFail();
    $exam2 = Exam::where('qbank_id', $qbank2->id)->where('is_active', true)->orderBy('sort_order')->firstOrFail();
    $student = User::factory()->create();
    // Paid through the webhook only: nothing in the session, nothing remembered on the account.
    app(SubscriptionService::class)->activate(Subscription::create([
        'user_id' => $student->id, 'qbank_id' => $qbank2->id, 'plan_id' => $qbank2->plans()->firstOrFail()->id,
        'status' => Subscription::STATUS_PENDING, 'amount' => 8, 'currency' => 'GBP',
    ]), null);

    $request = Request::create('/dashboard');
    $request->setLaravelSession(app('session.store'));
    $request->setUserResolver(fn () => $student);
    expect(CurrentExam::selected($request)->id)->toBe($exam2->id)
        ->and(CurrentExam::hasAccess($request))->toBeTrue();
});

it('emails the site owners about a card payment and a refund, once each, and the student a welcome', function () {
    Mail::fake();
    config(['legal.email' => 'owner@example.test', 'mail.payment_alerts' => ' Partner@Example.test , owner@example.test, not-an-email ']);
    expect(PaymentAlerts::recipients())->toBe(['owner@example.test', 'partner@example.test']);

    $student = paidByCard($this);
    // Stripe may send the confirmation again: no second email.
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_paid'])->assertOk();

    Mail::assertQueued(PaymentAlert::class, 2);
    Mail::assertQueued(PaymentAlert::class, fn (PaymentAlert $mail): bool => $mail->hasTo('partner@example.test')
        && $mail->headline === 'New card payment' && str_contains($mail->render(), $student->email) && str_contains($mail->render(), '£8'));
    Mail::assertQueued(SubscriptionActivated::class, 1);

    stripeWebhook('charge.refunded', ['object' => 'charge', 'id' => 'ch_1', 'payment_intent' => 'pi_paid', 'amount' => 800, 'amount_refunded' => 800, 'refunded' => true, 'currency' => 'gbp'])->assertOk();
    Mail::assertQueued(PaymentAlert::class, fn (PaymentAlert $mail): bool => $mail->headline === 'Card payment refunded' && $mail->hasTo('owner@example.test'));
    Mail::assertQueued(PaymentAlert::class, 4);
});

it('emails the site owners when a student asks for a manual subscription', function () {
    config(['services.stripe.secret' => null]);
    Mail::fake();
    config(['legal.email' => 'owner@example.test', 'mail.payment_alerts' => '']);
    $student = User::factory()->create();

    $this->actingAs($student)->post('/subscription', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id, 'payment_reference' => 'TXN-1'])->assertSessionHas('status');

    Mail::assertQueued(PaymentAlert::class, fn (PaymentAlert $mail): bool => $mail->hasTo('owner@example.test')
        && $mail->headline === 'New subscription request' && str_contains($mail->render(), 'TXN-1'));
});

it('welcomes the student once after paying, with the Qbank, the end date and its real totals', function () {
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    $this->stripe->sessions['cs_test_1'] = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_w'];

    $this->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/dashboard')
        ->assertSessionHas(PurchaseWelcome::SESSION_KEY, fn (array $welcome): bool => $welcome['qbank'] === $this->qbank1->name && $welcome['plan'] === '3 months'
            && $welcome['ends_at'] === Subscription::firstOrFail()->ends_at->toFormattedDateString() && array_keys($welcome['stats']) === ['questions', 'papers', 'sets', 'chapters', 'images']);

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('flash.welcome.qbank', $this->qbank1->name));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('flash.welcome', null));
});

it('keeps the welcome for a new student who must confirm the email first, then shows it once', function () {
    $student = User::factory()->unverified()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    $this->stripe->sessions['cs_test_1'] = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_v'];

    $this->get('/subscription/checkout/success?session_id=cs_test_1')->assertRedirect('/dashboard');
    // The app waits for the email: the welcome is not used up on the way.
    $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk();
    expect(session(PurchaseWelcome::SESSION_KEY))->not->toBeNull();

    $student->markEmailAsVerified();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('flash.welcome.qbank', $this->qbank1->name));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('flash.welcome', null));
});

it('offers discount codes on the Stripe page and keeps what a discounted payment really paid', function () {
    Mail::fake();
    // Its own alert address, so the test does not depend on the .env of the machine (CI has none).
    config(['legal.email' => 'owner@example.test', 'mail.payment_alerts' => '']);
    $student = User::factory()->create();
    $this->actingAs($student)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    expect($this->stripe->created[0]['allow_promotion_codes'])->toBeTrue();
    $this->app['auth']->forgetGuards();

    // £8 before the code, £2 off: the plan price still matches, the row keeps the £6 paid.
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_subtotal' => 800, 'amount_total' => 600,
        'total_details' => ['amount_discount' => 200], 'discounts' => [['promotion_code' => 'promo_123']], 'currency' => 'gbp', 'payment_intent' => 'pi_disc'])->assertOk();

    $subscription = Subscription::where('user_id', $student->id)->firstOrFail();
    expect($subscription->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($subscription->amount)->toBe('6.00')
        ->and($subscription->discount_amount)->toBe('2.00')
        ->and($subscription->promotion_code)->toBe('promo_123');
    Mail::assertQueued(PaymentAlert::class, fn (PaymentAlert $mail): bool => str_contains($mail->note, 'with a discount code of 2.00 GBP'));
});

it('accepts a 100% discount code but refuses a session whose price before the discount was changed', function () {
    $free = User::factory()->create();
    $this->actingAs($free)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    $other = User::factory()->create();
    $this->actingAs($other)->post('/subscription/checkout', ['immediate_access' => true, 'plan_id' => $this->threeMonths->id]);
    $this->app['auth']->forgetGuards();

    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_1', 'payment_status' => 'no_payment_required', 'amount_subtotal' => 800, 'amount_total' => 0,
        'total_details' => ['amount_discount' => 800], 'currency' => 'gbp', 'payment_intent' => null])->assertOk();
    expect(Subscription::where('user_id', $free->id)->firstOrFail()->status)->toBe(Subscription::STATUS_ACTIVE);

    // The price itself lowered (not a discount): left for an admin to check.
    stripeWebhook('checkout.session.completed', ['id' => 'cs_test_2', 'payment_status' => 'paid', 'amount_subtotal' => 100, 'amount_total' => 100,
        'currency' => 'gbp', 'payment_intent' => 'pi_x'])->assertOk();
    $row = Subscription::where('user_id', $other->id)->firstOrFail();
    expect($row->status)->toBe(Subscription::STATUS_CHECKOUT)->and($row->admin_note)->toContain('did not match');
});

it('gives the student who shared the link 15 free days when the friend pays, once', function () {
    Mail::fake();
    $sender = User::factory()->create();
    $own = Subscription::create(['user_id' => $sender->id, 'qbank_id' => $this->qbank1->id, 'plan_id' => $this->threeMonths->id,
        'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    $ends = app(SubscriptionService::class)->activate($own, null)->ends_at;
    $code = app(Referrals::class)->codeFor($sender);
    expect($code)->toMatch('/^[A-Z2-9]{8}$/')->and(app(Referrals::class)->codeFor($sender->refresh()))->toBe($code);

    // The friend opens the link, signs up and pays by card.
    $this->get('/register?ref='.strtolower($code))->assertOk();
    $this->post('/register', ['immediate_access' => true, 'name' => 'Friend', 'email' => 'friend@example.test', 'password' => 'password',
        'password_confirmation' => 'password', 'plan_id' => $this->threeMonths->id])->assertRedirect();
    $friend = User::where('email', 'friend@example.test')->firstOrFail();
    expect($friend->referred_by_id)->toBe($sender->id);
    $this->app['auth']->forgetGuards();
    $session = ['id' => 'cs_test_1', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_friend'];
    stripeWebhook('checkout.session.completed', $session)->assertOk();

    // The sender's access runs 15 days longer (a period that starts when theirs ends); the friend paid the full price.
    $latest = Subscription::where('user_id', $sender->id)->where('status', Subscription::STATUS_ACTIVE)->orderByDesc('ends_at')->firstOrFail();
    expect($latest->starts_at->equalTo($ends))->toBeTrue();
    expect($latest->ends_at->toDateString())->toBe($ends->copy()->addDays(15)->toDateString())
        ->and($latest->payment_reference)->toBe('Referral reward')
        ->and(Subscription::where('user_id', $friend->id)->firstOrFail()->amount)->toBe('8.00')
        ->and(ReferralReward::where('referrer_id', $sender->id)->count())->toBe(1)
        ->and($sender->notifications()->get()->pluck('data.title'))->toContain('A friend joined: 15 days free');

    // The same payment confirmed again, and the friend's next purchase, give nothing more.
    (new FakeStripeCheckout(app(SubscriptionService::class)))->fulfil($session);
    $next = Subscription::create(['user_id' => $friend->id, 'qbank_id' => $this->qbank1->id, 'plan_id' => $this->threeMonths->id,
        'status' => Subscription::STATUS_CHECKOUT, 'amount' => '8.00', 'currency' => 'GBP', 'stripe_session_id' => 'cs_again', 'payment_provider' => 'stripe']);
    $this->stripe->fulfil(['id' => 'cs_again', 'payment_status' => 'paid', 'amount_total' => 800, 'currency' => 'gbp', 'payment_intent' => 'pi_again']);
    expect($next->refresh()->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and(ReferralReward::count())->toBe(1);

    // The subscription page shows the link to a subscriber, with the friends counted.
    $this->actingAs($sender)->get('/subscription')->assertInertia(fn (Assert $page) => $page
        ->where('referral.link', route('register', ['ref' => $code]))->where('referral.days', 15)
        ->where('referral.joined', 1)->where('referral.rewarded', 1));

    // The dashboard shows the same invite card.
    $this->actingAs($sender)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('referral.link', route('register', ['ref' => $code]))->where('referral.days', 15));
});

it('ignores a link to the account itself, an unknown code and referrals switched off', function () {
    $this->get('/register?ref=NOSUCHCODE')->assertOk();
    $this->post('/register', ['immediate_access' => true, 'name' => 'Nobody sent', 'email' => 'alone@example.test', 'password' => 'password',
        'password_confirmation' => 'password', 'plan_id' => $this->threeMonths->id]);
    expect(User::where('email', 'alone@example.test')->firstOrFail()->referred_by_id)->toBeNull();
    auth()->logout();

    $sender = User::factory()->create();
    $code = app(Referrals::class)->codeFor($sender);
    config(['student.referrals.enabled' => false]);
    $this->get('/register?ref='.$code)->assertOk();
    $this->post('/register', ['immediate_access' => true, 'name' => 'Off', 'email' => 'off@example.test', 'password' => 'password',
        'password_confirmation' => 'password', 'plan_id' => $this->threeMonths->id]);
    expect(User::where('email', 'off@example.test')->firstOrFail()->referred_by_id)->toBeNull();

    // A student still choosing a package sees no invite card.
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('referral', null));
});
