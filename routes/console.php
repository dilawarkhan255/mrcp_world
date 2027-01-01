<?php

use App\Models\HelpChat;
use App\Models\Question;
use App\Models\SiteVisit;
use App\Services\CandidateStatsService;
use App\Services\DeviceGuard;
use App\Services\KnowledgeTutorService;
use App\Services\PaymentReminders;
use App\Services\SubscriptionService;
use App\Support\DuplicateQuestions;
use App\Support\LongAnswerCue;
use App\Support\PublicCache;
use App\Support\QuestionDiagram;
use App\Support\SubjectNames;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stats:refresh {--full : Recompute every question instead of those answered since the last run}', function (CandidateStatsService $stats) {
    $count = $stats->refresh((bool) $this->option('full'));
    $this->info("Candidate statistics refreshed for {$count} questions.");
    $facts = app(KnowledgeTutorService::class)->refreshDifficulty();
    $this->info("Knowledge Tutor difficulty updated for {$facts} facts.");
    $old = SiteVisit::prune();
    $this->info("Deleted {$old} visitor records older than ".SiteVisit::KEEP_MONTHS.' months.');
    $chats = HelpChat::prune();
    $this->info("Deleted {$chats} help chats older than ".HelpChat::KEEP_MONTHS.' months.');
    $signIns = DeviceGuard::prune();
    $this->info("Deleted {$signIns} old sign-in and removed device records.");
})->purpose('Refresh the candidate correct %, average time, subject averages and fact difficulty');

Schedule::command('stats:refresh')->everyTenMinutes()->withoutOverlapping(30);

Artisan::command('subscriptions:remind {--days=7 : Remind when access ends within this many days}', function (SubscriptionService $subscriptions, PaymentReminders $reminders) {
    $count = $subscriptions->remindExpiring((int) $this->option('days'));
    $this->info("Reminded {$count} students.");
    // Signed up but no Qbank bought yet: at most two emails (App\Services\PaymentReminders).
    $emails = $reminders->send();
    $this->info("Sent {$emails} payment reminders.");
})->purpose('Notify students whose subscription ends soon, and remind new students who have not bought a Qbank');

Schedule::command('subscriptions:remind')->dailyAt('09:00')->withoutOverlapping();

// Subject names typed with a list number or misspelt ("07-Heamatology and oncology"): shows the
// changes, and makes them with --apply (names and order only; slugs and MCQs stay).
Artisan::command('subjects:tidy {--apply : Save the changes; without it the command only lists them}', function () {
    $changes = $this->option('apply') ? SubjectNames::apply() : SubjectNames::plan();
    if ($changes === []) {
        $this->info('Every subject name is already tidy.');

        return;
    }
    $this->table(['ID', 'Exam', 'Name now', 'New name', 'Order', 'New order'], array_map(fn (array $change): array => [
        $change['id'], $change['exam'], $change['from'], $change['to'], $change['order_from'], $change['order_to'],
    ], $changes));
    $this->info($this->option('apply') ? count($changes).' subjects updated.' : count($changes).' subjects would change. Run again with --apply to save.');
})->purpose('Tidy subject names: remove list numbers (kept as the order) and fix common misspellings');

Artisan::command('mcqs:duplicates {--exam= : Only this exam id} {--threshold=0.85 : Near duplicates from this similarity (0-1)} {--with-archived : Include archived MCQs} {--output= : CSV path (default storage/app/private/reports/…)}', function () {
    // Report only: reads the MCQs and writes a CSV; no MCQ is changed or deleted.
    $threshold = max(0.5, min(1.0, (float) $this->option('threshold')));
    $exam = $this->option('exam') !== null ? (int) $this->option('exam') : null;
    $pairs = DuplicateQuestions::find($exam, $threshold, (bool) $this->option('with-archived'));
    $path = (string) ($this->option('output') ?: storage_path('app/private/reports/mcq-duplicates-'.now()->format('Ymd-His').'.csv'));
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $file = fopen($path, 'w');
    fputcsv($file, ['Kind', 'Similarity', 'Exam', 'ID A', 'ID B', 'Code A', 'Code B', 'Subject A', 'Subject B', 'Source A', 'Source B', 'Status A', 'Status B', 'Answers differ', 'Answer A', 'Answer B']);
    // A cell starting = + - @ is kept as text, so a spreadsheet never runs it as a formula.
    $cell = fn (string $value): string => preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    foreach ($pairs as $pair) {
        fputcsv($file, array_map(fn ($value): string => $cell((string) $value), [
            $pair['kind'], number_format($pair['similarity'], 3), $pair['a']['exam'], $pair['a']['id'], $pair['b']['id'],
            $pair['a']['code'], $pair['b']['code'], $pair['a']['subject'], $pair['b']['subject'], $pair['a']['source'], $pair['b']['source'],
            $pair['a']['status'], $pair['b']['status'], $pair['answers_differ'] ? 'yes' : 'no', $pair['a']['answer'], $pair['b']['answer'],
        ]));
    }
    fclose($file);
    $exact = count(array_filter($pairs, fn (array $pair): bool => $pair['kind'] === 'exact'));
    $differ = count(array_filter($pairs, fn (array $pair): bool => $pair['answers_differ']));
    $this->info(count($pairs).' pairs ('.$exact.' exact, '.(count($pairs) - $exact).' near; '.$differ.' with different answers). Nothing was changed.');
    $this->line($path);
})->purpose('Report exact and near duplicate MCQs as a CSV (read only)');

