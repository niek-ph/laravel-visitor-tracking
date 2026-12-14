<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use NiekPH\LaravelVisitorTracking\Consent\Http\Controllers\CookieConsentController;
use NiekPH\LaravelVisitorTracking\Consent\Http\Controllers\TrackingScriptController;
use NiekPH\LaravelVisitorTracking\Consent\Models\ConsentRecord;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;

/**
 * The cookie notice of the package, turned on by the site: the routes, and what the frontend needs.
 */
class Consent
{
    /**
     * The route that stores a choice in the cookie notice. Call it inside the web routes of the site;
     * a name prefix of the group comes before the name.
     */
    public static function routes(string $uri = 'cookie-consent', string $name = 'cookie-consent.store'): void
    {
        Route::post($uri, [CookieConsentController::class, 'store'])
            ->middleware('throttle:visitor-tracking-consent')
            ->name($name);
    }

    /**
     * The script settings, the page "Scripts en pixels": scripts/, scripts/{script}/identifier. Call
     * it inside the routes for the managers of the site, which decide who may open it; changing an id also needs the gate in
     * visitor-tracking.consent.script_settings.change_identifiers_gate. A name prefix of the group comes before
     * the names scripts.edit, scripts.update and scripts.identifier.update.
     */
    public static function scriptSettingsRoutes(string $uri = 'scripts'): void
    {
        Route::get($uri, [TrackingScriptController::class, 'edit'])->name('scripts.edit');
        Route::put($uri, [TrackingScriptController::class, 'update'])->name('scripts.update');
        Route::put("{$uri}/{script}/identifier", [TrackingScriptController::class, 'updateIdentifier'])
            ->middleware('throttle:'.config('visitor-tracking.consent.script_settings.throttle', '6,1'))
            ->name('scripts.identifier.update');
    }

    /**
     * The cookie notice for the frontend, on every request, so it follows the services as they are
     * set in the script settings right away: the choice (null while the notice still has to ask), per category
     * the parties that need consent for it, and what they store in the browser, to clear it after a
     * withdrawal. Share it as the prop "consent".
     *
     * @return array{
     *     choice: array{id: string|null, categories: array<string, bool>, given_at: string|null}|null,
     *     parties: array<string, list<array{key: string, name: string}>>,
     *     storage: array<string, list<string>>
     * }
     */
    public static function forFrontend(Request $request): array
    {
        $statement = resolve(CookieStatement::class);
        $consent = CookieConsent::fromRequest($request);

        return [
            'parties' => $statement->partiesPerCategory(),
            'storage' => $statement->storagePerCategory(),
            'choice' => $consent instanceof CookieConsent ? [
                'id' => $consent->id,
                'categories' => $consent->categories,
                'given_at' => $consent->givenAt?->toIso8601String(),
            ] : null,
        ];
    }

    /**
     * What the frontend needs for the tools: whether each gets events, and the visitor id for those
     * the frontend passes it to. Share it once, as the prop "tracking": the head does not change
     * during Inertia visits either.
     *
     * @return array{events: array<string, bool>, visitor_ids: array<string, string|null>}
     */
    public static function tracking(Request $request): array
    {
        return resolve(TrackingScripts::class)->forFrontend($request);
    }

    /**
     * Whether the site may send this service an event for the request from the server, such as
     * through the Conversions API of Meta: the service is on, the script settings let it measure events, and
     * the visitor allowed its category. A service that needs no consent only needs the first two.
     */
    public static function sendsEvents(string|ConsentService $service, Request $request): bool
    {
        $trackingScripts = resolve(TrackingScripts::class);
        $service = is_string($service) ? $trackingScripts->find($service) : $service;

        if (! $service instanceof ConsentService || ! $trackingScripts->tracksEvents($service)) {
            return false;
        }

        $category = $service->category();

        return ! $category instanceof ConsentCategory
            || CookieConsent::fromRequest($request)?->allows($category) === true;
    }

    /**
     * The model of the settings of the services.
     *
     * @return class-string<TrackingScriptSetting>
     */
    public static function settingModel(): string
    {
        return config('visitor-tracking.consent.models.tracking_script_setting') ?? TrackingScriptSetting::class;
    }

    /**
     * The model of the proof of consent.
     *
     * @return class-string<ConsentRecord>
     */
    public static function recordModel(): string
    {
        return config('visitor-tracking.consent.models.consent_record') ?? ConsentRecord::class;
    }
}
