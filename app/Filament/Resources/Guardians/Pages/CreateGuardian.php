<?php

namespace App\Filament\Resources\Guardians\Pages;

use App\Filament\Concerns\FillsFormWithFakeData;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Guardians\GuardianResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGuardian extends CreateRecord
{
    use FillsFormWithFakeData;
    use HasBackNavigation;

    protected static string $resource = GuardianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }
}
