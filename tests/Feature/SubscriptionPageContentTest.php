<?php

use App\Models\Qbank;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Audit 2026-12-31: empty parts are not sold as included, and an active Qbank shows its end date and "Extend access".
beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->qbank = Qbank::where('slug', 'qbank-1')->firstOrFail();
});

it('marks past papers, textbook and atlas as not included while they hold no published content', function () {
    $this->actingAs(User::factory()->create())->get('/subscription')
        ->assertInertia(fn (Assert $page) => $page->component('Subscription')
            ->where('qbanks.0.content', ['papers' => false, 'textbook' => false, 'atlas' => false]));
});

it('gives an active Qbank its end date and offers to extend it', function () {
    $student = User::factory()->create();
    $plan = $this->qbank->plans()->orderBy('duration_days')->firstOrFail();
    $services = app(SubscriptionService::class);
    $row = $services->activate($services->request($student, $this->qbank, $plan, 'REF', null), null);

    expect($row->status)->toBe(Subscription::STATUS_ACTIVE);
    $this->actingAs($student)->get('/subscription')
        ->assertInertia(fn (Assert $page) => $page->where('qbanks.0.has_access', true)
            ->where('qbanks.0.ends_at', $row->ends_at->toIso8601String()));

    $vue = file_get_contents(resource_path('js/pages/Subscription.vue'));
    expect($vue)->toContain('Active until')->toContain('Extend access')->not->toContain('>Renew<');
});
