<?php

declare(strict_types=1);

use App\Domain\Authorization\Enums\RoleEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $rolesTable = $tableNames['roles'];

        // 1. Update orders for existing roles
        DB::table($rolesTable)->where('name', RoleEnum::SuperAdmin->value)->update(['order' => RoleEnum::SuperAdmin->order()]);
        DB::table($rolesTable)->where('name', RoleEnum::SchoolAdmin->value)->update(['order' => RoleEnum::SchoolAdmin->order()]);
        DB::table($rolesTable)->where('name', RoleEnum::Staff->value)->update(['order' => RoleEnum::Staff->order()]);
        DB::table($rolesTable)->where('name', RoleEnum::HomeroomTeacher->value)->update(['order' => RoleEnum::HomeroomTeacher->order()]);
        DB::table($rolesTable)->where('name', RoleEnum::Guardian->value)->update(['order' => RoleEnum::Guardian->order()]);

        // 2. Ensure global foundation role exists
        $exists = DB::table($rolesTable)
            ->where('name', RoleEnum::Foundation->value)
            ->whereNull('school_id')
            ->exists();

        if (! $exists) {
            DB::table($rolesTable)->insert([
                'name' => RoleEnum::Foundation->value,
                'guard_name' => 'web',
                'school_id' => null,
                'is_system' => 1,
                'description' => 'Pengurus Yayasan dengan hak pemantauan seluruh unit sekolah',
                'order' => RoleEnum::Foundation->order(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table($rolesTable)
                ->where('name', RoleEnum::Foundation->value)
                ->update(['order' => RoleEnum::Foundation->order()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $rolesTable = $tableNames['roles'];

        DB::table($rolesTable)->where('name', RoleEnum::Foundation->value)->delete();
        DB::table($rolesTable)->where('name', RoleEnum::SchoolAdmin->value)->update(['order' => 2]);
        DB::table($rolesTable)->where('name', RoleEnum::Staff->value)->update(['order' => 3]);
        DB::table($rolesTable)->where('name', RoleEnum::HomeroomTeacher->value)->update(['order' => 4]);
        DB::table($rolesTable)->where('name', RoleEnum::Guardian->value)->update(['order' => 5]);
    }
};
