@include('prerender._nav')
<main>
    <h1>How to subscribe to {{ config('app.name') }}</h1>
    <p>Get your Qbank in 4 easy steps. You only need an email address and a bank card.</p>
    <ol>
        <li><strong>Choose your Qbank and sign up:</strong> pick MRCP 1 or MRCP 2 and a 3 or 5 month plan, then enter your name, email and a password.</li>
        <li><strong>Pay securely</strong> on Stripe, our payment partner, with a Visa or Mastercard card, Apple Pay or Google Pay. We never see your card details.</li>
        <li><strong>Confirm your email</strong> with the link we send you once your payment is confirmed.</li>
        <li><strong>Start revising:</strong> your Qbank opens at once, with a welcome email that confirms your plan and end date.</li>
    </ol>
    <ul>
        @foreach ((array) ($props['plans'] ?? []) as $group)
            @foreach ((array) ($group['plans'] ?? []) as $plan)
                <li>{{ $group['qbank'] ?? '' }}: {{ $plan['duration'] }} for {{ $plan['price'] }}</li>
            @endforeach
        @endforeach
    </ul>
    <p><a href="{{ route('register') }}">Choose your Qbank</a> · <a href="{{ route('contact') }}">Contact us</a></p>
</main>
@include('prerender._footer')
