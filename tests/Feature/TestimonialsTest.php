<?php

use App\Filament\Resources\TestimonialResource\Pages\ManageTestimonials;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

// Audit 2026-12-31: real reviews from admin; nothing on the home page while none is published.
it('shows no reviews section while none is published, and the published ones after', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('testimonials', []))->assertDontSee('id="reviews"', false);
    expect(Testimonial::count())->toBe(0);

    Testimonial::create(['name' => 'Draft Person', 'quote' => 'Not yet shown', 'is_published' => false]);
    Testimonial::create(['name' => 'Dr. R', 'detail' => 'MRCP Part 1', 'quote' => 'Clear explanations.', 'is_published' => true]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('testimonials', [['name' => 'Dr. R', 'detail' => 'MRCP Part 1', 'quote' => 'Clear explanations.']]))
        ->assertSee('Clear explanations.')->assertDontSee('Not yet shown');
});

it('lets an admin add a review and keeps editors out', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs($admin)->test(ManageTestimonials::class)
        ->callAction('create', data: ['name' => 'Dr. S', 'quote' => 'Real words', 'is_published' => true, 'sort_order' => 0])
        ->assertHasNoActionErrors();
    expect(Testimonial::where('name', 'Dr. S')->value('is_published'))->toBeTrue();

    $editor = User::factory()->create();
    $editor->assignRole('editor');
    $this->actingAs($editor)->get('/admin/testimonials')->assertForbidden();
});
