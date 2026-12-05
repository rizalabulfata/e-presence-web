<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->foreignId('identifier_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_event_id');
            $table->string('credential_hash');
            $table->timestamp('scanned_at');
            $table->timestamp('received_at')->useCurrent();
            $table->integer('device_drift_seconds')->default(0);
            $table->enum('status', ['accepted', 'rejected', 'duplicate'])->default('accepted');
            $table->string('reject_reason')->nullable();
            $table->enum('source', ['kiosk', 'manual', 'mobile'])->default('kiosk');
            $table->json('raw_payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['school_id', 'client_event_id']);
            $table->index(['school_id', 'scanned_at']);
            $table->index(['school_id', 'person_id', 'scanned_at']);
        });

        Schema::create('attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('person_id')->constrained('persons')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->enum('status', ['present', 'late', 'excused', 'sick', 'absent'])->default('present');
            $table->foreignId('first_in_event_id')->nullable()->constrained('attendance_events')->nullOnDelete();
            $table->foreignId('last_out_event_id')->nullable()->constrained('attendance_events')->nullOnDelete();
            $table->timestamp('in_time')->nullable();
            $table->timestamp('out_time')->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_departure_minutes')->default(0);
            $table->boolean('is_manual_override')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'person_id', 'date']);
            $table->index(['school_id', 'date', 'status']);
        });

        Schema::create('attendance_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_day_id')->constrained()->restrictOnDelete();
            $table->foreignId('adjusted_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('previous_status');
            $table->string('new_status');
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'attendance_day_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_adjustments');
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('attendance_events');
    }
};
