<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Card\Services\CardService;
use App\Jobs\AutoRetireGraduatedCardsJob;
use Illuminate\Console\Command;

class AutoRetireCardsCommand extends Command
{
    protected $signature = 'cards:auto-retire {--school= : ID sekolah opsional}';

    protected $description = 'Otomatis mempurnatugaskan (retire) kartu milik siswa lulus / staf keluar sesuai batas masa tenggang';

    public function handle(CardService $cardService): int
    {
        $schoolId = $this->option('school') ? (int) $this->option('school') : null;

        $this->info('Menjalankan pekerjaan auto-retire kartu RFID...');

        $job = new AutoRetireGraduatedCardsJob($schoolId);
        $totalRetired = $job->handle($cardService);

        $this->info("Selesai. Sebanyak {$totalRetired} kartu berhasil dipurnatugaskan.");

        return Command::SUCCESS;
    }
}
