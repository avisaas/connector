<?php

namespace AviSaaS\Connector\Classes;

use Composer\Semver\Comparator;
use Composer\Semver\Semver;
use Composer\Semver\VersionParser;

final class MarketplaceReleases
{
    
    public static function expand(array $minified): array
    {
        $current = [];
        $expanded = [];

        foreach ($minified as $changes) {
            if (!is_array($changes)) {
                continue;
            }

            foreach ($changes as $key => $value) {
                if ($value === '__unset') {
                    unset($current[$key]);
                } else {
                    $current[$key] = $value;
                }
            }

            $expanded[] = $current;
        }

        return $expanded;
    }

    public static function newestInstallable(?array $minified, string $running, string $php, ?string $core): ?string
    {
        if ($minified === null || $core === null) {
            return null;
        }

        
        $php = (string) preg_replace('/[~+-].*$/', '', $php);
        $installable = [];

        foreach (self::expand($minified) as $release) {
            if (self::isInstallable($release, $running, $php, $core)) {
                $installable[] = $release['version'];
            }
        }

        return $installable === [] ? null : Semver::rsort($installable)[0];
    }

    private static function isInstallable(array $release, string $running, string $php, string $core): bool
    {
        $version = $release['version'] ?? null;
        $require = $release['require'] ?? [];

        if (!is_string($version) || !is_array($require) || VersionParser::parseStability($version) !== 'stable') {
            return false;
        }

        try {
            $parser = new VersionParser();

            return Comparator::greaterThan($parser->normalize($version), $parser->normalize($running))
                && self::satisfies($php, $require['php'] ?? null)
                && self::satisfies($core, $require['tastyigniter/core'] ?? null);
        } catch (\UnexpectedValueException) {
            return false;
        }
    }

    private static function satisfies(string $version, mixed $constraint): bool
    {
        return $constraint === null || (is_string($constraint) && Semver::satisfies($version, $constraint));
    }
}
