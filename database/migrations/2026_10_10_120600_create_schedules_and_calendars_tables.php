<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('class_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // e.g. "Jadwal Reguler Senin-Kamis"
            $table->unsignedTinyInteger('day_of_week'); // 1 = Monday .. 7 = Sunday
            $table->time('checkin_start')->default('06:00:00');
            $table->time('checkin_cutoff')->default('07:00:00'); // Late threshold
            $table->time('checkin_end')->default('08:00:00');
            $table->time('checkout_start')->default('14:00:00');
            $table->time('checkout_end')->default('17:00:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('_not_deleted')->nullable()->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->index(['school_id', 'day_of_week', 'is_active']);
        });

        Schema::create('calendar_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->enum('type', ['regular', 'holiday', 'exam', 'event'])->default('regular');
            $table->string('description')->nullable();
            $table->boolean('is_school_day')->default(true);
            $table->foreignId('custom_schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_days');
        Schema::dropIfExists('schedules');
    }
};
