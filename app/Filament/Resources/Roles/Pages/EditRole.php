<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Database\Seeders\RoleCatalogueSeeder;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;
use Spatie\Permission\Models\Permission;

class EditRole extends EditRecord
{
    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            Action::make('resetToDefault')
                ->label('Reset ke Standar')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn (): bool => (bool) $this->record->is_system)
                ->requiresConfirmation()
                ->modalHeading('Reset Peran Sistem ke Nilai Standar')
                ->modalDescription(function (): string {
                    $current = $this->record->permissions->pluck('name')->all();
                    $default = RoleCatalogueSeeder::getDefaultPermissionsForRole($this->record->name);

                    $added = array_diff($current, $default);
                    $missing = array_diff($default, $current);

                    $desc = "Peran '{$this->record->name}' akan dikembalikan ke matriks izin standar sistem.\n\n";
                    if (! empty($added)) {
                        $desc .= 'Izin kustom yang akan dihapus: '.implode(', ', $added)."\n";
                    }
                    if (! empty($missing)) {
                        $desc .= 'Izin standar yang akan dipulihkan: '.implode(', ', $missing)."\n";
                    }
                    if (empty($added) && empty($missing)) {
                        $desc .= 'Peran ini saat ini sudah sesuai dengan standar sistem.';
                    }

                    return $desc;
                })
                ->action(function (): void {
                    $current = $this->record->permissions->pluck('name')->all();
                    $default = RoleCatalogueSeeder::getDefaultPermissionsForRole($this->record->name);

                    $permissions = Permission::whereIn('name', $default)
                        ->where('guard_name', $this->record->guard_name)
                        ->get();

                    $this->record->syncPermissions($permissions);

                    app(AuditLogger::class)->logPermissionChange($this->record, $current, $default);

                    Notification::make()
                        ->title('Peran Berhasil Direset')
                        ->body("Peran {$this->record->name} telah dikembalikan ke izin standar.")
                        ->success()
                        ->send();

                    $this->fillForm();
                }),

            DeleteAction::make()
                ->hidden(fn ($record) => (bool) $record->is_system || $record->school_id === null),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->unique();

        if (auth()->check()) {
            app(PrivilegeEscalationGuard::class)
                ->ensureCannotGrantUnheldPermissions(auth()->user(), $this->permissions->all());
        }

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name']);
    }

    protected function afterSave(): void
    {
        $permissionModels = collect();
        $this->permissions->each(function (string $permission) use ($permissionModels): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $this->data['guard_name'],
            ]));
        });

        // @phpstan-ignore-next-line
        $this->record->syncPermissions($permissionModels);
    }
}
