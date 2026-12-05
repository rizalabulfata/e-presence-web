<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->string('unique_code', 30)->nullable()->after('code');
        });

        // Backfill existing subjects with formatted unique code (e.g. abc-def-ghj)
        $subjects = DB::table('subjects')->whereNull('unique_code')->get();
        $generatedCodes = [];

        foreach ($subjects as $subject) {
            do {
                $p1 = strtolower(Str::random(3));
                $p2 = strtolower(Str::random(3));
                $p3 = strtolower(Str::random(3));
                $code = "{$p1}-{$p2}-{$p3}";
            } while (isset($generatedCodes[$code]));

            $generatedCodes[$code] = true;

            DB::table('subjects')
                ->where('id', $subject->id)
                ->update(['unique_code' => $code]);
        }

        Schema::table('subjects', function (Blueprint $table) {
            $table->unique('unique_code');
        });

        Schema::table('session_attendances', function (Blueprint $table) {
            $table->foreignId('substitute_teacher_id')->nullable()->after('marked_by_user_id')->constrained('persons')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_attendances', function (Blueprint $table) {
            $table->dropForeign(['substitute_teacher_id']);
            $table->dropColumn('substitute_teacher_id');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique(['unique_code']);
            $table->dropColumn('unique_code');
        });
    }
};
