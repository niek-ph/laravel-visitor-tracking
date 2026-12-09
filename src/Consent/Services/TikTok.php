<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

/**
 * The TikTok pixel. It holds consent until the frontend grants it.
 */
class TikTok extends ConsentService
{
    public function key(): string
    {
        return 'tiktok';
    }

    public function category(): ConsentCategory
    {
        return ConsentCategory::MARKETING;
    }

    public function identifierPattern(): string
    {
        return '/^[A-Z0-9]{10,30}$/';
    }

    public function identifierExample(): string
    {
        return 'C1A2B3C4D5E6F7G8H9I0';
    }

    public function visitorIdField(): string
    {
        return 'external_id';
    }

    /**
     * The Events API sends it with the events from the server.
     */
    public function serverReadableCookies(): array
    {
        return ['_ttp'];
    }

    public function storedItems(): array
    {
        return [
            StoredItem::cookie('_ttp', $this->text('items._ttp'), Duration::months(13)),
            StoredItem::cookie('_tt_enable_cookie', $this->text('items._tt_enable_cookie'), Duration::months(13)),
            StoredItem::cookie(['ttcsid', 'ttcsid_*'], $this->text('items.ttcsid'), Duration::upTo(Duration::months(13))),
            StoredItem::sessionStorage('tt_*', $this->text('items.tt_session')),
        ];
    }
}
