<?php

namespace App\Support\Money;

use Brick\Money\Money;

final class MoneyFormatter
{
    public static function format(Money $money): string
    {
        $symbol = match ($money->getCurrency()->getCurrencyCode()) {
            'USD' => '$',
            'EGP' => 'EGP ',
            default => $money->getCurrency()->getCurrencyCode().' ',
        };

        $amount = $money->getAmount()->toFloat();

        return $symbol.number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    }

    public static function formatMinor(int $minor, string $currency): string
    {
        return self::format(Money::ofMinor($minor, $currency));
    }
}
