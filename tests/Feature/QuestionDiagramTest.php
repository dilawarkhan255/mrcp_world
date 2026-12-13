<?php

use App\Support\QuestionContent;
use App\Support\QuestionDiagram;
use Illuminate\Support\Facades\Storage;

/** A flowchart as the quiz pages draw it: boxes and arrows coloured only by the page's CSS classes. */
function flowchartSvg(): string
{
    return '<svg viewBox="0 0 560 140"><rect class="fs" x="20" y="10" width="520" height="46" rx="9"/>'
        .'<text x="280" y="38" text-anchor="middle">New RA (NICE NG100)</text>'
        .'<line x1="280" y1="56" x2="280" y2="78" class="ar"/><path d="M274 72 L280 80 L286 72" class="ah"/>'
        .'<rect class="fb" x="20" y="82" width="520" height="46" rx="9"/>'
        .'<text x="280" y="110" text-anchor="middle">First-line: methotrexate (or leflunomide/sulfasalazine) + short-term bridging steroid</text></svg>';
}

it('gives a diagram the colours its page used to give it, so boxes are not drawn black', function () {
    $svg = QuestionDiagram::sanitise(flowchartSvg());

    expect($svg)->toContain('<style id="mw-diagram">')
        ->toContain('rect.fb:not([fill]){fill:#f8fafc')
        ->toContain('line.ar:not([stroke]){stroke:#64748b')
        ->toContain('--ink:#1f2937;')
        ->toContain('--panel:#f1f5f9;');
});

it('makes a flowchart line that is too long for its box smaller, and leaves a short one alone', function () {
    $svg = (string) QuestionDiagram::sanitise(flowchartSvg());

    expect($svg)->toContain('<text x="280" y="38" text-anchor="middle" font-size="14">New RA')
        ->toMatch('/<text x="280" y="110" text-anchor="middle" font-size="1[0-1](\.5)?">First-line/');
});

it('gives shapes with no colour at all a light fill, but keeps the colours a drawing sets', function () {
    $svg = (string) QuestionDiagram::sanitise('<svg viewBox="0 0 560 200"><rect x="0" y="0" width="50" height="50"/>'
        .'<g fill="#ff0000"><circle cx="100" cy="100" r="10"/></g><rect x="60" y="0" width="50" height="50" fill="var(--panel)"/>'
        .'<defs><clipPath id="c"><rect width="10" height="10"/></clipPath></defs></svg>');

    expect($svg)->toContain('<rect x="0" y="0" width="50" height="50" fill="#f1f5f9" stroke="#94a3b8"/>')
        ->toContain('<circle cx="100" cy="100" r="10"/>')
        ->toContain('fill="var(--panel)"/>')
        ->toContain('<rect width="10" height="10"/>');
});

it('cleans a diagram the same way twice', function () {
    $once = (string) QuestionDiagram::sanitise(flowchartSvg());

    expect(QuestionDiagram::sanitise($once))->toBe($once)
        ->and(substr_count($once, 'id="mw-diagram"'))->toBe(1);
});

it('still removes scripts and outside links', function () {
    $svg = (string) QuestionDiagram::sanitise('<svg viewBox="0 0 10 10"><script>alert(1)</script><rect onclick="x()" width="5" height="5" fill="red"/><use href="https://evil.test/a.svg#x"/></svg>');

    expect($svg)->not->toContain('script')->not->toContain('onclick')->not->toContain('evil.test');
});

it('refreshes the saved diagrams in place with diagrams:refresh', function () {
    Storage::fake('public');
    Storage::disk('public')->put('question-diagrams/old.svg', flowchartSvg());

    $this->artisan('diagrams:refresh --dry-run')->expectsOutput('1 diagrams checked, 1 would change.')->assertSuccessful();
    expect(Storage::disk('public')->get('question-diagrams/old.svg'))->toBe(flowchartSvg());

    $this->artisan('diagrams:refresh')->expectsOutput('1 diagrams checked, 1 updated.')->assertSuccessful();
    expect(Storage::disk('public')->get('question-diagrams/old.svg'))->toContain('id="mw-diagram"');

    $this->artisan('diagrams:refresh')->expectsOutput('1 diagrams checked, 0 updated.')->assertSuccessful();
});

it('links saved diagrams with a version, so browsers fetch a refreshed one', function () {
    $html = (string) QuestionContent::html('![Flowchart](/storage/question-diagrams/'.str_repeat('a', 40).'.svg)');

    expect($html)->toContain('.svg?v='.QuestionContent::DIAGRAM_VERSION.'"');
});

it('shows a diagram in the question without the labels that name the answer, and with them in the explanation', function () {
    Storage::fake('public');
    $url = (string) QuestionDiagram::store('<svg viewBox="0 0 600 200"><path d="M0 100 H600" stroke="#000"/>'
        .'<text class="ann" x="500" y="50">J (Osborn) wave - hypothermia</text><text x="10" y="20">Lead II</text></svg>');
    $hash = basename($url, '.svg');
    expect(Storage::disk('public')->get('question-diagrams/'.$hash.'.stem.svg'))->not->toContain('hypothermia')->toContain('Lead II');

    $markdown = '![ECG]('.$url.')';
    expect(QuestionContent::stemHtml($markdown))->toContain($hash.'.stem.svg')
        ->and(QuestionContent::html($markdown))->toContain($hash.'.svg?v=')->not->toContain('.stem.svg');

    // A drawing without answer labels has no copy and is shown as it is.
    $plain = (string) QuestionDiagram::store('<svg viewBox="0 0 10 10"><rect width="5" height="5" fill="red"/></svg>');
    expect(QuestionContent::stemHtml('![d]('.$plain.')'))->toContain(basename($plain, '.svg').'.svg?v=');
});

it('makes the copies without answer labels for saved diagrams with diagrams:refresh', function () {
    Storage::fake('public');
    Storage::disk('public')->put('question-diagrams/'.str_repeat('b', 40).'.svg', '<svg viewBox="0 0 10 10"><text class="ann">Answer</text></svg>');

    $this->artisan('diagrams:refresh')->expectsOutput('1 diagrams checked, 1 updated.')->assertSuccessful();

    expect(Storage::disk('public')->get('question-diagrams/'.str_repeat('b', 40).'.stem.svg'))->not->toContain('Answer');
    $this->artisan('diagrams:refresh')->expectsOutput('1 diagrams checked, 0 updated.')->assertSuccessful();
});
