<?php

namespace NiekPH\LaravelVisitorTracking\Consent;

use Closure;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;

/**
 * Every cookie and other storage in the browser of the site, per category of the cookie notice and
 * per service: for the cookie statement, the cookie notice and clearing the storage of a category
 * after a withdrawal. The services come from those that are on (TrackingScripts), so the statement
 * never names a service that is off or misses one that is on.
 *
 * The site adds its own necessary cookies with CookieStatement::necessary(). A new service in a
 * category asks everyone who allowed that category again (CookieConsent::fromValue()); another
 * purpose needs a new visitor-tracking.consent.version.
 *
 * @phpstan-type StoredItemArray array{name: string, purpose: string, duration: string, kind: string, kind_label: string}
 * @phpstan-type Party array{key: string, name: string, company: string, location: string, purpose: string, privacy_url: string|null, items: list<StoredItemArray>, note: string|null}
 * @phpstan-type Category array{key: string, title: string, description: string, consent: bool, parties: list<Party>}
 */
class CookieStatement
{
    /**
     * The key of the party that is the site itself.
     */
    public const string OWN = 'own';

    /**
     * The own necessary cookies of the site, registered while the application boots.
     *
     * @var list<Closure(): list<StoredItem>>
     */
    protected static array $necessary = [];

    public function __construct(private readonly TrackingScripts $trackingScripts) {}

    /**
     * Adds own necessary cookies and storage of the site, such as a cart. The callback runs when the
     * statement is built, in the language of the request. Register it once, in a service provider.
     *
     * @param  Closure(): list<StoredItem>  $items
     */
    public static function necessary(Closure $items): void
    {
        static::$necessary[] = $items;
    }

    /**
     * Forgets the registered cookies, for tests.
     */
    public static function flushNecessary(): void
    {
        static::$necessary = [];
    }

    /**
     * The categories of the statement, in order: what needs no consent first. Without own
     * statistics without consent (visitor-tracking.consent.analytics_without_consent) the visitor
     * cookie moves to statistics.
     *
     * @return list<Category>
     */
    public function categories(): array
    {
        $categories = [[
            'key' => 'necessary',
            'title' => __('visitor-tracking::consent.categories.necessary.title'),
            'description' => __('visitor-tracking::consent.categories.necessary.description'),
            'consent' => false,
            'parties' => [$this->ownNecessary(), ...$this->servicesWithoutConsent()],
        ]];

        if (self::analyticsWithoutConsent()) {
            $categories[] = [
                'key' => 'analytics',
                'title' => __('visitor-tracking::consent.categories.analytics.title'),
                'description' => __('visitor-tracking::consent.categories.analytics.description'),
                'consent' => false,
                'parties' => [$this->ownAnalytics()],
            ];
        }

        foreach (ConsentCategory::cases() as $category) {
            $parties = $this->consentParties($category);

            // The notice does not ask a category without services either.
            if ($parties === []) {
                continue;
            }

            $categories[] = [
                'key' => $category->value,
                'title' => $category->label(),
                'description' => $category->description(),
                'consent' => true,
                'parties' => $parties,
            ];
        }

        return $categories;
    }

    /**
     * Whether the visitor tracking counts visits without consent, in totals only.
     */
    public static function analyticsWithoutConsent(): bool
    {
        return (bool) config('visitor-tracking.consent.analytics_without_consent', true);
    }

    /**
     * Per category of the notice the parties that need consent for it, for the notice.
     *
     * @return array<string, list<array{key: string, name: string}>>
     */
    public function partiesPerCategory(): array
    {
        $parties = [];

        foreach (ConsentCategory::cases() as $category) {
            $parties[$category->value] = array_map(
                fn (array $party): array => ['key' => $party['key'], 'name' => $party['name']],
                $this->consentParties($category),
            );
        }

        return $parties;
    }

