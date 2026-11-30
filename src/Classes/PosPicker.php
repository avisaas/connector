<?php

namespace AviSaaS\Connector\Classes;

final class PosPicker
{
    private const COMING_SOON = 'Coming soon';

    public function __construct(private readonly array $options) {}

    public function isEmpty(): bool
    {
        return $this->options === [];
    }

    public function state(?string $preselected = null): array
    {
        $selected = $this->selectable($preselected) ? $preselected : null;

        return [
            'choices' => array_map(fn (array $option): array => [
                'key' => $option['key'],
                'label' => $option['name'],
                'price' => PriceLabel::display($option['price']),
                'selectable' => $option['on_sale'] === true,
                'note' => $option['on_sale'] === true ? null : self::COMING_SOON,
                'selected' => $option['key'] === $selected,
            ], $this->options),
            'selected' => $selected,
            'payEnabled' => $selected !== null,
        ];
    }

    public function selectable(mixed $key): bool
    {
        foreach ($this->options as $option) {
            if ($option['key'] === $key && $option['on_sale'] === true) {
                return true;
            }
        }

        return false;
    }
}
