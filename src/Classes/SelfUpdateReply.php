<?php

namespace AviSaaS\Connector\Classes;

final class SelfUpdateReply
{
    public const FAILED = 'AVi Marketplace could not be updated. Nothing changed: your site is back as it was.';

    public const REPAIR = 'AVi Marketplace could not be restored automatically. Please contact support.';

    public const REFUSED = "AVi Marketplace can't be updated from here right now. Reload the page.";

    public static function refusal(?MarketplaceSelf $self): ?array
    {
        return $self?->canUpdate === true ? null : self::reply('refused', self::REFUSED);
    }

    public static function busy(string $message): array
    {
        return self::reply('busy', $message);
    }

    public static function failed(ComposerRunResult $result): array
    {
        return $result->needsRepair ? self::reply('repair', self::REPAIR) : self::reply('failed', self::FAILED);
    }

    private static function reply(string $state, string $message): array
    {
        return ['avisaasSelfUpdate' => ['state' => $state, 'message' => $message]];
    }
}
