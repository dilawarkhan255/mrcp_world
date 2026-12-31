@include('prerender._nav')
<main>
    <p><a href="{{ url('/') }}">Home</a> / <a href="{{ route('exam-page', $props['page']) }}">{{ $props['name'] }} Question Bank</a> / Sample questions</p>
    <h1>{{ $props['name'] }} sample questions with answers</h1>
    <p>{{ count($props['questions']) }} free MRCP {{ $props['part'] }} sample questions, each with its answer and a detailed explanation that cites NICE and WHO guidance where it applies.@if (($props['total'] ?? 0) > 0) The full question bank has {{ number_format((int) $props['total']) }} exam-style MCQs.@endif</p>
    @foreach ($props['questions'] as $question)
        <article>
            <h2>Question {{ $question['number'] }}@if (! empty($question['subject'])) ({{ $question['subject'] }})@endif</h2>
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
    @endforeach
    <p>@if (\App\Support\ExamPage::links()[$props['page']]['demo'] ?? false)<a href="{{ route('landing.demo', $props['exam']['slug']) }}">Practise the free {{ $props['name'] }} demo</a> · @endif<a href="{{ route('exam-page', $props['page']) }}">{{ $props['name'] }} question bank</a> · <a href="{{ url('/register?exam='.$props['exam']['slug']) }}">Sign up</a></p>
</main>
@include('prerender._footer')
