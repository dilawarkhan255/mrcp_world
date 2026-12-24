@include('prerender._nav')
@php($question = $props['question'])
<main>
    <p><a href="{{ url('/') }}">Home</a> / <a href="{{ route('exam-page', $props['page']) }}">{{ $props['name'] }} Question Bank</a> / MCQ of the day</p>
    <h1>{{ $props['name'] }} MCQ of the day</h1>
    <p>{{ \Illuminate\Support\Carbon::parse($props['date'])->format('l j F Y') }}. A free exam-style MRCP {{ $props['part'] }} question every day, with its answer and a detailed explanation.</p>
    <article>
        <h2>Today's question{{ empty($question['subject']) ? '' : ' ('.$question['subject'].')' }}</h2>
        <div>{!! $question['body_html'] ?? '' !!}</div>
        <ol type="A">
            @foreach ((array) $question['options'] as $key => $option)
                <li>{{ $key }}. {{ $option }}</li>
            @endforeach
        </ol>
        <h3>Answer: {{ $question['correct_option'] }}. {{ $question['options'][$question['correct_option']] ?? '' }}</h3>
        <div>{!! $question['explanation_html'] ?? '' !!}</div>
        @if (! empty($question['key_points_html']))
            <h3>Key points</h3>
            <div>{!! $question['key_points_html'] !!}</div>
        @endif
        @if (! empty($question['references']))
            <h3>References</h3>
            <ul>
                @foreach ($question['references'] as $reference)
                    <li>{{ $reference['title'] }}</li>
                @endforeach
            </ul>
        @endif
    </article>
    <p><a href="{{ route('exam-page', $props['page']) }}">{{ $props['name'] }} question bank</a> · <a href="{{ url('/register?exam='.$props['exam']['slug']) }}">Sign up</a></p>
</main>
@include('prerender._footer')
