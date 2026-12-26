<?php

namespace App\Exceptions\Linear;

use RuntimeException;

class LinearClientException extends RuntimeException
{
    public function __construct(public readonly int $statusCode, string $message)
    {
        parent::__construct($message);
    }
}
