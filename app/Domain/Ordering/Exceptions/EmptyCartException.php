<?php

namespace App\Domain\Ordering\Exceptions;

use RuntimeException;

final class EmptyCartException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Your cart is empty.');
    }
}
