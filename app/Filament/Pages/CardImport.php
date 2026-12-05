<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CardImport extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;
    use WithFileUploads;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.card-import';

    public ?array $data = [];

    /**
     * @var array<int, array{row: int, identifier_number: string, card_number: ?string, status: string, message: string}>
     */
    public array $previewRows = [];

    public int $successCount = 0;

    public int $errorCount = 0;

    public bool $isProcessed = false;

    public function getTitle(): string
    {
        return __('card.import.title');
    }

    public function getSubheading(): ?string
    {
        return __('card.import.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('card.import.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_groups.roster');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_template')
                ->label(__('card.import.download_template'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->downloadTemplate()),
        ];
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['identifier_number', 'raw_uid', 'card_number']);
            fputcsv($handle, ['10001', '04A1B2C3D4', 'K-10001']);
            fputcsv($handle, ['10002', 'E2801170000002', 'K-10002']);
            fclose($handle);
        }, 'template-import-kartu.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('card.import.section_title'))
                    ->description(__('card.import.section_desc'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        FileUpload::make('file')
                            ->label(__('card.import.file_label'))
                            ->helperText(__('card.import.file_help'))
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                            ->required()
                            ->disk('local')
                            ->directory('temp-card-imports'),
                    ]),
            ]);
    }

    public function processImport(CardService $cardService): void
    {
        $this->isProcessed = false;
        $this->previewRows = [];
        $this->successCount = 0;
        $this->errorCount = 0;

        $state = $this->form->getState();
        $filePath = $state['file'] ?? null;

        if (! $filePath || ! Storage::disk('local')->exists($filePath)) {
            Notification::make()->title(__('card.import.err_file_missing'))->danger()->send();

            return;
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $schoolId = app(CurrentSchool::class)->get();

        $handle = fopen($fullPath, 'r');
        if (! $handle) {
            Storage::disk('local')->delete($filePath);
            Notification::make()->title(__('card.import.err_file_unreadable'))->danger()->send();

            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            Storage::disk('local')->delete($filePath);
            Notification::make()->title(__('card.import.err_file_empty'))->warning()->send();

            return;
        }

        // Normalize headers
        $headerMap = [];
        foreach ($header as $idx => $col) {
            $colClean = strtolower(trim($col, " \t\n\r\0\x0B\"'"));
            $headerMap[$colClean] = $idx;
        }

        $rowNum = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (empty(array_filter($row))) {
                continue;
            }

            $nisOrNip = isset($headerMap['identifier_number']) ? trim((string) ($row[$headerMap['identifier_number']] ?? '')) : trim((string) ($row[0] ?? ''));
            $rawUid = isset($headerMap['raw_uid']) ? trim((string) ($row[$headerMap['raw_uid']] ?? '')) : trim((string) ($row[1] ?? ''));
            $cardNumber = isset($headerMap['card_number']) ? trim((string) ($row[$headerMap['card_number']] ?? '')) : (isset($row[2]) ? trim((string) $row[2]) : null);

            if (empty($nisOrNip) || empty($rawUid)) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowNum,
                    'identifier_number' => $nisOrNip ?: __('card.import.empty_value'),
                    'card_number' => $cardNumber,
                    'status' => 'error',
                    'message' => __('card.import.err_missing_columns'),
                ];

                continue;
            }

            // Find person
            $person = Person::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('identifier_number', $nisOrNip)
                ->first();

            if (! $person) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowNum,
                    'identifier_number' => $nisOrNip,
                    'card_number' => $cardNumber,
                    'status' => 'error',
                    'message' => __('card.import.err_person_not_found'),
                ];

                continue;
            }

            try {
                $cardService->assign(
                    person: $person,
                    rawUid: $rawUid,
                    channel: CardChannel::Import,
                    actorUserId: Auth::id(),
                    cardNumber: $cardNumber ?: null,
                    schoolId: $schoolId
                );

                $this->successCount++;
                $this->previewRows[] = [
                    'row' => $rowNum,
                    'identifier_number' => $nisOrNip,
                    'card_number' => $cardNumber ?: '-',
                    'status' => 'success',
                    'message' => __('card.import.row_success', ['name' => $person->name]),
                ];
            } catch (\Throwable $e) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowNum,
                    'identifier_number' => $nisOrNip,
                    'card_number' => $cardNumber,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        fclose($handle);

        // Security requirement: Destroy uploaded file and memory copies immediately (CRD-03)
        Storage::disk('local')->delete($filePath);
        $this->data = [];
        $this->form->fill();
        $this->isProcessed = true;

        Notification::make()
            ->title(__('card.import.done_title'))
            ->body(__('card.import.done_body', ['success' => $this->successCount, 'error' => $this->errorCount]))
            ->color($this->errorCount > 0 ? 'warning' : 'success')
            ->send();
    }
}
