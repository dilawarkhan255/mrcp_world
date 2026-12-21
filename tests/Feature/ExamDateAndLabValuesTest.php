<?php

use App\Models\User;
use Database\Seeders\ExamSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, RoleSeeder::class]);
    // Staff pass the subscription check, so the dashboard opens without a package.
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('content.questions.view');
});

it('saves the exam date, counts down to it on the dashboard and forgets it once passed', function () {
    $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('examDate', null));

    $date = now()->addDays(42)->toDateString();
    $this->put('/exam-date', ['exam_date' => $date])->assertRedirect()->assertSessionHas('status', 'Exam date saved.');
    expect($this->user->refresh()->exam_date->toDateString())->toBe($date);
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('examDate', $date));
    $this->get('/study-plan')->assertInertia(fn (Assert $page) => $page->where('examDate', $date));

    // A date in the past or too far ahead is refused; an empty one removes it.
    $this->put('/exam-date', ['exam_date' => now()->subDay()->toDateString()])->assertSessionHasErrors('exam_date');
    $this->put('/exam-date', ['exam_date' => now()->addYears(3)->toDateString()])->assertSessionHasErrors('exam_date');
    $this->put('/exam-date', ['exam_date' => ''])->assertSessionHas('status', 'Exam date removed.');
    expect($this->user->refresh()->exam_date)->toBeNull();

    // Once the day has passed, the dashboard asks again.
    $this->user->forceFill(['exam_date' => now()->subDays(2)->toDateString()])->save();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('examDate', null));
    expect(file_get_contents(resource_path('js/pages/Dashboard.vue')))->toContain('<ExamCountdown');
});

it('needs a signed-in student to save an exam date', function () {
    $this->put('/exam-date', ['exam_date' => now()->addDays(10)->toDateString()])->assertRedirect('/login');
});

it('shows normal lab values on the practice and mock screens', function () {
    $values = json_decode((string) file_get_contents(resource_path('js/content/lab-values.json')), true, flags: JSON_THROW_ON_ERROR);
    $tests = collect($values['groups'])->flatMap(fn (array $group): array => array_column($group['items'], 'test'));
    expect($tests)->toContain('Sodium', 'Potassium', 'TSH', 'pH')
        ->and($values['note'])->toContain('use those');
    foreach (['questions/Practice.vue', 'questions/Mock.vue'] as $page) {
        expect(file_get_contents(resource_path('js/pages/'.$page)))->toContain('<LabValues />')->toContain('<kbd class="mw-kbd">L</kbd> lab values');
    }
});
