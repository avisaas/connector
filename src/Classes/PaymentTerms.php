<?php

namespace AviSaaS\Connector\Classes;

final class PaymentTerms
{
    private const ADDON_PREFIX = 'addon:';

    private const HELP_LINE = 'Need help? Open a support ticket at support.avisaas.com.';

    public function __construct(
        private readonly ?string $domain,
        private readonly mixed $timezone,
        private readonly ExpiryDate $expiryDate = new ExpiryDate(),
    ) {}

    public function present(array $payment, string $purchase, string $label, bool $hasKey, bool $posRenews): array
    {
        $addon = str_starts_with($purchase, self::ADDON_PREFIX);

        return [
            'amount' => PriceLabel::money($payment['amount_due_cents'], $payment['currency']),
            'coversUntil' => $this->date($payment['covers_until']),
            'renewal' => PriceLabel::display(['amount' => $payment['renewal_cents'], 'currency' => $payment['currency'], 'period' => $payment['renewal_period'], 'from' => false]),
            'renewsOn' => $this->date($payment['renews_on']),
            'products' => $payment['products'],
            'lines' => $this->lines($payment, $addon, $label, $hasKey, $addon && $posRenews),
            'termsUrl' => GoodToKnow::TERMS_URL,
        ];
    }

    private function lines(array $payment, bool $addon, string $label, bool $hasKey, bool $onPosRenewal): array
    {
        $lines = [
            $this->todayLine($payment, $addon ? $label : implode(', ', $payment['products']), $onPosRenewal),
            GoodToKnow::renewsLine($payment['renewal_period']),
            'Tax is added at payment where it applies.',
            GoodToKnow::oneWebsiteLine($this->domain),
        ];

        if ($addon) {
            array_push($lines, GoodToKnow::NEEDS_POS_LINE, 'This add-on stops when your Point of Sale stops.');
        }

        $lines[] = $hasKey
            ? 'The invoice is emailed to the owner of the licence key.'
            : 'The invoice and your new licence key are emailed to the address you enter at payment.';
        $lines[] = self::HELP_LINE;

        return $lines;
    }

    private function todayLine(array $payment, string $name, bool $onPosRenewal): string
    {
        $amount = PriceLabel::money($payment['amount_due_cents'], $payment['currency']);
        $until = $this->date($payment['covers_until']);
        $then = PriceLabel::money($payment['renewal_cents'], $payment['currency']).'/'.$payment['renewal_period'];
        $from = $payment['renews_on'] === $payment['covers_until'] ? 'that day' : $this->date($payment['renews_on']);

        return $onPosRenewal
            ? "Today: {$amount} for {$name} until {$until}, the day your POS renews. Then {$then} from {$from}. Prices before tax."
            : "Today: {$amount} for {$name} for one {$payment['renewal_period']}, until {$until}. Then {$then} from {$from}. Prices before tax.";
    }

    private function date(string $day): string
    {
        return $this->expiryDate->display($day.' 23:59:59', $this->timezone) ?? $day;
    }
}
