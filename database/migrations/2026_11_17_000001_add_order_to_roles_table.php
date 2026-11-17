<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');

        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->unsignedInteger('order')->default(100)->after('description');
        });

        // Set initial order based on role hierarchy
        DB::table($tableNames['roles'])->where('name', 'super_admin')->update(['order' => 1]);
        DB::table($tableNames['roles'])->where('name', 'foundation')->update(['order' => 2]);
        DB::table($tableNames['roles'])->where('name', 'school_admin')->update(['order' => 3]);
        DB::table($tableNames['roles'])->whereIn('name', ['staff', 'attendance_admin', 'gate_operator', 'operator_presensi', 'operator'])->update(['order' => 4]);
        DB::table($tableNames['roles'])->whereIn('name', ['homeroom_teacher', 'subject_teacher', 'teacher', 'wali_kelas'])->update(['order' => 5]);
        DB::table($tableNames['roles'])->where('name', 'guardian')->update(['order' => 6]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');

        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->dropColumn('order');
        });
    }
};
