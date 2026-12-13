<?php

use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
});

it('lets staff open the after-payment welcome window without saving anything', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $qbank2 = Qbank::where('slug', 'qbank-2')->firstOrFail();

    $this->actingAs($admin)->get('/staff/welcome-preview')->assertRedirect('/dashboard')
        ->assertSessionHas('welcome', fn (array $welcome): bool => $welcome['qbank'] === Qbank::orderBy('id')->firstOrFail()->name
            && $welcome['plan'] === '3 months' && $welcome['ends_at'] === now()->addDays(90)->toFormattedDateString());
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('flash.welcome.stats'));

    $this->get('/staff/welcome-preview/'.$qbank2->id)->assertSessionHas('welcome', fn (array $welcome): bool => $welcome['qbank'] === $qbank2->name);
    $this->get('/staff/welcome-preview/999999')->assertNotFound();
    expect(Subscription::count())->toBe(0);
});

it('refuses the welcome preview to students and visitors', function () {
    $this->get('/staff/welcome-preview')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/staff/welcome-preview')->assertRedirect('/subscription');
});
