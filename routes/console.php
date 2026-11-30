<?php

use App\Models\Subscription;
use App\Services\CandidateStatsService;
use App\Services\KnowledgeTutorService;
use App\Services\PayfastCheckout;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Validation\ValidationException;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('stats:refresh {--full : Recompute every question instead of those answered since the last run}', function (CandidateStatsService $stats) {
    $count = $stats->refresh((bool) $this->option('full'));
    $this->info("Candidate statistics refreshed for {$count} questions.");
    $facts = app(KnowledgeTutorService::class)->refreshDifficulty();
    $this->info("Knowledge Tutor difficulty updated for {$facts} facts.");
})->purpose('Refresh the candidate correct %, average time, subject averages and fact difficulty');

Schedule::command('stats:refresh')->everyTenMinutes()->withoutOverlapping(30);

Artisan::command('subscriptions:remind {--days=7 : Remind when access ends within this many days}', function (SubscriptionService $subscriptions) {
    $count = $subscriptions->remindExpiring((int) $this->option('days'));
    $this->info("Reminded {$count} students.");
})->purpose('Notify students whose subscription ends soon');

Schedule::command('subscriptions:remind')->dailyAt('09:00')->withoutOverlapping();

Artisan::command('payfast:sync', function (PayfastCheckout $payfast) {
    if (! $payfast->enabled()) {
        return;
    }
    $opened = 0;
    // PayFast card payments still waiting (status "pending" at PayFast) from the last two days.
    Subscription::where('payment_provider', Subscription::PROVIDER_PAYFAST)->where('status', Subscription::STATUS_CHECKOUT)
        ->whereNotNull('payfast_transaction_id')->where('updated_at', '>=', now()->subDays(2))
        ->each(function (Subscription $subscription) use ($payfast, &$opened): void {
            try {
                $opened += $payfast->confirm($subscription) === 'paid' ? 1 : 0;
            } catch (ValidationException) {
                // PayFast unreachable: try again on the next run.
            }
        });
    $this->info("Opened {$opened} PayFast payments.");
})->purpose('Confirm PayFast card payments that were still pending');

Schedule::command('payfast:sync')->everyTenMinutes()->withoutOverlapping(10);

// Shared hosting has no Supervisor: each minute the scheduler starts a worker that
// stops once the queue is empty. withoutOverlapping keeps a long PDF import running
// alone (its job may take up to 20 minutes). QUEUE_WORKER_VIA_SCHEDULE=true turns it on.
if (config('queue.worker_via_schedule')) {
    Schedule::command('queue:work', ['--queue' => 'imports,default', '--stop-when-empty' => true, '--max-time' => 55, '--tries' => 3, '--timeout' => 1200, '--memory' => 256])
        ->everyMinute()->withoutOverlapping(25)->runInBackground()->name('queue-worker');
}
