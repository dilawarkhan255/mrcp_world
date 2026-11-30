<?php

use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

const PADDLE_API = 'https://sandbox-api.paddle.com';
const PADDLE_SECRET = 'pdl_ntfset_test_secret';

/** Posts a notification signed the way Paddle signs it ("ts=…;h1=HMAC(ts:body)"). */
function paddleWebhook(string $type, array $data, ?int $time = null, ?string $secret = null): TestResponse
{
    $body = json_encode(['event_id' => 'evt_1', 'event_type' => $type, 'occurred_at' => now()->toIso8601String(), 'data' => $data], JSON_THROW_ON_ERROR);
    $ts = (string) ($time ?? time());
    $signature = 'ts='.$ts.';h1='.hash_hmac('sha256', $ts.':'.$body, $secret ?? PADDLE_SECRET);

    return test()->call('POST', '/paddle/webhook', [], [], [], ['HTTP_PADDLE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $body);
}

/** A Paddle transaction as the API and the webhooks describe it. */
function paddleTransaction(Subscription $subscription, string $status = 'completed', string $total = '800', string $currency = 'GBP'): array
{
    return [
        'id' => $subscription->paddle_transaction_id, 'status' => $status, 'currency_code' => $currency,
        'custom_data' => ['subscription_id' => (string) $subscription->id, 'user_id' => (string) $subscription->user_id],
        'details' => ['totals' => ['subtotal' => '667', 'tax' => '133', 'total' => $total, 'currency_code' => $currency]],
    ];
}

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    config([
        'services.stripe.secret' => null,
        'services.payfast.merchant_id' => null,
        'services.paddle' => ['api_key' => 'pdl_sdbx_apikey_test', 'client_token' => 'test_client_token', 'webhook_secret' => PADDLE_SECRET, 'environment' => 'sandbox', 'timeout' => 5],
    ]);
    $this->qbank = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $this->plan = $this->qbank->plans()->where('duration_days', 90)->firstOrFail();
    $this->student = User::factory()->create();
    $this->student->assignRole('student');
    Http::fake([PADDLE_API.'/transactions' => Http::response(['data' => ['id' => 'txn_01test', 'status' => 'ready']], 201)]);
});

it('creates a Paddle transaction for the plan and opens Paddle checkout on our page', function () {
    $this->actingAs($this->student)->get('/subscription')
        ->assertInertia(fn (Assert $page) => $page->where('payments.provider', 'paddle')->where('protection.enabled', false));

    $response = $this->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true]);
    $subscription = Subscription::firstOrFail();
    $response->assertRedirect(route('subscription.paddle.pay', $subscription));
    expect($subscription->status)->toBe(Subscription::STATUS_CHECKOUT)->and($subscription->payment_provider)->toBe(Subscription::PROVIDER_PADDLE)
        ->and($subscription->paddle_transaction_id)->toBe('txn_01test')->and($subscription->immediate_access_accepted_at)->not->toBeNull();

    // The plan price in GBP with VAT inside it, and our subscription id for the webhook.
    Http::assertSent(fn (HttpRequest $request) => $request->url() === PADDLE_API.'/transactions'
        && $request->hasHeader('Authorization', 'Bearer pdl_sdbx_apikey_test')
        && $request['items'][0]['price']['unit_price'] === ['amount' => '800', 'currency_code' => 'GBP']
        && $request['items'][0]['price']['tax_mode'] === 'internal'
        && $request['custom_data']['subscription_id'] === (string) $subscription->id);

    $this->get(route('subscription.paddle.pay', $subscription))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('subscription/PaddleCheckout')
        ->where('checkout.transactionId', 'txn_01test')->where('checkout.clientToken', 'test_client_token')->where('checkout.sandbox', true)
        ->where('checkout.email', $this->student->email)
        // No screenshot shield here: it would cover Paddle's frame.
        ->where('protection.enabled', false));
    // Another student cannot open it.
    $this->actingAs(User::factory()->create())->get(route('subscription.paddle.pay', $subscription))->assertNotFound();
});

