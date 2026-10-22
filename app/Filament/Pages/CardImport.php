<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Card\Enums\CardChannel;
use App\Domain\Card\Services\CardService;
use App\Domain\Roster\Models\Person;
use App\Domain\Shared\Contracts\CurrentSchool;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class CardImport extends Page implements HasForms
{
    use WithFileUploads;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.card-import';

    public ?array $data = [];

    /**
     * @var array<int, array{row: int, identifier_number: string, card_number: ?string, status: string, error: ?string}>
     */
    public array $previewRows = [];

    public int $successCount = 0;

    public int $errorCount = 0;

    public bool $isProcessed = false;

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

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                FileUpload::make('file')
                    ->label('File CSV Penugasan Kartu')
                    ->helperText('Format kolom CSV: identifier_number, raw_uid, card_number (opsional). File akan langsung dihapus setelah diproses demi keamanan.')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                    ->required()
                    ->disk('local')
                    ->directory('temp-card-imports'),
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
        $rowIndex = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowIndex++;
            if (empty(array_filter($row))) {
                continue;
            }

            $nisNip = trim($row[0] ?? '');
            $rawUid = trim($row[1] ?? '');
            $cardNum = ! empty($row[2]) ? trim($row[2]) : null;

            if (empty($nisNip) || empty($rawUid)) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowIndex,
                    'identifier_number' => $nisNip ?: '-',
                    'card_number' => $cardNum,
                    'status' => 'failed',
                    'error' => 'Kolom NIS/NIP atau UID tidak boleh kosong.',
                ];

                continue;
            }

            $person = Person::withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('identifier_number', $nisNip)
                ->first();

            if (! $person) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowIndex,
                    'identifier_number' => $nisNip,
                    'card_number' => $cardNum,
                    'status' => 'failed',
                    'error' => "Pengguna dengan NIS/NIP {$nisNip} tidak ditemukan.",
                ];

                continue;
            }

            try {
                $cardService->assign($person, $rawUid, $cardNum, CardChannel::Import, auth()->user());
                $this->successCount++;
                $this->previewRows[] = [
                    'row' => $rowIndex,
                    'identifier_number' => $nisNip,
                    'card_number' => $cardNum,
                    'status' => 'success',
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                $this->errorCount++;
                $this->previewRows[] = [
                    'row' => $rowIndex,
                    'identifier_number' => $nisNip,
                    'card_number' => $cardNum,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        }

        fclose($handle);

        // Security rule (CRD-R4, CRD-9): Delete uploaded raw file immediately after processing
        Storage::disk('local')->delete($filePath);

        $this->isProcessed = true;

        Notification::make()
            ->title('Impor Selesai')
            ->body("{$this->successCount} berhasil, {$this->errorCount} gagal.")
            ->send();
    }
}
