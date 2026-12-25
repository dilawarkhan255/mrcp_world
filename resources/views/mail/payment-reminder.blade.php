<x-mail::message>
@if ($last)
# Hi {{ $name }}, your account is still waiting

This is our last reminder. Your {{ config('app.name') }} account is ready: choose your Qbank and start revising today.
@else
# Hi {{ $name }}, one step left 👋

Thanks for signing up to {{ config('app.name') }}. Your account is ready: choose your Qbank, pay and confirm your email, and you can start revising.
@endif

@if ($prices)
<x-mail::panel>
@foreach ($prices as $price)
**{{ $price }}**<br>
@endforeach
One payment, no automatic renewal. Access opens once you pay and confirm your email.
</x-mail::panel>
@endif

<x-mail::button :url="url('/subscription')">
Choose your Qbank
</x-mail::button>

@if ($samples)
**Not sure yet?** Try our free sample questions with full explanations:
@foreach ($samples as $sample)
[{{ $sample['label'] }} sample questions]({{ $sample['url'] }})@if (! $loop->last) · @endif
@endforeach

@endif
**Card did not work?** Turn on online and international payments in your bank app, then try again, or use another card, Apple Pay or Google Pay. A failed payment is not charged. [How paying works]({{ url('/secure-payment') }})@if ($whatsapp) · [Help on WhatsApp]({{ $whatsapp }})@endif

@if ($contact)
Questions? Just reply to this email or write to {{ $contact }}.
@endif

Good luck with your revision,<br>
**The {{ config('app.name') }} team**

<small>You get this email because you created an account on {{ config('app.name') }}. We send at most two reminders. [Stop these reminders]({{ $stopUrl }})</small>
</x-mail::message>
