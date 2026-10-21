<?php

namespace App\Filament\Resources\TimetableSessions\Pages;

use App\Domain\Attendance\Services\SessionAttendanceService;
use App\Filament\Resources\TimetableSessions\TimetableSessionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageTimetableSessions extends ManageRecords
{
    protected static string $resource = TimetableSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Sesi Jadwal'),
            Action::make('derive_all_gate')
                ->label('Tarik Presensi Gerbang Hari Ini')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->schema([
                    DatePicker::make('date')
                        ->label('Pilih Tanggal Presensi')
                        ->default(now()->toDateString())
                        ->required(),
                ])
                ->action(function (array $data, SessionAttendanceService $service): void {
                    $school = auth()->user()?->school;
                    if (! $school) {
                        Notification::make()
                            ->title('Gagal')
                            ->body('Sekolah pengguna tidak ditemukan.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $results = $service->deriveForDate($school, $data['date']);

                    Notification::make()
                        ->title('Presensi Gerbang Berhasil Ditarik')
                        ->body("Total {$results->count()} data presensi sesi berhasil disinkronkan dari gerbang.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
