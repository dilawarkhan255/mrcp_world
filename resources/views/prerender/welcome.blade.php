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
            @foreach (['questions', 'papers', 'chapters', 'images'] as $key)
                @if (($stats[$key] ?? 0) > 0)
                    <li>{{ number_format((int) $stats[$key]) }} {{ data_get($copy, 'stats.'.$key) }}</li>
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
                <p>{{ number_format((int) $exam['question_count']) }} MCQs in {{ (int) $exam['subject_count'] }} subjects{{ $exam['paper_count'] ? ', '.(int) $exam['paper_count'].' past papers' : '' }}.</p>
                @if (! empty($exam['subjects']))
                    <p>Subjects: {{ implode(', ', $exam['subjects']) }}.</p>
                @endif
                <p><a href="{{ route('landing.demo', $exam['slug']) }}">Try free {{ $exam['name'] }} demo questions</a></p>
            </article>
        @endforeach
    </section>

    @php($sample = $props['sample'] ?? null)
    @if (is_array($sample))
        <section id="sample">
            <h2>{{ data_get($copy, 'sample.heading') }}</h2>
            <p>{{ data_get($copy, 'sample.intro') }}</p>
            <article>
                <p>{{ $sample['exam'] }}@if (! empty($sample['subject'])) · {{ $sample['subject'] }}@endif</p>
                <div>{!! $sample['body_html'] ?? '' !!}</div>
                <ol type="A">
                    @foreach ((array) $sample['options'] as $key => $option)
                        <li>{{ $key }}. {{ $option }}@if ($key === $sample['correct_option']) (correct answer)@endif</li>
                    @endforeach
                </ol>
                <div>{!! $sample['explanation_html'] ?? '' !!}</div>
                <ul>
                    @foreach ((array) $sample['references'] as $reference)
                        <li>{{ $reference['title'] }}</li>
                    @endforeach
                </ul>
            </article>
        </section>
    @endif

    <section id="features">
        @foreach (['textbook', 'build', 'compare'] as $key)
            <h2>{{ data_get($copy, 'features.'.$key.'.title') }}</h2>
            <p>{{ data_get($copy, 'features.'.$key.'.body') }}</p>
        @endforeach
    </section>

    <section>
        <h2>{{ data_get($copy, 'how.heading') }}</h2>
        <p>{{ data_get($copy, 'how.intro') }}</p>
        <ol>
            @foreach ((array) data_get($copy, 'how.steps', []) as $step)
                <li><h3>{{ $step['title'] }}</h3><p>{{ $step['body'] }}</p></li>
            @endforeach
        </ol>
    </section>

    <section id="pricing">
        <h2>{{ data_get($copy, 'pricing.heading') }}</h2>
        <p>{{ data_get($copy, 'pricing.intro') }}</p>
        @foreach ((array) ($props['plans'] ?? []) as $group)
            <article>
                <h3>{{ $group['qbank'] ?? ($group['plans'][0]['name'] ?? '') }}@if (! empty($group['exams'])) ({{ implode(', ', $group['exams']) }})@endif</h3>
                <ul>
                    @foreach ($group['plans'] as $plan)
                        <li>{{ $plan['duration'] }}: {{ $plan['price'] }}</li>
                    @endforeach
                </ul>
            </article>
        @endforeach
    </section>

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
