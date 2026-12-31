<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Widgets\DashboardHero;
use App\Models\ContactMessage;
use App\Models\StripeEvent;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

// Audit 2026-12-31: "Needs attention" first, each line linking to its filtered list; the admin's own timezone.
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = User::factory()->create(['name' => 'Ada Admin']);
    $this->admin->assignRole('admin');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lists what needs attention before the figures, with links to the filtered lists', function () {
    ContactMessage::create(['name' => 'A', 'email' => 'a@example.test', 'message' => 'Hello there']);
    StripeEvent::create(['event_id' => 'evt_1', 'type' => 'checkout.session.completed', 'status' => StripeEvent::STATUS_FAILED, 'attempts' => 1]);
    $this->actingAs($this->admin);

    $hero = Livewire::test(DashboardHero::class);
    $hero->assertSeeInOrder(['Needs attention', '1', 'new contact messages', 'failed payment events', 'MCQs live'])
        ->assertSeeHtml('/admin/contact-messages?tableFilters[status][value]=new')
        ->assertSeeHtml('/admin/stripe-events?tableFilters[status][value]=failed');
});

it('greets and dates in the admin\'s own timezone, saved on the profile page', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-31 23:30', 'UTC'));
    $this->actingAs($this->admin);

    // Unset (UTC default): UK time, still 31 December, evening.
    Livewire::test(DashboardHero::class)->assertSee('Good evening, Ada')->assertSee('Thursday, 31 December 2026');

    Livewire::test(EditProfile::class)->fillForm(['timezone' => 'Asia/Karachi'])->call('save')->assertHasNoFormErrors();
    expect($this->admin->fresh()->timezone)->toBe('Asia/Karachi');

    // 04:30 on 1 January in Karachi.
    $this->actingAs($this->admin->fresh());
    Livewire::test(DashboardHero::class)->assertSee('Good morning, Ada')->assertSee('Friday, 1 January 2027');
    Carbon::setTestNow();
});
