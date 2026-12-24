<x-mail::message>
# Welcome to {{ config('app.name') }}, {{ $name }}! 🎉

Your payment is confirmed and your **{{ $qbank }}** is open. Everything is ready for you to start revising today.

<x-mail::panel>
**Qbank:** {{ $qbank }}<br>
@if ($plan)
**Plan:** {{ $plan }}<br>
@endif
@if ($endsAt)
**Access until:** {{ $endsAt }}
@endif
</x-mail::panel>

<x-mail::button :url="url('/dashboard')">
Start revising now
</x-mail::button>

## What is inside your Qbank

- ✅ **Main MCQ Bank**: exam-style MCQs by subject, each with a detailed explanation
- 📝 **Past paper MCQs** and **timed mock exams**
- 📖 **Extended textbook** and the **Image Atlas** of clinical pictures
- 🧠 **Knowledge Tutor**: high-yield facts and flashcards that come back when you need them

## Three tips for a strong start

1. **Begin with a subject you find hard.** The site remembers every answer and gives you new MCQs first.
2. **Flag** any MCQ you want to see again, and use **Review** to go over your mistakes.
3. **Little and often:** you can stop at any time and continue where you left off at your next login.

@if ($invite)
## 🎁 Invite a friend, get {{ $invite['days'] }} days free

Revising with a friend? Share your own link. When a friend signs up with it and pays by card, we add **{{ $invite['days'] }} free days** to your access.

{{ $invite['link'] }}

@endif
<small>You are signed in on one device at a time: logging in on another device ends the other session.</small>

@if ($contact)
Questions? Just reply to this email or write to {{ $contact }}.
@endif

Good luck with your revision,<br>
**The {{ config('app.name') }} team**
</x-mail::message>
