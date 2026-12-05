<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Support\QuestionContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExamDemoController extends Controller
{
    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        $exam = Exam::where('slug', $slug)->where('is_active', true)->firstOrFail();
        // Main MCQ bank questions first, then those from past papers.
        $questions = Question::published()
            ->where('exam_id', $exam->contentId())
            ->where('is_demo', true)
            ->with('pastPaper:id,title')
            ->orderByRaw('past_paper_id is not null')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'body', 'options', 'correct_option', 'explanation', 'mnemonics', 'past_paper_id']);

        return Inertia::render('ExamDemo', [
            'appName' => (string) config('app.name'),
            'exam' => [
                'name' => $exam->name,
                'slug' => $exam->slug,
                'description' => $exam->description,
            ],
            'questions' => $questions->map(fn (Question $question): array => [
                'id' => $question->id,
                'body' => $question->body,
                'body_html' => QuestionContent::html($question->body),
                'options' => $question->options,
                'correct_option' => $question->correct_option,
                'explanation' => $question->explanation,
                'explanation_html' => QuestionContent::explanationHtml($question->explanation),
                'mnemonics_html' => QuestionContent::html($question->mnemonics),
                'source' => $question->pastPaper !== null ? 'Past paper' : 'Main MCQ bank',
            ])->all(),
        ]);
    }
}
