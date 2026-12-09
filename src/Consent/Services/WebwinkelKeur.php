<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;

/**
 * The review sidebar of WebwinkelKeur, with the trust mark. It stores nothing in the browser, so it
 * needs no consent.
 */
class WebwinkelKeur extends ConsentService
{
    public function key(): string
    {
        return 'webwinkelkeur';
    }

    public function category(): ?ConsentCategory
    {
        return null;
    }

    public function identifierPattern(): string
    {
        return '/^\d{1,10}$/';
    }

    public function identifierExample(): string
    {
        return '1234567';
    }
}
