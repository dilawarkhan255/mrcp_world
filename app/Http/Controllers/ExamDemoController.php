<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Support\QuestionContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The free public demo of an exam: one question at a time. The page never holds
 * the answer; it asks the server for it once the visitor has chosen an option.
 */
class ExamDemoController extends Controller
{
    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        $exam = $this->exam($slug);
        // Main MCQ bank questions first, then those from past papers.
        $questions = $this->demoQuestions($exam)
            ->with('pastPaper:id,title')
            ->orderByRaw('past_paper_id is not null')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'body', 'options', 'past_paper_id']);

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
                'source' => $question->pastPaper !== null ? 'Past paper' : 'Main MCQ bank',
            ])->all(),
        ]);
    }

    /**
     * The answer and explanation of one demo question, after the visitor has chosen.
     */
    public function answer(Request $request, string $slug, int $question): JsonResponse
    {
        $exam = $this->exam($slug);
        $model = $this->demoQuestions($exam)->whereKey($question)->firstOrFail();
        $choice = $request->validate([
            'choice' => ['required', 'string', 'in:'.implode(',', array_keys((array) $model->options))],
        ])['choice'];

        return response()->json([
            'correct_option' => $model->correct_option,
            'is_correct' => $choice === $model->correct_option,
            'explanation' => $model->explanation,
            'explanation_html' => QuestionContent::explanationHtml($model->explanation),
            'mnemonics_html' => QuestionContent::html($model->mnemonics),
        ]);
    }

    private function exam(string $slug): Exam
    {
        return Exam::where('slug', $slug)->where('is_active', true)->firstOrFail();
    }

    /**
     * @return Builder<Question>
     */
    private function demoQuestions(Exam $exam): Builder
    {
        return Question::published()->where('exam_id', $exam->contentId())->where('is_demo', true);
    }
}
