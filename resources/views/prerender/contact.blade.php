@php($shown = fn ($value) => is_string($value) && $value !== '' && ! str_starts_with($value, '['))
@include('prerender._nav')
<main>
    <h1>Contact {{ config('app.name') }}</h1>
    <p>Questions about subscriptions, payments or the MRCP question bank: send us a message and we will reply by email.</p>
    <ul>
        @if ($shown($props['email'] ?? null))<li>Email: {{ $props['email'] }}</li>@endif
        @if ($shown($props['phone'] ?? null))<li>Phone: {{ $props['phone'] }}</li>@endif
        @if ($shown($props['address'] ?? null))<li>Address: {{ $props['address'] }}</li>@endif
    </ul>
</main>
@include('prerender._footer')
