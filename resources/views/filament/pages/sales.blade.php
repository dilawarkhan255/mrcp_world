{{-- Sales and payments → Sales (App\Filament\Pages\Sales, App\Services\SalesReport). --}}
<x-filament-panels::page>
    @php
        $r = $this->report();
        $t = $r['totals'];
        $symbol = ['GBP' => '£', 'USD' => '$', 'EUR' => '€'][strtoupper($r['currency'])] ?? strtoupper($r['currency']).' ';
        $money = fn (float $value): string => $symbol.number_format($value, 2);
        $peak = max(0.01, ...array_column($r['chart'], 'revenue'));
        $tables = [
            ['title' => 'By Qbank', 'icon' => 'heroicon-o-rectangle-stack', 'rows' => $r['qbanks']],
            ['title' => 'By plan', 'icon' => 'heroicon-o-tag', 'rows' => $r['plans']],
            ['title' => 'By country', 'icon' => 'heroicon-o-globe-europe-africa', 'rows' => $r['countries']],
        ];
    @endphp

    <div class="mw-visitors">
        <div class="mw-visitors__bar">
            <label class="mw-visitors__period">
                <span>Period</span>
                <select wire:model.live="period">
                    @foreach (\App\Services\SalesReport::PERIODS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <p class="mw-visitors__note">
                Today {{ $money($r['quick']['today']) }} · This month {{ $money($r['quick']['month']) }} · All time {{ $money($r['quick']['all']) }}
            </p>
        </div>

        <dl class="mw-visitors__totals mw-sales__totals">
            <div class="mw-visitors__total"><dt>Sales</dt><dd>{{ number_format($t['sales']) }}</dd><span>{{ $t['new'] }} new · {{ $t['renewals'] }} renewals</span></div>
            <div class="mw-visitors__total"><dt>Revenue</dt><dd>{{ $money($t['revenue']) }}</dd><span>Paid, after discount codes</span></div>
            <div class="mw-visitors__total"><dt>Refunds</dt><dd>{{ $money($t['refunds']) }}</dd><span>{{ $t['refunded'] }} {{ $t['refunded'] === 1 ? 'sale' : 'sales' }} refunded</span></div>
            <div class="mw-visitors__total"><dt>Net revenue</dt><dd>{{ $money($t['net']) }}</dd><span>Revenue − refunds</span></div>
            <div class="mw-visitors__total"><dt>Discounts given</dt><dd>{{ $money($t['discounts']) }}</dd><span>Average sale {{ $money($t['average']) }}</span></div>
        </dl>

        <x-filament::section icon="heroicon-o-chart-bar" :heading="'Revenue per '.$r['chart_by']" description="UTC days. Hover a bar for its figures.">
            @if ($t['sales'] === 0)
                <p class="mw-visitors__empty">No sales in this period.</p>
            @else
                <div class="mw-visitors__chart" role="img" aria-label="Revenue per {{ $r['chart_by'] }}">
                    @foreach ($r['chart'] as $bar)
                        <div class="mw-visitors__day" title="{{ $bar['label'] }}: {{ $money($bar['revenue']) }} from {{ $bar['sales'] }} {{ $bar['sales'] === 1 ? 'sale' : 'sales' }}">
                            <span class="mw-visitors__col" style="height: {{ $bar['revenue'] > 0 ? max(3, round($bar['revenue'] / $peak * 100)) : 1 }}%"></span>
                        </div>
                    @endforeach
                </div>
                <div class="mw-visitors__axis"><span>{{ $r['chart'][0]['label'] ?? '' }}</span><span>{{ end($r['chart'])['label'] ?? '' }}</span></div>
            @endif
        </x-filament::section>

        <div class="mw-visitors__grid">
            @foreach ($tables as $table)
                <x-filament::section :icon="$table['icon']" :heading="$table['title']">
                    @if ($table['rows'] === [])
                        <p class="mw-visitors__empty">No sales in this period.</p>
                    @else
                        @php($top = max(0.01, ...array_column($table['rows'], 'revenue')))
                        <div class="mw-visitors__scroll">
                            <table class="mw-visitors__table">
                                <thead><tr><th></th><th>Sales</th><th>Revenue</th><th>Share</th></tr></thead>
                                <tbody>
                                    @foreach ($table['rows'] as $row)
                                        <tr>
                                            <td>
                                                <span class="mw-visitors__name">{{ $row['label'] }}</span>
                                                <span class="mw-visitors__meter"><span style="width: {{ round($row['revenue'] / $top * 100) }}%"></span></span>
                                            </td>
                                            <td>{{ number_format($row['sales']) }}</td>
                                            <td>{{ $money($row['revenue']) }}</td>
                                            <td>{{ $t['revenue'] > 0 ? round($row['revenue'] / $t['revenue'] * 100) : 0 }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-filament::section>
            @endforeach

            <x-filament::section icon="heroicon-o-receipt-percent" heading="Discount codes" description="Codes are made in the Stripe dashboard.">
                @if ($r['codes'] === [])
                    <p class="mw-visitors__empty">No discount codes used in this period.</p>
                @else
                    <table class="mw-visitors__table">
                        <thead><tr><th>Code</th><th>Uses</th><th>Paid</th><th>Discount</th></tr></thead>
                        <tbody>
                            @foreach ($r['codes'] as $code)
                                <tr><td class="mw-visitors__path">{{ $code['label'] }}</td><td>{{ number_format($code['sales']) }}</td><td>{{ $money($code['revenue']) }}</td><td>{{ $money($code['discount']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>
        </div>

        <x-filament::section icon="heroicon-o-gift" heading="Free access (not counted as sales)" :description="'Given in this period.'">
            <table class="mw-visitors__table">
                <tbody>
                    <tr><td>Given by an admin (Users → Give or extend access)</td><td>{{ number_format($r['free']['admin']) }}</td></tr>
                    <tr><td>Refer a friend rewards (30 free days)</td><td>{{ number_format($r['free']['referral']) }}</td></tr>
                </tbody>
            </table>
            <p class="mw-visitors__note" style="margin-top: .5rem">Access given by an admin after a bank transfer is listed here too: count it as a sale in your own books if it was paid.</p>
        </x-filament::section>

        <x-filament::section icon="heroicon-o-clock" heading="Latest sales">
            @if ($r['recent'] === [])
                <p class="mw-visitors__empty">No sales in this period.</p>
            @else
                <div class="mw-visitors__scroll">
                    <table class="mw-visitors__table mw-sales__recent">
                        <thead><tr><th>Date (UTC)</th><th>Student</th><th>Qbank · plan</th><th>Method</th><th>Paid</th></tr></thead>
                        <tbody>
                            @foreach ($r['recent'] as $sale)
                                <tr>
                                    <td>{{ $sale['date'] }}</td>
                                    <td><span class="mw-visitors__name">{{ $sale['name'] }}</span><span class="mw-sales__muted">{{ $sale['email'] }}</span></td>
                                    <td>{{ trim($sale['qbank'].' · '.$sale['plan'], ' ·') }}</td>
                                    <td>{{ $sale['method'] }}@if ($sale['code']) <span class="mw-sales__muted">code {{ $sale['code'] }}</span>@endif</td>
                                    <td>{{ $money($sale['amount']) }}@if ($sale['refunded']) <span class="mw-sales__refunded">Refunded</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
