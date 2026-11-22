<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class ViewRole extends ViewRecord
{
    use HasBackNavigation;

    protected static string $resource = RoleResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();
        $roleName = Lang::has('role.roles.'.$record->name)
            ? __('role.roles.'.$record->name)
            : Str::headline($record->name);

        return __('role.actions.view_matrix').': '.$roleName;
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            EditAction::make()
                ->hidden(fn ($record) => $record->school_id === null && ! auth()->user()?->isSuperAdmin()),
        ];
    }
}
