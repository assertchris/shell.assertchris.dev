<?php

namespace App\Exceptions\Linear;

use RuntimeException;

class LinearRateLimitException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("Linear rate limit exceeded. Retry after {$retryAfter} seconds.");
    }
}
