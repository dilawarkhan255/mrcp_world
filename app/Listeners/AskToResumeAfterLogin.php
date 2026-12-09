<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\ResumePrompt;
use Illuminate\Auth\Events\Login;

/** Every student login, typed or from the "Remember me" cookie, offers the unfinished session. */
class AskToResumeAfterLogin
{
    public function handle(Login $event): void
    {
        if ($event->guard === 'web' && $event->user instanceof User) {
            ResumePrompt::mark($event->user);
        }
    }
}
