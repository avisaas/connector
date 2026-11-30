<?php

namespace AviSaaS\Connector\Classes;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

final class HandCopyMove
{
    private readonly string $backup;

    private readonly Filesystem $files;

    public function __construct(private readonly string $root, private readonly string $backups)
    {
        $this->backup = $backups.'/connector-'.date('YmdHis');
        $this->files = new Filesystem();
    }

    public static function isHand(string $root, string $extensions): bool
    {
        $root = realpath($root);
        $extensions = realpath($extensions);

        return $root !== false && $extensions !== false && str_starts_with($root, $extensions.DIRECTORY_SEPARATOR);
    }

    public function away(): void
    {
        $this->files->makeDirectory($this->backups, 0755, true, true);

        foreach ([dirname($this->root), $this->root, $this->backups] as $directory) {
            if (!is_dir($directory) || !is_writable($directory)) {
                throw new RuntimeException('Not writable: '.$directory);
            }
        }

        $this->relocate($this->root, $this->backup);

        if (is_dir($this->root)) {
            throw new RuntimeException('Could not remove '.$this->root);
        }
    }

    public function back(): void
    {
        if (!is_dir($this->backup)) {
            throw new RuntimeException('Nothing to put back from '.$this->backup);
        }

        $this->relocate($this->backup, $this->root);
    }

    private function relocate(string $from, string $to): void
    {
        if ($this->files->moveDirectory($from, $to)) {
            return;
        }

        if (!$this->files->copyDirectory($from, $to)) {
            $this->files->deleteDirectory($to);

            throw new RuntimeException('Could not copy '.$from);
        }

        $this->files->deleteDirectory($from);
    }
}
