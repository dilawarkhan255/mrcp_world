<?php

use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PayfastCheckout;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

const PF = 'https://payfast.test/api';
const CARD = ['card_number' => '4111 1111 1111 1111', 'expiry_month' => '09', 'expiry_year' => '2030', 'cvv' => '123', 'mobile' => '+447123456789', 'immediate_access' => true];

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    config([
        'services.stripe.secret' => null,
        'services.payfast' => [
            'merchant_id' => 'M123', 'secured_key' => 'secret-key', 'hash_key' => 'hash-key', 'hash_separator' => '',
            'base_url' => PF, 'currency' => 'PKR', 'pkr_per_gbp' => 370.0, 'timeout' => 5,
        ],
    ]);
    $this->qbank = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $this->plan = $this->qbank->plans()->where('duration_days', 90)->firstOrFail();
    $this->student = User::factory()->create();
    $this->student->assignRole('student');
});

/** PayFast answers: a token, then whatever the test gives for the other calls. */
function fakePayfast(array $responses): void
{
    Http::fake([PF.'/token' => Http::response(['token' => 'bearer-1', 'refresh_token' => 'r', 'expiry' => 300]), ...$responses]);
}

function cardRequest(): ?HttpRequest
{
    return Http::recorded(fn (HttpRequest $request) => str_ends_with($request->url(), '/transaction/token'))->first()[0] ?? null;
}

it('charges a card through 3-D Secure, opens access once and never stores the card', function () {
    fakePayfast([
        PF.'/transaction/token' => Http::response(['status_code' => '00', 'instrument_token' => 'tmp-token', 'transaction_id' => 'T1', 'otp_required' => false,
            'eci' => false, 'data_3ds_secureid' => 'SEC-1', 'data_3ds_html' => '<form id="acs" action="https://bank.test/acs"></form>', 'isNon3DsCard' => false]),
        PF.'/transaction/tokenized' => Http::response(['status_code' => '00', 'transaction_id' => 'T1', 'basket_id' => '']),
        PF.'/transaction/T1*' => Http::response(['status_code' => '00', 'transaction_id' => 'T1']),
    ]);

    $this->actingAs($this->student)->get('/subscription/payfast/plans/'.$this->plan->id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('subscription/PayfastCheckout')->where('plan.charged', 'PKR 2,960'));

    $response = $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD]);
    $subscription = Subscription::firstOrFail();
    $response->assertRedirect(route('subscription.payfast.secure', $subscription));
    expect($subscription->status)->toBe(Subscription::STATUS_CHECKOUT)
        ->and($subscription->payment_provider)->toBe(Subscription::PROVIDER_PAYFAST)
        ->and($subscription->charged_amount)->toBe('2960.00')->and($subscription->charged_currency)->toBe('PKR')
        ->and($subscription->amount)->toBe('8.00')->and($subscription->currency)->toBe('GBP');

    // The card went to PayFast, signed, with the converted amount...
    $sent = cardRequest();
    expect($sent['card_number'])->toBe('4111111111111111')->and($sent['cvv'])->toBe('123')->and($sent['expiry_year'])->toBe('30')
        ->and($sent['txnamt'])->toBe('2960.00')->and($sent['data_3ds_pagemode'])->toBe('SIMPLE')
        ->and($sent['secured_hash'])->toBe(hash_hmac('sha256', (string) $this->student->id.'+447123456789'.'4111111111111111'.'09'.'30'.'123', 'hash-key'));
    // ...and is kept nowhere: not in the row, not in the cached state, not in the session.
    $row = json_encode(DB::table('subscriptions')->first());
    $state = Crypt::decrypt(Cache::get('payfast:checkout:'.$subscription->id));
    expect($row)->not->toContain('4111111111111111')->not->toContain('"123"')
        ->and(json_encode($state))->not->toContain('4111111111111111')->not->toContain('cvv')
        ->and(json_encode(session()->all()))->not->toContain('4111111111111111');

    // The 3-D Secure page is shown to its owner only.
    $this->get(route('subscription.payfast.secure', $subscription))->assertOk()->assertSee('https://bank.test/acs', false)
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Cache-Control', 'no-store, private');
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('subscription.payfast.secure', $subscription))->assertRedirect(route('subscription.index'));

    // The bank posts back from another site: no session is started (it would log the student out).
    $callback = $sent['data_3ds_callback_url'];
    auth()->logout();
    $this->post('/subscription/payfast/'.$subscription->id.'/callback', ['PaRes' => 'bank-result'])->assertForbidden();
    $back = $this->post($callback, ['PaRes' => 'bank-result']);
    $back->assertRedirect(route('subscription.payfast.result', $subscription))->assertCookieMissing(config('session.cookie'));

    $paid = $subscription->refresh();
    expect($paid->status)->toBe(Subscription::STATUS_ACTIVE)->and($paid->paid_at)->not->toBeNull()
        ->and($paid->payfast_transaction_id)->toBe('T1')->and($paid->ends_at->diffInDays($paid->starts_at, true))->toEqualWithDelta(90, 0.01);
    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/transaction/tokenized')
        && $request['data_3ds_pares'] === 'bank-result' && $request['data_3ds_secureid'] === 'SEC-1' && $request['instrument_token'] === 'tmp-token');

    // Back on our site, logged in again: the dashboard says it worked. A second callback changes nothing.
    $this->actingAs($this->student)->get(route('subscription.payfast.result', $subscription))->assertRedirect(route('dashboard'));
    $this->post($callback, ['PaRes' => 'bank-result']);
    expect(Subscription::count())->toBe(1)->and($paid->refresh()->activated_at)->not->toBeNull();
});

