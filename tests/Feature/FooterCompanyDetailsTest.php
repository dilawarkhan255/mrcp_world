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
