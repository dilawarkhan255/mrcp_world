<?php

use App\Models\Exam;
use App\Models\Plan;
use App\Models\Qbank;
use App\Models\User;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->plan = Plan::where('qbank_id', Qbank::where('slug', 'qbank-2')->value('id'))->firstOrFail();
});

it('sends a visitor who chooses a plan to log in first, then to that plan', function () {
    $this->get('/subscription?plan='.$this->plan->id)->assertRedirect('/login');
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->component('auth/Login')->where('subscribing', true));

    $student = User::factory()->create();
    $this->post('/login', ['email' => $student->email, 'password' => 'password'])
        ->assertRedirect('/subscription?plan='.$this->plan->id);
    $this->get('/subscription?plan='.$this->plan->id)->assertInertia(fn (Assert $page) => $page
        ->component('Subscription')->where('selectedPlan', $this->plan->id));
});

it('creates the account together with the chosen plan, then opens the subscription page', function () {
    $this->get('/register?plan='.$this->plan->id)->assertInertia(fn (Assert $page) => $page->where('selectedPlan', $this->plan->id));
    $this->post('/register', ['immediate_access' => true,
        'name' => 'New Doctor', 'email' => 'new@example.test', 'password' => 'password', 'password_confirmation' => 'password',
        'plan_id' => $this->plan->id, 'payment_reference' => 'TXN-99',
    ])->assertRedirect('/subscription');
    expect(User::where('email', 'new@example.test')->firstOrFail()->subscriptions()->value('plan_id'))->toBe($this->plan->id);
});

it('ignores a plan that is not on sale', function () {
    $this->plan->update(['is_active' => false]);
    $this->actingAs(User::factory()->create())->get('/subscription?plan='.$this->plan->id)
        ->assertInertia(fn (Assert $page) => $page->where('selectedPlan', null));
    $this->get('/subscription?plan=abc')->assertInertia(fn (Assert $page) => $page->where('selectedPlan', null));
});

it('points the landing pricing at sign-up with the plan, and members at the subscription page', function () {
    expect(file_get_contents(resource_path('js/components/landing/PricingPlans.vue')))
        ->toContain("'/register?plan=' + plan.id")
        ->toContain("'/subscription?plan=' + group.plans[0]?.id");
});

it('protects content for students without a watermark, which can be turned back on', function () {
    $student = User::factory()->create(['email' => 'student@example.test']);
    grantAccess($student, $this->plan->qbank_id);
    $this->actingAs($student)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('protection.enabled', true)->where('protection.watermark', null));

    config(['student.protection.watermark' => true]);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('protection.watermark', 'student@example.test · ID '.$student->id));
});

it('does not protect content staff and can be switched off', function () {
    $editor = User::factory()->create();
    $editor->assignRole('editor');
    $this->actingAs($editor)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('protection.enabled', false)->where('protection.watermark', null));

    config(['student.protection.enabled' => false]);
    $student = User::factory()->create();
    grantAccess($student, $this->plan->qbank_id);
    $this->actingAs($student)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('protection.enabled', false));
});

it('protects the public demo without a watermark', function () {
    $this->get('/exams/mrcp-part-1/demo')->assertInertia(fn (Assert $page) => $page
        ->where('protection.enabled', true)->where('protection.watermark', null));
});

it('protects every public page and mounts the protection once for the whole app', function () {
    foreach (['/', '/login', '/register', '/terms', '/privacy'] as $url) {
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('protection.enabled', true)->where('protection.watermark', null));
    }
    // Mounted at the root (app.ts), not per layout, so no page is left out.
    expect(file_get_contents(resource_path('js/app.ts')))->toContain('h(ContentProtection)')
        ->and(file_get_contents(resource_path('js/layouts/app/AppSidebarLayout.vue')))->not->toContain('ContentProtection');
    $composable = file_get_contents(resource_path('js/composables/useContentProtection.ts'));
    expect($composable)->toContain('blockClipboard')->toContain('Insert')->toContain('dragstart')->toContain('contextmenu')
        // Screenshot shortcuts are blocked and reported, the clipboard is emptied, and the page is never hidden.
        ->toContain('PrintScreen')->toContain('emptyClipboard')->toContain('MutationObserver')->toContain('FLAG_SECURE')
        ->not->toContain('mw-shield')->not->toContain('blur(');
    expect(file_get_contents(resource_path('css/app.css')))->toContain('@media print')->not->toContain('mw-shield');
});

it('has a login link per exam that opens that exam after logging in', function () {
    $mrcp2 = Exam::where('slug', 'mrcp-part-2-written')->firstOrFail();
    $this->get('/login?exam=mrcp-part-2-written')->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')->where('exam', ['name' => 'MRCP 2', 'slug' => 'mrcp-part-2-written']));

    $student = User::factory()->create();
    grantAccess($student, $mrcp2->qbank_id);
    $this->post('/login', ['email' => $student->email, 'password' => 'password', 'exam' => 'mrcp-part-2-written'])
        ->assertRedirect('/dashboard')->assertSessionHas('exam_id', $mrcp2->id);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('currentExam.name', 'MRCP 2'));
});

it('ignores an unknown exam on the login link', function () {
    $this->get('/login?exam=nope')->assertInertia(fn (Assert $page) => $page->where('exam', null));
    $student = User::factory()->create();
    $this->post('/login', ['email' => $student->email, 'password' => 'password', 'exam' => 'nope'])->assertSessionMissing('exam_id');
});

it('ends the other sessions of a student who logs in, but not of staff', function () {
    config(['session.driver' => 'database']);
    $student = User::factory()->create(['remember_token' => 'old-token']);
    $staff = User::factory()->create();
    $staff->assignRole('admin');
    $row = fn (string $id, User $user): array => ['id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'Other device', 'payload' => '', 'last_activity' => time()];
    DB::table('sessions')->insert([$row('student-phone', $student), $row('staff-laptop', $staff)]);

    $this->post('/login', ['email' => $student->email, 'password' => 'password'])->assertRedirect();
    expect(DB::table('sessions')->where('id', 'student-phone')->exists())->toBeFalse()
        ->and($student->fresh()->remember_token)->not->toBe('old-token');

    $this->post('/logout');
    $this->post('/login', ['email' => $staff->email, 'password' => 'password']);
    expect(DB::table('sessions')->where('id', 'staff-laptop')->exists())->toBeTrue();
});

it('limits how often an account can be registered from one visitor', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post('/register', ['email' => 'not-an-email'])->assertStatus(302);
    }
    $this->post('/register', ['email' => 'not-an-email'])->assertStatus(429);
});
