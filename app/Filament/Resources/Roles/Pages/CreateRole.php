<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Domain\Authorization\Services\PrivilegeEscalationGuard;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Filament\Concerns\HasBackNavigation;
use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;

class CreateRole extends CreateRecord
{
    use HasBackNavigation;

    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getBackNavigationHeaderActions(),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'order', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->unique();

        $schoolId = app(CurrentSchool::class)->get();
        if ($schoolId !== null) {
            $data['school_id'] = $schoolId;
        }

        $actor = auth()->user();
        if ($actor) {
            app(PrivilegeEscalationGuard::class)
                ->ensureCannotGrantUnheldPermissions($actor, $this->permissions->all());

            if (! $actor->isSuperAdmin()) {
                $actorHighest = (int) $actor->getHighestRoleOrder();
                if (isset($data['order']) && (int) $data['order'] < $actorHighest) {
                    abort(403, 'Anda tidak dapat membuat peran dengan tingkat wewenang lebih tinggi dari peran Anda sendiri.');
                }
            }
        }

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', 'school_id', 'order', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name', 'school_id', 'order']);
    }

    protected function afterCreate(): void
    {
        $permissionModels = collect();
        $this->permissions->each(function (string $permission) use ($permissionModels): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $this->data['guard_name'],
            ]));
        });

        $this->record->syncPermissions($permissionModels);
    }
}
