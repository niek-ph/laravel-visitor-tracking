<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;

/**
 * A choice was made in the cookie notice and stored, before the response goes out. A listener does
 * what only the site does with it, such as linking the device to an account. $previous is the choice
 * the request came with, null when there was none.
 */
class ConsentGiven
{
    use Dispatchable;

    public function __construct(
        public readonly Request $request,
        public readonly CookieConsent $consent,
        public readonly ConsentRecord $record,
        public readonly int|string|null $visitorId,
        public readonly ?CookieConsent $previous,
    ) {}
}
