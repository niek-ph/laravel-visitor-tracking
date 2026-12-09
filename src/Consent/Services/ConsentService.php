<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Services;

use Illuminate\Support\Facades\Lang;
use NiekPH\LaravelVisitorTracking\Consent\ConsentCategory;
use NiekPH\LaravelVisitorTracking\Consent\StoredItem;

/**
 * A third party script or pixel in the head of the site: what it is, which consent it waits for, its
 * id at the tool and what it stores in the browser. A site turns one on in the config
 * (visitor-tracking.consent.services); an admin turns it off or changes its id on "Scripts en
 * pixels" (TrackingScriptSetting).
 *
 * The texts come from the translations of the package, under services.<key>. A site adds its own
 * service by extending this class: it overrides the texts or adds them to
 * lang/vendor/visitor-tracking/<locale>/services.php, and puts its script in
 * resources/views/vendor/visitor-tracking/scripts/<key>.blade.php or overrides view().
 */
abstract class ConsentService
{
    /**
     * The key of the service: in the config, in the database and in the frontend.
     */
    abstract public function key(): string;

    /**
     * The category in the cookie notice the service needs consent for, or null when it needs none.
     */
    abstract public function category(): ?ConsentCategory;

    /**
     * The form of a valid id. The id ends up inside a script, so nothing else gets through.
     */
    abstract public function identifierPattern(): string;

    /**
     * An example of a valid id, for the error message.
     */
    abstract public function identifierExample(): string;

    /**
     * Every cookie and storage key of the service, for the cookie statement and for clearing them
     * after a withdrawal.
     *
     * @return list<StoredItem>
     */
    public function storedItems(): array
    {
        return [];
    }

    /**
     * The cookies the script sets in the browser that the server reads, such as for events it sends
     * from the server. The browser sets them without encryption, so Laravel must not try to decrypt
     * them: the package adds them to the exceptions of EncryptCookies for every service of the site.
     *
     * @return list<string>
     */
    public function serverReadableCookies(): array
    {
        return [];
    }

    /**
     * Whether the script waits for a choice in the cookie notice.
     */
    public function requiresConsent(): bool
    {
        return $this->category() instanceof ConsentCategory;
    }

    /**
     * The name in the admin, such as "Meta-pixel".
     */
    public function label(): string
    {
        return $this->text('label');
    }

    /**
     * What the service does, in the admin.
     */
    public function description(): string
    {
        return $this->text('description');
    }

    /**
     * What the id is called at the tool itself, so it can be found there.
     */
    public function identifierLabel(): string
    {
        return $this->text('identifier_label');
    }

    /**
     * What else changes with the id, shown before a super admin changes it.
     */
    public function identifierWarning(): ?string
    {
        return $this->optionalText('identifier_warning');
    }

    /**
     * The Blade view with the script. It gets $scriptId, $visitorId (null unless the service links
     * visitors) and $consent (the choice, null while the script waits in a template).
     */
    public function view(): string
    {
        return "visitor-tracking::scripts.{$this->key()}";
    }

    /**
     * Whether the site sends the tool its events, such as page views, under "Events meten".
     */
    public function supportsEvents(): bool
    {
        return $this->requiresConsent();
    }

    /**
     * What the tool gets as events and what it does with them.
     */
    public function eventsDescription(): ?string
    {
        return $this->optionalText('events_description');
    }

    /**
     * Under which name the tool keeps the pseudonymous visitor id (TrackingVisitorId), or null when
     * the service does not take one.
     */
    public function visitorIdField(): ?string
    {
        return null;
    }

    public function supportsVisitorLinking(): bool
    {
        return $this->visitorIdField() !== null;
    }

    /**
     * What sending the visitor id brings, under "Bezoeker-ID meesturen".
     */
    public function visitorLinkingDescription(): ?string
    {
        return $this->supportsVisitorLinking() ? $this->optionalText('visitor_linking_description') : null;
    }

    /**
     * Whether the frontend passes the visitor id on itself, after consent, instead of the script in
     * the head. Clarity asks for it on every page.
     */
    public function linksVisitorsInBrowser(): bool
    {
        return false;
    }

    /**
     * The name in the cookie notice and the cookie statement, such as "Meta (Facebook en Instagram)".
     */
    public function name(): string
    {
        return $this->text('name');
    }

    public function company(): string
    {
        return $this->text('company');
    }

    public function location(): string
    {
        return $this->text('location');
    }

    /**
     * What the service does with the data, in the cookie statement.
     */
    public function purpose(): string
    {
        return $this->text('purpose');
    }

    public function privacyUrl(): ?string
    {
        return $this->optionalText('privacy_url');
    }

    /**
     * A remark in the cookie statement, such as that the service stores nothing.
     */
    public function note(): ?string
    {
        return $this->optionalText('note');
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    protected function text(string $key, array $replace = []): string
    {
        return __("visitor-tracking::services.{$this->key()}.{$key}", $replace);
    }

    protected function optionalText(string $key): ?string
    {
        $translationKey = "visitor-tracking::services.{$this->key()}.{$key}";

        return Lang::has($translationKey) ? __($translationKey) : null;
    }
}
