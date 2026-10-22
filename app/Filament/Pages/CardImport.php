<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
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
    use InteractsWithForms;
    use WithFileUploads;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Impor Kartu CSV';

    protected string $view = 'filament.pages.card-import';

    public ?array $data = [];

    /**
     * @var array<int, array{row: int, identifier_number: string, card_number: ?string, status: string, message: string}>
     */
    public array $previewRows = [];

    public int $successCount = 0;

    public int $errorCount = 0;

    public bool $isProcessed = false;

    public function getSubheading(): ?string
    {
        return 'Unggah berkas CSV untuk mendaftarkan dan memetakan kartu ke siswa atau staf secara massal.';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && ($user->isSuperAdmin() || $user->isSchoolAdmin() || $user->can('identifier.import'));
    }

    public static function getNavigationLabel(): string
    {
        return 'Impor Kartu CSV';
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
                ->label('Unduh Contoh Template CSV')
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
                Section::make('Berkas CSV Penugasan Kartu')
                    ->description('Pilih file CSV dengan kolom identifier_number, raw_uid, dan card_number (opsional).')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Unggah File CSV')
                            ->helperText('File CSV dan seluruh plaintext UID akan langsung dimusnahkan secara permanen setelah hash server selesai dihitung.')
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
            Notification::make()->title('File tidak ditemukan')->danger()->send();

            return;
        }

        $fullPath = Storage::disk('local')->path($filePath);
        $schoolId = app(CurrentSchool::class)->get();

        $handle = fopen($fullPath, 'r');
        if (! $handle) {
            Storage::disk('local')->delete($filePath);
            Notification::make()->title('Gagal membaca file CSV')->danger()->send();

            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            Storage::disk('local')->delete($filePath);
            Notification::make()->title('File CSV kosong')->warning()->send();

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
                    'identifier_number' => $nisOrNip ?: '(Kosong)',
                    'card_number' => $cardNumber,
                    'status' => 'error',
                    'message' => 'Kolom identifier_number atau raw_uid kosong.',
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
                    'message' => 'Personil dengan NIS/NIP ini tidak ditemukan.',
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
                    'message' => "Berhasil dipetakan untuk {$person->name}",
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
            ->title('Impor Selesai Diproses')
            ->body("{$this->successCount} berhasil, {$this->errorCount} gagal.")
            ->color($this->errorCount > 0 ? 'warning' : 'success')
            ->send();
    }
}
