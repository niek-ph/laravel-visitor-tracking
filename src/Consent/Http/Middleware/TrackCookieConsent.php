<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;
use NiekPH\LaravelVisitorTracking\VisitorTracking;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records the choice in the cookie notice with the visitor: at the first page of a visit, and when it
 * changes. The session remembers what was recorded, so a page costs no query and no extra request.
 * Add it to the web middleware of the site, after the session starts.
 *
 * A choice that is already there at the first page of a visit was made in an earlier one: it is
 * recorded as remembered. The session also remembers a visit without a choice, so a choice that
 * shows up later in it counts as made in it.
 */
class TrackCookieConsent
{
    private const string SESSION_KEY = 'visitor_tracking_cookie_consent';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $session = $request->session();
        $consent = CookieConsent::fromRequest($request);

        if (! $consent instanceof CookieConsent) {
            if (! $session->has(self::SESSION_KEY)) {
                $session->put(self::SESSION_KEY, false);
            }
        } elseif ($session->get(self::SESSION_KEY) !== $consent->toArray()) {
            self::record($request, $consent, remembered: ! $session->has(self::SESSION_KEY));
        }

        return $next($request);
    }

    /**
     * Records a choice now, such as one just made in the notice, with how it was made.
     */
    public static function record(Request $request, CookieConsent $consent, ?string $method = null, bool $remembered = false): void
    {
        VisitorTracking::track(new CookieConsentEvent($request, $consent, $method, $remembered));

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $consent->toArray());
        }
    }
}
