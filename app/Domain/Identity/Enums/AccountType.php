<?php

namespace App\Domain\Identity\Enums;

enum AccountType: string
{
    case Buyer = 'buyer';
    case Seller = 'seller';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => __('Buyer'),
            self::Seller => __('Seller'),
        };
    }
}
