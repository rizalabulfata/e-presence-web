<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            $table->string('nickname', 50)->nullable()->after('name');
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->string('address_preference', 30)->nullable()->after('relationship');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('address_preference', 30)->nullable()->after('locale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('address_preference');
        });

        Schema::table('guardians', function (Blueprint $table) {
            $table->dropColumn('address_preference');
        });

        Schema::table('persons', function (Blueprint $table) {
            $table->dropColumn('nickname');
        });
    }
};
