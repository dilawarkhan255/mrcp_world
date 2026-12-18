<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Support\LegalText;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public About us page: what the site is, who it is for, what a subscriber gets (real
 * totals, the same as the home page) and how to reach the team. No names or titles of
 * people are shown until the owner provides them.
 */
class AboutController extends Controller
{
    public function __invoke(): Response
    {
        $exams = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'content_exam_id', 'name', 'slug']);

        return Inertia::render('Legal/About', [
            'appName' => (string) config('app.name'),
            'stats' => LandingController::totals(),
            'exams' => $exams->map(fn (Exam $exam): array => [
                'name' => $exam->name,
                'slug' => $exam->slug,
                'questions' => Question::published()->where('exam_id', $exam->contentId())->count(),
            ])->values()->all(),
            'email' => (string) config('legal.email'),
            'owner' => ['person' => trim((string) config('legal.owner_person')), 'company' => LegalText::ownerName()],
        ]);
    }
}
