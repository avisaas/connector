<?php

namespace AviSaaS\Connector\Classes;

final class PriceLabel
{
    private const SYMBOLS = ['EUR' => '€', 'GBP' => '£', 'USD' => '$'];

    public static function parse(array $price): ?array
    {
        $amount = $price['amount'] ?? null;
        $currency = $price['currency'] ?? null;
        $period = is_string($price['period'] ?? null) ? trim($price['period']) : '';
        $from = $price['from'] ?? false;

        $readable = is_int($amount) && $amount > 0
            && is_string($currency) && preg_match('/^[A-Z]{3}$/', $currency) === 1
            && $period !== ''
            && is_bool($from);

        return $readable ? ['amount' => $amount, 'currency' => $currency, 'period' => $period, 'from' => $from] : null;
    }

    public static function display(array $price): string
    {
        return ($price['from'] ? 'from ' : '').self::money($price['amount'], $price['currency']).' / '.$price['period'];
    }

    public static function money(int $cents, string $currency): string
    {
        $symbol = self::SYMBOLS[$currency] ?? $currency.' ';
        $amount = number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);

        return $symbol.$amount;
    }
}
