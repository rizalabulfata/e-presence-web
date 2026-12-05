<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Concerns\FillsFormWithFakeData;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    use FillsFormWithFakeData;
    use HasBackNavigation;

    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['type'] = 'student';

        return $data;
    }
}
