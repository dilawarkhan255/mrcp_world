<?php

use App\Filament\Resources\QuestionResource\Pages\ManageQuestions;
use App\Filament\Resources\StripeEventResource;
use App\Filament\Resources\StripeEventResource\Pages\ListStripeEvents;
use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Models\StripeEvent;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleSeeder::class, ExamSeeder::class, PlanSeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->exam = Exam::whereNotNull('qbank_id')->whereNull('content_exam_id')->firstOrFail();
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id]);
});

it('gives a student access from the Users list, and extends a running subscription instead of cutting it', function () {
    $student = User::factory()->create();
    $plan = $this->exam->qbank->plans()->orderBy('duration_days')->firstOrFail();
    $this->actingAs($this->admin);

    Livewire::test(ManageUsers::class)->callTableAction('grantAccess', $student, data: ['qbank_id' => $plan->qbank_id, 'plan_id' => $plan->id, 'days' => 30, 'note' => 'Bank transfer 42'])
        ->assertHasNoTableActionErrors();
    $first = Subscription::where('user_id', $student->id)->firstOrFail();
    expect($first->status)->toBe(Subscription::STATUS_ACTIVE)
        ->and($first->payment_reference)->toBe('Granted by admin')
        ->and($first->admin_note)->toBe('Bank transfer 42')
        ->and((int) round($first->starts_at->diffInDays($first->ends_at)))->toBe(30);

    Livewire::test(ManageUsers::class)->callTableAction('grantAccess', $student, data: ['qbank_id' => $plan->qbank_id, 'plan_id' => $plan->id, 'days' => 10]);
    $second = Subscription::where('user_id', $student->id)->latest('id')->firstOrFail();
    expect($second->starts_at->equalTo($first->ends_at))->toBeTrue();
});

it('emails a student the password reset link from the Users list', function () {
    Notification::fake();
    $student = User::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(ManageUsers::class)->callTableAction('sendPasswordReset', $student)->assertHasNoTableActionErrors();
    Notification::assertSentTo($student, ResetPassword::class);
    expect($student->fresh()->password)->toBe($student->password);
});

it('previews an MCQ as a student sees it, drafts included, for staff only', function () {
    $question = Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'PRV-1', 'body' => 'Draft case',
        'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'B', 'explanation' => 'Because B.', 'is_published' => false]);

    $this->actingAs($this->admin)->get(route('staff.question.preview', $question->id))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('questions/Preview')
            ->where('question.body', 'Draft case')
            ->where('status.published', false)
            ->where('result.correct_option', 'B'));

    $student = User::factory()->create();
    $student->assignRole('student');
    Subscription::create(['user_id' => $student->id, 'qbank_id' => $this->exam->qbank_id, 'status' => Subscription::STATUS_ACTIVE, 'starts_at' => now(), 'ends_at' => now()->addDays(30)]);
    $this->actingAs($student)->get(route('staff.question.preview', $question->id))->assertForbidden();
});

it('adds MCQs to the free demo and filters the list by Qbank', function () {
    $this->actingAs($this->admin);
    $question = Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-1', 'body' => 'Case',
        'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    $other = Exam::whereNotNull('qbank_id')->where('qbank_id', '!=', $this->exam->qbank_id)->whereNull('content_exam_id')->firstOrFail();
    $hidden = Question::create(['exam_id' => $other->id, 'category_id' => Category::factory()->create(['exam_id' => $other->id])->id, 'code' => 'DEMO-2',
        'body' => 'Other', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);

    Livewire::test(ManageQuestions::class)->callTableBulkAction('makeDemo', [$question])->assertHasNoTableBulkActionErrors();
    expect($question->fresh()->is_demo)->toBeTrue()->and($hidden->fresh()->is_demo)->toBeFalse();

    // At most 5 free trial MCQs per exam (owner's choice 2026-12-31): a choice going over is refused whole.
    $more = collect(range(1, 5))->map(fn (int $i) => Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'DEMO-X'.$i,
        'body' => 'Case '.$i, 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]));
    Livewire::test(ManageQuestions::class)->callTableBulkAction('makeDemo', $more->all())->assertNotified('Too many free demo MCQs');
    expect(Question::where('exam_id', $this->exam->id)->where('is_demo', true)->count())->toBe(1);
    Livewire::test(ManageQuestions::class)->callTableBulkAction('makeDemo', $more->take(4)->all());
    expect(Question::where('exam_id', $this->exam->id)->where('is_demo', true)->count())->toBe(5);

    $rows = Livewire::test(ManageQuestions::class)->filterTable('qbank', $this->exam->qbank_id)->instance()
        ->yajraRows(['draw' => 1, 'start' => 0, 'length' => 100, 'search' => '', 'sort' => '', 'dir' => ''])['data'];
    $html = collect($rows)->flatten()->implode('
');
    expect($html)->toContain('DEMO-1')->not->toContain('DEMO-2');
});

it('lists subjects in the order the editors chose, then by name', function () {
    $student = User::factory()->create();
    $this->actingAs($this->admin);
    Category::where('exam_id', $this->exam->id)->delete();
    foreach ([['Zoology', 1], ['Anatomy', 2], ['Botany', 1]] as [$name, $order]) {
        $category = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => $name, 'slug' => strtolower($name), 'sort_order' => $order]);
        Question::create(['exam_id' => $this->exam->id, 'category_id' => $category->id, 'code' => 'ORD-'.$name, 'body' => 'Case',
            'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    }

    $this->withSession(['exam_id' => $this->exam->id])->get('/questions/bank')->assertInertia(fn (Assert $page) => $page
        ->where('categories.data.0.name', 'Botany')
        ->where('categories.data.1.name', 'Zoology')
        ->where('categories.data.2.name', 'Anatomy'));
});

it('shows the Stripe webhook log to billing staff only, read-only', function () {
    $this->actingAs($this->admin)->get(StripeEventResource::getUrl())->assertOk()
        ->assertSee('Stripe webhook')->assertSee('Card payments')->assertSee('Last test event');
    $student = User::factory()->create();
    $student->assignRole('student');
    expect(StripeEventResource::canCreate())->toBeFalse();
    $this->actingAs($student)->get(StripeEventResource::getUrl())->assertForbidden();
});

it('lets only admins delete lines of the Stripe webhook log', function () {
    $event = StripeEvent::create(['event_id' => 'evt_old_test', 'type' => StripeEvent::TEST_TYPE, 'status' => StripeEvent::STATUS_IGNORED]);
    $other = StripeEvent::create(['event_id' => 'evt_other', 'type' => 'checkout.session.expired', 'status' => StripeEvent::STATUS_PROCESSED]);

    $billing = User::factory()->create();
    $billing->givePermissionTo('billing.subscriptions.view');
    expect($billing->can('viewAny', StripeEvent::class))->toBeTrue()
        ->and($billing->can('delete', $event))->toBeFalse();

    $this->actingAs($this->admin);
    Livewire::test(ListStripeEvents::class)->callTableAction('delete', $event)->assertHasNoTableActionErrors();
    expect(StripeEvent::whereKey($event->id)->exists())->toBeFalse()
        ->and(StripeEvent::whereKey($other->id)->exists())->toBeTrue();
});
