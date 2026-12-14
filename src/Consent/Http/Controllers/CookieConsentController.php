<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use NiekPH\LaravelVisitorTracking\ClientData;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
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
        $rules = [
            'method' => ['required', Rule::in(ConsentRecord::methods())],
            'categories' => ['sometimes', 'array'],
            // The language of the page the notice was on, such as "en" or "pt_BR".
            'locale' => ['sometimes', 'nullable', 'string', 'regex:/^[a-z]{2}([_-][A-Za-z]{2})?$/'],
        ];

        foreach (ConsentCategory::cases() as $category) {
            // Also as a field of its own, as the frontend sent it before there were more than two.
            $rules["categories.{$category->value}"] = ['sometimes', 'boolean'];
            $rules[$category->value] = ['sometimes', 'boolean'];
        }

        $request->validate($rules);

        // The language of the page, for the proof and for the texts of the answer: the url of this
        // route may have none of its own.
        if ($request->filled('locale')) {
            app()->setLocale(str_replace('-', '_', $request->string('locale')->toString()));
        }

        $method = (string) $request->input('method');
        // "Accept all" and "Reject all" are what they say, whatever else was sent.
        $categories = match ($method) {
            ConsentRecord::METHOD_ACCEPT_ALL => CookieConsent::everyCategory(true),
            ConsentRecord::METHOD_REJECT_ALL => CookieConsent::everyCategory(false),
            default => $this->chosenCategories($request),
        };

        $previous = CookieConsent::fromRequest($request);
        $parties = $trackingScripts->consentParties();
        $ipAddress = ClientData::ipAddress($request);

        $consent = new CookieConsent($categories, parties: $parties);
        $consent->remember($request);

        // Only for a request that is tracked: looking up the visitor sets the visitor cookie.
        $visitorId = VisitorTracking::shouldTrack($request)
            ? VisitorTracking::$visitorModel::query()->where('tag', new VisitorTag($request)->getTag())->value('id')
            : null;

        /** @var ConsentRecord $record */
        $record = Consent::recordModel()::query()->create([
            'functional' => $consent->allows(ConsentCategory::FUNCTIONAL),
            'statistics' => $consent->allows(ConsentCategory::STATISTICS),
            'marketing' => $consent->allows(ConsentCategory::MARKETING),
            'visitor_id' => $visitorId,
            'user_id' => VisitorTracking::userIdFromRequest($request, config('visitor-tracking.consent.guard')),
            'method' => $method,
            'version' => CookieConsent::currentVersion(),
            'parties' => $parties,
            'locale' => app()->getLocale(),
            'ip_address' => $ipAddress !== null ? IpUtils::anonymize($ipAddress, 1, 10) : null,
            'user_agent' => Str::limit((string) $request->userAgent(), 497),
        ]);

        $consent = new CookieConsent(
            $consent->categories,
            id: $record->id,
            givenAt: CarbonImmutable::now(),
            version: $record->version,
            parties: $parties,
        );
        $consent->remember($request);

        Cookie::queue(Cookie::make(CookieConsent::cookieName(), $consent->toCookieValue(), CookieConsent::days() * 24 * 60));

        // Without own statistics without consent, the visitor cookie goes with the consent for
        // statistics. The browser cannot remove it itself: it is HTTP only.
        if (! CookieStatement::analyticsWithoutConsent() && ! $consent->allows(ConsentCategory::STATISTICS)) {
            Cookie::queue(Cookie::forget((string) config('visitor-tracking.cookie_name')));
        }

        TrackCookieConsent::record($request, $consent, $method);

        ConsentGiven::dispatch($request, $consent, $record, $visitorId, $previous);

        return response()->json(['consent' => Consent::forFrontend($request)]);
    }

    /**
     * @return array<string, bool>
     */
    private function chosenCategories(Request $request): array
    {
        $categories = [];

        foreach (ConsentCategory::cases() as $category) {
            $categories[$category->value] = $request->boolean("categories.{$category->value}", $request->boolean($category->value));
        }

        return $categories;
    }
}
