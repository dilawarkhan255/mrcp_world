<?php

use Inertia\Testing\AssertableInertia as Assert;

it('shares the office address, email and phone for the footer', function () {
    config([
        'legal.owner' => 'Example Ltd, a company registered in England and Wales (company number 123)',
        'legal.address' => 'Registered office: 1 Example Street, London',
        'legal.email' => 'hello@example.test',
        'legal.phone' => '0100 000000',
    ]);

    // Only the address itself: no company name, number, "Registered office" label or site address.
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('company.address', '1 Example Street, London')
        ->where('company.email', 'hello@example.test')
        ->where('company.phone', '+92 100 000000') // International format (audit 2026-12-31).
        ->missing('company.owner')
        ->missing('company.website'));
    $this->get('/contact')->assertInertia(fn (Assert $page) => $page->where('address', '1 Example Street, London'));

    expect(file_get_contents(resource_path('js/components/landing/SiteFooter.vue')))
        ->not->toContain('company.owner')->not->toContain('website')->toContain('company.address');
});

it('hides company details that are unset or still placeholders', function () {
    config(['legal.address' => '[POSTAL ADDRESS]', 'legal.phone' => '']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('company.address', null)
        ->where('company.phone', null));
});
