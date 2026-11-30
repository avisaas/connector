<?php

namespace AviSaaS\Connector\Classes;

enum PaymentCollectKind
{
    case Ready;
    case ExistingLicence;
    case NotReady;
    case Refused;
    case Unreachable;
}

final class PaymentCollectResult
{
    private function __construct(
        private readonly PaymentCollectKind $kind,
        private readonly ?string $licenceKey = null,
        private readonly ?string $domain = null,
        private readonly ?string $lastFour = null,
    ) {}

    public static function fromResponse(int $status, mixed $body): self
    {
        if ($status >= 500 || !is_array($body)) {
            return self::unreachable();
        }

        return $status === 200 && ($body['ok'] ?? null) === true ? self::fromSuccessBody($body) : self::refused();
    }

    public static function unreachable(): self
    {
        return new self(PaymentCollectKind::Unreachable);
    }

    public function kind(): PaymentCollectKind
    {
        return $this->kind;
    }

    public function licenceKey(): ?string
    {
        return $this->licenceKey;
    }

    public function domain(): ?string
    {
        return $this->domain;
    }

    public function lastFour(): ?string
    {
        return $this->lastFour;
    }

    public function mayConnect(?string $storedKey): bool
    {
        return $this->licenceKey !== null && ($storedKey === null || $storedKey === $this->licenceKey);
    }

    private static function refused(): self
    {
        return new self(PaymentCollectKind::Refused);
    }

    private static function fromSuccessBody(array $body): self
    {
        return match ($body['status'] ?? null) {
            'not_ready' => new self(PaymentCollectKind::NotReady),
            'ready' => self::ready($body),
            'existing_licence' => self::existingLicence($body),
            default => self::refused(),
        };
    }

    private static function ready(array $body): self
    {
        $licenceKey = self::text($body['license_key'] ?? null);
        $domain = self::text($body['domain'] ?? null);

        return $licenceKey !== null && $domain !== null
            ? new self(PaymentCollectKind::Ready, licenceKey: $licenceKey, domain: $domain)
            : self::refused();
    }

    private static function existingLicence(array $body): self
    {
        $lastFour = $body['key_last4'] ?? null;

        return is_string($lastFour) && strlen($lastFour) === 4
            ? new self(PaymentCollectKind::ExistingLicence, lastFour: $lastFour)
            : self::refused();
    }

    private static function text(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }
}
