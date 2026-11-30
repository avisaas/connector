<?php

namespace AviSaaS\Connector\Classes;

final class PaymentPurchase
{
    private const POS_KEY = 'pos';

    private const SUITE = 'pos-suite';

    private const BUNDLE_PREFIX = 'pos+';

    private const ADDON_PREFIX = 'addon:';

    private const NOT_SOLD_BARE = [self::POS_KEY, 'delivery', 'dinein', 'takeaway', 'waiter'];

    private readonly array $pos;

    private readonly PosPicker $picker;

    public function __construct(array $rows)
    {
        $this->pos = array_column($rows, null, 'key')[self::POS_KEY] ?? [];
        $this->picker = new PosPicker($this->pos['options'] ?? []);
    }

    public function describe(array $row, ?string $action): ?array
    {
        return match (true) {
            ($row['on_sale'] ?? null) !== true => null,
            $action === 'renew' => in_array($row['key'], self::NOT_SOLD_BARE, true) ? null : $this->direct($row['key']),
            $action !== 'buy' => null,
            $row['key'] === self::POS_KEY => $this->picking(null),
            $row['state'] === 'needs_pos' => $this->picking(self::BUNDLE_PREFIX.$row['key']),
            ($row['pos_active'] ?? false) === true => $this->direct(self::ADDON_PREFIX.$row['key']),
            default => $this->direct($row['key']),
        };
    }

    public function purchase(array $row, ?string $action, mixed $choice): ?string
    {
        $plan = $this->describe($row, $action);

        return match (true) {
            $plan === null => null,
            $plan['picker'] === null => $plan['purchase'],
            $this->picker->selectable($choice) => $choice,
            default => null,
        };
    }

    public function posRenews(): bool
    {
        return ($this->pos['expires_at'] ?? null) !== null;
    }

    public static function boughtKeys(string $purchase, array $rows): array
    {
        $keys = match (true) {
            $purchase === self::SUITE => [self::POS_KEY, ...self::serviceKeys($rows)],
            str_starts_with($purchase, self::BUNDLE_PREFIX) => [self::POS_KEY, substr($purchase, strlen(self::BUNDLE_PREFIX))],
            str_starts_with($purchase, self::ADDON_PREFIX) => [substr($purchase, strlen(self::ADDON_PREFIX))],
            default => [$purchase],
        };

        return array_values(array_intersect($keys, array_column($rows, 'key')));
    }

    private static function serviceKeys(array $rows): array
    {
        $services = array_filter($rows, fn (array $row): bool => in_array(self::POS_KEY, $row['requires'] ?? [], true));

        return array_column($services, 'key');
    }

    private function direct(string $purchase): array
    {
        return ['purchase' => $purchase, 'picker' => null];
    }

    private function picking(?string $preselected): ?array
    {
        return $this->picker->isEmpty() ? null : ['purchase' => null, 'picker' => $this->picker->state($preselected)];
    }
}
