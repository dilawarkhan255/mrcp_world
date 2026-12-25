<?php

namespace App\Http\Controllers;

use App\Models\AtlasImage;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Plan;
use App\Models\Question;
use App\Models\TextbookChapter;
use App\Support\ExamPage;
use App\Support\LandingCopy;
use App\Support\McqOfTheDay;
use App\Support\SampleQuestions;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * /llms.txt: a short Markdown summary of the site for AI search engines and assistants
 * (the llms.txt convention), built from the real totals, subjects and plans.
 */
class LlmsTxtController extends Controller
{
    public function __invoke(): Response
    {
        return response(self::text(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The summary, cached for an hour (also the facts of the visitor help chat, App\Services\HelpChat). */
    public static function text(): string
    {
        return Cache::remember('llms-txt', now()->addHour(), fn (): string => (new self)->build());
    }

    private function build(): string
    {
        $name = (string) config('app.name');
        $url = rtrim((string) config('app.url'), '/');
        $exams = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'content_exam_id', 'name', 'slug', 'description']);

        $lines = [
            '# '.$name,
            '',
            '> '.$name.' is an online question bank for the MRCP(UK) Part 1 and MRCP(UK) Part 2 Written exams. '
                .(string) LandingCopy::get('hero.body'),
            '',
            '## What it offers',
            '',
        ];
        $contentIds = $exams->map(fn (Exam $exam): int => $exam->contentId())->unique()->values();
        $lines[] = '- '.number_format(Question::published()->whereIn('exam_id', $contentIds)->count()).' exam-style MCQs with detailed explanations, key points and memory aids';
        $papers = PastPaper::counts($contentIds);
        if ($papers['papers'] > 0) {
            $lines[] = '- '.$papers['papers'].' dated past '.($papers['papers'] === 1 ? 'paper' : 'papers');
        }
        if ($papers['sets'] > 0) {
            $lines[] = '- '.$papers['sets'].' subject sets of past paper MCQs';
        }
        $lines[] = '- '.TextbookChapter::published()->whereIn('exam_id', $contentIds)->count().' extended textbook chapters, by subject';
        $lines[] = '- '.number_format(AtlasImage::published()->count()).' clinical pictures in the Image Atlas';
        $lines[] = '- Timed mock exams, including a full exam of two 100-MCQ, 3-hour papers with the official subject mix';
        $lines[] = '- Progress by subject, a review queue, flashcards (Knowledge Tutor) and an AI tutor';
        $lines[] = '- Works in any up-to-date browser on a phone, tablet or computer';
        $lines[] = '';

        $lines[] = '## Exams';
        $lines[] = '';
        foreach ($exams as $exam) {
            $count = Question::published()->where('exam_id', $exam->contentId())->count();
            $subjects = Category::where('exam_id', $exam->contentId())
                ->whereHas('questions', fn ($query) => $query->published()->whereNull('past_paper_id'))
                ->where('name', 'not like', 'Unsorted%')
                ->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
            $lines[] = '### '.$exam->name;
            $lines[] = '';
            if ($exam->description) {
                $lines[] = $exam->description;
                $lines[] = '';
            }
            $lines[] = '- '.number_format($count).' MCQs'.($subjects !== [] ? ' in '.count($subjects).' subjects: '.implode(', ', $subjects) : '');
            $lines[] = '- [Free '.$exam->name.' demo]('.route('landing.demo', $exam->slug).'): a few questions in the real practice screen, with answers and explanations, no account needed';
            $lines[] = '';
        }

        $lines[] = '## Plans';
        $lines[] = '';
        $plans = Plan::where('is_active', true)->with('qbank:id,name,is_active')->orderBy('sort_order')->orderBy('duration_days')->get()
            ->filter(fn (Plan $plan): bool => $plan->qbank === null || $plan->qbank->is_active);
        foreach ($plans->groupBy(fn (Plan $plan): string => $plan->qbank->name ?? $plan->name) as $qbank => $group) {
            $lines[] = '- '.$qbank.': '.$group->map(fn (Plan $plan): string => $plan->durationLabel().' '.$plan->priceLabel())->implode(', ').'. Each Qbank is bought separately; payment by card. Access opens after the payment, once the email address is confirmed.';
        }
        $lines[] = '';

        $lines[] = '## Pages';
        $lines[] = '';
        $lines[] = '- [Home]('.$url.'/): features, exams, plans and FAQ';
        $lines[] = '- [How to subscribe]('.route('how-to-subscribe').'): the four steps';
        $lines[] = '- [Paying safely]('.route('secure-payment').'): how card payment by Stripe works';
        $lines[] = '- [About us]('.route('about').'): who runs the site and how MCQs are checked';
        foreach (array_keys(ExamPage::PAGES) as $page) {
            if (($exam = ExamPage::data($page)) !== null) {
                $lines[] = '- ['.$exam['name'].' Question Bank]('.route('exam-page', $page).'): subjects, format, plans and FAQ';
            }
            if (($sample = SampleQuestions::data($page)) !== null) {
                $lines[] = '- ['.$sample['name'].' sample questions]('.route('sample-questions', $page).'): '.count($sample['questions']).' free MCQs with answers and explanations';
            }
            if (($daily = McqOfTheDay::data($page)) !== null) {
                $lines[] = '- ['.$daily['name'].' MCQ of the day]('.route('mcq-of-the-day', $page).'): a new free MCQ with its answer and explanation every day';
            }
        }
        $lines[] = '- [Create an account]('.route('register').')';
        $lines[] = '- [Contact]('.route('contact').')';
        $lines[] = '- [Terms of use]('.route('legal.terms').')';
        $lines[] = '- [Privacy notice]('.route('legal.privacy').')';
        $lines[] = '- [Refund policy]('.route('legal.refunds').')';
        $lines[] = '';

        $lines[] = '## FAQ';
        $lines[] = '';
        foreach (LandingCopy::faq() as $item) {
            $lines[] = '- **'.$item['q'].'** '.$item['a'].($item['href'] !== null ? ' ('.$url.$item['href'].')' : '');
        }

        return implode("\n", $lines)."\n";
    }
}
