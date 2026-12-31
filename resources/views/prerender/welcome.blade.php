@php($copy = \App\Support\LandingCopy::all())
@include('prerender._nav')
<main>
    <section>
        <p>{{ data_get($copy, 'hero.badge') }}</p>
        <h1>{{ data_get($copy, 'hero.title') }}</h1>
        <p>{{ data_get($copy, 'hero.body') }}</p>
        <ul>
            @foreach ((array) data_get($copy, 'hero.trust', []) as $promise)
                <li>{{ $promise }}</li>
            @endforeach
        </ul>
        @php($stats = (array) ($props['stats'] ?? []))
        <ul>
            @foreach (['questions' => 'questions', 'paper_questions' => 'papers', 'chapters' => 'chapters', 'images' => 'images'] as $key => $copyKey)
                @if (($stats[$key] ?? 0) > 0)
                    <li>{{ number_format((int) $stats[$key]) }} {{ data_get($copy, 'stats.'.$copyKey) }}</li>
                @endif
            @endforeach
        </ul>
    </section>

    <section id="subjects">
        <h2>{{ data_get($copy, 'exams.heading') }}</h2>
        <p>{{ data_get($copy, 'exams.intro') }}</p>
        @foreach ((array) ($props['exams'] ?? []) as $exam)
            <article>
                <h3>{{ $exam['name'] }}</h3>
                @if (! empty($exam['description']))
                    <p>{{ $exam['description'] }}</p>
                @endif
                <p>{{ number_format((int) $exam['question_count']) }} MCQs in {{ (int) $exam['subject_count'] }} subjects{{ ($exam['paper_question_count'] ?? 0) ? ', '.number_format((int) $exam['paper_question_count']).' past paper MCQs' : '' }}.</p>
                @if (! empty($exam['subjects']))
                    <p>Subjects: {{ implode(', ', $exam['subjects']) }}.</p>
                @endif
                @if (($exam['demo_count'] ?? 0) > 0)
                <p><a href="{{ route('landing.demo', $exam['slug']) }}">Try free {{ $exam['name'] }} demo questions</a></p>
                @else
                <p>{{ $exam['name'] }} demo coming soon.</p>
                @endif
                @if (! empty($exam['samples']))
                    <p><a href="{{ url($exam['samples']) }}">Free {{ $exam['name'] }} sample questions with answers</a></p>
                @endif
            </article>
        @endforeach
    </section>

    <section id="features">
        <h2>{{ data_get($copy, 'why.heading') }}</h2>
        <p>{{ data_get($copy, 'why.intro') }}</p>
        @foreach ((array) data_get($copy, 'why.items', []) as $item)
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['body'] }}</p>
        @endforeach
    </section>

    @php($sample = $props['sample'] ?? null)
    @if (is_array($sample))
        <section id="sample">
            <p>{{ ($sample['source'] ?? 'demo') === 'sample' ? data_get($copy, 'sample.eyebrowSample') : data_get($copy, 'sample.eyebrow') }}</p>
            <h2>{{ data_get($copy, 'sample.heading') }}</h2>
            @include('prerender._sample', ['sample' => $sample])
        </section>
    @endif

    <section>
        <h2>{{ data_get($copy, 'tools.heading') }}</h2>
        <p>{{ data_get($copy, 'tools.intro') }}</p>
        @foreach ((array) data_get($copy, 'tools.items', []) as $item)
            <h3>{{ $item['title'] }}</h3>
            <p>{{ $item['body'] }}</p>
        @endforeach
    </section>

    <section id="how-to-subscribe">
        <p>{{ data_get($copy, 'subscribe.line') }} <a href="{{ url('/how-to-subscribe') }}">{{ data_get($copy, 'subscribe.link') }}</a></p>
    </section>

    <section id="pricing">
        <h2>{{ data_get($copy, 'pricing.heading') }}</h2>
        <p>{{ data_get($copy, 'pricing.intro') }}</p>
        @foreach ((array) ($props['plans'] ?? []) as $group)
            <article>
                <h3>{{ ! empty($group['exams']) ? implode(', ', $group['exams']) : ($group['qbank'] ?? ($group['plans'][0]['name'] ?? '')) }}</h3>
                <ul>
                    @foreach ($group['plans'] as $plan)
                        <li>{{ $plan['duration'] }}: {{ $plan['price'] }}</li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </section>

    @if (! empty($props['testimonials']))
        <section id="reviews">
            <h2>{{ data_get($copy, 'testimonials.heading') }}</h2>
            @foreach ($props['testimonials'] as $item)
                <blockquote><p>{{ $item['quote'] }}</p><footer>{{ $item['name'] }}@if ($item['detail'] !== '') · {{ $item['detail'] }}@endif</footer></blockquote>
            @endforeach
        </section>
    @endif

    <section id="faq">
        <h2>{{ data_get($copy, 'faq.heading') }}</h2>
        @foreach (\App\Support\LandingCopy::faq() as $item)
            <h3>{{ $item['q'] }}</h3>
            <p>{{ $item['a'] }}@if ($item['href']) <a href="{{ url($item['href']) }}">{{ url($item['href']) }}</a>@endif</p>
        @endforeach
    </section>

    <section>
        <h2>{{ data_get($copy, 'cta.heading') }}</h2>
        <p><a href="{{ route('register') }}">Create your account</a></p>
    </section>
</main>
@include('prerender._footer')
