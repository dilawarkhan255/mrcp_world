<?php

use Inertia\Testing\AssertableInertia as Assert;

it('shares the company address, email and phone for the footer', function () {
    config([
        'legal.owner' => 'Example Ltd',
        'legal.address' => '1 Example Street, London',
        'legal.email' => 'hello@example.test',
        'legal.phone' => '0100 000000',
    ]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('company.owner', 'Example Ltd')
        ->where('company.address', '1 Example Street, London')
        ->where('company.email', 'hello@example.test')
        ->where('company.phone', '0100 000000'));
});

it('hides company details that are unset or still placeholders', function () {
    config(['legal.address' => '[POSTAL ADDRESS]', 'legal.phone' => '']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('company.address', null)
        ->where('company.phone', null));
});

it('shares the site address for the footer from APP_URL', function () {
    config(['app.url' => 'https://example.test/']);

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('company.website', 'https://example.test'));
    expect(file_get_contents(resource_path('js/components/landing/SiteFooter.vue')))->toContain('<Globe')->toContain('{{ websiteLabel }}');
});
