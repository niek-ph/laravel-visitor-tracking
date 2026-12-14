/**
 * The cookie notice of niek-ph/laravel-visitor-tracking in the browser: the shapes the server shares,
 * the events of track(), starting the scripts that wait for consent (<x-visitor-tracking::scripts />),
 * and clearing what they stored after a withdrawal.
 */

/** The categories of the notice, in the order it asks them (ConsentCategory on the server). */
export const consentCategories = ["functional", "statistics", "marketing"] as const;

export type ConsentCategory = (typeof consentCategories)[number];

export type ConsentCategories = Record<ConsentCategory, boolean>;

/** The same answer for every category, as "Accept all" and "Reject all" give. */
export function everyCategory(allowed: boolean): ConsentCategories {
    return Object.fromEntries(consentCategories.map((category) => [category, allowed])) as ConsentCategories;
}

/** How a choice was made; a site may add its own (visitor-tracking.consent.methods). */
export type ConsentMethod = "accept_all" | "reject_all" | "custom" | (string & {});

/** A choice in the cookie notice (CookieConsent on the server). */
export type ConsentChoice = {
    /** The consent id, as kept for proof (ConsentRecord). */
    id: string | null;
    categories: ConsentCategories;
    given_at: string | null;
};

/**
 * The prop "consent" (Consent::forFrontend()): the choice, null while the notice still has to ask,
 * per category the parties that need consent for it, and their cookies and storage keys to clear
 * after a withdrawal ("*" ends a prefix).
 */
export type ConsentState = {
    choice: ConsentChoice | null;
    parties: Record<ConsentCategory, ConsentParty[]>;
    storage: Record<ConsentCategory, string[]>;
};

/** A party that needs consent for a category; the site itself has the key "own". */
export type ConsentParty = { key: string; name: string };

/**
 * The prop "tracking" (Consent::tracking()): per service whether the site sends it events, and the
 * visitor id for a service that gets it from the frontend.
 */
export type TrackingState = {
    events: Record<string, boolean>;
    visitor_ids: Record<string, string | null>;
};

/** A cookie or storage key (StoredItem on the server). */
export type CookieStatementItem = {
    name: string;
    purpose: string;
    duration: string;
    /** cookie, local_storage, session_storage or indexed_db. */
    kind: string;
    /** The kind in the language of the request. */
    kind_label: string;
};

export type CookieStatementParty = {
    key: string;
    name: string;
    company: string;
    location: string;
    purpose: string;
    privacy_url: string | null;
    items: CookieStatementItem[];
    note: string | null;
};

/** A category of the cookie statement (CookieStatement::categories() on the server). */
export type CookieStatementCategory = {
    key: string;
    title: string;
    description: string;
    /** Whether it needs consent. */
    consent: boolean;
    parties: CookieStatementParty[];
};

/**
 * The events every tool understands; each tool turns them into its own, such as ViewContent at Meta.
 * Any other name is a custom event: passed on as it is to the tools that take custom events.
 */
export type StandardEventName =
    | "page_view"
    | "view_item"
    | "add_to_cart"
    | "begin_checkout"
    | "purchase"
    | "lead"
    | "sign_up"
    | "contact"
    | "search";

/** A product or service in an event. Amounts are in cents. */
export type TrackedItem = {
    id: string;
    name: string;
    priceInCents?: number;
    compareAtPriceInCents?: number;
    quantity?: number;
    variantId?: string;
    variantName?: string;
    sku?: string;
    categories?: string[];
    url?: string;
    imageUrl?: string;
};

/** What a site passes to track(). */
export type TrackedEventData = {
    /** The value of the event in cents; without it, the sum of the items. */
    valueInCents?: number;
    /** Defaults to the currency of the provider. */
    currency?: string;
    items?: TrackedItem[];
    /** The search term of a "search". */
    searchTerm?: string;
    /** Extra properties, passed on to every tool as they are. */
    properties?: Record<string, unknown>;
};

/** An event as a tool gets it. */
export type TrackedEvent = Required<Omit<TrackedEventData, "searchTerm" | "valueInCents">> & {
    name: StandardEventName | (string & {});
    /** The same at every tool; pass it to the server too, which sends the event with it, so the tool counts it once. */
    eventId: string;
    valueInCents: number | undefined;
    searchTerm: string | undefined;
};

export type TrackOptions = {
    /** An id from the server, when the server sends the same event; otherwise a new one. */
    eventId?: string;
    /**
     * Whether a tool that starts after consent on this page still gets the event. On by default for
     * page_view and view_item, which describe the page.
     */
    replayOnConsent?: boolean;
};

/**
 * A tool on the page, such as a pixel: it hears about the choice, may take the visitor id once its
 * category is allowed, and gets the events the script settings let it measure ("Events meten").
 */
export type ConsentTool = {
    /** The key of the service on the server, such as "clarity". */
    key: string;
    category: ConsentCategory;
    applyConsent?: (allowed: ConsentCategories) => void;
    /** Links the visitor to the visitor tracking; called on every page. */
    identify?: (visitorId: string) => void;
    /** Sends an event in the words of the tool. */
    track?: (event: TrackedEvent) => void;
};

