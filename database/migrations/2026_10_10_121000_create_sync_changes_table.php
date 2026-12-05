<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('entity_type'); // person, identifier, schedule, class_group
            $table->string('entity_id');
            $table->enum('operation', ['created', 'updated', 'deleted']);
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_changes');
    }
};
