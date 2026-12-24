<?php

use App\Models\HelpChat;
use App\Models\SiteVisit;
use App\Services\CandidateStatsService;
use App\Services\DeviceGuard;
use App\Services\KnowledgeTutorService;
use App\Services\PaymentReminders;
use App\Services\SubscriptionService;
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
