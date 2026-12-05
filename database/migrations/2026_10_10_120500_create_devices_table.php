<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('device_uuid');
            $table->string('name'); // e.g. "Gate Kiosk 01"
            $table->string('location')->nullable();
            $table->enum('type', ['kiosk', 'handheld', 'mobile'])->default('kiosk');
            $table->enum('status', ['online', 'offline', 'maintenance'])->default('offline');
            $table->string('token_hash')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->string('client_version')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('_not_deleted')->nullable()->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['device_uuid', '_not_deleted']);
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
