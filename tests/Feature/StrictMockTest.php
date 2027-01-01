<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Support\MockCertificate;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/* Strict exam mode and mock certificates (2027-01-01). */

function strictQuestions(Exam $exam, Category $category, int $count): void
{
    foreach (range(1, $count) as $i) {
        Question::create(['exam_id' => $exam->id, 'category_id' => $category->id, 'code' => 'S-'.$i.'-'.fake()->unique()->numerify('#####'),
            'body' => 'Strict question '.$i, 'options' => ['A' => 'Right', 'B' => 'Wrong'], 'correct_option' => 'A', 'is_published' => true]);
    }
}

beforeEach(function () {
    $this->exam = Exam::factory()->create(['name' => 'MRCP Part 1']);
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => 'general']);
    $this->user = User::factory()->create(['name' => 'Dr Ayesha Khan']);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
});

it('starts a mock only after the student agrees to the strict rules, and every new mock is strict', function () {
    strictQuestions($this->exam, $this->category, 3);
    $this->post('/questions/mocks', ['count' => 3, 'minutes' => 10])->assertSessionHasErrors('agree');
    $this->post('/questions/mocks/full')->assertSessionHasErrors('agree');
    expect(PracticeSession::count())->toBe(0);

    $this->post('/questions/mocks', ['count' => 3, 'minutes' => 10, 'agree' => 1])->assertRedirect();
    $mock = PracticeSession::firstOrFail();
    expect($mock->strict)->toBeTrue();
    $this->get('/questions/mocks/'.$mock->id)->assertInertia(fn (Assert $page) => $page
        ->where('session.strict', true)->where('session.strict_warnings', 0)->where('session.fail_after', 2)->where('session.failed_at', null));
});

it('warns the first time the exam screen is left and fails the mock the second time', function () {
    strictQuestions($this->exam, $this->category, 3);
    Carbon::setTestNow('2027-01-01 10:00:00');
    $this->post('/questions/mocks', ['count' => 3, 'minutes' => 30, 'agree' => 1]);
    $mock = PracticeSession::firstOrFail();
    $left = '/questions/mocks/'.$mock->id.'/left';

    $this->post($left, ['kind' => 'blur'])->assertRedirect();
    $this->post($left, ['kind' => 'hidden']); // the same switch, within the grace seconds
    $mock->refresh();
    expect($mock->strict_warnings)->toBe(1)->and($mock->failed_at)->toBeNull()->and($mock->completed_at)->toBeNull();

    Carbon::setTestNow('2027-01-01 10:05:00');
    $this->post($left, ['kind' => 'fullscreen']);
    $mock->refresh();
    expect($mock->strict_warnings)->toBe(2)->and($mock->failed_at?->toDateTimeString())->toBe('2027-01-01 10:05:00')
        ->and($mock->failed_reason)->toBe('fullscreen')->and($mock->completed_at)->not->toBeNull();
    $this->post('/questions/mocks/'.$mock->id.'/answer/1', ['option' => 'A'])->assertSessionHasErrors('option');
    $this->get('/questions/mocks/'.$mock->id)->assertInertia(fn (Assert $page) => $page
        ->where('session.failed_at', fn ($value) => $value !== null)->where('session.certificate', null));
    expect($this->getJson('/questions/mocks/data?draw=1&start=0&length=10')->json('data.0.status'))->toBe('Failed');

    $this->post($left, ['kind' => 'blur'])->assertRedirect(); // closed: nothing changes
    expect($mock->fresh()->strict_warnings)->toBe(2);
    $this->post($left, ['kind' => 'other'])->assertSessionHasErrors('kind');
});

it('ignores screen reports for older mocks that are not strict and for another student', function () {
    strictQuestions($this->exam, $this->category, 2);
    $this->post('/questions/mocks', ['count' => 2, 'minutes' => 10, 'agree' => 1]);
    $mock = PracticeSession::firstOrFail();
    $mock->update(['strict' => false]);
    $this->post('/questions/mocks/'.$mock->id.'/left', ['kind' => 'blur']);
    expect($mock->fresh()->strict_warnings)->toBe(0);

    $this->actingAs(User::factory()->create())->post('/questions/mocks/'.$mock->id.'/left', ['kind' => 'blur'])->assertForbidden();
});

it('ends a full exam when a paper fails, so the next paper cannot start', function () {
    strictQuestions($this->exam, $this->category, 6);
    config(['student.mocks.full_exam.questions_per_paper' => 3, 'student.mocks.full_exam.minutes_per_paper' => 60]);
    Carbon::setTestNow('2027-01-01 09:00:00');
    $this->post('/questions/mocks/full', ['agree' => 1]);
    [$one, $two] = PracticeSession::orderBy('paper')->get()->all();
    expect($one->strict)->toBeTrue()->and($two->strict)->toBeTrue();
    $this->post('/questions/mocks/'.$one->id.'/left', ['kind' => 'blur']);
    Carbon::setTestNow('2027-01-01 09:10:00');
    $this->post('/questions/mocks/'.$one->id.'/left', ['kind' => 'blur']);

    $full = '/questions/mocks/full/'.$one->id;
    $this->get($full)->assertInertia(fn (Assert $page) => $page->where('fullExam.failed', true)
        ->where('fullExam.papers.0.failed', true)->where('fullExam.certificate', null));
    $this->post($full.'/start/2', ['agree' => 1])->assertSessionHasErrors('paper');
    expect($two->fresh()->started_at)->toBeNull();
});

