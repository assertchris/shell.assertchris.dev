<?php

namespace App\Exceptions\Linear;

use RuntimeException;

class LinearNotFoundException extends RuntimeException
{
    public function __construct(string $message = 'Linear entity not found.')
    {
        parent::__construct($message);
    }
}
