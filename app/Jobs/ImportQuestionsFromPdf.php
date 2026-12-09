<?php

namespace App\Jobs;

use App\Models\Category;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\QuestionImport;
use App\Models\User;
use App\Services\HtmlQuizParser;
use App\Services\PdfImportException;
use App\Services\PdfQuestionParser;
use App\Support\Notify;
use App\Support\QuestionContent;
use App\Support\SubjectNames;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Turns an uploaded PDF or HTML quiz page (question bank or past paper) into
 * MCQs, without AI. A PDF's text is read with smalot/pdfparser and split into
 * questions by App\Services\PdfQuestionParser; an HTML quiz page's question
 * data is read by App\Services\HtmlQuizParser (no script is run). Questions
 * are saved as drafts unless the admin chose to publish them, which also
 * publishes the chosen past paper. PDF codes come from the file's hash and
 * the question number, HTML codes from each question's id in the page, so
 * uploading the same file again updates those questions.
 */
class ImportQuestionsFromPdf implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 3;

    public const MAX_BYTES = 20 * 1024 * 1024;

    public function __construct(public int $importId)
    {
        $this->onQueue('imports');
    }

    /** @return list<WithoutOverlapping> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('question-import-'.$this->importId))->expireAfter(1260)->dontRelease()];
    }

    public function handle(PdfQuestionParser $parser, HtmlQuizParser $html): void
    {
        $import = QuestionImport::find($this->importId);
        if ($import === null || $import->status === 'completed') {
            return;
        }
        try {
            $this->process($import, $parser, $html);
        } catch (PdfImportException $exception) {
            $import->update(['status' => 'failed', 'failure' => $exception->getMessage()]);
            $this->tell($import, 'PDF upload failed', $exception->getMessage(), 'danger');
        }
    }

    private function process(QuestionImport $import, PdfQuestionParser $parser, HtmlQuizParser $html): void
    {
        if (! User::find($import->user_id)?->can('create', Question::class)) {
            throw new PdfImportException('The uploader no longer has content management permission.');
        }
        $disk = Storage::disk('local');
        if (! str_starts_with($import->path, 'question-imports/') || ! $disk->exists($import->path)) {
            throw new PdfImportException('The private PDF file is unavailable.');
        }
        if ($disk->size($import->path) > self::MAX_BYTES) {
            throw new PdfImportException('The PDF is larger than 20 MB. Split it into smaller files.');
        }
        $pdf = (string) $disk->get($import->path);
        $isHtml = ! str_starts_with($pdf, '%PDF') && $html->looksLikeQuiz($pdf);
        if (! str_starts_with($pdf, '%PDF') && ! $isHtml) {
            throw new PdfImportException('This file is not a PDF or an HTML quiz page (questions in Q.push(...[ … ]) or const Q = [ … ]).');
        }
        if ($import->past_paper_id && ! PastPaper::whereKey($import->past_paper_id)->where('exam_id', $import->exam_id)->exists()) {
            throw new PdfImportException('The past paper must belong to the selected exam.');
        }
        $import->update(['status' => 'processing', 'failure' => null]);

        if ($isHtml) {
            $questions = $html->parse($pdf);
            if ($questions === []) {
                throw new PdfImportException('No MCQs were found in this HTML page. The question data must be a JSON list in Q.push(...[ … ]) or const Q = [ … ].');
            }
        } else {
            $text = $parser->text($pdf);
            if (trim($text) === '') {
                throw new PdfImportException('No text was found in this PDF. A scanned PDF (pictures of pages) cannot be read; use a text PDF, or CSV/XLSX.');
            }
            $questions = $parser->parse($text);
            if ($questions === []) {
                throw new PdfImportException('No MCQs were found. Check that the PDF follows the format shown in the upload form (numbered questions, A–E options and "Answer: B").');
            }
        }

        // Subjects match loosely: "Gastroenterology & Hepatology" finds "Gastroenterology and Hepatology".
        $byName = Category::where('exam_id', $import->exam_id)->pluck('id', 'name')
            ->mapWithKeys(fn (int $id, string $name): array => [self::subjectKey($name) => $id]);
        $prefix = $isHtml ? 'HTML-' : 'PDF-'.substr(sha1($pdf), 0, 8).'-';
        $errors = [];
        foreach ($questions as $question) {
            $import->increment('processed');
            try {
                // The question's own "Subject:" line first, then the subject chosen for the whole PDF.
                $this->save($import, $question, $prefix, $byName->get(self::subjectKey($question['subject'])) ?? $import->category_id);
                $import->increment('imported');
            } catch (ValidationException $exception) {
                $import->increment('rejected');
                $errors[] = ['row' => $question['number'], 'message' => collect($exception->errors())->flatten()->first() ?? 'Invalid question.'];
            }
        }

        $import->update(['status' => 'completed', 'last_row' => count($questions), 'errors' => array_slice($errors, 0, 200)]);
        $import->refresh();
        // Publishing a past paper's MCQs also publishes the paper, or students would not see them.
        if ($import->publish && $import->past_paper_id && $import->imported > 0) {
            PastPaper::whereKey($import->past_paper_id)->update(['is_published' => true]);
        }
        $this->tell($import, ($isHtml ? 'HTML' : 'PDF').' upload finished',
            $import->imported.' MCQs saved'.($import->publish ? '' : ' as drafts').', '.$import->rejected.' skipped.', $import->rejected > 0 ? 'warning' : 'success');
    }

    /**
     * The one MCQ of this exam whose case starts with the same words (first 200 letters and digits,
     * case and punctuation ignored) and whose correct answer reads the same; live ones first.
     *
     * @param  array<string, mixed>  $mcq
     */
    private function sameCase(int $examId, array $mcq): ?Question
    {
        $case = self::plain((string) $mcq['stem']);
        $answer = self::plain((string) ($mcq['options'][$mcq['correct_option']] ?? ''));
        $start = mb_substr(ltrim((string) $mcq['stem']), 0, 30);
        if (mb_strlen($case) < 60 || $answer === '' || mb_strlen($start) < 30) {
            return null;
        }
        $matches = Question::withTrashed()->where('exam_id', $examId)
            ->whereRaw("body LIKE ? ESCAPE '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $start).'%'])
            ->limit(50)->get()
            ->filter(fn (Question $question): bool => self::plain($question->body) === $case
                && self::plain((string) ($question->options[$question->correct_option] ?? '')) === $answer);
        $live = $matches->filter(fn (Question $question): bool => ! $question->trashed());
        $pick = $live->isNotEmpty() ? $live : $matches;

        return $pick->count() === 1 ? $pick->first() : null;
    }

    /** Letters and digits of the first 200 characters, lower case: what two versions of a text share. */
    private static function plain(string $text): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', mb_substr(strip_tags($text), 0, 200)) ?? '');
    }

    /**
     * @param  array{number: int, key?: string, stem: string, options: array<string, string>, correct_option: string|null, explanation: string, subject: string, title: string, key_points: string, mnemonics: string, references?: list<array{source: string, title: string}>, image_links?: list<array{label: string, url: string}>, youtube_links?: list<array{label: string, url: string}>, source?: string}  $mcq
     */
    private function save(QuestionImport $import, array $mcq, string $prefix, ?int $categoryId): void
    {
        $number = $mcq['number'];
        if ($mcq['stem'] === '') {
            throw ValidationException::withMessages(['body' => 'Question '.$number.' has no question text.']);
        }
        if (count($mcq['options']) < 2) {
            throw ValidationException::withMessages(['options' => 'Question '.$number.': fewer than 2 options (A., B., …) were found.']);
        }
        if ($mcq['correct_option'] === null) {
            throw ValidationException::withMessages(['correct_option' => 'Question '.$number.': no answer was found (add "Answer: B" under it, or an answer key).']);
        }
        $note = null;
        if ($categoryId === null) {
            $note = $mcq['subject'] !== ''
                ? 'Subject "'.Str::limit($mcq['subject'], 80).'" was not found in this exam: moved to "Unsorted (PDF import)".'
                : 'No subject (no "Subject:" line and none chosen for the upload): moved to "Unsorted (PDF import)".';
            $categoryId = $this->unsorted($import->exam_id);
        }

        $code = $prefix.(isset($mcq['key']) ? strtoupper($mcq['key']) : str_pad((string) $number, 3, '0', STR_PAD_LEFT));
        $question = Question::withTrashed()->firstOrNew(['exam_id' => $import->exam_id, 'code' => $code]);
        // The same question uploaded from a page with another title ("Pharmacology" instead of
        // "Pharmacology and Therapeutics") has the same fingerprint behind another subject: update
        // that MCQ rather than adding a copy.
        if (! $question->exists && preg_match('/^HTML-.+-([0-9A-F]{12})$/', $code, $fingerprint) === 1) {
            $same = Question::withTrashed()->where('exam_id', $import->exam_id)->where('code', 'like', 'HTML-%-'.$fingerprint[1])->limit(2)->get();
            if ($same->count() === 1) {
                $question = $same->first();
            }
        }
        // Another version of the same page (a word or a symbol changed in the case) gives another
        // fingerprint: the same case and the same correct answer is still the same MCQ.
        if (! $question->exists) {
            $question = $this->sameCase($import->exam_id, $mcq) ?? $question;
        }
        $question->fill([
            'category_id' => $categoryId,
            'past_paper_id' => $import->past_paper_id,
            'body' => $mcq['stem'],
            'options' => array_map(fn (string $text): string => Str::limit($text, 2000, ''), $mcq['options']),
            'correct_option' => $mcq['correct_option'],
            'explanation' => $mcq['explanation'] !== '' ? $mcq['explanation'] : null,
            'key_points' => $mcq['key_points'] !== '' ? $mcq['key_points'] : null,
            'mnemonics' => $mcq['mnemonics'] !== '' ? $mcq['mnemonics'] : null,
            // The topic ("Hypertrophic cardiomyopathy") drives the Google Images and YouTube links.
            'image_search' => $mcq['title'] !== '' ? Str::limit($mcq['title'], 200, '') : null,
            'references' => isset($mcq['references']) ? QuestionContent::cleanReferences($mcq['references']) : $question->references,
            'image_links' => isset($mcq['image_links']) ? QuestionContent::cleanLinks($mcq['image_links']) : $question->image_links,
            'youtube_links' => isset($mcq['youtube_links']) ? QuestionContent::cleanYoutubeLinks($mcq['youtube_links']) : $question->youtube_links,
            'source_reference' => isset($mcq['source']) && $mcq['source'] !== ''
                ? Str::limit($mcq['source'], 200, '').' (HTML upload #'.$import->id.')'
                : 'PDF upload #'.$import->id.', question '.$number,
            'needs_review' => $note !== null,
            'review_note' => $note,
            'is_published' => $import->publish,
        ]);
        $question->deleted_at = null;
        $question->save();
    }

    /**
     * A subject name for matching: case, "&" versus "and", HTML entities, spaces and
     * punctuation do not matter ("Gastroenterology &amp; Hepatology" = "gastroenterology and hepatology"),
     * nor a list number or a common misspelling ("07-Heamatology" = "Haematology", see SubjectNames).
     */
    public static function subjectKey(string $name): string
    {
        $name = SubjectNames::forMatching(html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $name = Str::lower($name);
        $name = str_replace('&', ' and ', $name);

        return preg_replace('/[^\p{L}\p{N}]+/u', '', $name) ?? $name;
    }

    /** The subject for questions whose subject is missing or unknown. */
    private function unsorted(int $examId): int
    {
        return Category::firstOrCreate(['exam_id' => $examId, 'slug' => 'unsorted-pdf-import'], ['name' => 'Unsorted (PDF import)'])->id;
    }

    private function tell(QuestionImport $import, string $title, string $body, string $color): void
    {
        $user = User::find($import->user_id);
        if ($user !== null) {
            Notify::staff([$user], $title.' (#'.$import->id.')', $body, '/admin/question-imports', 'heroicon-o-document-text', $color);
        }
    }

    public function failed(?Throwable $exception): void
    {
        QuestionImport::whereKey($this->importId)->update([
            'status' => 'failed',
            'failure' => 'The PDF import stopped. Check the worker log, then upload the PDF again (questions already saved are updated, not duplicated).',
        ]);
    }
}
