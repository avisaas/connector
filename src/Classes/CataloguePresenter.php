<?php

namespace AviSaaS\Connector\Classes;

final class CataloguePresenter
{
    private const INSTALLED_STATES = ['installed', 'update_available'];

    private const BASE_NOT_OWNED_STATES = ['buyable', 'unavailable'];

    private const POS_KEY = 'pos';

    private const MAX_SCREENSHOTS = 6;

    public function present(array $document, array $installedVersions, array $disabledPackages = []): array
    {
        $this->assertShape($document);

        $installed = [];
        foreach ($installedVersions as $package => $version) {
            $installed[strtolower($package)] = $this->nullableString($version);
        }

        $disabled = array_flip(array_map('strtolower', $disabledPackages));
        $pos = $this->posAvailability($document['products']);

        $rows = [];

        foreach ($document['products'] as $product) {
            $this->assertProduct($product, $document['identified']);

            $details = $this->details($product);
            $advertisedVersion = $this->nullableString($product['advertised_version'] ?? null);
            [$state, $installedVersion] = $this->resolveInstallState($product, $installed, $advertisedVersion);
            [$state, $buyUrl] = $this->saleState($state, $product['buy_url'] ?? null, $details, $pos);
            $composerPackage = $product['composer_package'] ?? null;

            $rows[] = [
                'key' => $product['key'],
                'label' => $product['label'],
                'composer_package' => $composerPackage,
                'buy_url' => $buyUrl,
                'icon' => $this->nullableArray($product['icon'] ?? null),
                'installed_version' => $installedVersion,
                'advertised_version' => $advertisedVersion,
                'state' => $state,
                'expires_at' => $this->nullableString($product['expires_at'] ?? null),
                'licence_state' => $this->licenceState($product),
                'disabled' => in_array($state, self::INSTALLED_STATES, true) && isset($disabled[strtolower($composerPackage)]),
                'is_theme' => $this->isTheme($composerPackage),
            ] + $this->posActive($details, $pos) + $details;
        }

        return $rows;
    }

    private function details(array $product): array
    {
        return array_filter([
            'on_sale' => $this->nullableBool($product['on_sale'] ?? null),
            'description' => $this->text($product['description'] ?? null),
            'screenshots' => $this->strings($product['screenshots'] ?? null, self::MAX_SCREENSHOTS),
            'author' => $this->text($product['author'] ?? null),
            'price' => is_array($product['price'] ?? null) ? PriceLabel::parse($product['price']) : null,
            'requires' => $this->strings($product['requires'] ?? null),
            'options' => $product['key'] === self::POS_KEY ? $this->options($product['options'] ?? null) : null,
        ], fn (mixed $value): bool => $value !== null);
    }

