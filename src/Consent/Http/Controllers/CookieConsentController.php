<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Events\ConsentGiven;
use NiekPH\LaravelVisitorTracking\Consent\Http\Middleware\TrackCookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\VisitorTag;
use NiekPH\LaravelVisitorTracking\VisitorTracking;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * A choice in the cookie notice. Every choice is kept as proof (ConsentRecord, GDPR article 7) and
 * lives in a cookie with its consent id. It counts at once: for the visitor tracking (a
 * cookie_consent event), for the site (ConsentGiven), and for the scripts, which the page starts or,
 * after a withdrawal, stops by loading again.
 */
class CookieConsentController extends Controller
{
    public function store(Request $request, TrackingScripts $trackingScripts): JsonResponse
    {
        /** @var array{statistics: bool, marketing: bool, method: string} $validated */
        $validated = $request->validate([
            'statistics' => ['required', 'boolean'],
            'marketing' => ['required', 'boolean'],
            'method' => ['required', Rule::in(ConsentRecord::methods())],
        ]);

        $method = $validated['method'];
        // "Accept all" and "Reject all" are what they say, whatever else was sent.
        $statistics = match ($method) {
            ConsentRecord::METHOD_ACCEPT_ALL => true,
            ConsentRecord::METHOD_REJECT_ALL => false,
            default => (bool) $validated['statistics'],
        };
        $marketing = match ($method) {
            ConsentRecord::METHOD_ACCEPT_ALL => true,
            ConsentRecord::METHOD_REJECT_ALL => false,
            default => (bool) $validated['marketing'],
        };

        $previous = CookieConsent::fromRequest($request);
        $visitorId = VisitorTracking::$visitorModel::query()->where('tag', new VisitorTag($request)->getTag())->value('id');
        $parties = $trackingScripts->consentParties();
        $ipAddress = $request->ip();

        /** @var ConsentRecord $record */
        $record = Consent::recordModel()::query()->create([
            'visitor_id' => $visitorId,
            'user_id' => $request->user(config('visitor-tracking.consent.guard'))?->getAuthIdentifier(),
            'statistics' => $statistics,
            'marketing' => $marketing,
            'method' => $method,
            'version' => CookieConsent::currentVersion(),
            'parties' => $parties,
            'locale' => app()->getLocale(),
            'ip_address' => $ipAddress !== null ? IpUtils::anonymize($ipAddress, 1, 10) : null,
            'user_agent' => Str::limit((string) $request->userAgent(), 497),
        ]);

        $consent = new CookieConsent(
            statistics: $statistics,
            marketing: $marketing,
            id: $record->id,
            givenAt: CarbonImmutable::now(),
            version: $record->version,
            parties: $parties,
        );
        $consent->remember($request);

        Cookie::queue(Cookie::make(CookieConsent::cookieName(), $consent->toCookieValue(), CookieConsent::days() * 24 * 60));

        TrackCookieConsent::record($request, $consent, $method);

        ConsentGiven::dispatch($request, $consent, $record, $visitorId, $previous);

        return response()->json(['consent' => Consent::forFrontend($request)]);
    }
}
