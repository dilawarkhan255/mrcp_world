<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Support\ExamPage;
use App\Support\LegalText;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public About us page: who runs the site, how the MCQs are written and checked, who it is
 * for and how to reach the team (totals and features are on the home page). The content team is
 * shown only once the owner adds real people to config legal.content_team.
 */
class AboutController extends Controller
{
    public function __invoke(): Response
    {
        $exams = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->with('qbank:id,slug')->get(['id', 'qbank_id', 'content_exam_id', 'name', 'slug']);

        return Inertia::render('Legal/About', [
            'appName' => (string) config('app.name'),
            'exams' => $exams->map(fn (Exam $exam): array => [
                'name' => $exam->name,
                'slug' => $exam->slug,
                'page' => ExamPage::urlFor($exam->qbank?->slug),
            ])->values()->all(),
            'team' => collect((array) config('legal.content_team'))
                ->filter(fn ($person): bool => is_array($person) && trim((string) ($person['name'] ?? '')) !== '')
                ->map(fn (array $person): array => ['name' => trim((string) $person['name']), 'role' => trim((string) ($person['role'] ?? ''))])
                ->values()->all(),
            'email' => (string) config('legal.email'),
            'owner' => ['person' => trim((string) config('legal.owner_person')), 'company' => LegalText::ownerName()],
        ]);
    }
}
