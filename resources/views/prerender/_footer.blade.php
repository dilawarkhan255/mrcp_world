<footer>
    <nav aria-label="Footer">
        <ul>
            @foreach (\App\Models\Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['name', 'slug']) as $footerExam)
                <li><a href="{{ route('landing.demo', $footerExam->slug) }}">Free {{ $footerExam->name }} demo questions</a></li>
            @endforeach
            @foreach (array_keys(\App\Support\ExamPage::PAGES) as $footerPage)
                <li><a href="{{ route('exam-page', $footerPage) }}">{{ str_replace('mrcp-part-', 'MRCP Part ', $footerPage) }} questions</a></li>
                @if (\App\Support\SampleQuestions::data($footerPage) !== null)
                <li><a href="{{ route('sample-questions', $footerPage) }}">{{ str_replace('mrcp-part-', 'MRCP Part ', $footerPage) }} sample questions</a></li>
                @endif
                @if (\App\Support\McqOfTheDay::data($footerPage) !== null)
                <li><a href="{{ route('mcq-of-the-day', $footerPage) }}">{{ str_replace('mrcp-part-', 'MRCP Part ', $footerPage) }} MCQ of the day</a></li>
                @endif
            @endforeach
            <li><a href="{{ route('how-to-subscribe') }}">How to subscribe</a></li>
            <li><a href="{{ route('secure-payment') }}">Paying safely</a></li>
            <li><a href="{{ route('about') }}">About us</a></li>
            <li><a href="{{ route('contact') }}">Contact</a></li>
            <li><a href="{{ route('legal.terms') }}">Terms of use</a></li>
            <li><a href="{{ route('legal.privacy') }}">Privacy notice</a></li>
            <li><a href="{{ route('legal.refunds') }}">Refund policy</a></li>
        </ul>
    </nav>
    <p>© {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
    <p>All questions, explanations, textbook chapters and images on this site are protected by copyright. Copying, sharing or posting them on any website, app or social media without our written permission is not allowed.</p>
</footer>
