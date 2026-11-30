<?php

namespace AviSaaS\Connector\Classes;

use Illuminate\Contracts\Session\Session;

final class PaymentSecrets
{
    private const SESSION_KEY = 'avisaas.connector.payments';

    private const PAYMENT_ID_PATTERN = '/^cs_[A-Za-z0-9_]+$/D';

    private const KEPT = 10;

    public function __construct(private readonly Session $session) {}

    public static function generate(): string
    {
        return bin2hex(random_bytes(24));
    }

    public static function isPaymentId(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PAYMENT_ID_PATTERN, $value) === 1;
    }

    public function remember(string $sessionId, string $secret, ?string $purchase = null, bool $keyHolder = false, ?string $renewsOn = null): void
    {
        $context = ['purchase' => $purchase, 'keyHolder' => $keyHolder, 'renewsOn' => $renewsOn];
        $entry = array_filter($context) === [] ? $secret : ['secret' => $secret] + $context;

        $this->session->put(self::SESSION_KEY, array_slice([$sessionId => $entry] + $this->all(), 0, self::KEPT, true));
    }

    public function secretFor(string $sessionId): ?string
    {
        return self::text($this->entry($sessionId)['secret']);
    }

    public function purchaseFor(string $sessionId): ?string
    {
        return self::text($this->entry($sessionId)['purchase']);
    }

    public function wasKeyHolder(string $sessionId): bool
    {
        return $this->entry($sessionId)['keyHolder'] === true;
    }

    public function renewsOnFor(string $sessionId): ?string
    {
        return self::text($this->entry($sessionId)['renewsOn']);
    }

    private function entry(string $sessionId): array
    {
        $stored = $this->all()[$sessionId] ?? null;

        $entry = match (true) {
            is_string($stored) => ['secret' => $stored],
            is_array($stored) => $stored,
            default => [],
        };

        return $entry + ['secret' => null, 'purchase' => null, 'keyHolder' => false, 'renewsOn' => null];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private function all(): array
    {
        $stored = $this->session->get(self::SESSION_KEY, []);

        return is_array($stored) ? $stored : [];
    }
}
