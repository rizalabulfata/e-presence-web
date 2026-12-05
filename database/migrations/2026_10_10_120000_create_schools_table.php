<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('locale')->default('id');
            $table->string('rfid_pepper')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('_not_deleted')->nullable()->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['code', '_not_deleted']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
