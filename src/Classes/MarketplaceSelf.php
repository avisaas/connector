<?php

namespace AviSaaS\Connector\Classes;

final class MarketplaceSelf
{
    public const LABEL = 'AVi Marketplace';

    
    private const OFFERED = '/^\d+(\.\d+){1,3}$/D';

    public readonly string $version;

    public readonly bool $canUpdate;

    public function __construct(string $version, public readonly ?string $offered, bool $insideGit, bool $canInstall)
    {
        $this->version = ltrim($version, 'v');
        $this->canUpdate = $offered !== null && preg_match(self::OFFERED, $offered) === 1 && !$insideGit && $canInstall;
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
