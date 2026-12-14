<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

/**
 * Microsoft Clarity: recordings and heatmaps. It waits for a consent signal before it sets cookies
 * (consent API v2), and the frontend passes it the visitor id after consent, on every page.
 */
class Clarity extends ConsentService
{
    public function key(): string
    {
        return 'clarity';
    }

    public function category(): ConsentCategory
    {
        return ConsentCategory::STATISTICS;
    }

    public function identifierPattern(): string
    {
        return '/^[a-z0-9]{8,12}$/';
    }

    public function identifierExample(): string
    {
        return 'ab12cd34ef';
    }

    public function visitorIdField(): string
    {
        return 'Custom user ID';
    }

    public function linksVisitorsInBrowser(): bool
    {
        return true;
    }

    public function storedItems(): array
    {
        return [
            StoredItem::cookie('_clck', $this->text('items._clck'), Duration::months(12)),
            StoredItem::cookie('_clsk', $this->text('items._clsk'), Duration::days(1)),
            StoredItem::cookie(['CLID', 'MUID'], $this->text('items.clid'), Duration::months(12)),
        ];
    }
}
