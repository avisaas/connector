<?php

namespace AviSaaS\Connector\Classes;

final class PaymentWindow
{
    private const ADDON_PREFIX = 'addon:';

    public function __construct(private readonly PaymentPurchase $purchases) {}

    public function describe(array $row, ?string $action): ?array
    {
        $plan = $action === null ? null : $this->purchases->describe($row, $action);

        return $plan === null ? null : ['label' => $this->label($row, $action, $plan['purchase']), 'picker' => $plan['picker']];
    }

    private function label(array $row, string $action, ?string $purchase): string
    {
        return match (true) {
            $purchase !== null && str_starts_with($purchase, self::ADDON_PREFIX) => 'Add',
            $row['state'] === 'needs_pos' => 'Buy with POS',
            default => ucfirst($action),
        };
    }
}
