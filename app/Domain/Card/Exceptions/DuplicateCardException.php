<?php

declare(strict_types=1);

namespace App\Domain\Card\Exceptions;

use App\Domain\Roster\Models\Identifier;
use RuntimeException;

class DuplicateCardException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?Identifier $existingIdentifier = null
    ) {
        parent::__construct($message);
    }
}