it('opens access once from the signed webhook and refuses unsigned or old notifications', function () {
    $this->actingAs($this->student)->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true]);
    $subscription = Subscription::firstOrFail();

    paddleWebhook('transaction.completed', paddleTransaction($subscription), secret: 'wrong')->assertStatus(400);
    paddleWebhook('transaction.completed', paddleTransaction($subscription), time: time() - 3600)->assertStatus(400);
    $this->postJson('/paddle/webhook', ['event_type' => 'transaction.completed', 'data' => paddleTransaction($subscription)])->assertStatus(400);
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CHECKOUT);

    paddleWebhook('transaction.completed', paddleTransaction($subscription))->assertOk();
    $active = $subscription->refresh();
    expect($active->status)->toBe(Subscription::STATUS_ACTIVE)->and($active->paid_at)->not->toBeNull()->and($active->payment_reference)->toBe('txn_01test')
        ->and($active->ends_at->diffInDays($active->starts_at, true))->toEqualWithDelta(90, 0.01);

    // transaction.paid arriving after completed changes nothing.
    $ends = $active->ends_at;
    paddleWebhook('transaction.paid', paddleTransaction($subscription, 'paid'))->assertOk();
    expect($subscription->refresh()->ends_at->equalTo($ends))->toBeTrue();
});

it('does not open access for the wrong amount, currency or subscription', function () {
    $this->actingAs($this->student)->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true]);
    $subscription = Subscription::firstOrFail();

    paddleWebhook('transaction.completed', paddleTransaction($subscription, total: '100'))->assertOk();
    paddleWebhook('transaction.completed', paddleTransaction($subscription, currency: 'USD'))->assertOk();
    paddleWebhook('transaction.completed', [...paddleTransaction($subscription), 'custom_data' => ['subscription_id' => '999']])->assertOk();
    paddleWebhook('transaction.completed', paddleTransaction($subscription, 'ready'))->assertOk();

    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CHECKOUT)->and($subscription->admin_note)->toContain('did not match');
});

it('confirms on the success page by asking Paddle, not the browser', function () {
    $this->actingAs($this->student)->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true]);
    $subscription = Subscription::firstOrFail();

    Http::fake([PADDLE_API.'/transactions/txn_01test' => Http::sequence()
        ->push(['data' => paddleTransaction($subscription, 'ready')])
        ->push(['data' => paddleTransaction($subscription)])]);

    $this->get(route('subscription.paddle.success', $subscription))->assertRedirect(route('subscription.index'));
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CHECKOUT);
    $this->get(route('subscription.paddle.success', $subscription))->assertRedirect(route('dashboard'));
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_ACTIVE);
});

it('closes access on an approved full refund or chargeback and notes a partial refund', function () {
    $this->actingAs($this->student)->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true]);
    $subscription = Subscription::firstOrFail();
    paddleWebhook('transaction.completed', paddleTransaction($subscription));

    paddleWebhook('adjustment.created', ['transaction_id' => 'txn_01test', 'action' => 'refund', 'type' => 'partial', 'status' => 'approved', 'totals' => ['total' => '200']]);
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_ACTIVE)->and($subscription->admin_note)->toContain('Partial refund');

    // A refund still waiting for approval changes nothing; the approved one closes access.
    paddleWebhook('adjustment.created', ['transaction_id' => 'txn_01test', 'action' => 'refund', 'type' => 'full', 'status' => 'pending_approval']);
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_ACTIVE);
    paddleWebhook('adjustment.updated', ['transaction_id' => 'txn_01test', 'action' => 'refund', 'type' => 'full', 'status' => 'approved', 'totals' => ['total' => '800']])->assertOk();
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CANCELLED)->and($subscription->admin_note)->toContain('Refund through Paddle');
});

it('never reads the real payment keys from .env in tests', function () {
    // Regression: live Paddle keys in .env made other tests call Paddle's real API.
    expect(env('PADDLE_API_KEY'))->toBe('')->and(env('PAYMENT_CARD_PROVIDER'))->toBe('')->and(env('PAYFAST_MERCHANT_ID'))->toBe('');
    expect(fn () => Http::get('https://api.paddle.com/event-types'))->toThrow(RuntimeException::class);
});

it('needs the consent box, sends new students to the checkout, and keeps Stripe first unless Paddle is chosen', function () {
    $this->actingAs($this->student)->post('/subscription/paddle', ['plan_id' => $this->plan->id])->assertSessionHasErrors('immediate_access');
    expect(Subscription::count())->toBe(0);
    auth()->logout();

    $this->post('/register', ['name' => 'New Doctor', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $this->plan->id, 'immediate_access' => true])->assertRedirect(route('subscription.paddle.pay', Subscription::firstOrFail()));

    config(['services.stripe.secret' => 'sk_test']);
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('payments.provider', 'stripe'));
    $this->post('/subscription/paddle', ['plan_id' => $this->plan->id, 'immediate_access' => true])->assertNotFound();
    config(['services.card_provider' => 'paddle']);
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('payments.provider', 'paddle'));

    // Without the secret, the webhook address does not exist.
    config(['services.paddle.webhook_secret' => null]);
    $this->postJson('/paddle/webhook', [])->assertNotFound();
});
