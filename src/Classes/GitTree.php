<?php

namespace AviSaaS\Connector\Classes;

final class GitTree
{
    
    public static function isDeveloperCopy(string $folder, string $vendor, string $base): bool
    {
        $real = realpath($folder);
        $vendorReal = realpath($vendor);

        if ($real !== false && $vendorReal !== false && str_starts_with($real, $vendorReal.DIRECTORY_SEPARATOR)) {
            return file_exists($real.'/.git');
        }

        return self::contains($folder, $base);
    }

    public static function contains(string $start, string $stop): bool
    {
        $directory = realpath($start);
        $stop = realpath($stop);

        if ($directory === false) {
            return false;
        }

        while (!file_exists($directory.'/.git')) {
            $parent = dirname($directory);

            if ($directory === $stop || $parent === $directory) {
                return false;
            }

            $directory = $parent;
        }

        return true;
    }
}
