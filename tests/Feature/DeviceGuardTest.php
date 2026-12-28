<?php

use App\Models\DeviceLogin;
use App\Models\Exam;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\DeviceGuard;
use App\Services\SubscriptionService;
use App\Support\VisitorCountry;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Off by default in tests (the test client keeps no cookies); on here, two devices.
    config(['student.devices.enabled' => true, 'student.devices.limit' => 2, 'student.devices.removals_per_month' => 2]);
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
    $this->student = User::factory()->create(['password' => 'secret-pass-1']);
    $this->student->assignRole('student');
    $subscription = Subscription::create(['user_id' => $this->student->id, 'qbank_id' => $exam->qbank_id, 'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    app(SubscriptionService::class)->activate($subscription, null, 30);
});

afterEach(fn () => VisitorCountry::fake(null));

/** Log in from the browser holding this device cookie. */
function loginOn(string $device, string $password = 'secret-pass-1'): TestResponse
{
    if (auth()->check()) {
        test()->post('/logout');
    }

    return test()->withCookie(DeviceGuard::COOKIE, str_pad($device, 40, 'x'))
        ->post('/login', ['email' => test()->student->email, 'password' => $password]);
}

it('lets one person use two devices and stops a third until one is removed with the password', function () {
    loginOn('laptop')->assertRedirect(route('dashboard', absolute: false));
    loginOn('phone')->assertRedirect(route('dashboard', absolute: false));
    expect(UserDevice::where('user_id', $this->student->id)->active()->count())->toBe(2);

    // A third browser: not logged in, sent to the device limit page with the two devices.
    loginOn('friend')->assertRedirect(route('devices.limit'));
    $this->assertGuest();
    expect(DeviceLogin::where('user_id', $this->student->id)->where('blocked', true)->count())->toBe(1);
    $this->get('/devices/limit')->assertInertia(fn (Assert $page) => $page->component('auth/DeviceLimit')
        ->has('devices', 2)->where('removalsLeft', 2)->where('limit', 2));

    // Removing one needs the password.
    $laptop = UserDevice::where('user_id', $this->student->id)->oldest('id')->firstOrFail();
    $this->post('/devices/limit', ['device' => $laptop->id, 'password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post('/devices/limit', ['device' => $laptop->id, 'password' => 'secret-pass-1'])->assertRedirect(route('login'));
    expect($laptop->fresh()->removed_at)->not->toBeNull()->and($laptop->fresh()->removed_by)->toBe('student');

    loginOn('friend')->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($this->student);
});

it('signs out an open session on a removed device', function () {
    loginOn('laptop');
    loginOn('phone');
    $this->actingAs($this->student)->withCookie(DeviceGuard::COOKIE, str_pad('phone', 40, 'x'))->get('/settings/devices')
        ->assertInertia(fn (Assert $page) => $page->component('settings/Devices')->has('devices', 2)->where('devices.0.current', true));

    // From the phone, the student removes the laptop (not the phone itself).
    $phone = UserDevice::where('user_id', $this->student->id)->latest('id')->firstOrFail();
    $laptop = UserDevice::where('user_id', $this->student->id)->oldest('id')->firstOrFail();
    $this->delete('/settings/devices/'.$phone->id)->assertSessionHasErrors('device');
    $this->delete('/settings/devices/'.$laptop->id)->assertSessionHasNoErrors();

    // The laptop's session is signed out on its next page.
    $this->withCookie(DeviceGuard::COOKIE, str_pad('laptop', 40, 'x'))->get('/dashboard')->assertRedirect(route('devices.limit'));
    $this->assertGuest();
});

it('does not limit staff', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    foreach (['a', 'b', 'c', 'd'] as $device) {
        $this->actingAs($admin)->withCookie(DeviceGuard::COOKIE, str_pad($device, 40, 'x'))->get('/dashboard')->assertOk();
    }
    expect(UserDevice::where('user_id', $admin->id)->count())->toBe(0);
});

it('flags an account signed in from three countries and tells the staff', function () {
    $staff = User::factory()->create();
    $staff->assignRole('admin');
    $country = 'GB';
    VisitorCountry::fake(function () use (&$country) {
        return $country;
    });
    loginOn('laptop');
    $country = 'PK';
    loginOn('phone');
    expect($this->student->fresh()->suspicious_at)->toBeNull();
    $country = 'AE';
    loginOn('friend');

    $student = $this->student->fresh();
    expect($student->suspicious_at)->not->toBeNull()
        ->and($student->suspicious_reason)->toContain('3 countries')
        ->and($staff->notifications()->count())->toBe(1);
});

it('keeps the monthly limit of device changes and lets an admin reset the devices', function () {
    $guard = app(DeviceGuard::class);
    foreach (['a', 'b', 'c', 'd'] as $n => $device) {
        UserDevice::create(['user_id' => $this->student->id, 'token_hash' => hash('sha256', $device), 'name' => 'Chrome on Windows', 'last_seen_at' => now()]);
    }
    $ids = UserDevice::where('user_id', $this->student->id)->pluck('id');
    expect($guard->removeByStudent($this->student, $ids[0]))->toBeTrue()
        ->and($guard->removeByStudent($this->student, $ids[1]))->toBeTrue()
        ->and($guard->removeByStudent($this->student, $ids[2]))->toBeFalse()
        ->and($this->student->fresh()->suspicious_reason)->toContain('device changes');

    expect($guard->resetByAdmin($this->student))->toBe(2)
        ->and(UserDevice::where('user_id', $this->student->id)->active()->count())->toBe(0)
        ->and($guard->removalsLeft($this->student))->toBe(0);
});

it('names devices from the browser', function () {
    expect(DeviceGuard::deviceName('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36'))->toBe('Chrome on Windows')
        ->and(DeviceGuard::deviceName('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'))->toBe('Safari on iPhone')
        ->and(DeviceGuard::deviceName('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36 Edg/131.0'))->toBe('Edge on Android');
});

it('lets a student log in on any device once the device limit is off, the default since 2026-12-29', function () {
    expect(file_get_contents(config_path('student.php')))->toContain("env('DEVICE_LIMIT', false)");
    config(['student.devices.enabled' => false]);

    foreach (['phone', 'laptop', 'tablet'] as $device) {
        loginOn($device)->assertRedirect()->assertSessionHasNoErrors();
        expect(auth()->check())->toBeTrue();
        $this->get('/dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('auth.deviceLimit', false));
    }

    expect(UserDevice::count())->toBe(0)->and(DeviceLogin::count())->toBe(0);
});
