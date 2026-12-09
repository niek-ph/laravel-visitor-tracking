<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

/**
 * The Meta pixel (Facebook and Instagram). It starts with consent revoked; the frontend grants it.
 */
class Meta extends ConsentService
{
    public function key(): string
    {
        return 'meta';
    }

    public function category(): ConsentCategory
    {
        return ConsentCategory::MARKETING;
    }

    public function identifierPattern(): string
    {
        return '/^\d{10,20}$/';
    }

    public function identifierExample(): string
    {
        return '123456789012345';
    }

    public function visitorIdField(): string
    {
        return 'external_id';
    }

    /**
     * The Conversions API sends them with the events from the server.
     */
    public function serverReadableCookies(): array
    {
        return ['_fbp', '_fbc'];
    }

    public function storedItems(): array
    {
        return [
            StoredItem::cookie('_fbp', $this->text('items._fbp'), Duration::months(3)),
            StoredItem::cookie('_fbc', $this->text('items._fbc'), Duration::months(3)),
            StoredItem::cookie('fr', $this->text('items.fr'), Duration::months(3)),
            StoredItem::localStorage(['lastExternalReferrer', 'lastExternalReferrerTime'], $this->text('items.referrer')),
        ];
    }
}
