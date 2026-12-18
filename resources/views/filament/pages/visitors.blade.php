{{-- Users and billing → Visitors (App\Filament\Pages\Visitors). --}}
<x-filament-panels::page>
    @php
        $totals = $this->totals();
        $daily = $this->daily();
        $peak = max(1, ...array_column($daily, 'visits'));
        $tables = [
            ['title' => 'Countries', 'icon' => 'heroicon-o-globe-europe-africa', 'rows' => $this->byCountry(), 'empty' => 'No visits in this period yet.'],
            ['title' => 'Where they came from', 'icon' => 'heroicon-o-arrow-top-right-on-square', 'rows' => $this->bySource(), 'empty' => 'No visits in this period yet.'],
        ];
    @endphp

    <div class="mw-visitors">
        <div class="mw-visitors__bar">
            <label class="mw-visitors__period">
                <span>Period</span>
                <select wire:model.live="days">
                    @foreach (\App\Filament\Pages\Visitors::PERIODS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <p class="mw-visitors__note">
                @if ($totals['since'])
                    Counting since {{ $totals['since'] }}. Sign-ups and subscribers from before then, or with no visit on record, show as Unknown.
                @else
                    No visits recorded yet: counting starts with the next visitor.
                @endif
            </p>
        </div>

        <dl class="mw-visitors__totals">
            <div class="mw-visitors__total"><dt>Visits</dt><dd>{{ number_format($totals['visits']) }}</dd><span>One per visitor a day</span></div>
            <div class="mw-visitors__total"><dt>Sign-ups</dt><dd>{{ number_format($totals['signups']) }}</dd><span>New student accounts</span></div>
            <div class="mw-visitors__total"><dt>New subscribers</dt><dd>{{ number_format($totals['subscribers']) }}</dd><span>First access activated</span></div>
            <div class="mw-visitors__total"><dt>Visit to subscriber</dt><dd>{{ $totals['conversion'] }}</dd><span>New subscribers ÷ visits</span></div>
        </dl>

        <x-filament::section icon="heroicon-o-chart-bar" heading="Visits per day" description="UTC days.">
            <div class="mw-visitors__chart" role="img" aria-label="Visits per day">
                @foreach ($daily as $day)
                    <div class="mw-visitors__day" title="{{ $day['label'] }}: {{ number_format($day['visits']) }} visits">
                        <span class="mw-visitors__col" style="height: {{ max(2, round($day['visits'] / $peak * 100)) }}%"></span>
                    </div>
                @endforeach
            </div>
            <div class="mw-visitors__axis"><span>{{ $daily[0]['label'] ?? '' }}</span><span>{{ end($daily)['label'] ?? '' }}</span></div>
        </x-filament::section>

        <div class="mw-visitors__grid">
            @foreach ($tables as $table)
                <x-filament::section :icon="$table['icon']" :heading="$table['title']">
                    @if ($table['rows'] === [])
                        <p class="mw-visitors__empty">{{ $table['empty'] }}</p>
                    @else
                        @php($top = max(1, ...array_column($table['rows'], 'visits')))
                        <div class="mw-visitors__scroll">
                            <table class="mw-visitors__table">
                                <thead><tr><th></th><th>Visits</th><th>Sign-ups</th><th>Subscribers</th><th>Conversion</th></tr></thead>
                                <tbody>
                                    @foreach ($table['rows'] as $row)
                                        <tr>
                                            <td>
                                                <span class="mw-visitors__name">@if ($row['flag'] !== '')<span class="mw-visitors__code" aria-hidden="true">{{ $row['flag'] }}</span>@endif{{ $row['label'] }}</span>
                                                <span class="mw-visitors__meter"><span style="width: {{ round($row['visits'] / $top * 100) }}%"></span></span>
                                            </td>
                                            <td>{{ number_format($row['visits']) }}</td>
                                            <td>{{ number_format($row['signups']) }}</td>
                                            <td>{{ number_format($row['subscribers']) }}</td>
                                            <td>{{ $row['conversion'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endforeach

            <x-filament::section icon="heroicon-o-document-text" heading="First page opened">
                @php($pages = $this->topPages())
                @if ($pages === [])
                    <p class="mw-visitors__empty">No visits in this period yet.</p>
                @else
                    <table class="mw-visitors__table">
                        <tbody>
                            @foreach ($pages as $page)
                                <tr><td class="mw-visitors__path">{{ $page['label'] }}</td><td>{{ number_format($page['visits']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>

            <x-filament::section icon="heroicon-o-device-phone-mobile" heading="Devices">
                @php($devices = $this->devices())
                @if ($devices === [])
                    <p class="mw-visitors__empty">No visits in this period yet.</p>
                @else
                    @php($all = max(1, array_sum(array_column($devices, 'visits'))))
                    <table class="mw-visitors__table">
                        <tbody>
                            @foreach ($devices as $device)
                                <tr><td>{{ $device['label'] }}</td><td>{{ number_format($device['visits']) }}</td><td>{{ round($device['visits'] / $all * 100) }}%</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
