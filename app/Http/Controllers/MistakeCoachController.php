<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AiTutor;
use App\Services\AiTutorException;
use App\Services\MistakeCoach;
use App\Support\CurrentExam;
use App\Support\QuestionContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The Mistake Coach page (App\Services\MistakeCoach) and its AI advice. */
class MistakeCoachController extends Controller
{
    public function index(Request $request, MistakeCoach $coach): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('MistakeCoach', [
            'exam' => CurrentExam::props($request),
            'summary' => $coach->summary($user, CurrentExam::content($request)),
        ]);
    }

    public function advice(Request $request, MistakeCoach $coach, AiTutor $tutor): JsonResponse
    {
        abort_unless($tutor->enabled(), 404);
        /** @var User $user */
        $user = $request->user();
        $summary = $coach->summary($user, CurrentExam::content($request));
        if ($summary['wrong'] === 0) {
            return response()->json(['error' => 'No mistakes in the last '.MistakeCoach::DAYS.' days: nothing to coach yet.'], 422);
        }

        try {
            $text = $tutor->mistakeCoach($user, CurrentExam::selected($request)->name, $summary);
        } catch (AiTutorException $exception) {
            return response()->json(['error' => $exception->getMessage(), 'remaining' => $tutor->remaining($user)], 422);
        }

        return response()->json(['html' => QuestionContent::html($text), 'remaining' => $tutor->remaining($user)]);
    }
}
