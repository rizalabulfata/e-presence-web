<?php

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use Carbon\CarbonImmutable;

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return app(CurrentSchool::class)->get();
    }
}

if (! function_exists('tenant_school')) {
    function tenant_school(): ?School
    {
        return app(CurrentSchool::class)->school();
    }
}

if (! function_exists('tenant_cache_key')) {
    function tenant_cache_key(string $key): string
    {
        $schoolId = tenant_id() ?? 0;

        return "school:{$schoolId}:{$key}";
    }
}

if (! function_exists('tenant_rate_limit_key')) {
    function tenant_rate_limit_key(string $key): string
    {
        $schoolId = tenant_id() ?? 0;

        return "school_rl:{$schoolId}:{$key}";
    }
}

if (! function_exists('tenant_channel_name')) {
    function tenant_channel_name(string $channel): string
    {
        $schoolId = tenant_id() ?? 1;

        return "school.{$schoolId}.{$channel}";
    }
}

if (! function_exists('tenant_storage_path')) {
    function tenant_storage_path(string $path): string
    {
        $schoolId = tenant_id() ?? 1;
        $cleanPath = ltrim($path, '/');

        return "schools/{$schoolId}/{$cleanPath}";
    }
}

if (! function_exists('tenant_timezone')) {
    function tenant_timezone(): string
    {
        return tenant_school()?->timezone ?? config('app.timezone', 'Asia/Jakarta');
    }
}

if (! function_exists('tenant_now')) {
    function tenant_now(): CarbonImmutable
    {
        return CarbonImmutable::now(tenant_timezone());
    }
}

if (! function_exists('tenant_today')) {
    function tenant_today(): string
    {
        return tenant_now()->toDateString();
    }
}
