<?php

namespace App\Domain\Shared\Contracts;

interface OtpProvider
{
    public function send(string $destination, string $code): bool;
}
