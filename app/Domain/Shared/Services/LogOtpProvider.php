<?php

namespace App\Domain\Shared\Services;

use App\Domain\Shared\Contracts\OtpProvider;
use Illuminate\Support\Facades\Log;

class LogOtpProvider implements OtpProvider
{
    public function send(string $destination, string $code): bool
    {
        Log::info("Sent OTP [{$code}] to [{$destination}]");

        return true;
    }
}
