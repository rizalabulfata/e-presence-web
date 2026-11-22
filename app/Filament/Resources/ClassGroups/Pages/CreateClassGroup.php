<?php

namespace App\Filament\Resources\ClassGroups\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\ClassGroups\ClassGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateClassGroup extends CreateRecord
{
    use HasBackNavigation;

    protected static string $resource = ClassGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }
}
