<?php

namespace App\Http\Controllers;

use App\Support\CurrentExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SelectExamController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['exam_id' => ['required', 'integer', Rule::exists('exams', 'id')->where('is_active', true)]]);
        CurrentExam::choose($request, (int) $data['exam_id']);

        return back();
    }
}