    private function options(mixed $value): ?array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return null;
        }

        $options = array_values(array_filter(array_map($this->option(...), $value)));

        return $options === [] ? null : $options;
    }

    private function option(mixed $option): ?array
    {
        if (!is_array($option)) {
            return null;
        }

        $key = $this->text($option['key'] ?? null);
        $name = $this->text($option['name'] ?? null);
        $price = is_array($option['price'] ?? null) ? PriceLabel::parse($option['price']) : null;

        if ($key === null || $name === null || $price === null) {
            return null;
        }

        return ['key' => $key, 'name' => $name, 'price' => $price, 'on_sale' => ($option['on_sale'] ?? null) === true];
    }

    private function requiresPos(array $details): bool
    {
        return in_array(self::POS_KEY, $details['requires'] ?? [], true);
    }

    private function posActive(array $details, array $pos): array
    {
        return $this->requiresPos($details) ? ['pos_active' => $pos['active']] : [];
    }

    private function saleState(string $state, mixed $buyUrl, array $details, array $pos): array
    {
        if (!in_array($state, self::BASE_NOT_OWNED_STATES, true)) {
            return [$state, $buyUrl];
        }

        if (($details['on_sale'] ?? null) === false) {
            return ['not_on_sale', $buyUrl];
        }

        if ($this->requiresPos($details) && !$pos['active']) {
            return ['needs_pos', $pos['buy_url']];
        }

        return [$state, $buyUrl];
    }

    private function posAvailability(array $products): array
    {
        foreach ($products as $product) {
            if (is_array($product) && ($product['key'] ?? null) === self::POS_KEY && is_bool($product['owned'] ?? null)) {
                return ['active' => $this->licenceState($product) === 'active', 'buy_url' => $product['buy_url'] ?? null];
            }
        }

        return ['active' => false, 'buy_url' => null];
    }

    private function resolveInstallState(array $product, array $installed, ?string $advertisedVersion): array
    {
        $free = $this->isFree($product);

        if (!$product['owned'] && !$free) {
            return [($product['buy_url'] ?? null) !== null ? 'buyable' : 'unavailable', null];
        }

        $package = $product['composer_package'] ?? null;
        if ($package === null) {
            return [$free ? 'free_not_installed' : 'owned_unknown_package', null];
        }

        $package = strtolower($package);
        if (!array_key_exists($package, $installed)) {
            return [$free ? 'free_not_installed' : $this->ownedNotInstalledState($product), null];
        }

        $installedVersion = $installed[$package];
        $state = $this->hasUpdate($advertisedVersion, $installedVersion) ? 'update_available' : 'installed';

        return [$state, $installedVersion];
    }

    private function ownedNotInstalledState(array $product): string
    {
        $comingSoon = $this->licenceState($product) === 'active' && ($product['downloadable'] ?? null) === false;

        return $comingSoon ? 'owned_coming_soon' : 'owned_not_installed';
    }

    private function licenceState(array $product): ?string
    {
        if ($this->isFree($product)) {
            return 'free';
        }

        if (!$product['owned']) {
            return null;
        }

        return in_array($product['state'] ?? null, ['expired', 'stopped'], true) ? $product['state'] : 'active';
    }

    private function isFree(array $product): bool
    {
        return ($product['free'] ?? null) === true;
    }

    private function isTheme(mixed $package): bool
    {
        if (!is_string($package)) {
            return false;
        }

        $name = explode('/', strtolower($package), 2)[1] ?? '';

        return str_starts_with($name, 'ti-theme-') || str_ends_with($name, '-theme');
    }

    private function hasUpdate(?string $advertisedVersion, ?string $installedVersion): bool
    {
        $advertised = $this->normaliseForComparison($advertisedVersion);
        $installed = $this->normaliseForComparison($installedVersion);

        if ($advertised === null || $installed === null) {
            return false;
        }

        return version_compare($advertised, $installed, '>');
    }

    private function normaliseForComparison(?string $version): ?string
    {
        if ($version === null || $version === '') {
            return null;
        }

        $stripped = str_starts_with($version, 'v') ? substr($version, 1) : $version;

        return $stripped !== '' && ctype_digit($stripped[0]) ? $stripped : null;
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private function nullableBool(mixed $value): ?bool
    {
        return is_bool($value) ? $value : null;
    }

    private function text(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : '';

        return $text === '' ? null : $text;
    }

    private function strings(mixed $value, ?int $limit = null): ?array
    {
        if (!is_array($value) || !array_is_list($value)) {
            return null;
        }

        $strings = array_slice(array_values(array_filter($value, fn (mixed $item): bool => is_string($item) && $item !== '')), 0, $limit);

        return $strings === [] ? null : $strings;
    }

    private function nullableArray(mixed $value): ?array
    {
        return is_array($value) && $this->hasSafeIconValues($value) ? $value : null;
    }

    private function hasSafeIconValues(array $icon): bool
    {
        foreach ($icon as $key => $value) {
            if ($key === 'backgroundImage' && is_array($value)) {
                if (!is_string($value[0] ?? null) || !is_string($value[1] ?? null)) {
                    return false;
                }

                continue;
            }

            if (is_array($value)) {
                return false;
            }
        }

        return true;
    }

    private function assertShape(array $document): void
    {
        if (!array_key_exists('identified', $document) || !is_bool($document['identified'])) {
            throw new \InvalidArgumentException('The catalogue response is missing its identification flag.');
        }

        if (!array_key_exists('products', $document) || !is_array($document['products']) || !array_is_list($document['products'])) {
            throw new \InvalidArgumentException('The catalogue response has no product list.');
        }
    }

    private function assertProduct(mixed $product, bool $identified): void
    {
        if (!is_array($product)) {
            throw new \InvalidArgumentException('The catalogue response contains an invalid product entry.');
        }

        if (!array_key_exists('key', $product) || !is_string($product['key']) || $product['key'] === '') {
            throw new \InvalidArgumentException('The catalogue response contains a product with no key.');
        }

        if (!array_key_exists('label', $product) || !is_string($product['label']) || $product['label'] === '') {
            throw new \InvalidArgumentException('The catalogue response contains a product with no label.');
        }

        if (!array_key_exists('owned', $product) || !is_bool($product['owned'])) {
            throw new \InvalidArgumentException('The catalogue response contains a product with no ownership flag.');
        }

        if (!$identified && $product['owned']) {
            throw new \InvalidArgumentException('The catalogue response marks a product owned without an identified customer.');
        }
    }
}