it('gives a verifiable PDF certificate for a strict mock of 20 or more MCQs closed without failing', function () {
    strictQuestions($this->exam, $this->category, 20);
    Carbon::setTestNow('2027-01-01 12:00:00');
    $this->post('/questions/mocks', ['count' => 20, 'minutes' => 60, 'agree' => 1]);
    $mock = PracticeSession::firstOrFail();
    $this->post('/questions/mocks/'.$mock->id.'/left', ['kind' => 'blur']); // one warning still earns it
    foreach (range(1, 15) as $position) {
        $this->post('/questions/mocks/'.$mock->id.'/answer/'.$position, ['option' => 'A']);
    }
    $this->get('/questions/mocks/'.$mock->id)->assertInertia(fn (Assert $page) => $page->where('session.certificate', null));
    Carbon::setTestNow('2027-01-01 12:40:00');
    $this->post('/questions/mocks/'.$mock->id.'/finish');

    $url = route('mocks.certificate', $mock);
    $this->get('/questions/mocks/'.$mock->id)->assertInertia(fn (Assert $page) => $page->where('session.certificate', $url));
    $pdf = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $body = $pdf->getContent();
    $code = MockCertificate::code($mock);
    expect($body)->toStartWith('%PDF-1.4')->toContain('Dr Ayesha Khan')->toContain('MRCP-style practice score: 75%')
        ->toContain($code)->toContain('not an MRCP\(UK\) examination result')->toEndWith("%%EOF\n");

    auth()->logout();
    $this->get('/certificates/'.$code)->assertOk()->assertInertia(fn (Assert $page) => $page->component('CertificateVerify')
        ->where('certificate.name', 'Dr Ayesha Khan')->where('certificate.percent', 75)->where('certificate.correct', 15)
        ->where('certificate.questions', 20)->where('certificate.minutes', 40)->where('certificate.completed_at', '1 January 2027'));
    $this->get('/certificates/'.substr($code, 0, -1).'0')->assertNotFound()->assertInertia(fn (Assert $page) => $page->where('certificate', null));
    $this->get('/certificates/nonsense')->assertNotFound();

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

it('gives no certificate for a short mock, a failed one or one with no answers', function () {
    strictQuestions($this->exam, $this->category, 20);
    $this->post('/questions/mocks', ['count' => 10, 'minutes' => 10, 'agree' => 1]);
    $short = PracticeSession::latest('id')->firstOrFail();
    $this->post('/questions/mocks/'.$short->id.'/answer/1', ['option' => 'A']);
    $this->post('/questions/mocks/'.$short->id.'/finish');
    $this->post('/questions/mocks', ['count' => 20, 'minutes' => 10, 'agree' => 1]);
    $empty = PracticeSession::latest('id')->firstOrFail();
    $this->post('/questions/mocks/'.$empty->id.'/finish');

    foreach ([$short, $empty] as $session) {
        expect(MockCertificate::urlFor($session->fresh()))->toBeNull();
        $this->get(route('mocks.certificate', $session))->assertNotFound();
        $this->get('/certificates/'.MockCertificate::code($session))->assertNotFound();
    }
});

it('gives one certificate for a whole full exam once both papers closed without failing', function () {
    strictQuestions($this->exam, $this->category, 6);
    config(['student.mocks.full_exam.questions_per_paper' => 3, 'student.mocks.full_exam.minutes_per_paper' => 60]);
    $this->post('/questions/mocks/full', ['agree' => 1]);
    [$one, $two] = PracticeSession::orderBy('paper')->get()->all();
    $this->post('/questions/mocks/'.$one->id.'/answer/1', ['option' => 'A']);
    $this->post('/questions/mocks/'.$one->id.'/finish');
    expect(MockCertificate::urlFor($one->fresh()))->toBeNull();

    $this->post('/questions/mocks/full/'.$one->id.'/start/2', ['agree' => 1]);
    $this->post('/questions/mocks/'.$two->id.'/answer/1', ['option' => 'B']);
    $this->post('/questions/mocks/'.$two->id.'/finish');
    $url = route('mocks.certificate', $one);
    $this->get('/questions/mocks/full/'.$one->id)->assertInertia(fn (Assert $page) => $page->where('fullExam.certificate', $url));
    $this->get('/questions/mocks/'.$two->id)->assertInertia(fn (Assert $page) => $page->where('session.certificate', $url));
    expect($this->get($url)->assertOk()->getContent())->toContain('Full exam: Paper 1 and Paper 2')->toContain('1 of 6 correct');
});
