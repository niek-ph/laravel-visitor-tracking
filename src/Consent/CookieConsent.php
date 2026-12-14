<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The choice in the cookie notice, read on the server. It is in the cookie
 * visitor-tracking.consent.cookie, with its consent id (a ConsentRecord), the moment, the version of
 * the cookie statement and the services the notice named. Another version, a choice older than
 * visitor-tracking.consent.days, or a category with a service the visitor was not told about counts
 * as no choice, so the notice asks again.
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
     * The choice read from the cookie in this request, also when there is none, so it is read once.
     */
    private const string READ_ATTRIBUTE = 'visitor_tracking_cookie_consent_read';

    /**
     * Per category key whether the visitor allows it; a category that is missing is not allowed.
     *
     * @var array<string, bool>
     */
    public array $categories;

    /**
     * @param  array<string, bool>  $categories  per category key whether the visitor allows it
     * @param  bool  $requiredInRegion  false only in choices a site recorded before it used this notice, from a tool that did not ask in some regions
     * @param  array<string, list<string>>  $parties  per category the services the notice named
     */
    public function __construct(
        array $categories,
        public bool $requiredInRegion = true,
        public ?string $id = null,
        public ?CarbonImmutable $givenAt = null,
        public ?string $version = null,
        public array $parties = [],
    ) {
        $allowed = [];

        foreach (ConsentCategory::cases() as $category) {
            $allowed[$category->value] = ($categories[$category->value] ?? false) === true;
        }

        $this->categories = $allowed;
    }

    /**
     * The same answer for every category, as "Accept all" and "Reject all" give.
     *
     * @return array<string, bool>
     */
    public static function everyCategory(bool $allowed): array
    {
        return array_fill_keys(array_map(fn (ConsentCategory $category): string => $category->value, ConsentCategory::cases()), $allowed);
    }

    public static function fromRequest(Request $request): ?self
    {
        $choice = $request->attributes->get(self::ATTRIBUTE);

        if ($choice instanceof self) {
            return $choice;
        }

        if ($request->attributes->has(self::READ_ATTRIBUTE)) {
            return $request->attributes->get(self::READ_ATTRIBUTE);
        }

        $value = $request->cookie(self::cookieName());
        $consent = is_string($value) && $value !== '' ? self::fromValue($value, resolve(TrackingScripts::class)->consentParties()) : null;
        $request->attributes->set(self::READ_ATTRIBUTE, $consent);

        return $consent;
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
     * A choice from the value of the cookie, or null when the notice has to ask again. Reads the
     * categories from "c", or from "s" and "m" in cookies written before there were more than two.
     *
     * @param  array<string, list<string>>  $currentParties  per category the services in the head now
     */
    public static function fromValue(string $value, array $currentParties): ?self
    {
        $data = json_decode($value, true);

        if (! is_array($data)
            || ! is_string($data['id'] ?? null)
            || ! is_int($data['at'] ?? null)
            || ($data['v'] ?? null) !== self::currentVersion()) {
            return null;
        }

        $categories = self::categoriesFrom($data);

        if ($categories === null) {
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

        $consent = new self($categories, true, $data['id'], $givenAt, $data['v'], $parties);

        foreach (ConsentCategory::cases() as $category) {
            $now = $currentParties[$category->value] ?? [];
            $named = $parties[$category->value];

            // A service the visitor was not told about, in a category they allowed, asks again. So
            // does a category that had no services when they chose: it was not asked.
            if (($consent->allows($category) && array_diff($now, $named) !== []) || ($named === [] && $now !== [])) {
                return null;
            }
        }

        return $consent;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string, bool>|null
     */
    private static function categoriesFrom(array $data): ?array
    {
        if (is_array($data['c'] ?? null)) {
            return array_filter($data['c'], is_bool(...)) === $data['c'] ? $data['c'] : null;
        }

        if (is_bool($data['s'] ?? null) && is_bool($data['m'] ?? null)) {
            return [ConsentCategory::STATISTICS->value => $data['s'], ConsentCategory::MARKETING->value => $data['m']];
        }

        return null;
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
            'c' => $this->categories,
            'p' => $this->parties,
            'at' => $this->givenAt?->getTimestamp(),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * The constructor gives every category an answer.
     */
    public function allows(ConsentCategory $category): bool
    {
        return $this->categories[$category->value];
    }

    /**
     * @return array<string, bool>
     */
    public function toArray(): array
    {
        return [
            ...$this->categories,
            'required_in_region' => $this->requiredInRegion,
        ];
    }
}
