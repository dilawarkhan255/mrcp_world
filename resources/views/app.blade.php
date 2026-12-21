<!DOCTYPE html>
<html data-app-name="{{ config('app.name') }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        {{-- Google shows the favicon next to the site name in search results. --}}
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('brand/mrcp-world-mark.light.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Inter, the one face of the whole product (the admin panel loads it from the same place). --}}
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap">
        @php($seo = \App\Support\Seo::for(request()))

        {{-- In the first HTML for search engines and link previews (App\Support\Seo); Inertia's <Head> may refine them. --}}
        <title inertia>{{ $seo['title'] }}</title>
        <meta name="description" content="{{ $seo['description'] }}" inertia="description">
        <meta name="robots" content="{{ $seo['robots'] }}">
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:url" content="{{ $seo['canonical'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $seo['image'] }}">
        @if ($seo['json_ld'] !== '')
            <script type="application/ld+json">{!! $seo['json_ld'] !!}</script>
        @endif

        {{-- The server copy of a public page's text (App\Support\Prerender) is for crawlers: hidden until Vue replaces it. --}}
        <style>.mw-prerender{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}</style>

        @routes
        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @php($prerender = \App\Support\Prerender::view($page))
        @if ($prerender !== null)
            {{-- Same element as @inertia; Vue empties it when it mounts. --}}
            <div id="app" data-page="{{ json_encode($page) }}"><div class="mw-prerender">@include($prerender, ['props' => $page['props'], 'component' => $page['component']])</div></div>
        @else
            @inertia
        @endif
    </body>
</html>