Artisan::command('mcqs:long-answers {--exam= : Only this exam id} {--ratio=1.5 : Correct option at least this many times longer than every other} {--output= : CSV path (default storage/app/private/reports/…)}', function () {
    // Report only: MCQs whose correct option gives itself away by length, for a doctor to rewrite the options.
    $rows = LongAnswerCue::find($this->option('exam') !== null ? (int) $this->option('exam') : null, max(1.1, (float) $this->option('ratio')));
    $path = (string) ($this->option('output') ?: storage_path('app/private/reports/mcq-long-answers-'.now()->format('Ymd-His').'.csv'));
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $file = fopen($path, 'w');
    fputcsv($file, ['ID', 'Exam', 'Subject', 'Code', 'Correct option', 'Correct length', 'Longest other', 'Times longer', 'Question starts', 'Edit link']);
    $cell = fn (string $value): string => preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    foreach ($rows as $row) {
        fputcsv($file, array_map(fn ($value): string => $cell((string) $value), [
            $row['id'], $row['exam'], $row['subject'], $row['code'], $row['correct'], $row['correct_length'], $row['longest_other'], $row['ratio'], $row['stem'],
            rtrim((string) config('app.url'), '/').'/admin/questions/'.$row['id'].'/edit',
        ]));
    }
    fclose($file);
    $this->info(count($rows).' published MCQs have a correct option clearly longer than the others. Nothing was changed.');
    $this->line($path);
})->purpose('Report MCQs whose correct option is much longer than the others, as a CSV (read only)');

Artisan::command('mcqs:flagged {--exam= : Only this exam id} {--unpublish : Unpublish them (a backup of their ids is saved first); without it the command only lists them}', function () {
    // Published MCQs that are flagged for human review, per exam and subject.
    $query = Question::query()->where('needs_review', true)->where('is_published', true)
        ->when($this->option('exam') !== null, fn ($query) => $query->where('exam_id', (int) $this->option('exam')));
    $groups = (clone $query)->join('exams', 'exams.id', '=', 'questions.exam_id')->join('categories', 'categories.id', '=', 'questions.category_id')
        ->groupBy('exams.name', 'categories.name')->orderBy('exams.name')->orderBy('categories.name')
        ->selectRaw('exams.name AS exam, categories.name AS subject, COUNT(*) AS total')->get();
    if ($groups->isEmpty()) {
        $this->info('No published MCQ is flagged for review.');

        return;
    }
    $this->table(['Exam', 'Subject', 'Flagged and live'], $groups->map(fn ($row): array => [$row->exam, $row->subject, $row->total])->all());
    $total = (int) $groups->sum('total');
    if (! $this->option('unpublish')) {
        $this->info($total.' published MCQs are flagged for review. Nothing was changed. Run again with --unpublish to make them drafts.');

        return;
    }
    $ids = (clone $query)->pluck('id')->all();
    $path = storage_path('app/private/backup-flagged-unpublished-'.now()->format('Ymd-His').'.json');
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    file_put_contents($path, json_encode(['unpublished_at' => now()->toIso8601String(), 'question_ids' => $ids], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    Question::whereIn('id', $ids)->update(['is_published' => false, 'updated_at' => now()]);
    PublicCache::flush();
    $this->info(count($ids).' MCQs are drafts now. Their ids are in '.$path.' (set is_published back to 1 for them to undo).');
})->purpose('List published MCQs flagged for review (dry run); --unpublish makes them drafts');

Artisan::command('diagrams:refresh {--dry-run : Only count the diagrams that would change}', function () {
    $result = QuestionDiagram::refreshAll((bool) $this->option('dry-run'));
    $this->info($result['checked'].' diagrams checked, '.$result['changed'].($this->option('dry-run') ? ' would change.' : ' updated.'));
})->purpose('Apply the current diagram cleaning and default colours to every saved MCQ diagram again');

// Shared hosting has no Supervisor: each minute the scheduler starts a worker that
// stops once the queue is empty. withoutOverlapping keeps a long PDF import running
// alone (its job may take up to 20 minutes). QUEUE_WORKER_VIA_SCHEDULE=true turns it on.
if (config('queue.worker_via_schedule')) {
    Schedule::command('queue:work', ['--queue' => 'imports,default', '--stop-when-empty' => true, '--max-time' => 55, '--tries' => 3, '--timeout' => 1200, '--memory' => 256])
        ->everyMinute()->withoutOverlapping(25)->runInBackground()->name('queue-worker');
}
