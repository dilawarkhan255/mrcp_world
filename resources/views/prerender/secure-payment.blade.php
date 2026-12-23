@include('prerender._nav')
<main>
    <h1>Paying safely with Stripe</h1>
    <p>Card payments on {{ config('app.name') }} are handled by Stripe, a global payment company. Your card details go to Stripe only; we never see or store them.</p>
    <h2>Where your card details go</h2>
    <ol>
        <li>You press Continue to secure payment and Stripe's payment page opens (checkout.stripe.com).</li>
        <li>You pay by card, Apple Pay or Google Pay. Stripe sends the payment to your bank, which may ask for a code or a tap in its app (3D Secure).</li>
        <li>Stripe tells us only that the payment went through, and your Qbank opens.</li>
    </ol>
    <h2>How to recognise the real Stripe page</h2>
    <ul>
        <li>The address starts with https://checkout.stripe.com and shows a padlock.</li>
        <li>It shows {{ config('app.name') }} and the plan you chose.</li>
        <li>The amount is the price of your plan, in pounds (GBP).</li>
    </ul>
    <h2>Card not working?</h2>
    <p>Many banks, for example in Pakistan, keep online and international payments off. Turn them on in your bank app and try again. If a payment fails, you are not charged. You can also try another card, Apple Pay or Google Pay, or message us for help.</p>
    <p>We never ask for your card number, PIN or one-time code by WhatsApp, email or phone.</p>
    <p><a href="{{ route('how-to-subscribe') }}">How to subscribe</a> · <a href="{{ route('legal.refunds') }}">Refund policy</a> · <a href="{{ route('contact') }}">Contact us</a></p>
</main>
@include('prerender._footer')
