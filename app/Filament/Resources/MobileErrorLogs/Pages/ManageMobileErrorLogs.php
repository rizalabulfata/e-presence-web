<?php

declare(strict_types=1);

namespace App\Filament\Resources\MobileErrorLogs\Pages;

use App\Filament\Resources\MobileErrorLogs\MobileErrorLogResource;
use Filament\Resources\Pages\ManageRecords;

class ManageMobileErrorLogs extends ManageRecords
{
    protected static string $resource = MobileErrorLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
