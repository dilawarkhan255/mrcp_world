<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Services\CandidateStatsService;
use App\Services\PracticeService;
use App\Services\QuestionResources;
use App\Support\QuestionContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The free public demo of an exam, in the same screen as the real practice
 * (labels, options, explanation, key points, mnemonic, resources sidebar).
 * The page never holds the answer; it asks the server for it once the
 * visitor has chosen an option.
 */
class ExamDemoController extends Controller
{
    /** Free trial MCQs per exam, chosen in admin with "Add to the free demo" (owner's choice 2026-12-31: 5). */
    public const LIMIT = 5;

    public function show(Request $request, string $slug): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('dashboard');
        }

        $exam = $this->exam($slug);
        // Questions with a picture (ECG, X-ray, diagram) first, then the main MCQ bank, then past papers.
        $questions = $this->demoQuestions($exam)
            ->with(['pastPaper:id,title', 'category:id,name'])
            ->orderByRaw('case when body like ? then 0 else 1 end', ['%![%'])
            ->orderByRaw('past_paper_id is not null')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get(['id', 'code', 'body', 'options', 'past_paper_id', 'category_id', 'system', 'repeat_count']);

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
                'body_html' => QuestionContent::stemHtml($question->body),
                'options' => $question->options,
                'source' => $question->pastPaper !== null ? 'Past paper' : 'Main MCQ bank',
                'labels' => [
                    'subject' => $question->category?->name,
                    'system' => $question->system,
                    'repeats' => (int) $question->repeat_count,
                    // Never before the answer: an upload's topic often names it (sent as "topic" with the answer).
                    'reference' => null,
                ],
            ])->all(),
        ]);
    }

    /**
     * The result of one demo question once the visitor has chosen: the same
     * answer, explanation and resources a subscriber sees.
     */
    public function answer(Request $request, string $slug, int $question): JsonResponse
    {
        $exam = $this->exam($slug);
        $model = $this->demoQuestions($exam)->with('category:id,name')->whereKey($question)->firstOrFail();
        $choice = $request->validate([
            'choice' => ['required', 'string', 'in:'.implode(',', array_keys((array) $model->options))],
        ])['choice'];

        $snapshot = app(PracticeService::class)->snapshot($model);

        return response()->json([
            'is_correct' => $choice === $model->correct_option,
            'correct_option' => $model->correct_option,
            ...QuestionContent::reveal($snapshot),
            'candidates' => app(CandidateStatsService::class)->forQuestion($model->id),
            'resources' => app(QuestionResources::class)->forQuestion($model->id, $snapshot),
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
