<?php

namespace App\Support\Money;

use Brick\Money\Money;
use NumberFormatter;

final class MoneyFormatter
{
    /**
     * Formats money for the current interface locale: Arabic shoppers
     * see Arabic-Indic digits and the localized currency name, English
     * keeps the compact symbol style the storefront has always used.
     */
    public static function format(Money $money): string
    {
        $amount = $money->getAmount()->toFloat();
        $code = $money->getCurrency()->getCurrencyCode();

        if (app()->getLocale() === 'ar' && class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter('ar_EG', NumberFormatter::CURRENCY);
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, fmod($amount, 1.0) === 0.0 ? 0 : 2);

            $formatted = $formatter->formatCurrency($amount, $code);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        $symbol = match ($code) {
            'USD' => '$',
            'EGP' => 'EGP ',
            default => $code.' ',
        };

        return $symbol.number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    }

    public static function formatMinor(int $minor, string $currency): string
    {
        return self::format(Money::ofMinor($minor, $currency));
    }

    /** Localized plain number (ratings, counts) for the current locale. */
    public static function number(float|int $value, int $decimals = 0): string
    {
        if (app()->getLocale() === 'ar' && class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter('ar_EG', NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimals);

            $formatted = $formatter->format($value);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        return number_format((float) $value, $decimals);
    }
}