    /**
     * Fills "%%services:statistics%%" and "%%services:marketing%%" (or "%%diensten:…%%") in a
     * text, such as the privacy statement, with the services that need consent for that category
     * and are on now: "Meta, TikTok and Klaviyo". A line about a category without services goes, so
     * the text never names a service that is off or misses one that is on.
     */
    public function fillServices(string $text): string
    {
        if (preg_match('/%%(services|diensten):/', $text) !== 1) {
            return $text;
        }

        $lines = [];

        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $empty = false;
            $line = (string) preg_replace_callback('/%%(?:services|diensten):([a-z]+)%%/', function (array $match) use (&$empty): string {
                $category = ConsentCategory::tryFrom($match[1]);
                $names = $category instanceof ConsentCategory ? array_values(array_filter(array_map(
                    fn (array $party): ?string => $party['key'] === self::OWN ? null : $party['name'],
                    $this->consentParties($category),
                ))) : [];

                if ($names === []) {
                    $empty = true;

                    return '';
                }

                return self::listNames($names);
            }, $line);

            if (! $empty) {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Per category of the notice the cookies and storage keys of its services, to clear them from
     * the browser after a withdrawal: of every service of the site, also one that is off now, as it
     * may have stored something while it was on. A name ending in "*" is a prefix.
     *
     * @return array<string, list<string>>
     */
    public function storagePerCategory(): array
    {
        $storage = [];

        foreach (ConsentCategory::cases() as $category) {
            $names = [];

            foreach ($this->trackingScripts->services() as $service) {
                if ($service->category() !== $category) {
                    continue;
                }

                foreach ($service->storedItems() as $item) {
                    array_push($names, ...$item->names);
                }
            }

            $storage[$category->value] = array_values(array_unique($names));
        }

        return $storage;
    }

    /**
     * "Meta, TikTok and Klaviyo", in the language of the request.
     *
     * @param  non-empty-list<string>  $names
     */
    public static function listNames(array $names): string
    {
        $last = array_pop($names);

        return $names === [] ? $last : implode(', ', $names).' '.__('visitor-tracking::consent.and').' '.$last;
    }

    /**
     * The parties that need consent for a category: the site itself for statistics, and the
     * services in the head.
     *
     * @return list<Party>
     */
    private function consentParties(ConsentCategory $category): array
    {
        $parties = $category === ConsentCategory::STATISTICS ? [$this->ownStatistics()] : [];

        foreach ($this->trackingScripts->services() as $service) {
            if ($service->category() === $category && $this->trackingScripts->shouldLoad($service)) {
                $parties[] = $this->party($service);
            }
        }

        return $parties;
    }

    /**
     * The services in the head that need no consent, such as a review widget.
     *
     * @return list<Party>
     */
    private function servicesWithoutConsent(): array
    {
        $parties = [];

        foreach ($this->trackingScripts->services() as $service) {
            if (! $service->requiresConsent() && $this->trackingScripts->shouldLoad($service)) {
                $parties[] = $this->party($service);
            }
        }

        return $parties;
    }

    /**
     * @return Party
     */
    private function ownNecessary(): array
    {
        $sessionMinutes = (int) config('session.lifetime');

        $items = [
            StoredItem::cookie(CookieConsent::cookieName(), __('visitor-tracking::consent.items.consent'), Duration::days(CookieConsent::days())),
            StoredItem::cookie((string) config('session.cookie'), __('visitor-tracking::consent.items.session'), Duration::minutes($sessionMinutes)),
            StoredItem::cookie('XSRF-TOKEN', __('visitor-tracking::consent.items.xsrf'), Duration::minutes($sessionMinutes)),
        ];

        foreach (static::$necessary as $callback) {
            array_push($items, ...$callback());
        }

        return $this->own(__('visitor-tracking::consent.own.necessary.purpose'), $items);
    }

    /**
     * @return Party
     */
    private function ownAnalytics(): array
    {
        return $this->own(__('visitor-tracking::consent.own.analytics.purpose'), [$this->visitorCookie()]);
    }

    /**
     * @return Party
     */
    private function ownStatistics(): array
    {
        if (self::analyticsWithoutConsent()) {
            return $this->own(__('visitor-tracking::consent.own.statistics.purpose'), [], __('visitor-tracking::consent.own.statistics.note'));
        }

        return $this->own(__('visitor-tracking::consent.own.statistics.purpose'), [$this->visitorCookie()]);
    }

    private function visitorCookie(): StoredItem
    {
        return StoredItem::cookie(
            (string) config('visitor-tracking.cookie_name'),
            __('visitor-tracking::consent.items.visitor'),
            Duration::seconds((int) config('visitor-tracking.cookie_duration')),
        );
    }

    /**
     * @param  list<StoredItem>  $items
     * @return Party
     */
    private function own(string $purpose, array $items, ?string $note = null): array
    {
        $name = (string) (config('visitor-tracking.consent.owner.name') ?? config('app.name'));

        return [
            'key' => self::OWN,
            'name' => $name,
            'company' => (string) (config('visitor-tracking.consent.owner.company') ?? $name),
            'location' => __('visitor-tracking::consent.own.location'),
            'purpose' => $purpose,
            'privacy_url' => config('visitor-tracking.consent.owner.privacy_url'),
            'items' => array_map(fn (StoredItem $item): array => $item->toArray(), $items),
            'note' => $note,
        ];
    }

    /**
     * @return Party
     */
    private function party(ConsentService $service): array
    {
        return [
            'key' => $service->key(),
            'name' => $service->name(),
            'company' => $service->company(),
            'location' => $service->location(),
            'purpose' => $service->purpose(),
            'privacy_url' => $service->privacyUrl(),
            'items' => array_map(fn (StoredItem $item): array => $item->toArray(), $service->storedItems()),
            'note' => $service->note(),
        ];
    }
}
