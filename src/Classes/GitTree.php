<?php

namespace AviSaaS\Connector\Classes;

final class GitTree
{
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
