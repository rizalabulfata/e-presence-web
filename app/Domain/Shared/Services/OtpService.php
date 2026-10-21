<?php

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Contracts\OtpProvider;
use Illuminate\Support\Facades\Cache;

class OtpService
{
    public function __construct(
        protected OtpProvider $provider,
        protected int $expirySeconds = 300,
        protected int $maxAttempts = 3,
    ) {}

    public function generate(string $identifier, string $purpose = 'auth'): string
    {
        $code = sprintf('%06d', random_int(100000, 999999));
        $cacheKey = $this->cacheKey($identifier, $purpose);
        $attemptsKey = $this->attemptsKey($identifier, $purpose);

        Cache::put($cacheKey, $code, $this->expirySeconds);
        Cache::put($attemptsKey, 0, $this->expirySeconds);

        $this->provider->send($identifier, $code);

        return $code;
    }

    public function verify(string $identifier, string $code, string $purpose = 'auth'): bool
    {
        $cacheKey = $this->cacheKey($identifier, $purpose);
        $attemptsKey = $this->attemptsKey($identifier, $purpose);

        $cachedCode = Cache::get($cacheKey);
        $attempts = (int) Cache::get($attemptsKey, 0);

        if (! $cachedCode) {
            return false;
        }

        if ($attempts >= $this->maxAttempts) {
            Cache::forget($cacheKey);
            Cache::forget($attemptsKey);

            return false;
        }

        if (hash_equals((string) $cachedCode, trim($code))) {
            Cache::forget($cacheKey);
            Cache::forget($attemptsKey);

            return true;
        }

        Cache::increment($attemptsKey);

        return false;
    }

    protected function cacheKey(string $identifier, string $purpose): string
    {
        return "otp:code:{$purpose}:".sha1($identifier);
    }

    protected function attemptsKey(string $identifier, string $purpose): string
    {
        return "otp:attempts:{$purpose}:".sha1($identifier);
    }
}
