<?php

namespace App\Filament\Pages;

use App\Filament\Resources\PlanResource;
use App\Services\SalesReport;
use Filament\Actions;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales and payments → Sales: sales, revenue, discounts and refunds by period, Qbank, plan,
 * discount code and country, from the site's own records (App\Services\SalesReport).
 */
class Sales extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationGroup = 'Sales and payments';

    protected static ?string $navigationLabel = 'Sales';

    protected static ?string $title = 'Sales';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.sales';

    public string $period = '30';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('billing.payments.view') ?? false;
    }

    public function getSubheading(): string
    {
        return 'Sales from this site\'s own payment records. Free access (given by an admin or as a referral reward) is not counted as a sale. Stripe\'s dashboard shows the money paid out after its fees.';
    }

    public function updatedPeriod(): void
    {
        $this->period = array_key_exists($this->period, SalesReport::PERIODS) ? $this->period : '30';
    }

    /** @return array<string, mixed> */
    public function report(): array
    {
        return app(SalesReport::class)->report($this->validPeriod());
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('plans')->label('Manage plans')->icon('heroicon-o-tag')->color('gray')
                ->url(fn (): string => PlanResource::getUrl('index'))
                ->visible(fn (): bool => auth()->user()?->can('billing.plans.manage') ?? false),
            Actions\Action::make('downloadCsv')->label('Download CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadCsv()),
        ];
    }

    /** The period's sales as CSV (one row per sale). */
    public function downloadCsv(): StreamedResponse
    {
        $period = $this->validPeriod();
        $rows = app(SalesReport::class)->csv($period);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safeCell(...), $row), ',', '"', '');
            }
            fclose($out);
        }, 'sales-'.$period.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell a spreadsheet would read as a formula (a name such as "=1+1") is kept as text. */
    public static function safeCell(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value) ? "'".$value : $value;
    }

    private function validPeriod(): string
    {
        return array_key_exists($this->period, SalesReport::PERIODS) ? $this->period : '30';
    }
}
