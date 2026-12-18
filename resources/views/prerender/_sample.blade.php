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
