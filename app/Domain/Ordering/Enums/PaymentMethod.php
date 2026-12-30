<?php

namespace App\Domain\Ordering\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => __('Cash on delivery'),
        };
    }
}
