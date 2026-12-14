<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\Duration;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

/**
 * The onsite script of Klaviyo, with the public API key as its id.
 */
class Klaviyo extends ConsentService
{
    public function key(): string
    {
        return 'klaviyo';
    }

    public function category(): ConsentCategory
    {
        return ConsentCategory::MARKETING;
    }

    public function identifierPattern(): string
    {
        return '/^[A-Za-z0-9]{6}$/';
    }

    public function identifierExample(): string
    {
        return 'AbC123';
    }

    public function storedItems(): array
    {
        return [
            StoredItem::cookie('__kla_id', $this->text('items.__kla_id'), Duration::years(2)),
            StoredItem::localStorage(['__kl_key', 'kl-post-identification-sync', 'klaviyoOnsite'], $this->text('items.onsite')),
            StoredItem::localStorage(['$referrer', '$last_referrer'], $this->text('items.referrer')),
            StoredItem::sessionStorage(['klaviyoPagesVisitCountV2', 'klaviyoFormSubmit'], $this->text('items.page_count')),
        ];
    }
}
