<x-mail::message>
# Welcome, {{ $name }}!

Thank you for joining {{ config('app.name') }}. Your **{{ $qbank }}** access is now active{{ $plan ? ' for '.$plan : '' }}{{ $endsAt ? ' and stays open until **'.$endsAt.'**' : '' }}.

Everything in your Qbank is open to you:

- **Main MCQ Bank** with detailed explanations, by subject
- **Past paper MCQs**
- **Timed mock exams**
- **Extended textbook** and the **Image Atlas**
- **Knowledge Tutor** facts and flashcards

<x-mail::button :url="url('/dashboard')">
Start revising
</x-mail::button>

**A few tips to begin**

- Start with a subject you find hard: the site remembers what you answered and gives you new MCQs first.
- Use **Flag** on any MCQ you want to come back to.
- You can stop at any time: the next time you log in, you can continue where you left off.

You are signed in on one device at a time, so logging in on another device ends the other session.

@if ($contact)
Questions? Just reply to this email or write to {{ $contact }}.
@endif

Good luck with your revision,<br>
The {{ config('app.name') }} team
</x-mail::message>
