<?php

namespace App\Http\Controllers;

use App\Services\AiTutorException;
use App\Services\HelpChat;
use App\Support\QuestionContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The visitor help chat on the public pages (App\Services\HelpChat): one message, one reply. */
class HelpChatController extends Controller
{
    public function store(Request $request, HelpChat $chat): JsonResponse
    {
        abort_unless($chat->enabled(), 404);
        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
            'token' => ['nullable', 'uuid'],
            'page' => ['nullable', 'string', 'max:200'],
        ]);
        // A code for this visitor today, from the address and browser; the address itself is not kept.
        $visitor = hash_hmac('sha256', now()->toDateString().'|'.$request->ip().'|'.$request->userAgent(), (string) config('app.key'));

        try {
            $result = $chat->reply($data['token'] ?? null, trim((string) $data['message']), $data['page'] ?? null, $visitor);
        } catch (AiTutorException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        // Markdown with raw HTML stripped, like every other rich text.
        return response()->json(['token' => $result['token'], 'html' => QuestionContent::html($result['reply'])]);
    }
}
