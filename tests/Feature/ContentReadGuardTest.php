<?php

use App\Models\Exam;
use App\Models\ProtectionEvent;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->exam = Exam::factory()->create();
    config(['student.protection.reads_per_hour' => 3, 'student.protection.reads_per_day' => 5, 'student.protection.pause_minutes' => 30]);
});

afterEach(fn () => Carbon::setTestNow());

it('pauses a student who opens too many content pages in an hour, logs it and tells the staff', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $student = User::factory()->create(['email' => 'fast@example.test']);
    $student->assignRole('student');
    $this->actingAs($student)->withSession(['exam_id' => $this->exam->id]);

    foreach (range(1, 3) as $read) {
        $this->get('/revision/bookmarks')->assertOk();
    }
    $this->get('/revision/bookmarks')->assertStatus(429)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('title', 'Reading paused for a while')
            ->where('text', fn (string $text) => str_contains($text, 'for about 30 minutes')));
    // Still paused, and logged once.
    $this->get('/questions/review')->assertStatus(429);
    expect(ProtectionEvent::where('type', 'scraping')->sole())->user_id->toBe($student->id)
        ->and($admin->fresh()->notifications()->count())->toBe(1)
        ->and($admin->fresh()->notifications()->first()->data['body'])->toContain('fast@example.test');

    // After the pause the student can read again.
    Carbon::setTestNow(now()->addMinutes(31));
    $this->get('/revision/bookmarks')->assertOk();
});

it('pauses until the end of the day over the daily number', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 10:10:00', 'UTC'));
    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->withSession(['exam_id' => $this->exam->id]);

    foreach (range(1, 3) as $read) {
        $this->get('/revision/bookmarks')->assertOk();
    }
    Carbon::setTestNow(Carbon::parse('2026-12-18 12:10:00', 'UTC'));
    foreach (range(1, 2) as $read) {
        $this->get('/revision/bookmarks')->assertOk();
    }
    $this->get('/revision/bookmarks')->assertStatus(429)
        ->assertInertia(fn (Assert $page) => $page->where('text', fn (string $text) => str_contains($text, 'until tomorrow')));
    Carbon::setTestNow(Carbon::parse('2026-12-18 23:00:00', 'UTC'));
    $this->get('/revision/bookmarks')->assertStatus(429);
    Carbon::setTestNow(Carbon::parse('2026-12-19 00:01:00', 'UTC'));
    $this->get('/revision/bookmarks')->assertOk();
});

it('never counts staff, and the browser cannot report a scraping event', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->withSession(['exam_id' => $this->exam->id]);
    foreach (range(1, 6) as $read) {
        $this->get('/revision/bookmarks')->assertOk();
    }

    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->postJson('/protection/events', ['type' => 'scraping'])->assertUnprocessable();
    expect(ProtectionEvent::count())->toBe(0);
});

it('states the copyright in the terms, the footer and under every explanation', function () {
    $this->get('/terms')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('sections', fn ($sections) => collect($sections)->contains(fn ($section) => $section['title'] === 'Copyright: how you may use the content'
            && str_contains($section['body'], 'social media')))
        ->where('sections', fn ($sections) => collect($sections)->contains(fn ($section) => $section['title'] === 'How we protect the content')));
    expect(file_get_contents(resource_path('js/components/practice/AnswerReveal.vue')))->toContain('This question and explanation are copyright')
        ->and(file_get_contents(resource_path('js/content/landing.ts')))->toContain('protected by copyright')
        ->and($this->get('/terms')->getContent())->toContain('protected by copyright');
});
