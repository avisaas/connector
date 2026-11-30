<?php

namespace AviSaaS\Connector\Classes;

final class PaymentOutcome
{
    private const TITLE = 'Payment received';

    private const PENDING_LINE = 'We are getting your key ready.';

    private const KEY_BY_EMAIL_LINE = 'Your payment went through. Your key is on its way by email.';

    private const ACCOUNT_LINE = 'You can also find it in your avisaas account.';

    private const EMAILED_TOO_LINE = 'We also emailed it to you.';

    private const INVOICE_LINE = 'The invoice was emailed to you.';

    public function __construct(
        private readonly array $installKeys = [],
        private readonly array $labels = [],
        private readonly ?string $renewsOn = null,
    ) {}

    public function forKeyHolder(?string $lastFour): array
    {
        $names = $this->names();
        $line = sprintf('%s %s now on your licence%s.', $names === '' ? 'Your purchase' : $names, count($this->installKeys) > 1 ? 'are' : 'is', $lastFour === null ? '' : ' …'.$lastFour);

        return $this->done([$line], installKeys: $this->installKeys);
    }

    public function forNewBuyer(PaymentCollectResult $collected, ?KeyExchangeResult $exchange): array
    {
        return match ($collected->kind()) {
            PaymentCollectKind::Ready => $this->ready($collected, $exchange),
            PaymentCollectKind::ExistingLicence => $this->existingLicence($collected),
            PaymentCollectKind::NotReady => self::pending(),
            PaymentCollectKind::Refused, PaymentCollectKind::Unreachable => $this->keyByEmail(),
        };
    }

    public function keyByEmail(): array
    {
        return $this->done([self::KEY_BY_EMAIL_LINE]);
    }

    private function ready(PaymentCollectResult $collected, ?KeyExchangeResult $exchange): array
    {
        if ($exchange?->isConnected() === true) {
            return $this->done([self::EMAILED_TOO_LINE], key: $collected->licenceKey(), installKeys: $this->installKeys, connected: true);
        }

        return $this->done([
            $exchange?->isDomainMismatch() === true ? (string) $exchange->message() : self::KEY_BY_EMAIL_LINE,
            self::ACCOUNT_LINE,
        ]);
    }

    private function existingLicence(PaymentCollectResult $collected): array
    {
        return $this->done(["This purchase was added to your existing licence …{$collected->lastFour()}. We emailed the key to you: paste it into the key field to connect this website."]);
    }

    private function names(): string
    {
        $names = array_map(fn (string $key): string => $this->labels[$key] ?? $key, $this->installKeys);
        $last = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names).' and '.$last;
    }

    private function done(array $lines, ?string $key = null, array $installKeys = [], bool $connected = false): array
    {
        return [
            'status' => 'done',
            'title' => self::TITLE,
            'lines' => [
                ...$lines,
                ...($this->renewsOn === null ? [] : ["It renews on {$this->renewsOn}."]),
                self::INVOICE_LINE,
            ],
            'key' => $key,
            'installKeys' => $installKeys,
            'connected' => $connected,
        ];
    }

    private static function pending(): array
    {
        return ['status' => 'pending', 'title' => self::TITLE, 'lines' => [self::PENDING_LINE], 'key' => null, 'installKeys' => [], 'connected' => false];
    }
}
