<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\TrackingEvents\TrackingEvent;

/**
 * The choice of the visitor in the cookie notice, once per visit and again when it changes
 * (TrackCookieConsent), with its consent id (ConsentRecord) and, when made in the notice, how.
 *
 * Two kinds, one name: a choice made in this visit, and one that was already there at its first page,
 * made in an earlier visit and remembered by the browser ("remembered"). Both count for the consent.
 */
class CookieConsentEvent extends TrackingEvent
{
    public const string NAME = 'cookie_consent';

    /**
     * The kind of a remembered choice, for an overview that shows them apart.
     */
    public const string REMEMBERED = 'cookie_consent_remembered';

    public function __construct(Request $request, CookieConsent $consent, ?string $method = null, bool $remembered = false)
    {
        parent::__construct($request, array_filter([
            ...$consent->toArray(),
            'consent_id' => $consent->id,
            'method' => $method,
            'remembered' => $remembered,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * Whether the recorded choice was remembered from an earlier visit rather than made in this one.
     * Events recorded before "remembered" existed tell it apart too: one made in the notice has how
     * it was made, one read from its cookie has not.
     *
     * @param  array<mixed>  $data
     */
    public static function isRemembered(array $data): bool
    {
        if (array_key_exists('remembered', $data)) {
            return $data['remembered'] === true;
        }

        return isset($data['consent_id']) && ! isset($data['method']);
    }

    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * Like a page view: a browser that does not send the visitor cookie back does not become a visitor.
     */
    public function createsVisitor(): bool
    {
        return false;
    }
}
