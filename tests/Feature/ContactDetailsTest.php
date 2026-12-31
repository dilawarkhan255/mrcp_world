<?php

use App\Filament\Pages\ContactDetailsSettings;
use App\Models\User;
use App\Support\ContactDetails;
use App\Support\SiteSettings;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

// Audit 2026-12-31: one place for the public contact details, the phone in international format.
it('shows the phone in international format', function () {
    config(['services.community.whatsapp_country_code' => '92']);

    expect(ContactDetails::internationalPhone('03134488339'))->toBe('+92 313 4488339')
        ->and(ContactDetails::internationalPhone('+92 313 4488339'))->toBe('+92 313 4488339')
        ->and(ContactDetails::internationalPhone('0092-313-4488339'))->toBe('+92 313 4488339')
        ->and(ContactDetails::internationalPhone(''))->toBeNull()
        ->and(ContactDetails::internationalPhone('[PHONE]'))->toBeNull();
});

it('lets an admin replace the support email, phone and address everywhere, and clear them back to .env', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    config(['legal.email' => 'env@example.test', 'legal.phone' => '', 'services.community.whatsapp_country_code' => '92']);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($admin);

    Livewire::test(ContactDetailsSettings::class)
        ->fillForm(['contact_email' => 'help@example.test', 'contact_phone' => '03134488339', 'contact_address' => '1 Test Street, Lahore'])
        ->call('save')->assertHasNoFormErrors();
    expect(SiteSettings::string('contact_email'))->toBe('help@example.test');

    ContactDetails::apply();
    $this->get('/contact')->assertInertia(fn (Assert $page) => $page->where('email', 'help@example.test')->where('phone', '+92 313 4488339')
        ->where('company.phone', '+92 313 4488339')->where('company.address', '1 Test Street, Lahore'));

    SiteSettings::setString('contact_email', '');
    expect(SiteSettings::string('contact_email'))->toBeNull();

    // Editors without the settings permission cannot open the page.
    $editor = User::factory()->create();
    $editor->assignRole('editor');
    $this->actingAs($editor)->get('/admin/contact-details')->assertForbidden();
});
