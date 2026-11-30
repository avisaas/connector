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
        $symbol = self::SYMBOLS[$price['currency']] ?? $price['currency'].' ';
        $amount = number_format($price['amount'] / 100, $price['amount'] % 100 === 0 ? 0 : 2);

        return ($price['from'] ? 'from ' : '').$symbol.$amount.' / '.$price['period'];
    }
}
