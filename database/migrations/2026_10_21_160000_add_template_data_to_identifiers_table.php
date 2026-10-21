<?php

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
        Schema::table('identifiers', function (Blueprint $table) {
            $table->longText('template_data')->nullable()->after('raw_preview');
            $table->unsignedTinyInteger('quality_score')->nullable()->after('template_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('identifiers', function (Blueprint $table) {
            $table->dropColumn(['template_data', 'quality_score']);
        });
    }
};
