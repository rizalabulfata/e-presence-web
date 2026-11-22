<?php

namespace App\Filament\Resources\AcademicYears\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\AcademicYears\AcademicYearResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAcademicYear extends CreateRecord
{
    use HasBackNavigation;

    protected static string $resource = AcademicYearResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }
}
