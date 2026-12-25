<?php

namespace App\Services;

use App\Http\Controllers\LlmsTxtController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\HelpChat as HelpChatModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The help chat for visitors on the public pages: Claude answers questions about the site
 * (Qbanks, plans, how to buy, demo, contact) from the site's own facts (the /llms.txt summary
 * plus contact details), never medical questions. Each conversation is saved without a name,
 * email or IP address for staff to read (Community → Help chats). Limits per visitor a day, per
 * conversation and for the whole site a day keep the cost small.
 */
class HelpChat
{
    public function __construct(private readonly AiTutor $ai) {}

    public function enabled(): bool
    {
        return (bool) config('student.help_chat.enabled', true) && $this->ai->enabled();
    }

    /** What Claude may say: the site summary, how to buy and how to reach us. */
    public function facts(): string
    {
        $url = rtrim((string) config('app.url'), '/');
        $lines = [LlmsTxtController::text(), '## How to subscribe', ''];
        $lines[] = '1. Choose a Qbank and a plan, and create an account ('.route('register').').';
        $lines[] = '2. Pay securely by card (Visa, Mastercard, Apple Pay or Google Pay) on Stripe\'s payment page.';
        $lines[] = '3. Once the payment is confirmed, we email a link to confirm your email address.';
        $lines[] = '4. Click that link: your Qbank opens as soon as your email is confirmed. Step by step with pictures: '.$url.'/how-to-subscribe';
        $lines[] = '5. Is payment safe, or does a card not work? Card details go to Stripe only, never to us; a failed payment is not charged; many banks (for example in Pakistan) keep online and international payments off until turned on in the bank app. Explained with pictures: '.$url.'/secure-payment';
        $lines[] = '';
        $lines[] = '## Contact';
        $lines[] = '';
        $email = trim((string) config('legal.email'));
        if ($email !== '' && ! str_starts_with($email, '[')) {
            $lines[] = '- Email: '.$email;
        }
        $whatsapp = HandleInertiaRequests::whatsappChat();
        if ($whatsapp !== null) {
            $lines[] = '- WhatsApp: '.$whatsapp;
        }
        $lines[] = '- Contact form: '.route('contact');

        return implode("\n", $lines)."\n";
    }

    /**
     * The visitor's message and Claude's reply, saved in the conversation (a new one without a
     * valid token). $visitor is a code for this visitor today (no IP address is stored).
     *
     * @return array{token: string, reply: string}
     *
     * @throws AiTutorException when a limit is reached or Claude cannot answer
     */
    public function reply(?string $token, string $message, ?string $page, string $visitor): array
    {
        $chat = $token !== null ? HelpChatModel::where('token', $token)->first() : null;
        if ($chat !== null && $chat->messages_count >= 2 * (int) config('student.help_chat.per_chat', 30)) {
            throw new AiTutorException('This chat is full. Please start a new chat, or message us on WhatsApp or the Contact page.');
        }
        $limiter = 'help-chat:'.$visitor;
        if (RateLimiter::tooManyAttempts($limiter, max(1, (int) config('student.help_chat.per_visitor_daily', 15)))) {
            throw new AiTutorException('You have reached today\'s limit for the chat. Please message us on WhatsApp or the Contact page.');
        }
        $totalKey = 'help-chat-total:'.now()->toDateString();
        if ((int) Cache::get($totalKey, 0) >= max(1, (int) config('student.help_chat.daily_total', 300))) {
            throw new AiTutorException('The chat is resting for today. Please message us on WhatsApp or the Contact page.');
        }
        RateLimiter::hit($limiter, (int) now()->secondsUntilEndOfDay() + 1);
        Cache::add($totalKey, 0, now()->endOfDay());
        Cache::increment($totalKey);

        $history = $chat?->messages()->reorder('id', 'desc')->limit(2 * AiTutor::HELP_HISTORY)->get(['role', 'content'])
            ->reverse()->map(fn ($turn): array => ['role' => (string) $turn->role, 'content' => (string) $turn->content])->values()->all() ?? [];
        $reply = $this->ai->helpChat($this->facts(), $history, $message);

        $chat = DB::transaction(function () use ($chat, $message, $reply, $page): HelpChatModel {
            $chat ??= HelpChatModel::create([
                'token' => (string) Str::uuid(),
                'page' => $page !== null ? Str::limit($page, 190, '') : null,
                'first_message' => Str::limit($message, 250),
            ]);
            $chat->messages()->create(['role' => 'user', 'content' => $message]);
            $chat->messages()->create(['role' => 'assistant', 'content' => $reply]);
            $chat->forceFill(['messages_count' => $chat->messages_count + 2, 'last_message_at' => now()])->save();

            return $chat;
        });

        return ['token' => $chat->token, 'reply' => $reply];
    }
}
