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
        // 1. Create card_batches (F2-01 / PRD §4.8)
        Schema::create('card_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamp('received_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->tinyInteger('_not_deleted')->nullable()->virtualAs('CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END');

            $table->index(['school_id', 'name']);
        });

        // 2. Extend identifiers table (F2-01, F2-02)
        Schema::table('identifiers', function (Blueprint $table) {
            $table->string('card_number', 50)->nullable()->after('type');
            $table->unsignedBigInteger('person_id')->nullable()->change();
            $table->string('status', 30)->default('active')->change();
            $table->foreignId('assigned_by')->nullable()->after('assigned_at')->constrained('users')->nullOnDelete();
            $table->string('registration_channel', 30)->default('admin')->after('assigned_by');
            $table->string('status_reason', 255)->nullable()->after('status');
            $table->timestamp('status_changed_at')->nullable()->after('status_reason');
            $table->foreignId('status_changed_by')->nullable()->after('status_changed_at')->constrained('users')->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->after('status_changed_by')->constrained('card_batches')->nullOnDelete();

            $table->index(['school_id', 'card_number']);
        });

        // 3. Create identifier_status_history (F2-03)
        Schema::create('identifier_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('identifier_id')->constrained('identifiers')->restrictOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('reason', 255)->nullable();
            $table->string('actor_type')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('channel', 30)->default('admin');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'identifier_id', 'created_at'], 'ish_school_ident_idx');
            $table->index(['actor_type', 'actor_id'], 'ish_actor_idx');
        });

        // 4. Create card_reports table (PRD §4.8)
        Schema::create('card_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('identifier_id')->constrained('identifiers')->restrictOnDelete();
            $table->foreignId('reported_by_guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->string('client_request_id')->unique();
            $table->string('reason', 255)->nullable();
            $table->enum('status', ['open', 'resolved'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // 5. Backfill existing legacy 'revoked' status to 'blocked'
        DB::table('identifiers')->where('status', 'revoked')->update(['status' => 'blocked']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_reports');
        Schema::dropIfExists('identifier_status_history');

        Schema::table('identifiers', function (Blueprint $table) {
            $table->dropForeign(['assigned_by']);
            $table->dropForeign(['status_changed_by']);
            $table->dropForeign(['batch_id']);
            $table->dropIndex(['school_id', 'card_number']);
            $table->dropColumn([
                'card_number',
                'assigned_by',
                'registration_channel',
                'status_reason',
                'status_changed_at',
                'status_changed_by',
                'batch_id',
            ]);
        });

        Schema::dropIfExists('card_batches');
    }
};
