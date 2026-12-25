<?php

use App\Filament\Resources\ProtectionEventResource\Pages\ListProtectionEvents;
use App\Models\ProtectionEvent;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('logs a suspicious action of a signed-in student', function () {
    $student = User::factory()->create();
    $student->assignRole('student');

    $this->actingAs($student)->postJson('/protection/events', ['type' => 'printscreen', 'page' => '/questions/sessions/5'])->assertNoContent();

    expect(ProtectionEvent::sole())->user_id->toBe($student->id)->type->toBe('printscreen')->page->toBe('/questions/sessions/5');
});

it('refuses unknown event types and guests, and does not log staff', function () {
    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->postJson('/protection/events', ['type' => 'anything'])->assertUnprocessable();

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->postJson('/protection/events', ['type' => 'devtools'])->assertNoContent();
    expect(ProtectionEvent::count())->toBe(0);

    auth()->logout();
    $this->postJson('/protection/events', ['type' => 'devtools'])->assertUnauthorized();
});

it('shows the log to admins, read only', function () {
    $student = User::factory()->create(['email' => 'leaker@example.test']);
    ProtectionEvent::create(['user_id' => $student->id, 'type' => 'capture_shortcut', 'page' => '/dashboard']);
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->get('/admin/protection-events')->assertOk();
    $html = Livewire::test(ListProtectionEvents::class)->instance()->yajraRows(['draw' => 1, 'start' => 0, 'length' => 25]);
    expect(json_encode($html))->toContain('leaker@example.test')->toContain('Screenshot shortcut');
});

it('no longer guesses open developer tools from the window size, and never tells anyone a visit was recorded', function () {
    // The size check gave false alarms with browser side panels and page zoom (removed 2026-12-26);
    // the F12 / Ctrl+Shift+I/J/C blocking and the copy protection stay.
    $source = (string) file_get_contents(resource_path('js/composables/useContentProtection.ts'));

    expect($source)->not->toContain('outerWidth')->not->toContain('outerHeight')
        ->not->toContain('mw-devtools-notice')->not->toContain('recorded')
        ->toContain("event.key === 'F12'")->toContain('blockClipboard');
});
