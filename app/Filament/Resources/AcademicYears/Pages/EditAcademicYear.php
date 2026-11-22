<?php

namespace App\Filament\Resources\AcademicYears\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\AcademicYears\AcademicYearResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicYear extends EditRecord
{
    use HasBackNavigation;

    protected static string $resource = AcademicYearResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            DeleteAction::make(),
        ];
    }
}
