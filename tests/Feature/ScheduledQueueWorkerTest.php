<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

function queueWorkerEvents(): array
{
    return array_values(array_filter(app(Schedule::class)->events(), fn (Event $event): bool => str_contains((string) $event->command, 'queue:work')));
}

it('runs no scheduled queue worker unless shared hosting asks for one', function () {
    expect(queueWorkerEvents())->toBeEmpty();
});

it('starts a queue worker every minute on shared hosting that stops when the queue is empty', function () {
    config(['queue.worker_via_schedule' => true]);
    require base_path('routes/console.php');

    $events = queueWorkerEvents();
    expect($events)->toHaveCount(1);
    $command = (string) $events[0]->command;
    expect($command)->toContain('imports,default')->toContain('--stop-when-empty')->toContain('1200')
        ->and($events[0]->expression)->toBe('* * * * *')
        ->and($events[0]->withoutOverlapping)->toBeTrue();
});
