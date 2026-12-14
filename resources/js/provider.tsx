import type { PropsWithChildren } from "react";
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";
import { router, usePage } from "@inertiajs/react";
import type {
    ConsentCategories,
    ConsentChoice,
    ConsentMethod,
    ConsentState,
    ConsentTool,
    StandardEventName,
    TrackedEvent,
    TrackedEventData,
    TrackingState,
    TrackOptions,
} from "./consent.js";
import {
    activateConsentScripts,
    clearConsentStorage,
    consentCategories,
    createReplayBuffer,
    everyCategory,
    storageToClear,
    xsrfToken,
} from "./consent.js";
import type { ConsentTexts } from "./texts.js";
import { consentTextsFor, formatConsentDate } from "./texts.js";

type CookieConsentContextType = {
    /** The choice in the notice; null while it still has to ask. */
    choice: ConsentChoice | null;
    /** What is allowed now. */
    allowed: ConsentCategories;
    /** Per category the parties that need consent for it. */
    parties: ConsentState["parties"];
    settingsOpen: boolean;
    openSettings: () => void;
    closeSettings: () => void;
    /** Resolves true once the choice is stored, false when it did not go through. */
    save: (allowed: ConsentCategories, method: ConsentMethod) => Promise<boolean>;
    saving: boolean;
    /** The last save did not go through. */
    failed: boolean;
    /**
     * The scripts that the last choice on this page started, by their key. They get the page events
     * of track() again by themselves. Null until a choice starts one.
     */
    startedScripts: string[] | null;
    /**
     * Sends an event to every tool that the script settings let measure events and that is on the page; a
     * tool without consent is not on it. Returns the event id, for the server to send the same event
     * with.
     */
    track: (name: StandardEventName | (string & {}), data?: TrackedEventData, options?: TrackOptions) => string;
    /** The url of the cookie statement, for the links in the notice. */
    statementUrl: string;
    texts: ConsentTexts;
};

const CookieConsentContext = createContext<CookieConsentContextType | null>(null);

type Props = PropsWithChildren<{
    /** Where a choice goes (Consent::routes()). */
    endpoint?: string;
    /** The cookie statement page. */
    statementUrl?: string;
    /** The language of the notice, such as "nl" or "en". */
    locale?: string;
    /** The tools on the page that hear about the choice and get events, such as the pixels of the registry. */
    tools?: ConsentTool[];
    /** The currency of events without one. */
    currency?: string;
    /** Words of the notice and the statement to change, for the language of the locale prop. */
    texts?: Partial<ConsentTexts>;
}>;

/** The events that describe the page itself: a tool that starts after consent still gets them. */
const pageEvents: string[] = ["page_view", "view_item"];

