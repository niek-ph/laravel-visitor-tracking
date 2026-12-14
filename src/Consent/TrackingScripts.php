<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;

/**
 * The services in the head of the site: those in the config (visitor-tracking.consent.services), as
 * set in the script settings. The settings are cached until one is saved and read at
 * most once per request (a scoped binding), so a page costs one cache read and no query.
 */
class TrackingScripts
{
    private const string CACHE_KEY = 'visitor-tracking.scripts';

    /**
     * The services whose id from the config was logged as invalid, so the log says it once per process.
     *
     * @var array<string, true>
     */
    private static array $reportedIdentifiers = [];

    /**
     * @var array<string, array{enabled: bool, tracks_events: bool, links_visitors: bool, identifier: string|null}>|null
     */
    private ?array $settings = null;

    /**
     * @var array<string, ConsentService>|null
     */
    private ?array $services = null;

    /**
     * @var array<string, string|null>
     */
    private array $configuredIdentifiers = [];

    /**
     * Clears the cache after a change, and the copy of the current request or job.
     */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);

        if (app()->resolved(self::class)) {
            resolve(self::class)->settings = null;
        }
    }

    /**
     * The services of the site, by their key, in the order they load.
     *
     * @return array<string, ConsentService>
     */
    public function services(): array
    {
        if ($this->services !== null) {
            return $this->services;
        }

        $this->services = [];

        foreach ((array) config('visitor-tracking.consent.services', []) as $class => $identifier) {
            $service = app($class);

            if (! $service instanceof ConsentService) {
                throw new InvalidArgumentException("{$class} in visitor-tracking.consent.services is not a ConsentService.");
            }

            $this->services[$service->key()] = $service;
            $this->configuredIdentifiers[$service->key()] = $this->validIdentifier($service, $identifier);
        }

        return $this->services;
    }

    /**
     * The id from the config when it has the form of the tool, which the script settings check for an
     * id they change too: it ends up inside a script. Otherwise the service does not load, and the
     * log says why, once per process.
     */
    private function validIdentifier(ConsentService $service, mixed $identifier): ?string
    {
        if (! filled($identifier)) {
            return null;
        }

        $identifier = trim((string) $identifier);

        if (preg_match($service->identifierPattern(), $identifier) === 1) {
            return $identifier;
        }

        if (! isset(self::$reportedIdentifiers[$service->key()])) {
            self::$reportedIdentifiers[$service->key()] = true;
            Log::warning("The id of {$service->key()} in visitor-tracking.consent.services does not have the form of the tool, so it does not load.");
        }

        return null;
    }

    /**
     * The service with this key, or null when the site does not have it.
     */
    public function find(string $key): ?ConsentService
    {
        return $this->services()[$key] ?? null;
    }

    /**
     * The id of the service at the tool: the one set in the script settings, or else the one from the config.
     */
    public function identifier(string|ConsentService $service): ?string
    {
        $key = $this->key($service);
        $this->services();
        $identifier = $this->setting($key)['identifier'] ?? $this->configuredIdentifiers[$key] ?? null;

        return filled($identifier) ? (string) $identifier : null;
    }

    /**
     * Whether the id was changed in the script settings instead of coming from the config.
     */
    public function identifierIsChanged(string|ConsentService $service): bool
    {
        return filled($this->setting($this->key($service))['identifier'] ?? null);
    }

    /**
     * Whether the service is on: until it is turned off in the script settings.
     */
    public function isEnabled(string|ConsentService $service): bool
    {
        return $this->setting($this->key($service))['enabled'] ?? true;
    }

    /**
     * Whether the script is in the head of the site: the site has it, it is on and has an id. A
     * script that needs consent waits for it there (waitsForConsent()).
     */
    public function shouldLoad(string|ConsentService $service): bool
    {
        return $this->find($this->key($service)) instanceof ConsentService
            && $this->isEnabled($service)
            && $this->identifier($service) !== null;
    }

    /**
     * Whether the script is in the head, but inert until the visitor gives consent in the cookie
     * notice (a <template>, started by the consent library in the frontend).
     */
    public function waitsForConsent(string|ConsentService $service, ?CookieConsent $consent): bool
    {
        $category = $this->service($service)->category();

        return $category instanceof ConsentCategory
            && $consent?->allows($category) !== true;
    }

    /**
     * Whether the script runs on the page from the start: in the head and not waiting for consent.
     */
    public function runsOnPage(string|ConsentService $service, ?CookieConsent $consent): bool
    {
        return $this->shouldLoad($service) && ! $this->waitsForConsent($service, $consent);
    }

    /**
     * Per category the services in the head that need consent for it, by their key: what the notice
     * names, and what a choice was given for.
     *
     * @return array<string, list<string>>
     */
    public function consentParties(): array
    {
        $parties = [];

        foreach (ConsentCategory::cases() as $category) {
            $parties[$category->value] = [];
        }

        foreach ($this->services() as $key => $service) {
            $category = $service->category();

            if ($category instanceof ConsentCategory && $this->shouldLoad($service)) {
                $parties[$category->value][] = $key;
            }
        }

        return $parties;
    }

    /**
     * Whether the site sends the tool its events, also from the server.
     */
    public function tracksEvents(string|ConsentService $service): bool
    {
        $service = $this->find($this->key($service));

        return $service instanceof ConsentService
            && $service->supportsEvents()
            && $this->shouldLoad($service)
            && ($this->setting($service->key())['tracks_events'] ?? true);
    }

    /**
     * Whether the tool gets the pseudonymous id of the visitor (TrackingVisitorId). On unless turned
     * off: the tool only gets it after consent.
     */
    public function linksVisitors(string|ConsentService $service): bool
    {
        $service = $this->find($this->key($service));

        return $service instanceof ConsentService
            && $service->supportsVisitorLinking()
            && ($this->setting($service->key())['links_visitors'] ?? true)
            && $this->shouldLoad($service);
    }

    /**
     * What the frontend needs for the tools: per service that takes events whether it gets them, and
     * the visitor id for a service that the frontend passes it to, only after consent.
     *
     * @return array{events: array<string, bool>, visitor_ids: array<string, string|null>}
     */
    public function forFrontend(Request $request): array
    {
        $events = [];
        $visitorIds = [];

        foreach ($this->services() as $key => $service) {
            if ($service->supportsEvents()) {
                $events[$key] = $this->tracksEvents($service);
            }

            if ($service->linksVisitorsInBrowser()) {
                $visitorIds[$key] = $this->linksVisitors($service) ? TrackingVisitorId::fromRequest($request) : null;
            }
        }

        return [
            'events' => $events,
            'visitor_ids' => $visitorIds,
        ];
    }

    /**
     * The settings of the services as saved in the script settings, by key.
     *
     * @return array{enabled: bool, tracks_events: bool, links_visitors: bool, identifier: string|null}|null
     */
    private function setting(string $key): ?array
    {
        $this->settings ??= Cache::rememberForever(self::CACHE_KEY, fn (): array => Consent::settingModel()::query()
            ->get()
            ->mapWithKeys(fn (TrackingScriptSetting $setting): array => [$setting->script => [
                'enabled' => $setting->enabled,
                'tracks_events' => $setting->tracks_events,
                'links_visitors' => $setting->links_visitors,
                'identifier' => $setting->identifier,
            ]])
            ->all());

        return $this->settings[$key] ?? null;
    }

    private function service(string|ConsentService $service): ConsentService
    {
        if ($service instanceof ConsentService) {
            return $service;
        }

        return $this->find($service) ?? throw new InvalidArgumentException("The site has no service {$service} (visitor-tracking.consent.services).");
    }

    private function key(string|ConsentService $service): string
    {
        return $service instanceof ConsentService ? $service->key() : $service;
    }
}
