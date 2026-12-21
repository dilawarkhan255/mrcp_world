<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The date of the student's exam: the dashboard counts down to it and the AI study plan paces to it. */
class ExamDateController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exam_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:'.now()->addYears(2)->toDateString()],
        ], [
            'exam_date.after_or_equal' => 'Choose today or a later date.',
            'exam_date.before' => 'Choose a date within the next two years.',
        ]);
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['exam_date' => $data['exam_date'] ?? null])->save();

        return back()->with('status', $user->exam_date === null ? 'Exam date removed.' : 'Exam date saved.');
    }
}
