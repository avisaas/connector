<?php

namespace AviSaaS\Connector\Classes;

final class MarketplaceSelf
{
    public const LABEL = 'AVi Marketplace';

    
    private const OFFERED = '/^\d+(\.\d+){1,3}$/D';

    public readonly string $version;

    public readonly bool $canUpdate;

    public readonly ?string $note;

    public function __construct(string $version, public readonly ?string $offered, bool $developerCopy, bool $canInstall)
    {
        $this->version = ltrim($version, 'v');
        $this->canUpdate = $offered !== null && preg_match(self::OFFERED, $offered) === 1 && !$developerCopy && $canInstall;
        $this->note = match (true) {
            $offered === null || $this->canUpdate => null,
            $developerCopy => 'This copy is a developer folder, so update it with git or Composer.',
            !$canInstall => 'Ask an administrator with the Updates permission to update it.',
            default => null,
        };
    }

    public function title(): string
    {
        return self::LABEL.' '.$this->version;
    }

    public function statusLabel(): string
    {
        return $this->offered === null ? 'Up to date' : 'Update to '.$this->offered;
    }

    public function tone(): string
    {
        return $this->offered === null ? 'ok' : 'warn';
    }
}
