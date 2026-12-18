{{-- The navy welcome banner of the admin dashboard (App\Filament\Widgets\DashboardHero). --}}
<x-filament-widgets::widget>
    <section class="mw-hero">
        <div class="mw-hero__top">
            <div>
                <p class="mw-hero__date">{{ now('Europe/London')->format('l, j F Y') }}</p>
                <h1 class="mw-hero__title">{{ $this->greeting() }}</h1>
                <p class="mw-hero__lead">Here is how {{ config('app.name') }} is doing today.</p>
            </div>
            <div class="mw-hero__actions">
                @foreach ($this->actions() as $action)
                    <a href="{{ $action['href'] }}" @if ($action['blank']) target="_blank" rel="noopener" @endif
                       class="mw-hero__btn {{ $action['primary'] ? 'mw-hero__btn--primary' : '' }}">
                        <x-filament::icon :icon="$action['icon']" class="mw-hero__btn-icon" />
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($figures = $this->figures())
            <dl class="mw-hero__figures" style="--mw-cols: {{ count($figures) }}">
                @foreach ($figures as $figure)
                    @php($tag = $figure['href'] ? 'a' : 'div')
                    <{{ $tag }} @if ($figure['href']) href="{{ $figure['href'] }}" @endif class="mw-hero__figure">
                        <dt>{{ $figure['label'] }}</dt>
                        <dd>{{ $figure['value'] }}</dd>
                        <span>{{ $figure['hint'] }}</span>
                    </{{ $tag }}>
                @endforeach
            </dl>
        @endif

        @php($waiting = $this->waiting())
        <div class="mw-hero__waiting">
            @if ($waiting)
                <x-filament::icon icon="heroicon-m-bell-alert" class="mw-hero__waiting-icon" />
                <span class="mw-hero__waiting-label">Waiting for you:</span>
                @foreach ($waiting as $item)
                    <a href="{{ $item['href'] }}" class="mw-hero__chip"><strong>{{ number_format($item['count']) }}</strong> {{ $item['label'] }}</a>
                @endforeach
            @else
                <x-filament::icon icon="heroicon-m-check-circle" class="mw-hero__waiting-icon" />
                <span class="mw-hero__waiting-label">Nothing is waiting for you. All caught up.</span>
            @endif
        </div>
    </section>
</x-filament-widgets::widget>
