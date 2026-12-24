<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

/** "Stop these reminders" from a payment reminder email (signed link, no login needed). */
class PaymentReminderController extends Controller
{
    public function stop(User $user): View
    {
        if ($user->reminders_off_at === null) {
            $user->forceFill(['reminders_off_at' => now()])->save();
        }

        return view('reminders-stopped');
    }
}
