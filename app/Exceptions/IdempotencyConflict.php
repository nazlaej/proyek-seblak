<?php

namespace App\Exceptions;

use RuntimeException;

class IdempotencyConflict extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Idempotency-Key sudah digunakan untuk payload yang berbeda.');
    }
}
