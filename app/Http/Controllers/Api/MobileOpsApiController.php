<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Mobile\Models\MobileAppRelease;
use App\Domain\Mobile\Models\MobileErrorLog;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MobileOpsApiController extends Controller
{
    /**
     * Sensitive keys redacted recursively from telemetry payloads.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'authorization',
        'pin',
        'otp',
        'secret',
        'cookie',
        'api_key',
        'bearer',
    ];

    /**
     * Ingest single or batched error/bug reports from the mobile client.
     */
    public function reportErrors(Request $request): JsonResponse
    {
        $itemsInput = $request->has('reports')
            ? $request->validate([
                'reports' => ['required', 'array', 'min:1', 'max:25'],
                'reports.*.fingerprint' => ['nullable', 'string', 'max:64'],
                'reports.*.severity' => ['nullable', 'string', Rule::in(MobileErrorLog::SEVERITIES)],
                'reports.*.source' => ['nullable', 'string', Rule::in(MobileErrorLog::SOURCES)],
                'reports.*.platform' => ['nullable', 'string', 'max:20'],
                'reports.*.app_version' => ['nullable', 'string', 'max:32'],
                'reports.*.app_version_code' => ['nullable', 'integer', 'min:1'],
                'reports.*.os_version' => ['nullable', 'string', 'max:64'],
                'reports.*.device_model' => ['nullable', 'string', 'max:120'],
                'reports.*.locale' => ['nullable', 'string', 'max:10'],
                'reports.*.route_name' => ['nullable', 'string', 'max:120'],
                'reports.*.screen_url' => ['nullable', 'string', 'max:500'],
                'reports.*.exception_class' => ['nullable', 'string', 'max:255'],
                'reports.*.message' => ['required', 'string', 'max:4000'],
                'reports.*.stack_trace' => ['nullable', 'string', 'max:20000'],
                'reports.*.breadcrumbs' => ['nullable', 'array', 'max:30'],
                'reports.*.context' => ['nullable', 'array'],
                'reports.*.user_notes' => ['nullable', 'string', 'max:2000'],
                'reports.*.occurred_at' => ['nullable', 'date'],
            ])['reports']
            : [
                $request->validate([
                    'fingerprint' => ['nullable', 'string', 'max:64'],
                    'severity' => ['nullable', 'string', Rule::in(MobileErrorLog::SEVERITIES)],
                    'source' => ['nullable', 'string', Rule::in(MobileErrorLog::SOURCES)],
                    'platform' => ['nullable', 'string', 'max:20'],
                    'app_version' => ['nullable', 'string', 'max:32'],
                    'app_version_code' => ['nullable', 'integer', 'min:1'],
                    'os_version' => ['nullable', 'string', 'max:64'],
                    'device_model' => ['nullable', 'string', 'max:120'],
                    'locale' => ['nullable', 'string', 'max:10'],
                    'route_name' => ['nullable', 'string', 'max:120'],
                    'screen_url' => ['nullable', 'string', 'max:500'],
                    'exception_class' => ['nullable', 'string', 'max:255'],
                    'message' => ['required', 'string', 'max:4000'],
                    'stack_trace' => ['nullable', 'string', 'max:20000'],
                    'breadcrumbs' => ['nullable', 'array', 'max:30'],
                    'context' => ['nullable', 'array'],
                    'user_notes' => ['nullable', 'string', 'max:2000'],
                    'occurred_at' => ['nullable', 'date'],
                ]),
            ];

        $user = $request->user('sanctum');
        $userId = $user?->id;
        $schoolId = $user?->school_id;

        $headerVersion = $request->header('X-App-Version') ?? $request->header('X-Client-Version');
        $headerVersionCode = $request->header('X-App-Version-Code');

        $results = [];
        $storedCount = 0;
        $groupedCount = 0;

        DB::transaction(function () use (
            $itemsInput,
            $userId,
            $schoolId,
            $headerVersion,
            $headerVersionCode,
            &$results,
            &$storedCount,
            &$groupedCount
        ): void {
            foreach ($itemsInput as $item) {
                $source = $item['source'] ?? 'php_exception';
                $severity = $item['severity'] ?? 'error';
                $appVersion = (string) ($item['app_version'] ?? $headerVersion ?? '1.0.0');
                $appVersionCode = isset($item['app_version_code'])
                    ? (int) $item['app_version_code']
                    : (is_numeric($headerVersionCode) ? (int) $headerVersionCode : null);

                $sanitizedMessage = $this->scrubString((string) $item['message']);
                $sanitizedTrace = isset($item['stack_trace']) ? $this->scrubString((string) $item['stack_trace']) : null;
                $sanitizedContext = isset($item['context']) && is_array($item['context'])
                    ? $this->scrubArray($item['context'])
                    : null;
                $sanitizedBreadcrumbs = isset($item['breadcrumbs']) && is_array($item['breadcrumbs'])
                    ? $this->scrubArray($item['breadcrumbs'])
                    : null;

                $fingerprint = ! empty($item['fingerprint'])
                    ? substr((string) $item['fingerprint'], 0, 64)
                    : $this->computeFingerprint(
                        $source,
                        $item['exception_class'] ?? null,
                        $sanitizedMessage,
                        $item['route_name'] ?? null,
                    );

                $occurredAt = ! empty($item['occurred_at'])
                    ? CarbonImmutable::parse((string) $item['occurred_at'])
                    : now();

                // Group duplicate open/investigating issues for the same app version & school
                $existing = MobileErrorLog::query()
                    ->where('fingerprint', $fingerprint)
                    ->where('app_version', $appVersion)
                    ->when(
                        $schoolId !== null,
                        fn ($q) => $q->where('school_id', $schoolId),
                        fn ($q) => $q->whereNull('school_id'),
                    )
                    ->whereIn('status', ['open', 'investigating'])
                    ->latest('id')
                    ->first();

                if ($existing && $source !== 'manual_report') {
                    $existing->increment('occurrence_count');
                    $existing->update([
                        'last_seen_at' => $occurredAt->gt($existing->last_seen_at) ? $occurredAt : $existing->last_seen_at,
                        'user_id' => $existing->user_id ?? $userId,
                        'context' => $sanitizedContext ?? $existing->context,
                        'breadcrumbs' => $sanitizedBreadcrumbs ?? $existing->breadcrumbs,
                        'os_version' => $item['os_version'] ?? $existing->os_version,
                        'device_model' => $item['device_model'] ?? $existing->device_model,
                    ]);

                    $groupedCount++;
                    $results[] = [
                        'id' => $existing->id,
                        'reference_code' => $existing->reference_code,
                        'deduplicated' => true,
                    ];

                    continue;
                }

                $log = MobileErrorLog::create([
                    'school_id' => $schoolId,
                    'user_id' => $userId,
                    'fingerprint' => $fingerprint,
                    'severity' => $severity,
                    'source' => $source,
                    'platform' => (string) ($item['platform'] ?? 'android'),
                    'app_version' => $appVersion,
                    'app_version_code' => $appVersionCode,
                    'os_version' => $item['os_version'] ?? null,
                    'device_model' => $item['device_model'] ?? null,
                    'locale' => $item['locale'] ?? app()->getLocale(),
                    'route_name' => $item['route_name'] ?? null,
                    'screen_url' => $item['screen_url'] ?? null,
                    'exception_class' => $item['exception_class'] ?? null,
                    'message' => $sanitizedMessage,
                    'stack_trace' => $sanitizedTrace,
                    'breadcrumbs' => $sanitizedBreadcrumbs,
                    'context' => $sanitizedContext,
                    'user_notes' => isset($item['user_notes']) ? $this->scrubString((string) $item['user_notes']) : null,
                    'occurrence_count' => 1,
                    'first_seen_at' => $occurredAt,
                    'last_seen_at' => $occurredAt,
                    'status' => 'open',
                ]);

                $storedCount++;
                $results[] = [
                    'id' => $log->id,
                    'reference_code' => $log->reference_code,
                    'deduplicated' => false,
                ];
            }
        });

        return response()->json([
            'message' => __('Laporan error berhasil diterima.'),
            'stored_count' => $storedCount,
            'grouped_count' => $groupedCount,
            'items' => $results,
        ], 201);
    }

    /**
     * Return latest published mobile app release & whether the requesting client should update.
     */
    public function latestVersion(Request $request): JsonResponse
    {
        $platform = strtolower((string) $request->query('platform', 'android'));
        $currentVersion = $request->query('version') ?? $request->header('X-App-Version') ?? $request->header('X-Client-Version');
        $rawVersionCode = $request->query('version_code') ?? $request->header('X-App-Version-Code');
        $currentVersionCode = is_numeric($rawVersionCode) ? (int) $rawVersionCode : null;

        $latest = MobileAppRelease::latestForPlatform($platform);

        if (! $latest) {
            return response()->json([
                'current_version' => $currentVersion,
                'current_version_code' => $currentVersionCode,
                'update_available' => false,
                'is_mandatory' => false,
                'latest' => null,
            ]);
        }

        $evaluation = $latest->evaluateForClient(
            is_string($currentVersion) ? $currentVersion : null,
            $currentVersionCode,
        );

        return response()->json([
            'current_version' => $currentVersion,
            'current_version_code' => $currentVersionCode,
            'update_available' => $evaluation['update_available'],
            'is_mandatory' => $evaluation['is_mandatory'],
            'latest' => [
                'id' => $latest->id,
                'platform' => $latest->platform,
                'version_name' => $latest->version_name,
                'version_code' => $latest->version_code,
                'min_supported_version' => $latest->min_supported_version,
                'title' => $latest->title,
                'release_notes' => $latest->release_notes,
                'download_url' => $latest->download_url,
                'sha256_checksum' => $latest->sha256_checksum,
                'file_size_mb' => $latest->file_size_mb,
                'published_at' => ($latest->published_at ?? $latest->created_at)?->toIso8601String(),
            ],
        ]);
    }

    protected function computeFingerprint(string $source, ?string $exceptionClass, string $message, ?string $routeName): string
    {
        // Strip numeric IDs & timestamps so identical errors group cleanly
        $normalized = preg_replace('/\b\d+\b/', '{n}', $message) ?? $message;

        return hash('sha256', implode('|', [
            $source,
            $exceptionClass ?? '',
            $routeName ?? '',
            mb_substr($normalized, 0, 240),
        ]));
    }

    protected function scrubString(string $value): string
    {
        return (string) preg_replace(
            '/(Bearer\s+)[A-Za-z0-9\-\._~\+\/]+=*/i',
            '$1[REDACTED]',
            $value,
        );
    }

    /**
     * Recursively redact sensitive keys from nested context/breadcrumbs arrays.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    protected function scrubArray(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $needle) {
                if (str_contains($lowerKey, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $result[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->scrubArray($value);
            } elseif (is_string($value)) {
                $result[$key] = $this->scrubString($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
