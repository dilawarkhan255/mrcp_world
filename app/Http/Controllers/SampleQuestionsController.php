<?php

namespace App\Http\Controllers;

use App\Support\ExamPage;
use App\Support\SampleQuestions;
use Inertia\Inertia;
use Inertia\Response;

/** Free sample questions with answers and explanations: /mrcp-part-1/sample-questions (App\Support\SampleQuestions). */
class SampleQuestionsController extends Controller
{
    public function __invoke(string $page): Response
    {
        $data = SampleQuestions::data($page);
        abort_if($data === null, 404);

        // The size of the full bank, for "there are N more" (the exam page's own real totals).
        $total = (int) (ExamPage::data($page)['stats']['questions'] ?? 0);

        return Inertia::render('SampleQuestions', ['appName' => (string) config('app.name'), 'total' => $total, ...$data]);
    }
}
