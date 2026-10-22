<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RoleCatalogueSeeder;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class MigrateRolesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'roles:migrate {--dry-run : Preview user role diff without applying changes} {--apply : Apply the role migration to all users}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Map existing legacy User roles to Spatie team-scoped roles and display per-user diff (ACC-4)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isApply = $this->option('apply');
        $mode = $isApply ? 'APPLY' : 'DRY-RUN';

        $this->info("Starting roles migration in [{$mode}] mode...\n");

        // Ensure roles catalogue is seeded
        if ($isApply) {
            (new RoleCatalogueSeeder)->run();
        }

        $users = User::all();
        $diffTable = [];
        $migratedCount = 0;

        foreach ($users as $user) {
            $legacyRole = $user->role ?? 'none';
            $targetRole = $this->mapLegacyRoleToCatalogue($legacyRole);
            $schoolId = $targetRole === 'super_admin' ? null : $user->school_id;

            $status = 'Pending';

            if ($isApply) {
                if (function_exists('setPermissionsTeamId')) {
                    setPermissionsTeamId($schoolId);
                }

                // Verify or create role for team if needed
                Role::firstOrCreate(
                    ['name' => $targetRole, 'guard_name' => 'web', 'school_id' => $schoolId],
                    ['is_system' => true]
                );

                $user->assignRole($targetRole);
                $status = 'Migrated';
                $migratedCount++;
            }

            $diffTable[] = [
                'ID' => $user->id,
                'Name' => $user->name,
                'School ID' => $schoolId ?? 'Global (null)',
                'Legacy Role' => $legacyRole,
                'New Role' => $targetRole,
                'Status' => $status,
            ];
        }

        $this->table(['ID', 'Name', 'School ID', 'Legacy Role', 'New Role', 'Status'], $diffTable);

        if (! $isApply) {
            $this->warn("\nDry-run complete. No changes were applied. Run with --apply to execute.");
        } else {
            $this->info("\n✓ Successfully migrated {$migratedCount} user(s) to new Spatie team roles.");
        }

        return Command::SUCCESS;
    }

    /**
     * Map legacy role string to catalogue role name.
     */
    protected function mapLegacyRoleToCatalogue(string $legacyRole): string
    {
        return match (strtolower(trim($legacyRole))) {
            'super_admin', 'superadmin', 'platform_admin' => 'super_admin',
            'school_admin', 'admin' => 'school_admin',
            'attendance_admin', 'tu' => 'attendance_admin',
            'homeroom_teacher', 'wali_kelas' => 'homeroom_teacher',
            'subject_teacher', 'guru' => 'subject_teacher',
            'gate_operator', 'operator' => 'gate_operator',
            'guardian', 'parent', 'wali' => 'guardian',
            default => 'staff',
        };
    }
}
