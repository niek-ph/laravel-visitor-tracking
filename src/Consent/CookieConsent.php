<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The choice in the cookie notice, read on the server. It is in the cookie
 * visitor-tracking.consent.cookie, with its consent id (a ConsentRecord), the moment, the version of
 * the cookie statement and the services the notice named. Another version, a choice older than
 * visitor-tracking.consent.days, or a new service in a category the visitor allowed counts as no
 * choice, so the notice asks again.
 *
 * Without a choice there is none: nothing that needs consent may run.
 */
final readonly class CookieConsent
{
    /**
     * The choice made in this request, before the browser sends the cookie back (CookieConsentController).
     */
    private const string ATTRIBUTE = 'visitor_tracking_cookie_consent';

    /**
     * @param  bool  $requiredInRegion  false only in choices a site recorded before it used this notice, from a tool that did not ask in some regions
     * @param  array<string, list<string>>  $parties  per category the services the notice named
     */
    public function __construct(
        public bool $statistics,
        public bool $marketing,
        public bool $requiredInRegion = true,
        public ?string $id = null,
        public ?CarbonImmutable $givenAt = null,
        public ?string $version = null,
        public array $parties = [],
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        $choice = $request->attributes->get(self::ATTRIBUTE);

        if ($choice instanceof self) {
            return $choice;
        }

        $value = $request->cookie(self::cookieName());

        return is_string($value) && $value !== '' ? self::fromValue($value, resolve(TrackingScripts::class)->consentParties()) : null;
    }

    /**
     * The name of the cookie with the choice.
     */
    public static function cookieName(): string
    {
        return (string) config('visitor-tracking.consent.cookie', 'consent');
    }

    /**
     * How many days a choice counts.
     */
    public static function days(): int
    {
        return (int) config('visitor-tracking.consent.days', 365);
    }

    /**
     * A choice from the value of the cookie, or null when the notice has to ask again.
     *
     * @param  array<string, list<string>>  $currentParties  per category the services in the head now
     */
    public static function fromValue(string $value, array $currentParties): ?self
    {
        $data = json_decode($value, true);

        if (! is_array($data)
            || ! is_bool($data['s'] ?? null)
            || ! is_bool($data['m'] ?? null)
            || ! is_string($data['id'] ?? null)
            || ! is_int($data['at'] ?? null)
            || ($data['v'] ?? null) !== self::currentVersion()) {
            return null;
        }

        $givenAt = CarbonImmutable::createFromTimestamp($data['at'], (string) config('app.timezone'));

        if ($givenAt->lessThan(now()->subDays(self::days()))) {
            return null;
        }

        $parties = [];

        foreach (ConsentCategory::cases() as $category) {
            $named = $data['p'][$category->value] ?? [];
            $parties[$category->value] = is_array($named) ? array_values(array_filter($named, is_string(...))) : [];
        }

        $consent = new self($data['s'], $data['m'], true, $data['id'], $givenAt, $data['v'], $parties);

        // A service the visitor was not told about, in a category they allowed, asks again.
        foreach (ConsentCategory::cases() as $category) {
            if ($consent->allows($category) && array_diff($currentParties[$category->value] ?? [], $parties[$category->value]) !== []) {
                return null;
            }
        }

        return $consent;
    }

    /**
     * The version of the cookie statement the notice asks consent for. Raise it when a purpose
     * changes, so everyone is asked again.
     */
    public static function currentVersion(): string
    {
        return (string) config('visitor-tracking.consent.version');
    }

    /**
     * Uses this choice for the rest of the request, before the browser has the cookie.
     */
    public function remember(Request $request): void
    {
        $request->attributes->set(self::ATTRIBUTE, $this);
    }

    /**
     * The value of the cookie.
     */
    public function toCookieValue(): string
    {
        return json_encode([
            'id' => $this->id,
            'v' => $this->version,
            's' => $this->statistics,
            'm' => $this->marketing,
            'p' => $this->parties,
            'at' => $this->givenAt?->getTimestamp(),
        ], JSON_THROW_ON_ERROR);
    }

    public function allows(ConsentCategory $category): bool
    {
        return match ($category) {
            ConsentCategory::STATISTICS => $this->statistics,
            ConsentCategory::MARKETING => $this->marketing,
        };
    }

    /**
     * @return array{statistics: bool, marketing: bool, required_in_region: bool}
     */
    public function toArray(): array
    {
        return [
            'statistics' => $this->statistics,
            'marketing' => $this->marketing,
            'required_in_region' => $this->requiredInRegion,
        ];
    }
}
