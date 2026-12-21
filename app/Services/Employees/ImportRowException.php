<?php

namespace App\Services\Employees;

use RuntimeException;

class ImportRowException extends RuntimeException
{
    public function __construct(string $message, public readonly string $column = '-')
    {
        parent::__construct($message);
    }
}
