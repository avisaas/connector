<?php

namespace AviSaaS\Connector\Classes;

final class GoodToKnow
{
    private const TERMS_URL = 'https://avisaas.com/terms-conditions';

    private const POS_KEY = 'pos';

    private const CATALOGUE_DETAIL_KEYS = ['on_sale', 'description', 'screenshots', 'author', 'price', 'requires'];

    public function __construct(private readonly ?string $domain) {}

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
            $lines[] = 'Renews every '.$price['period'].' until you cancel.';
        }

        if (!$free) {
            $lines[] = 'Updates and downloads until the paid date.';
            $lines[] = 'The key works on one website'.(SiteDomain::isUsable($this->domain) ? ': '.$this->domain : '').'.';
        }

        if (in_array(self::POS_KEY, $row['requires'] ?? [], true)) {
            $lines[] = 'Needs Point of Sale: it runs inside Point of Sale.';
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
