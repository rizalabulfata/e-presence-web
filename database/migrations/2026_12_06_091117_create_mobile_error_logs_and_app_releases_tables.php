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
        Schema::create('mobile_error_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_code', 24)->unique();
            $table->string('fingerprint', 64)->index();
            $table->string('severity', 16)->default('error')->index();
            $table->string('source', 32)->default('php_exception')->index();
            $table->string('platform', 20)->default('android');
            $table->string('app_version', 32)->index();
            $table->unsignedInteger('app_version_code')->nullable();
            $table->string('os_version', 64)->nullable();
            $table->string('device_model', 120)->nullable();
            $table->string('locale', 10)->nullable();
            $table->string('route_name', 120)->nullable();
            $table->string('screen_url', 500)->nullable();
            $table->string('exception_class', 255)->nullable();
            $table->text('message');
            $table->longText('stack_trace')->nullable();
            $table->json('breadcrumbs')->nullable();
            $table->json('context')->nullable();
            $table->text('user_notes')->nullable();
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->index();
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();

            $table->index(['fingerprint', 'app_version', 'status'], 'mel_fp_ver_status_idx');
            $table->index(['school_id', 'status', 'last_seen_at'], 'mel_school_status_seen_idx');
        });

        Schema::create('mobile_app_releases', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 20)->default('android')->index();
            $table->string('version_name', 32);
            $table->unsignedInteger('version_code')->default(1);
            $table->string('min_supported_version', 32)->nullable();
            $table->string('title', 160);
            $table->text('release_notes')->nullable();
            $table->string('download_url', 500)->nullable();
            $table->string('sha256_checksum', 64)->nullable();
            $table->string('file_size_mb', 24)->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('push_sent_at')->nullable();
            $table->unsignedInteger('push_sent_count')->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['platform', 'is_active', 'version_code'], 'mar_platform_active_code_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mobile_app_releases');
        Schema::dropIfExists('mobile_error_logs');
    }
};
