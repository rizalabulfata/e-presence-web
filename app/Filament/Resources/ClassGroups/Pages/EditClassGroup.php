<?php

namespace App\Filament\Resources\ClassGroups\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\ClassGroups\ClassGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClassGroup extends EditRecord
{
    use HasBackNavigation;

    protected static string $resource = ClassGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            DeleteAction::make(),
        ];
    }
}
