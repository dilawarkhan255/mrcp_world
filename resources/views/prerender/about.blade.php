@php($stats = (array) ($props['stats'] ?? []))
@include('prerender._nav')
<main>
    <h1>About {{ config('app.name') }}</h1>
    <p>{{ config('app.name') }} is an online question bank for the MRCP Part 1 and MRCP Part 2 written exams. We help you practise with exam-style MCQs, understand every answer and see exactly where you stand before exam day.</p>
    <ul>
        @foreach (['questions' => 'MCQs with full explanations', 'papers' => 'past papers', 'chapters' => 'textbook chapters', 'images' => 'Image Atlas pictures'] as $key => $label)
            @if (($stats[$key] ?? 0) > 0)
                <li>{{ number_format((int) $stats[$key]) }} {{ $label }}</li>
            @endif
        @endforeach
    </ul>
    <h2>What you get</h2>
    <ul>
        <li>Exam-style MCQs by subject or by past paper.</li>
        <li>Detailed explanations: why the answer is right, why the other options are wrong, and the NICE or WHO guidance where it applies.</li>
        <li>Timed mock exams with your score by subject.</li>
        <li>An extended textbook and an Image Atlas.</li>
    </ul>
    <h2>Who it is for</h2>
    <p>Doctors preparing for the MRCP (UK) Part 1 or Part 2 written exam, in the UK, Ireland or abroad.</p>
    <ul>
        @foreach ((array) ($props['exams'] ?? []) as $exam)
            <li><a href="{{ route('landing.demo', $exam['slug']) }}">{{ $exam['name'] }}</a></li>
        @endforeach
    </ul>
    @if (! empty($props['owner']['person']))
        <h2>Who runs {{ config('app.name') }}</h2>
        <p>{{ config('app.name') }} is owned by {{ $props['owner']['person'] }}@if (! empty($props['owner']['company']) && ! str_starts_with($props['owner']['company'], '[')) and run by {{ $props['owner']['company'] }}@endif.</p>
    @endif
    <p><a href="{{ route('contact') }}">Contact us</a></p>
</main>
@include('prerender._footer')
