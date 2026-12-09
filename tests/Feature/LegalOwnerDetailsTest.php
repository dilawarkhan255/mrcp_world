<?php

use App\Support\LegalText;
use Inertia\Testing\AssertableInertia as Assert;

it('leaves the company number, place of registration and "Registered office" out of the legal pages', function (string $owner) {
    config([
        'legal.owner' => $owner,
        'legal.address' => 'Registered office: 1 Example Street, London, NW2 7HD',
        'legal.email' => 'help@example.test',
    ]);

    expect(LegalText::ownerName())->toBe('EXAMPLE LTD')
        ->and(LegalText::address())->toBe('1 Example Street, London, NW2 7HD');

    foreach (['/terms' => 'Legal/Terms', '/privacy' => 'Legal/Privacy', '/refund-policy' => 'Legal/Refunds'] as $url => $component) {
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component)
            ->where('sections', function ($sections) {
                $text = collect($sections)->pluck('body')->implode(' ');

                return str_contains($text, 'EXAMPLE LTD, 1 Example Street, London, NW2 7HD')
                    && ! str_contains($text, '17607533') && ! str_contains($text, 'England and Wales')
                    && ! str_contains(strtolower($text), 'registered office') && ! str_contains(strtolower($text), 'company number');
            }));
    }
})->with([
    'name, registration and number' => 'EXAMPLE LTD, a company registered in England and Wales (company number 17607533)',
    'number only' => 'EXAMPLE LTD (company number 17607533)',
    'number after a comma' => 'EXAMPLE LTD, company number 17607533',
    'name only' => 'EXAMPLE LTD',
]);