/** An amount in cents as the tools want it: in whole units, such as euros. */
export function fromCents(cents: number | undefined): number | undefined {
    return cents === undefined ? undefined : cents / 100;
}

/** Leaves out the properties without a value, which some tools reject. */
export function withoutEmpty(data: Record<string, unknown>): Record<string, unknown> {
    return Object.fromEntries(Object.entries(data).filter(([, value]) => value !== undefined));
}

/**
 * What a new choice clears from the browser. A withdrawn category: what its tools stored, and the
 * page loads again, because a script that runs cannot be stopped. Without a valid choice before, as
 * after a new version, an expired choice or a new service, every refused category: its tools may
 * have stored something under the old choice, but none runs now, so the page need not load again.
 */
export function storageToClear(
    previous: ConsentChoice | null,
    next: ConsentCategories,
): { categories: ConsentCategory[]; reload: boolean } {
    if (previous === null) {
        return { categories: consentCategories.filter((category) => !next[category]), reload: false };
    }

    const withdrawn = consentCategories.filter((category) => previous.categories[category] && !next[category]);

    return { categories: withdrawn, reload: withdrawn.length > 0 };
}

/**
 * The events of the page a tool should still get when it starts after consent on that page. A visit
 * to another url empties it, so a page visited again does not send its events twice.
 */
export function createReplayBuffer() {
    let entries: { url: string; event: TrackedEvent }[] = [];

    return {
        add(url: string, event: TrackedEvent) {
            entries = [...entries.filter((entry) => entry.url === url), { url, event }];
        },
        leaveFor(url: string, current: string) {
            if (url !== current) {
                entries = [];
            }
        },
        eventsFor(url: string): TrackedEvent[] {
            return entries.filter((entry) => entry.url === url).map((entry) => entry.event);
        },
    };
}

/**
 * Starts the scripts of the allowed categories that wait in a <template>. A script copied out of a
 * template does not run, so each one is made anew. Returns the keys of the scripts it started.
 */
export function activateConsentScripts(allowed: ConsentCategories): string[] {
    const started: string[] = [];

    document.querySelectorAll<HTMLTemplateElement>("template[data-consent]").forEach((template) => {
        const category = template.dataset.consent as ConsentCategory | undefined;

        if (!category || !allowed[category]) {
            return;
        }

        const content = template.content.cloneNode(true) as DocumentFragment;

        content.querySelectorAll("script").forEach((inert) => {
            const script = document.createElement("script");

            for (const attribute of Array.from(inert.attributes)) {
                script.setAttribute(attribute.name, attribute.value);
            }

            // A created script with src is async; one from the parser is not unless it says so.
            script.async = inert.hasAttribute("async");
            script.text = inert.text;
            inert.replaceWith(script);
        });

        template.replaceWith(content);

        if (template.dataset.script) {
            started.push(template.dataset.script);
        }
    });

    return started;
}

/**
 * Removes the cookies and browser storage of a category: cookies on this host and on the domains
 * above it, where pixels put them, local and session storage, and IndexedDB databases (also with
 * "_db" after the name). A name ending in "*" is a prefix. Resolves once the databases are gone, or
 * after a second.
 */
export async function clearConsentStorage(names: string[]): Promise<void> {
    const matches = (key: string) =>
        names.some((name) => (name.endsWith("*") ? key.startsWith(name.slice(0, -1)) : key === name));

    document.cookie
        .split(";")
        .map((cookie) => cookie.split("=")[0]?.trim() ?? "")
        .filter((name) => name !== "" && matches(name))
        .forEach(deleteCookie);

    for (const storage of [window.localStorage, window.sessionStorage]) {
        try {
            Object.keys(storage)
                .filter(matches)
                .forEach((key) => storage.removeItem(key));
        } catch {
            // Storage that is blocked holds nothing to clear.
        }
    }

    if (typeof indexedDB === "undefined" || !indexedDB.databases) {
        return;
    }

    try {
        const databases = (await indexedDB.databases())
            .map((database) => database.name ?? "")
            .filter((name) => name !== "" && matches(name.replace(/_db$/, "")));

        await Promise.race([
            Promise.all(
                databases.map(
                    (name) =>
                        new Promise<void>((resolve) => {
                            const request = indexedDB.deleteDatabase(name);
                            request.onsuccess = () => resolve();
                            request.onerror = () => resolve();
                            request.onblocked = () => resolve();
                        }),
                ),
            ),
            new Promise<void>((resolve) => setTimeout(resolve, 1000)),
        ]);
    } catch {
        // Without access to IndexedDB there is nothing to clear there either.
    }
}

/**
 * Deletes a cookie on this host and on every domain above it.
 */
export function deleteCookie(name: string) {
    const parts = window.location.hostname.split(".");
    const domains = [""];

    for (let index = 0; index < parts.length - 1; index++) {
        domains.push(`; domain=.${parts.slice(index).join(".")}`);
    }

    for (const domain of domains) {
        document.cookie = `${name}=; Max-Age=0; path=/${domain}`;
    }
}

/**
 * The XSRF token Laravel puts in a cookie, for the request that stores a choice.
 */
export function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : "";
}
