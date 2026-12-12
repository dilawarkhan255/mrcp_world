@php($exam = (array) ($props['exam'] ?? []))
@include('prerender._nav')
<main>
    <h1>Free {{ $exam['name'] ?? 'MRCP' }} practice questions</h1>
    @if (! empty($exam['description']))
        <p>{{ $exam['description'] }}</p>
    @endif
    <p>{{ \App\Support\LandingCopy::get('demo.intro') }}</p>
    @foreach ((array) ($props['questions'] ?? []) as $index => $question)
        <article>
            <h2>Question {{ $index + 1 }}{{ ! empty($question['labels']['subject']) ? ': '.$question['labels']['subject'] : '' }}</h2>
            <p>{{ \App\Support\Prerender::text($question['body'] ?? '') }}</p>
            <ol type="A">
                @foreach ((array) ($question['options'] ?? []) as $option)
                    <li>{{ \App\Support\Prerender::text(is_string($option) ? $option : '') }}</li>
                @endforeach
            </ol>
        </article>
    @endforeach
    <p><a href="{{ route('register') }}">Create your account</a> to unlock every subject and past paper.</p>
</main>
@include('prerender._footer')
