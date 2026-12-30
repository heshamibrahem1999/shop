<?php

namespace App\Domain\Ordering\Exceptions;

use RuntimeException;

final class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly string $productName, public readonly int $available)
    {
        parent::__construct($available > 0
            ? "Only {$available} left in stock for {$productName}."
            : "{$productName} is out of stock.");
    }
}
