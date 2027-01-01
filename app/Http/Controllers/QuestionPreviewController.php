<?php

namespace App\Http\Controllers;

use App\Filament\Resources\QuestionResource;
use App\Models\Question;
use App\Services\CandidateStatsService;
use App\Services\PracticeService;
use App\Services\QuestionResources;
use App\Support\QuestionContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Preview as student" from the admin panel: one MCQ in the real practice screen
 * (labels, options, explanation, resources sidebar), drafts and archived MCQs included.
 * Staff who may view MCQs only; nothing is saved and no student data is touched.
 */
class QuestionPreviewController extends Controller
{
    public function __invoke(Request $request, int $question): Response
    {
        $model = Question::withTrashed()->with(['category:id,name', 'pastPaper:id,title,is_published', 'exam:id,name'])->findOrFail($question);
        abort_unless($request->user()?->can('view', $model), 403);

        $snapshot = app(PracticeService::class)->snapshot($model);

        return Inertia::render('questions/Preview', [
            'question' => [
                'id' => $model->id,
                'code' => $model->code,
                'body' => $snapshot['body'],
                'body_html' => QuestionContent::stemHtml($snapshot['body']),
                'options' => $snapshot['options'],
                'labels' => [
                    'subject' => $model->category?->name,
                    'system' => $model->system,
                    'repeats' => (int) $model->repeat_count,
                    // As students see it: the source label only as the answer's "topic".
                    'reference' => null,
                ],
            ],
            'status' => [
                'exam' => $model->exam?->name,
                'published' => (bool) $model->is_published && ($model->pastPaper === null || $model->pastPaper->is_published),
                'archived' => $model->trashed(),
                'paper' => $model->pastPaper?->title,
            ],
            'result' => [
                'is_correct' => true,
                'correct_option' => $model->correct_option,
                ...QuestionContent::reveal($snapshot),
                'candidates' => app(CandidateStatsService::class)->forQuestion($model->id),
                'resources' => app(QuestionResources::class)->forQuestion($model->id, $snapshot),
            ],
            'editUrl' => QuestionResource::getUrl('view', ['record' => $model->id]),
        ]);
    }
}
