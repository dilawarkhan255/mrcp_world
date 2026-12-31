@php($stats = (array) ($props['stats'] ?? []))
@include('prerender._nav')
<main>
    <p><a href="{{ url('/') }}">Home</a> / {{ $props['name'] }} Question Bank</p>
    <h1>{{ $props['name'] }} Question Bank</h1>
    <p>@if (($stats['questions'] ?? 0) > 0){{ number_format((int) $stats['questions']) }} exam-style @else Exam-style @endif MCQs for the MRCP {{ $props['part'] }} written exam, with detailed explanations that cite NICE and WHO guidance where it applies. Practise by subject or past paper, and sit a full mock exam of two 100-question papers with the official subject mix.</p>
    <ul>
        @foreach (['questions' => 'MCQs with full explanations', 'paper_questions' => 'past paper MCQs', 'subjects' => 'subjects', 'chapters' => 'textbook chapters'] as $key => $label)
            @if (($stats[$key] ?? 0) > 0)
                <li>{{ number_format((int) $stats[$key]) }} {{ $label }}</li>
            @endif
        @endforeach
    </ul>
    @if (($props['demo'] ?? 0) > 0)
    <p><a href="{{ route('landing.demo', $props['exam']['slug']) }}">Try free {{ $props['name'] }} questions</a></p>
    @else
    <p>Demo coming soon.</p>
    @endif
    @if (! empty($props['subjects']))
        <h2>{{ $props['name'] }} subjects</h2>
        <ul>
            @foreach ($props['subjects'] as $subject)
                <li>{{ $subject['name'] }}: {{ $subject['questions'] }} MCQs</li>
            @endforeach
        </ul>
    @endif
    @if (is_array($props['sample'] ?? null))
        <h2>See how every answer is explained</h2>
        @include('prerender._sample', ['sample' => $props['sample']])
    @endif
    @if (! empty($props['plans']))
        <h2>{{ $props['name'] }} plans</h2>
        <ul>
            @foreach ($props['plans'] as $plan)
                <li>{{ $plan['duration'] }}: {{ $plan['price'] }}</li>
            @endforeach
        </ul>
    @endif
    <h2>{{ $props['name'] }} questions answered</h2>
    @foreach ((array) ($props['faq'] ?? []) as $item)
        <h3>{{ $item['q'] }}</h3>
        <p>{{ $item['a'] }}</p>
    @endforeach
    @if (! empty($props['other']))
        <p><a href="{{ url($props['other']['url']) }}">{{ $props['other']['name'] }} Question Bank</a></p>
    @endif
</main>
@include('prerender._footer')
