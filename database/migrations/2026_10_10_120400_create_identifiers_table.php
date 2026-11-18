<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('person_id')->constrained('persons')->restrictOnDelete();
            $table->enum('type', ['rfid_card', 'barcode', 'qr_code', 'fingerprint', 'face'])->default('rfid_card');
            $table->string('credential_hash');
            $table->string('raw_preview')->nullable(); // Masked UID for display, e.g. ****34AB
            $table->enum('status', ['active', 'suspended', 'revoked'])->default('active');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('_not_deleted')->nullable()->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->unique(['school_id', 'credential_hash', '_not_deleted']);
            $table->index(['school_id', 'person_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identifiers');
    }
};
