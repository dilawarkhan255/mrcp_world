<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Support\ExamPage;
use App\Support\McqOfTheDay;
use App\Support\SampleQuestions;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            // The home page (pricing is a section of it: a #fragment is not a separate page for search engines).
            ['loc' => rtrim(route('home'), '/').'/', 'changefreq' => 'weekly', 'priority' => '1.0'],
        ];

        // The page of each exam on sale (MRCP Part 1, MRCP Part 2).
        foreach (array_keys(ExamPage::PAGES) as $page) {
            if (ExamPage::data($page) !== null) {
                $urls[] = ['loc' => route('exam-page', $page), 'changefreq' => 'weekly', 'priority' => '0.9'];
            }
            if (SampleQuestions::data($page) !== null) {
                $urls[] = ['loc' => route('sample-questions', $page), 'changefreq' => 'weekly', 'priority' => '0.8'];
            }
            if (McqOfTheDay::data($page) !== null) {
                $urls[] = ['loc' => route('mcq-of-the-day', $page), 'changefreq' => 'daily', 'priority' => '0.7'];
            }
        }

        // The free demo of each exam that has demo MCQs (an empty demo page is not listed).
        foreach (Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() as $exam) {
            if (Question::published()->where('is_demo', true)->where('exam_id', $exam->contentId())->exists()) {
                $urls[] = ['loc' => route('landing.demo', $exam->slug), 'changefreq' => 'monthly', 'priority' => '0.7'];
            }
        }

        $urls[] = ['loc' => route('how-to-subscribe'), 'changefreq' => 'monthly', 'priority' => '0.6'];
        $urls[] = ['loc' => route('secure-payment'), 'changefreq' => 'monthly', 'priority' => '0.5'];
        $urls[] = ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.5'];
        $urls[] = ['loc' => route('legal.terms'), 'changefreq' => 'yearly', 'priority' => '0.3'];
        $urls[] = ['loc' => route('legal.privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'];
        $urls[] = ['loc' => route('legal.refunds'), 'changefreq' => 'yearly', 'priority' => '0.3'];
        $urls[] = ['loc' => route('contact'), 'changefreq' => 'yearly', 'priority' => '0.3'];

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
