<?php

namespace App\Domain\Shared\Exceptions;

use DomainException;
use Illuminate\Database\Eloquent\Model;

class CannotDeleteRecordException extends DomainException
{
    public function __construct(
        public readonly Model $record,
        public readonly string $relationName,
        public readonly int $count,
        string $message = ''
    ) {
        if ($message === '') {
            $message = "Tidak dapat menghapus data ini karena masih memiliki {$count} data terkait pada {$relationName}.";
        }

        parent::__construct($message);
    }
}
