<?php

namespace App\Domain\Promotions\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => __('Percentage off'),
            self::Fixed => __('Fixed amount off'),
        };
    }
}
