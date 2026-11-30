<?php

namespace AviSaaS\Connector\Classes;

final class GoodToKnow
{
    public const TERMS_URL = 'https://avisaas.com/terms-conditions';

    public const NEEDS_POS_LINE = 'Needs Point of Sale: it runs inside Point of Sale.';

    private const POS_KEY = 'pos';

    private const CATALOGUE_DETAIL_KEYS = ['on_sale', 'description', 'screenshots', 'author', 'price', 'requires'];

    public function __construct(private readonly ?string $domain) {}

    public static function renewsLine(string $period): string
    {
        return 'Renews every '.$period.' until you cancel.';
    }

    public static function oneWebsiteLine(?string $domain): string
    {
        return 'The key works on one website'.(SiteDomain::isUsable($domain) ? ': '.$domain : '').'.';
    }

    public function facts(array $row): array
    {
        if (!$this->carriesCatalogueDetails($row)) {
            return ['lines' => [], 'termsUrl' => null];
        }

        $free = $row['licence_state'] === 'free';
        $price = $row['price'] ?? null;
        $version = (string) $row['advertised_version'];
        $author = $row['author'] ?? null;
        $lines = [];

        if (!$free && $price !== null && ($row['state'] ?? null) !== 'not_on_sale') {
            $lines[] = 'Prices before tax. Tax is added at payment where it applies.';
            $lines[] = self::renewsLine($price['period']);
        }

        if (!$free) {
            $lines[] = 'Updates and downloads until the paid date.';
            $lines[] = self::oneWebsiteLine($this->domain);
        }

        if (in_array(self::POS_KEY, $row['requires'] ?? [], true)) {
            $lines[] = self::NEEDS_POS_LINE;
        }

        $lines[] = ($version === '' ? '' : 'Version '.$version.' · ').'Works with TastyIgniter 4';

        if ($free && $author !== null) {
            $lines[] = 'Made by '.$author.'. Support comes from the author.';
        }

        return ['lines' => $lines, 'termsUrl' => $free ? null : self::TERMS_URL];
    }

    private function carriesCatalogueDetails(array $row): bool
    {
        foreach (self::CATALOGUE_DETAIL_KEYS as $key) {
            if (isset($row[$key])) {
                return true;
            }
        }

        return false;
    }
}