it('asks for the bank OTP when there is no 3-D Secure page, and accepts a retry', function () {
    fakePayfast([
        PF.'/transaction/token' => Http::response(['status_code' => '804', 'instrument_token' => 'tmp-token', 'transaction_id' => 'T2', 'otp_required' => true, 'isNon3DsCard' => true]),
        PF.'/transaction/tokenized' => Http::sequence()->push(['status_code' => '55', 'status_msg' => 'Invalid OTP'])->push(['status_code' => '00', 'transaction_id' => 'T2']),
        PF.'/transaction/T2*' => Http::response(['status_code' => '00', 'transaction_id' => 'T2']),
    ]);

    $this->actingAs($this->student)->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD])
        ->assertRedirect(route('subscription.payfast.show', $this->plan))->assertSessionHas('payfast_otp');
    $subscription = Subscription::firstOrFail();

    $this->post('/subscription/payfast/'.$subscription->id.'/otp', ['otp' => '1111'])->assertSessionHasErrors('otp');
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CHECKOUT);

    $this->post('/subscription/payfast/'.$subscription->id.'/otp', ['otp' => '2222'])->assertRedirect(route('dashboard'));
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_ACTIVE);
    // Another student cannot use this payment.
    $this->actingAs(User::factory()->create())->post('/subscription/payfast/'.$subscription->id.'/otp', ['otp' => '2222'])->assertNotFound();
});

it('shows a declined card and checks the card form before calling PayFast', function () {
    fakePayfast([PF.'/transaction/token' => Http::response(['status_code' => '14', 'status_msg' => 'Incorrect card'])]);
    $this->actingAs($this->student);

    $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD])->assertSessionHasErrors(['card_number' => 'The card details are incorrect or the card is inactive. (code 14)']);
    expect(Subscription::where('status', Subscription::STATUS_ACTIVE)->exists())->toBeFalse();
    // A failed attempt never flashes the card back into the session.
    expect(json_encode(session()->all()))->not->toContain('4111111111111111');

    Http::fake();
    $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD, 'card_number' => '4111 1111 1111 1112'])->assertSessionHasErrors('card_number');
    $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD, 'expiry_year' => (string) now()->year, 'expiry_month' => now()->subMonth()->format('m')])
        ->assertSessionHasErrors();
    $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD, 'immediate_access' => false])->assertSessionHasErrors('immediate_access');
    Http::assertNothingSent();
});

it('refunds a paid PayFast payment and closes access', function () {
    fakePayfast([PF.'/transaction/refund/T9' => Http::response(['code' => '00', 'message' => 'Refund initiated'])]);
    $subscription = Subscription::create([
        'user_id' => $this->student->id, 'qbank_id' => $this->qbank->id, 'plan_id' => $this->plan->id, 'status' => Subscription::STATUS_ACTIVE,
        'amount' => 8, 'currency' => 'GBP', 'payment_provider' => Subscription::PROVIDER_PAYFAST, 'payfast_transaction_id' => 'T9',
        'charged_amount' => 2960, 'charged_currency' => 'PKR', 'paid_at' => now(), 'starts_at' => now(), 'ends_at' => now()->addDays(90),
    ]);

    app(PayfastCheckout::class)->refund($subscription, 'Charged twice', '127.0.0.1');

    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_CANCELLED)->and($subscription->admin_note)->toContain('Refunded through PayFast');
    Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/transaction/refund/T9') && $request['txnamt'] === '2960.00');
});

it('confirms a pending payment later with payfast:sync', function () {
    fakePayfast([PF.'/transaction/T5*' => Http::response(['status_code' => '00', 'transaction_id' => 'T5'])]);
    $subscription = Subscription::create([
        'user_id' => $this->student->id, 'qbank_id' => $this->qbank->id, 'plan_id' => $this->plan->id, 'status' => Subscription::STATUS_CHECKOUT,
        'amount' => 8, 'currency' => 'GBP', 'payment_provider' => Subscription::PROVIDER_PAYFAST, 'payfast_basket_id' => 'MW1-ABC', 'payfast_transaction_id' => 'T5',
        'charged_amount' => 2960, 'charged_currency' => 'PKR',
    ]);

    $this->artisan('payfast:sync')->expectsOutput('Opened 1 PayFast payments.')->assertSuccessful();
    expect($subscription->refresh()->status)->toBe(Subscription::STATUS_ACTIVE);
});

it('is off without PayFast keys, picks PayFast when asked, and sends new students to the card form', function () {
    config(['services.payfast.merchant_id' => null]);
    $this->actingAs($this->student)->get('/subscription/payfast/plans/'.$this->plan->id)->assertNotFound();

    // With both Stripe and PayFast set, PAYMENT_CARD_PROVIDER decides.
    config(['services.payfast.merchant_id' => 'M123', 'services.stripe.secret' => 'sk_test', 'services.card_provider' => 'payfast']);
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('payments.card', true)->where('payments.provider', 'payfast'));
    auth()->logout();

    $this->post('/register', ['name' => 'New Doctor', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $this->plan->id, 'immediate_access' => true])->assertRedirect(route('subscription.payfast.show', $this->plan));

    // Without a GBP to PKR rate nothing is charged.
    config(['services.payfast.pkr_per_gbp' => 0.0]);
    Http::fake();
    $this->post('/subscription/payfast', ['plan_id' => $this->plan->id, ...CARD])->assertSessionHasErrors('card_number');
    Http::assertNothingSent();
});
