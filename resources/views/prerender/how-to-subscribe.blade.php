@include('prerender._nav')
<main>
    <h1>How to subscribe in 4 easy steps</h1>
    <p>It takes about two minutes. You only need an email address and a bank card.</p>
    <ol>
        <li><strong>Choose your Qbank and sign up:</strong> pick MRCP 1 or MRCP 2 and a 3 or 5 month plan, then enter your name, email and a password.</li>
        <li><strong>Pay securely</strong> on Stripe by card, Apple Pay or Google Pay. We never see your card details.</li>
        <li><strong>Confirm your email</strong> with the link we send you once your payment is confirmed.</li>
        <li><strong>Start revising:</strong> your Qbank opens as soon as your email is confirmed, with a welcome email that confirms your plan and end date.</li>
    </ol>
    <h2>Already have an account?</h2>
    <p><a href="{{ route('login') }}">Log in</a>, open the Subscription page and press Continue to secure payment. Renewing works the same way.</p>
    <h2>Payment cancelled or declined?</h2>
    <p>You are not charged. Stripe sends you back to the Subscription page: try again or use another card. Still stuck? <a href="{{ route('contact') }}">Contact us</a>.</p>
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
