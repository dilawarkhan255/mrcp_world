<?php

namespace App\Filament\Resources\LabValueGroupResource\Pages;

use App\Filament\Concerns\UsesYajraTable;
use App\Filament\Resources\LabValueGroupResource;
use App\Models\LabValue;
use App\Models\LabValueGroup;
use App\Support\LabValues;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageLabValueGroups extends ManageRecords
{
    use UsesYajraTable;

    protected static string $resource = LabValueGroupResource::class;

    public function getSubheading(): string
    {
        return 'Students see these on the Lab values page and in the pop-up on every MCQ screen (L). Changes show at once.';
    }

    /** @return array<Actions\Action> */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('downloadCsv')->label('Download CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadCsv()),
            Actions\Action::make('uploadCsv')->label('Upload CSV')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->modalHeading('Upload lab values')
                ->modalDescription('Columns: Group, Test, Range, Unit (a header row is optional). A test already in its group gets the new range and unit; new groups and tests are added. Nothing is deleted. Tip: Download CSV, edit it, upload it again.')
                ->form([
                    Forms\Components\FileUpload::make('file')->label('CSV file')->disk('local')->directory('lab-value-imports')->visibility('private')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])->maxSize(1024)->rules(['extensions:csv'])
                        ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.csv')->required(),
                ])
                ->action(function (array $data): void {
                    $disk = Storage::disk('local');
                    $result = LabValues::import($disk->path($data['file']));
                    $disk->delete($data['file']);
                    $body = "{$result['added']} tests added, {$result['updated']} updated, {$result['groups']} new groups.";
                    if ($result['errors'] !== []) {
                        $body .= ' Skipped: '.implode(' ', array_slice($result['errors'], 0, 5)).(count($result['errors']) > 5 ? ' …' : '');
                    }
                    Notification::make()->title('Lab values uploaded')->body($body)
                        ->{$result['errors'] === [] ? 'success' : 'warning'}()->persistent()->send();
                }),
            Actions\CreateAction::make()->label('New group'),
        ];
    }

    /** Every lab value as CSV (Group, Test, Range, Unit), the same layout the upload reads. */
    public function downloadCsv(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Group', 'Test', 'Range', 'Unit'], ',', '"', '');
            LabValueGroup::query()->with('values')->orderBy('sort_order')->orderBy('title')->get()
                ->each(function (LabValueGroup $group) use ($out): void {
                    $group->values->each(fn (LabValue $value) => fputcsv($out, [$group->title, $value->test, $value->range, (string) $value->unit], ',', '"', ''));
                });
            fclose($out);
        }, 'lab-values.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
