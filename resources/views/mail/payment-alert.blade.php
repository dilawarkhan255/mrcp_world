<x-mail::message>
# {{ $headline }}

{{ $note }}

<x-mail::table>
| | |
| :-- | :-- |
| **Student** | {{ $student }} |
| **Email** | {{ $email }} |
| **Qbank** | {{ $qbank }} |
@if ($plan)
| **Plan** | {{ $plan }} |
@endif
| **Amount** | {{ $amount }} |
| **Status** | {{ $status }} |
@if ($endsAt)
| **Access until** | {{ $endsAt }} |
@endif
@if ($reference)
| **Payment reference** | {{ $reference }} |
@endif
</x-mail::table>

<x-mail::button :url="$url">
Open Subscriptions in the admin panel
</x-mail::button>

<small>Sent to the site's contact email and the payment alert addresses (PAYMENT_ALERT_EMAILS).</small>
</x-mail::message>
