@include('prerender._nav')
<main>
    <h1>Who we are and how we check our MCQs</h1>
    <p>{{ config('app.name') }} is an online question bank for the MRCP Part 1 and MRCP Part 2 written exams.</p>
    @if (! empty($props['owner']['person']))
        <h2>Who runs {{ config('app.name') }}</h2>
        <p>{{ config('app.name') }} is owned by {{ $props['owner']['person'] }}@if (! empty($props['owner']['company']) && ! str_starts_with($props['owner']['company'], '[')) and run by {{ $props['owner']['company'] }}@endif.</p>
        @if (! empty($props['owner']['qualifications']))<p>{{ $props['owner']['qualifications'] }}</p>@endif
    @endif
    @if (! empty($props['team']))
        <h3>MCQ reviewers</h3>
        <ul>
            @foreach ($props['team'] as $person)
                <li>{{ $person['name'] }}@if ($person['role'] !== ''), {{ $person['role'] }}@endif</li>
            @endforeach
        </ul>
    @endif
    <h2>How MCQs are written and checked</h2>
    <ul>
        <li>Explanations say why the answer is right and cite the NICE or WHO guidance it follows where it applies.</li>
        <li>A guideline title, year or link we are not sure of is not guessed: the MCQ is flagged for a person to check.</li>
        <li>Students can report any MCQ from the practice screen, and our team reviews it.</li>
        <li>When an MCQ is brought in line with new guidance, students see "Updated for current guidance" with the month.</li>
    </ul>
    <h2>Who it is for</h2>
    <p>Doctors preparing for the MRCP (UK) Part 1 or Part 2 written exam, in the UK, Ireland or abroad. Each exam has its own Qbank.</p>
    <ul>
        @foreach ((array) ($props['exams'] ?? []) as $exam)
            <li><a href="{{ url($exam['page'] ?? route('landing.demo', $exam['slug'], false)) }}">{{ $exam['name'] }}</a></li>
        @endforeach
    </ul>
    <p><a href="{{ route('contact') }}">Contact us</a></p>
</main>
@include('prerender._footer')
