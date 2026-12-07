<?php

namespace App\Models\Concerns;

trait HasPurchaseLinks
{
    public function purchaseLinks(): array
    {
        $links = $this->purchase_urls;
        if (! is_array($links) || $links === []) {
            $links = $this->purchase_url ? [$this->purchase_url] : [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($url): string => is_string($url) ? trim($url) : '', $links),
            static fn (string $url): bool => $url !== '',
        )));
    }
}
