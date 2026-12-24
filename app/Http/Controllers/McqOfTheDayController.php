<?php

namespace App\Http\Controllers;

use App\Support\ExamPage;
use App\Support\McqOfTheDay;
use Inertia\Inertia;
use Inertia\Response;

/** Today's free MCQ: /mrcp-part-1/mcq-of-the-day (App\Support\McqOfTheDay). */
class McqOfTheDayController extends Controller
{
    public function __invoke(string $page): Response
    {
        $data = McqOfTheDay::data($page);
        abort_if($data === null, 404);
        $other = collect(array_keys(ExamPage::PAGES))->first(fn (string $key): bool => $key !== $page && McqOfTheDay::data($key) !== null);

        return Inertia::render('McqOfTheDay', [
            'appName' => (string) config('app.name'),
            ...$data,
            'bankTotal' => (int) (ExamPage::data($page)['stats']['questions'] ?? $data['total']),
            'other' => $other === null ? null : ['href' => '/'.$other.'/mcq-of-the-day', 'name' => 'MRCP '.ExamPage::PAGES[$other]['part']],
        ]);
    }
}
