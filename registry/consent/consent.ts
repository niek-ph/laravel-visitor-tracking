/**
 * The cookie notice of laravel-visitor-tracking in the browser: the shapes the server shares, starting
 * the scripts that wait for consent (<x-visitor-tracking::scripts />), and clearing what they stored
 * after a withdrawal.
 */

export type ConsentCategory = "statistics" | "marketing";

export type ConsentCategories = Record<ConsentCategory, boolean>;

/** How a choice was made; a site may add its own (visitor-tracking.consent.methods). */
export type ConsentMethod = "accept_all" | "reject_all" | "custom" | (string & {});

/** A choice in the cookie notice (CookieConsent on the server). */
export type ConsentChoice = {
    /** The consent id, as kept for proof (ConsentRecord). */
    id: string | null;
    statistics: boolean;
    marketing: boolean;
    given_at: string | null;
};

/**
 * The prop "consent" (Consent::forFrontend()): the choice, null while the notice still has to ask,
 * per category the parties that need consent for it, and their cookies and storage keys to clear
 * after a withdrawal ("*" ends a prefix).
 */
export type ConsentState = {
    choice: ConsentChoice | null;
    parties: Record<ConsentCategory, { key: string; name: string }[]>;
    storage: Record<ConsentCategory, string[]>;
};

/**
 * The prop "tracking" (Consent::tracking()): per service whether the site sends it events, and the
 * visitor id for a service that gets it from the frontend.
 */
export type TrackingState = {
    events: Record<string, boolean>;
    visitor_ids: Record<string, string | null>;
};

/**
 * A tool on the page that hears about the choice, such as a pixel. The provider passes every choice
 * on, and the visitor id once the category of the tool is allowed.
 */
export type ConsentTool = {
    /** The key of the service on the server, such as "clarity". */
    key: string;
    category: ConsentCategory;
    applyConsent: (allowed: ConsentCategories) => void;
    /** Links the visitor to the visitor tracking; called on every page. */
    identify?: (visitorId: string) => void;
};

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
