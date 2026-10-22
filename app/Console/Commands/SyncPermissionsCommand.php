<?php

namespace App\Console\Commands;

use App\Domain\Authorization\Enums\ApiPermission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;

class SyncPermissionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permissions:sync {--dry-run : Only show changes without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize Shield and ApiPermission catalogues, create missing permissions, and report orphans.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting permissions synchronization...');

        // 1. Generate/refresh Shield permissions for resources, pages, and widgets
        if (! $this->option('dry-run')) {
            Artisan::call('shield:generate', [
                '--panel' => 'admin',
                '--all' => true,
                '--option' => 'policies_and_permissions',
                '--ignore-existing-policies' => true,
                '--no-interaction' => true,
            ]);
        }

        // 2. Sync custom permissions from ApiPermission enum
        $customPermissions = ApiPermission::values();
        $createdCount = 0;
        $existingCount = 0;

        foreach ($customPermissions as $permName) {
            $permission = Permission::where('name', $permName)
                ->where('guard_name', 'web')
                ->first();

            if (! $permission) {
                if (! $this->option('dry-run')) {
                    Permission::create([
                        'name' => $permName,
                        'guard_name' => 'web',
                    ]);
                }
                $this->line("  <fg=green>+ Created custom permission:</> {$permName}");
                $createdCount++;
            } else {
                $existingCount++;
            }
        }

        // 3. Scan for orphaned permissions in database
        $allKnownPermissions = array_merge(
            $customPermissions,
            Permission::where('name', 'not like', 'api.%')
                ->where('name', 'not like', 'identifier.%')
                ->where('name', 'not like', 'user.%')
                ->where('name', 'not like', 'role.%')
                ->pluck('name')
                ->toArray()
        );

        $orphans = Permission::whereNotIn('name', $allKnownPermissions)->get();

        if ($orphans->isNotEmpty()) {
            $this->warn("\nFound {$orphans->count()} orphaned permission(s):");
            $tableData = $orphans->map(function ($orphan) {
                $roleCount = $orphan->roles()->count();
                $userCount = $orphan->users()->count();
                $inUse = ($roleCount > 0 || $userCount > 0) ? 'Yes (Retained)' : 'No (Unused)';

                return [
                    'Name' => $orphan->name,
                    'Guard' => $orphan->guard_name,
                    'In Use' => $inUse,
                ];
            });
            $this->table(['Name', 'Guard', 'In Use'], $tableData);
        } else {
            $this->info('No orphaned permissions found.');
        }

        $this->newLine();
        $this->info("Summary: {$createdCount} created, {$existingCount} already present.");

        return Command::SUCCESS;
    }
}
