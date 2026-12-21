<?php

use App\Filament\Pages\Sales;
use App\Filament\Resources\PlanResource;
use App\Filament\Resources\StripeEventResource;
use App\Filament\Resources\SubscriptionResource;
use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SalesReport;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->qbank = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $this->plan = $this->qbank->plans()->where('duration_days', 90)->firstOrFail();
});

function sale(User $user, array $attributes): Subscription
{
    return Subscription::create([
        'user_id' => $user->id, 'qbank_id' => test()->qbank->id, 'plan_id' => test()->plan->id, 'status' => Subscription::STATUS_ACTIVE,
        'amount' => '8.00', 'currency' => 'GBP', 'activated_at' => now()->subDay(), 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(89),
        ...$attributes,
    ]);
}

it('counts paid sales, discounts, refunds and renewals, and keeps free access apart', function () {
    $ali = User::factory()->create(['name' => 'Ali Khan', 'signup_country' => 'GB']);
    $sara = User::factory()->create(['name' => 'Sara']);
    sale($ali, ['activated_at' => now()->subDays(60)]); // before the period: Ali's next sale is a renewal
    sale($ali, ['amount' => '6.00', 'discount_amount' => '2.00', 'promotion_code' => 'WINTER', 'payment_provider' => 'stripe', 'stripe_payment_intent' => 'pi_1']);
    sale($sara, ['amount' => '12.00', 'payment_reference' => 'BANK-123']);
    sale($sara, ['amount' => '8.00', 'payment_reference' => 'Granted by admin']);
    sale($sara, ['amount' => '0.00', 'payment_reference' => 'Referral reward']);
    sale($sara, ['status' => Subscription::STATUS_PENDING, 'activated_at' => null, 'amount' => '12.00']);
    DB::table('stripe_refunds')->insert(['payment_intent' => 'pi_1', 'amount_refunded' => 600, 'currency' => 'gbp', 'fully_refunded' => true, 'created_at' => now(), 'updated_at' => now()]);

    $report = app(SalesReport::class)->report('30');

    expect($report['totals'])->toMatchArray(['sales' => 2, 'revenue' => 18.0, 'discounts' => 2.0, 'refunds' => 6.0, 'refunded' => 1, 'net' => 12.0, 'new' => 1, 'renewals' => 1])
        ->and($report['free'])->toBe(['admin' => 1, 'referral' => 1])
        ->and($report['quick']['all'])->toBe(26.0)
        ->and($report['codes'])->toBe([['label' => 'WINTER', 'sales' => 1, 'revenue' => 6.0, 'discount' => 2.0]])
        ->and($report['qbanks'][0])->toMatchArray(['sales' => 2, 'revenue' => 18.0])
        ->and(collect($report['recent'])->firstWhere('name', 'Ali Khan'))->toMatchArray(['method' => 'Card', 'refunded' => true, 'code' => 'WINTER'])
        ->and(array_sum(array_column($report['chart'], 'revenue')))->toBe(18.0);

    expect(app(SalesReport::class)->report('all')['totals']['sales'])->toBe(3);
    $csv = app(SalesReport::class)->csv('30');
    expect($csv)->toHaveCount(3)->and($csv[0][0])->toBe('Date (UTC)');
});

it('shows the page only to staff who may view payments and keeps formulas out of the CSV', function () {
    sale(User::factory()->create(), []);
    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->get('/admin/sales')->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/admin/sales')->assertOk()->assertSee('Net revenue')->assertSee('£8.00');
    // Money in one group: Sales, Subscriptions, Plans and the webhook log; plans keep their own page.
    expect(Sales::getNavigationGroup())->toBe('Sales and payments')
        ->and(PlanResource::getNavigationGroup())->toBe('Sales and payments')
        ->and(SubscriptionResource::getNavigationGroup())->toBe('Sales and payments')
        ->and(StripeEventResource::getNavigationGroup())->toBe('Sales and payments');
    $this->actingAs($admin)->get('/admin/sales')->assertSee('Manage plans');

    expect(Sales::safeCell('=HYPERLINK("x")'))->toBe('\'=HYPERLINK("x")')
        ->and(Sales::safeCell('-5.00'))->toBe('-5.00')
        ->and(Sales::safeCell('Ali'))->toBe('Ali');
});
