<?php

use App\Support\HtmlToMarkdown;

it('reads a bar chart drawn with HTML as label and value, not glued together', function () {
    $html = '<figure><figcaption>Approximate sensitivity in SLE</figcaption>'
        .'<div class="br"><span class="bl">ANA</span><span class="bt"><span class="bf" style="width:97%"></span></span><span class="bv">97%</span></div>'
        .'<div class="br"><span class="bl">Anti-dsDNA</span><span class="bt"><span class="bf" style="width:65%"></span></span><span class="bv">65%</span></div></figure>';

    $markdown = (new HtmlToMarkdown)->markdown($html);

    expect($markdown)->toContain("ANA: 97%\n\nAnti-dsDNA: 65%")->not->toContain('ANA97%');
});

it('leaves other blocks of spans as they were', function () {
    expect(trim((new HtmlToMarkdown)->markdown('<div><span>H</span><span>2</span>O</div>')))->toBe('H2O');
});
