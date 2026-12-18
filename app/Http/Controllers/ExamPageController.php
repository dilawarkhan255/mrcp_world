<?php

namespace App\Http\Controllers;

use App\Support\ExamPage;
use Inertia\Inertia;
use Inertia\Response;

/** The public page of one exam: /mrcp-part-1 or /mrcp-part-2 (App\Support\ExamPage). */
class ExamPageController extends Controller
{
    public function __invoke(string $page): Response
    {
        $data = ExamPage::data($page);
        abort_if($data === null, 404);

        return Inertia::render('ExamPage', ['appName' => (string) config('app.name'), ...$data]);
    }
}
