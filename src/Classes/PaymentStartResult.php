<?php

namespace AviSaaS\Connector\Classes;

final class PaymentStartResult
{
    private const GENERIC_MESSAGE = "We couldn't open the payment page. Please try again in a moment.";

    private const MESSAGES = [
        'bad_request' => 'The request is incomplete or not in the expected format.',
        'unknown_key' => "We don't recognise that licence key.",
        'domain_mismatch' => 'That licence key is registered to a different website.',
        'key_blocked' => "That licence key can't be used to buy anything right now, so please contact support.",
        'not_on_sale' => 'That product is not on sale right now.',
        'not_sold_here' => 'That product cannot be bought here.',
        'already_active' => 'That product is already active on this licence key.',
        'pos_active' => 'POS is already active on this licence key, so add the services you want one by one instead.',
        'no_pos' => "This licence key has no active Point of Sale, so a service can't be added to it.",
        'pos_ending' => 'POS on this licence key is set to end, so services cannot be added to it.',
        'payment_unavailable' => self::GENERIC_MESSAGE,
        'throttled' => 'Too many tries, so please wait a while and try again.',
        'method_not_allowed' => 'This address only accepts POST requests.',
    ];

    private function __construct(
        private readonly ?array $payment = null,
        private readonly ?string $message = null,
    ) {}

    public static function fromResponse(int $status, mixed $body): self
    {
        if ($status >= 500 || !is_array($body)) {
            return self::unreachable();
        }

        return match ($body['ok'] ?? null) {
            true => $status === 200 ? self::fromSuccessBody($body) : self::unreachable(),
            false => self::fromRefusalBody($body),
            default => self::unreachable(),
        };
    }

    public static function unreachable(): self
    {
        return new self(message: self::GENERIC_MESSAGE);
    }

    public function isStarted(): bool
    {
        return $this->payment !== null;
    }

    public function payment(): ?array
    {
        return $this->payment;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    private static function fromSuccessBody(array $body): self
    {
        $products = is_array($body['products'] ?? null) && array_is_list($body['products'])
            ? array_values(array_filter($body['products'], fn (mixed $name): bool => is_string($name) && $name !== ''))
            : [];

        $payment = [
            'session_id' => $body['session_id'] ?? null,
            'client_secret' => $body['client_secret'] ?? null,
            'publishable_key' => $body['publishable_key'] ?? null,
            'amount_due_cents' => $body['amount_due_cents'] ?? null,
            'currency' => $body['currency'] ?? null,
            'covers_until' => $body['covers_until'] ?? null,
            'renewal_cents' => $body['renewal_cents'] ?? null,
            'renewal_period' => $body['renewal_period'] ?? null,
            'renews_on' => $body['renews_on'] ?? null,
            'products' => $products,
        ];

        $readable = self::isText($payment['session_id']) && self::isText($payment['client_secret']) && self::isText($payment['publishable_key'])
            && is_int($payment['amount_due_cents']) && $payment['amount_due_cents'] >= 0
            && is_string($payment['currency']) && preg_match('/^[A-Z]{3}$/', $payment['currency']) === 1
            && is_int($payment['renewal_cents']) && $payment['renewal_cents'] > 0
            && is_string($payment['renewal_period']) && preg_match('/^[a-z]+$/', $payment['renewal_period']) === 1
            && self::isDay($payment['covers_until']) && self::isDay($payment['renews_on'])
            && $products !== [];

        return $readable ? new self($payment) : self::unreachable();
    }

    private static function fromRefusalBody(array $body): self
    {
        $code = $body['code'] ?? null;

        if (!is_string($code) || !isset(self::MESSAGES[$code])) {
            return self::unreachable();
        }

        $message = is_string($body['message'] ?? null) ? trim($body['message']) : '';

        return new self(message: $message !== '' ? $message : self::MESSAGES[$code]);
    }

    private static function isText(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }

    private static function isDay(mixed $value): bool
    {
        $day = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;

        return $day !== false && $day->format('Y-m-d') === $value;
    }
}
