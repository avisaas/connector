<?php

namespace AviSaaS\Connector\Classes;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class MarketplaceFeed
{
    public const PACKAGE = 'avisaas/ti-ext-connector';

    private const FOUND_SECONDS = 21600;

    private const MISSED_SECONDS = 3600;

    private const MISSED = 'unavailable';

    public function __construct(private readonly string $url) {}

    public function versions(): ?array
    {
        try {
            $key = 'avisaas_connector_marketplace_versions_'.md5($this->url);
            $stored = Cache::get($key);

            if ($stored === null) {
                $versions = $this->fetch();
                $stored = $versions ?? self::MISSED;
                Cache::put($key, $stored, $versions === null ? self::MISSED_SECONDS : self::FOUND_SECONDS);
            }

            return is_array($stored) ? $stored : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function fetch(): ?array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(5)->get($this->url);
        } catch (\Throwable) {
            return null;
        }

        $document = $response->ok() ? $response->json() : null;
        $versions = is_array($document) ? ($document['packages'][self::PACKAGE] ?? null) : null;

        return is_array($versions) && $versions !== [] && array_is_list($versions) ? $versions : null;
    }
}
