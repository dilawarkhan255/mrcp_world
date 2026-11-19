<?php

use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Impersonation;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([RoleSeeder::class, ExamSeeder::class, PlanSeeder::class]);
    $this->admin = User::factory()->create(['name' => 'Site Admin']);
    $this->admin->assignRole('admin');
    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
    $this->student = User::factory()->create(['name' => 'Dr Student', 'email' => 'student@example.test']);
    $this->student->assignRole('student');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lets an admin view the app as a student, read-only, and return', function () {
    Log::spy();
    $this->actingAs($this->admin);

    Livewire::test(ManageUsers::class)
        ->assertTableActionVisible('viewAsStudent', $this->student)
        ->assertTableActionHidden('viewAsStudent', $this->editor)
        ->assertTableActionHidden('viewAsStudent', $this->admin)
        ->callTableAction('viewAsStudent', $this->student)
        ->assertRedirect('/dashboard');

    expect(auth()->id())->toBe($this->student->id);
    Log::shouldHaveReceived('notice')->withArgs(fn (string $message, array $context): bool => str_contains($message, 'started viewing') && $context['student_id'] === $this->student->id)->once();

    // The student app knows who is looking, for the yellow bar.
    $this->get('/subscription')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.id', $this->student->id)->where('auth.impersonator', 'Site Admin'));

    // Nothing can be changed in the student's name.
    $this->from('/subscription')->post('/subscription', ['plan_id' => 1, 'payment_reference' => 'TXN-1', 'immediate_access' => true])
        ->assertRedirect('/subscription')->assertSessionHas('status', fn (string $status) => str_contains($status, 'read-only'));
    $this->patch('/settings/profile', ['name' => 'Changed', 'email' => 'changed@example.test']);
    expect(Subscription::count())->toBe(0)->and($this->student->refresh()->name)->toBe('Dr Student');

    // Return to the admin panel.
    $this->post('/impersonation/stop')->assertRedirect('/admin/users');
    expect(auth()->id())->toBe($this->admin->id);
    $this->get('/admin/users')->assertOk();
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('auth.impersonator', null));
});

it('ends the visit instead of logging the admin out', function () {
    $this->actingAs($this->admin);
    Livewire::test(ManageUsers::class)->callTableAction('viewAsStudent', $this->student);

    $this->post('/logout')->assertRedirect('/admin/users');
    expect(auth()->id())->toBe($this->admin->id);
});

it('allows only admins, and only towards student accounts', function () {
    $this->actingAs($this->editor);
    expect(Impersonation::allowed($this->editor, $this->student))->toBeFalse()
        ->and(Impersonation::allowed($this->admin, $this->editor))->toBeFalse()
        ->and(Impersonation::allowed($this->admin, $this->admin))->toBeFalse()
        ->and(Impersonation::allowed($this->admin, $this->student))->toBeTrue();

    expect(fn () => Impersonation::start(request(), $this->editor, $this->student))->toThrow(ValidationException::class);
    expect(auth()->id())->toBe($this->editor->id);

    // Without a visit, stopping does nothing.
    $this->actingAs($this->student)->post('/impersonation/stop')->assertRedirect(route('dashboard'));
    expect(auth()->id())->toBe($this->student->id);
});

it('shows the student app button in the admin top bar instead of the sidebar', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Student app')->assertSee(url('/dashboard'), false);
    expect(file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php')))->not->toContain("NavigationItem::make('Student app')");
});
