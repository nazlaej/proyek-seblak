<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class OrderSnapshotApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $stage = 'snapshot',
        public readonly ?int $httpStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
