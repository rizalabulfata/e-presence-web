<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Filament\Concerns\HasBackNavigation;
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
    use HasBackNavigation;

    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $actor = auth()->user();
        if ($actor && ! $actor->isSuperAdmin()) {
            if ((int) $this->record->order < (int) $actor->getHighestRoleOrder()) {
                abort(403, __('role.actions.forbidden_higher_role'));
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
            Action::make('resetToDefault')
                ->label(__('role.actions.reset_default'))
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn (): bool => (bool) $this->record->is_system)
                ->requiresConfirmation()
                ->modalHeading(__('role.actions.reset_modal_heading'))
                ->modalDescription(function (): string {
                    $current = $this->record->permissions->pluck('name')->all();
                    $default = RoleCatalogueSeeder::getDefaultPermissionsForRole($this->record->name);

                    $added = array_diff($current, $default);
                    $missing = array_diff($default, $current);

                    $desc = __('role.actions.reset_desc_intro', ['name' => $this->record->name]);
                    if (! empty($added)) {
                        $desc .= __('role.actions.reset_desc_added', ['perms' => implode(', ', $added)])."\n";
                    }
                    if (! empty($missing)) {
                        $desc .= __('role.actions.reset_desc_missing', ['perms' => implode(', ', $missing)])."\n";
                    }
                    if (empty($added) && empty($missing)) {
                        $desc .= __('role.actions.reset_desc_match');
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
                        ->title(__('role.actions.reset_success_title'))
                        ->body(__('role.actions.reset_success_body', ['name' => $this->record->name]))
                        ->success()
                        ->send();

                    $this->fillForm();
                }),

            DeleteAction::make()
                ->hidden(fn ($record) => (bool) $record->is_system || $record->school_id === null || (! auth()->user()?->isSuperAdmin() && (int) $record->order <= (int) auth()->user()?->getHighestRoleOrder())),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'order', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->unique();

        $actor = auth()->user();
        if ($actor) {
            app(PrivilegeEscalationGuard::class)
                ->ensureCannotGrantUnheldPermissions($actor, $this->permissions->all());

            if (! $actor->isSuperAdmin()) {
                $actorHighest = (int) $actor->getHighestRoleOrder();
                if (isset($data['order']) && (int) $data['order'] < $actorHighest) {
                    abort(403, 'Anda tidak dapat menetapkan tingkat peran lebih tinggi dari peran Anda sendiri.');
                }
            }
        }

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', 'order', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name', 'order']);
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
