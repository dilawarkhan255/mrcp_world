<?php

namespace App\Http\Controllers;

use App\Models\ProtectionEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Records a suspicious action from the content protection script (students only; staff are not protected). */
class ProtectionEventController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(ProtectionEvent::TYPES))],
            'page' => ['nullable', 'string', 'max:255'],
        ]);
        $user = $request->user();

        if ($user !== null && config('student.protection.enabled') && ! $user->can('content.questions.view')) {
            ProtectionEvent::create(['user_id' => $user->id, 'type' => $data['type'], 'page' => $data['page'] ?? null]);
        }

        return response()->noContent();
    }
}
