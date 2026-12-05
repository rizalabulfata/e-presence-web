<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Students\StudentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    use HasBackNavigation;

    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            DeleteAction::make(),
        ];
    }
}
