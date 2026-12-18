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

    $start = Livewire::test(ManageUsers::class)
        ->assertTableActionVisible('viewAsStudent', $this->student)
        ->assertTableActionHidden('viewAsStudent', $this->editor)
        ->assertTableActionHidden('viewAsStudent', $this->admin)
        ->callTableAction('viewAsStudent', $this->student)
        ->effects['redirect'];

    // The panel's Livewire request only sends the browser to a signed link; the account changes
    // in that full page load (a switch inside the Livewire request gave "This page has expired" and 403).
    expect($start)->toContain('/impersonation/start/'.$this->student->id)->toContain('signature=')
        ->and(auth()->id())->toBe($this->admin->id);
    $this->get($start)->assertRedirect('/dashboard');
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
    $this->get(Impersonation::startUrl($this->admin, $this->student));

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

it('opens the visit only from a signed link of the admin who asked', function () {
    $this->actingAs($this->admin);
    $this->get('/impersonation/start/'.$this->student->id.'?by='.$this->admin->id)->assertForbidden();
    // Another admin's link, an editor, a staff target: refused.
    $other = User::factory()->create();
    $other->assignRole('admin');
    $this->get(Impersonation::startUrl($other, $this->student))->assertForbidden();
    $this->get(Impersonation::startUrl($this->admin, $this->editor))->assertForbidden();
    $this->actingAs($this->editor)->get(Impersonation::startUrl($this->editor, $this->student))->assertForbidden();
    expect(auth()->id())->toBe($this->editor->id);
    // An old link has expired.
    $old = Impersonation::startUrl($this->admin, $this->student);
    $this->travel(3)->minutes();
    $this->actingAs($this->admin)->get($old)->assertForbidden();
    expect(auth()->id())->toBe($this->admin->id);
});

it('returns to the admin panel as a full page, never inside the student app', function () {
    $this->actingAs($this->admin)->get(Impersonation::startUrl($this->admin, $this->student));

    // Inertia's "Return to the admin panel" gets a location answer: the browser loads the panel itself.
    $this->post('/impersonation/stop', [], ['X-Inertia' => 'true'])
        ->assertStatus(409)->assertHeader('X-Inertia-Location', '/admin/users');
    expect(auth()->id())->toBe($this->admin->id);

    $this->get(Impersonation::startUrl($this->admin, $this->student));
    $this->post('/logout', [], ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location', '/admin/users');
    expect(auth()->id())->toBe($this->admin->id);
});

it('ends the visit when the admin panel is opened, instead of a 403 page', function () {
    $this->actingAs($this->admin)->get(Impersonation::startUrl($this->admin, $this->student));
    expect(auth()->id())->toBe($this->student->id);

    $this->get('/admin/users')->assertRedirect(url('/admin/users'));
    expect(auth()->id())->toBe($this->admin->id);
    $this->get('/admin/users')->assertOk();
    $this->get('/subscription')->assertInertia(fn (Assert $page) => $page->where('auth.impersonator', null));
});

it('does not reload the admin table when an action leaves the page', function () {
    expect(file_get_contents(resource_path('js/admin-yajra.ts')))->toContain('if (effects?.redirect) return;');
});
