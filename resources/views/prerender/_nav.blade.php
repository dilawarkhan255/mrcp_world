{{-- Links every public page shares, so a crawler finds the rest of the site. --}}
<header>
    <p><a href="{{ url('/') }}">{{ config('app.name') }}</a></p>
    <nav aria-label="Main">
        <ul>
            <li><a href="{{ url('/') }}">Home</a></li>
            <li><a href="{{ url('/') }}#features">Features</a></li>
            <li><a href="{{ url('/') }}#subjects">Subjects</a></li>
            <li><a href="{{ url('/') }}#pricing">Pricing</a></li>
            <li><a href="{{ url('/') }}#faq">FAQ</a></li>
            <li><a href="{{ route('secure-payment') }}">Paying safely</a></li>
            <li><a href="{{ route('login') }}">Log in</a></li>
            <li><a href="{{ route('register') }}">Sign up</a></li>
        </ul>
    </nav>
</header>
