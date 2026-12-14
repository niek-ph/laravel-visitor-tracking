<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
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
            if (! $session->has(self::sessionKey())) {
                $session->put(self::sessionKey(), false);
            }
        } elseif (self::changed($session->get(self::sessionKey()), $consent->toArray())) {
            self::record($request, $consent, remembered: ! $session->has(self::sessionKey()));
        } else {
            $session->put(self::sessionKey(), $consent->toArray());
        }

        $response = $next($request);

        self::forgetVisitorCookieWithoutConsent($request);

        return $response;
    }

    /**
     * Without own statistics without consent (visitor-tracking.consent.analytics_without_consent),
     * the visitor cookie goes as long as there is no consent for statistics, also after the notice
     * asks again. After the response, so a choice made in this request counts.
     */
    private static function forgetVisitorCookieWithoutConsent(Request $request): void
    {
        $cookie = (string) config('visitor-tracking.cookie_name');

        if (CookieStatement::analyticsWithoutConsent()
            || $request->cookie($cookie) === null
            || CookieConsent::fromRequest($request)?->allows(ConsentCategory::STATISTICS) === true) {
            return;
        }

        Cookie::queue(Cookie::forget($cookie));
    }

    /**
     * Where the session keeps the choice recorded in this visit (visitor-tracking.consent.session_key).
     */
    private static function sessionKey(): string
    {
        return (string) config('visitor-tracking.consent.session_key', 'visitor_tracking_cookie_consent');
    }

    /**
     * Whether the choice differs from the one recorded in this visit. A category that the recorded
     * one does not have yet, after an update of the package, is no new choice.
     *
     * @param  array<string, bool>  $current
     */
    private static function changed(mixed $recorded, array $current): bool
    {
        if (! is_array($recorded)) {
            return true;
        }

        return array_diff_assoc(array_intersect_key($current, $recorded), $recorded) !== []
            || array_diff_key($recorded, $current) !== [];
    }

    /**
     * Records a choice now, such as one just made in the notice, with how it was made.
     */
    public static function record(Request $request, CookieConsent $consent, ?string $method = null, bool $remembered = false): void
    {
        // Making the event sets the visitor cookie, so not for a request that is not tracked.
        if (VisitorTracking::shouldTrack($request)) {
            VisitorTracking::track(new CookieConsentEvent($request, $consent, $method, $remembered));
        }

        if ($request->hasSession()) {
            $request->session()->put(self::sessionKey(), $consent->toArray());
        }
    }
}
