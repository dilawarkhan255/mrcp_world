@php($titles = ['Legal/Terms' => 'Terms of use', 'Legal/Privacy' => 'Privacy notice', 'Legal/Refunds' => 'Refund policy', 'Legal/Cookies' => 'Cookie settings'])
@include('prerender._nav')
<main>
    <h1>{{ $titles[$component] ?? config('app.name') }}</h1>
    @if (! empty($props['summary']))
        <p>{{ \App\Support\Prerender::text($props['summary']) }}</p>
    @endif
    @foreach ((array) ($props['sections'] ?? []) as $section)
        <h2>{{ $section['title'] }}</h2>
        <p>{{ \App\Support\Prerender::text($section['body']) }}</p>
    @endforeach
    @if (! empty($props['updated']))
        <p>Last updated: {{ $props['updated'] }}</p>
    @endif
</main>
@include('prerender._footer')