function newEventId(): string {
    return typeof crypto !== "undefined" && "randomUUID" in crypto
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

const emptyParties: ConsentState["parties"] = { functional: [], statistics: [], marketing: [] };

/**
 * The choice in the cookie notice on the frontend. It reads the shared props "consent" and
 * "tracking". The server renders the scripts that need consent as inert templates; a choice is
 * saved as proof, starts what it allows at once, and after a withdrawal clears what the tools
 * stored and loads the page again, so nothing keeps running.
 */
export function CookieConsentProvider({
    children,
    endpoint = "/cookie-consent",
    statementUrl = "/cookies",
    locale,
    tools = [],
    currency = "EUR",
    texts: ownTexts,
}: Props) {
    const { consent, tracking } = usePage<{ consent?: ConsentState; tracking?: TrackingState }>().props;
    // Stable values for objects that may be new on every render or visit.
    const ownTextsKey = JSON.stringify(ownTexts ?? {});
    const texts = useMemo(
        () => ({ ...consentTextsFor(locale), ...(JSON.parse(ownTextsKey) as Partial<ConsentTexts>) }),
        [locale, ownTextsKey],
    );
    const parties = consent?.parties ?? emptyParties;
    const storage = consent?.storage;
    const storageRef = useRef(storage);
    const visitorIdsKey = JSON.stringify(tracking?.visitor_ids ?? {});
    const trackedEvents = tracking?.events;
    const trackedEventsRef = useRef(trackedEvents);
    // The events of this page that a tool starting after consent should still get, with the url they belong to.
    const replayable = useRef(createReplayBuffer());

    trackedEventsRef.current = trackedEvents;
    storageRef.current = storage;

    const serverCategories = consent?.choice?.categories;
    // The same choice as a stable value, so the effect below only runs when it changes.
    const serverKey = serverCategories ? JSON.stringify(serverCategories) : null;
    const serverChoice = useMemo<ConsentCategories | null>(
        () => (serverKey === null ? null : { ...everyCategory(false), ...(JSON.parse(serverKey) as Partial<ConsentCategories>) }),
        [serverKey],
    );
    // A choice saved on this page, until the server brings another one, such as the same one on the
    // next visit, or one made in another tab.
    const [saved, setSaved] = useState<{ choice: ConsentChoice; serverKey: string | null } | null>(null);
    const choice = saved !== null && saved.serverKey === serverKey ? saved.choice : (consent?.choice ?? saved?.choice ?? null);
    const allowedKey = JSON.stringify(choice?.categories ?? {});
    const allowed: ConsentCategories = useMemo(
        () => ({ ...everyCategory(false), ...(JSON.parse(allowedKey) as Partial<ConsentCategories>) }),
        [allowedKey],
    );
    const allowedNow = useRef(allowed);
    // The categories whose scripts run on this page: those the server started, and those a choice started.
    const running = useRef<ConsentCategories>(serverChoice ?? everyCategory(false));
    const toolsRef = useRef(tools);
    const [settingsOpen, setSettingsOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [failed, setFailed] = useState(false);
    const [startedScripts, setStartedScripts] = useState<string[] | null>(null);

    toolsRef.current = tools;

    // Only to a tool the script settings let measure events and the visitor allowed: one still on the
    // page after a withdrawal in another tab gets nothing.
    const send = useCallback((event: TrackedEvent, only?: string[], allowedFor: ConsentCategories = allowedNow.current) => {
        for (const tool of toolsRef.current) {
            if (
                tool.track &&
                trackedEventsRef.current?.[tool.key] === true &&
                allowedFor[tool.category] &&
                (!only || only.includes(tool.key))
            ) {
                try {
                    tool.track(event);
                } catch (error) {
                    console.error(`error tracking ${event.name} at ${tool.key}`, error);
                }
            }
        }
    }, []);

    const track = useCallback<CookieConsentContextType["track"]>(
        (name, data = {}, options = {}) => {
            const items = data.items ?? [];
            const event: TrackedEvent = {
                name,
                eventId: options.eventId ?? newEventId(),
                valueInCents:
                    data.valueInCents ??
                    (items.some((item) => item.priceInCents !== undefined)
                        ? items.reduce((sum, item) => sum + (item.priceInCents ?? 0) * (item.quantity ?? 1), 0)
                        : undefined),
                currency: data.currency ?? currency,
                items,
                searchTerm: data.searchTerm,
                properties: data.properties ?? {},
            };

            // Server-side rendering has no tools and no page to replay on.
            if (typeof window === "undefined") {
                return event.eventId;
            }

            send(event);

            if (options.replayOnConsent ?? pageEvents.includes(name)) {
                replayable.current.add(window.location.href, event);
            }

            return event.eventId;
        },
        [send, currency],
    );

    const identifyTools = useCallback(() => {
        const visitorIds = JSON.parse(visitorIdsKey) as TrackingState["visitor_ids"];

        for (const tool of toolsRef.current) {
            const visitorId = visitorIds[tool.key];

            if (tool.identify && visitorId && allowedNow.current[tool.category]) {
                tool.identify(visitorId);
            }
        }
    }, [visitorIdsKey]);

    useEffect(() => {
        allowedNow.current = allowed;
        identifyTools();
    }, [allowed, identifyTools]);

    // The choice from the server, on the first page and after every visit: the scripts that run get
    // it. A choice made in another tab counts here too: what it withdrew is cleared and the page
    // loads again, what it allowed starts, with the events of this page.
    useEffect(() => {
        if (!serverChoice) {
            return;
        }

        const withdrawn = consentCategories.filter((category) => running.current[category] && !serverChoice[category]);

        toolsRef.current.forEach((tool) => tool.applyConsent?.(serverChoice));

        if (withdrawn.length > 0) {
            void clearConsentStorage(withdrawn.flatMap((category) => storageRef.current?.[category] ?? [])).then(() =>
                window.location.reload(),
            );

            return;
        }

        const started = activateConsentScripts(serverChoice);
        running.current = { ...running.current, ...serverChoice };

        if (started.length > 0) {
            setStartedScripts(started);
            replayable.current.eventsFor(window.location.href).forEach((event) => send(event, started, serverChoice));
        }
    }, [serverChoice, send]);

    useEffect(() => {
        if (consent === undefined) {
            console.warn("CookieConsentProvider: share Consent::forFrontend() as the Inertia prop \"consent\".");
        }
    }, [consent === undefined]);

    // A tool may ask for the visitor id on every page, and an Inertia visit does not load the page again.
    useEffect(() => router.on("navigate", identifyTools), [identifyTools]);

    // A visit to another page leaves the events of this one behind.
    useEffect(
        () =>
            router.on("start", (event: { detail: { visit: { url: URL } } }) =>
                replayable.current.leaveFor(event.detail.visit.url.href, window.location.href),
            ),
        [],
    );

    const save = useCallback<CookieConsentContextType["save"]>(
        async (next, method) => {
            const previous = choice;

            setSaving(true);
            setFailed(false);

            try {
                const response = await fetch(endpoint, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        Accept: "application/json",
                        "Content-Type": "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                        "X-XSRF-TOKEN": xsrfToken(),
                    },
                    body: JSON.stringify({ categories: next, method, locale }),
                });

                if (!response.ok) {
                    throw new Error(`Status ${response.status}`);
                }

                const body = (await response.json()) as { consent: ConsentState };
                const stored = body.consent.choice;

                if (!stored) {
                    throw new Error("No choice stored");
                }

                const clear = storageToClear(previous, stored.categories);

                if (clear.reload) {
                    // What already runs cannot be stopped: clear what it stored and start again without it.
                    toolsRef.current.forEach((tool) => tool.applyConsent?.(stored.categories));
                    await clearConsentStorage(clear.categories.flatMap((category) => storage?.[category] ?? []));
                    window.location.reload();

                    return true;
                }

                if (clear.categories.length > 0) {
                    await clearConsentStorage(clear.categories.flatMap((category) => storage?.[category] ?? []));
                }

                setSaved({ choice: stored, serverKey });
                setSettingsOpen(false);

                const started = activateConsentScripts(stored.categories);
                running.current = { ...running.current, ...stored.categories };
                toolsRef.current.forEach((tool) => tool.applyConsent?.(stored.categories));

                if (started.length > 0) {
                    setStartedScripts(started);

                    // The tools that start now missed the events of this page: they get them with the same ids.
                    replayable.current.eventsFor(window.location.href).forEach((event) => send(event, started, stored.categories));
                }

                return true;
            } catch (error) {
                console.error("error saving cookie consent", error);
                setFailed(true);

                return false;
            } finally {
                setSaving(false);
            }
        },
        [choice, storage, endpoint, send, serverKey, locale],
    );

    const openSettings = useCallback(() => {
        setFailed(false);
        setSettingsOpen(true);
    }, []);

    const closeSettings = useCallback(() => setSettingsOpen(false), []);

    const value = useMemo(
        () => ({
            choice,
            allowed,
            parties,
            settingsOpen,
            openSettings,
            closeSettings,
            save,
            saving,
            failed,
            startedScripts,
            track,
            statementUrl,
            texts,
        }),
        [choice, allowed, parties, settingsOpen, openSettings, closeSettings, save, saving, failed, startedScripts, track, statementUrl, texts],
    );

    return <CookieConsentContext.Provider value={value}>{children}</CookieConsentContext.Provider>;
}

export function useCookieConsent(): CookieConsentContextType {
    const context = useContext(CookieConsentContext);

    if (!context) {
        throw new Error("useCookieConsent must be used within a CookieConsentProvider");
    }

    return context;
}

/**
 * A date of the choice, such as when consent was given, in the words of the notice. Formatted after
 * the first render in the browser, so server-side rendering in another time zone gives no mismatch.
 */
export function useConsentDate(value: string | null | undefined): string | null {
    const { texts } = useCookieConsent();
    const [formatted, setFormatted] = useState<string | null>(null);

    useEffect(() => setFormatted(formatConsentDate(value ?? null, texts)), [value, texts]);

    return formatted;
}
