import type { PropsWithChildren } from "react";
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";
import { router, usePage } from "@inertiajs/react";
import type {
    ConsentCategories,
    ConsentChoice,
    ConsentMethod,
    ConsentState,
    ConsentTool,
    TrackingState,
} from "@/lib/consent";
import { activateConsentScripts, clearConsentStorage, xsrfToken } from "@/lib/consent";
import type { ConsentTexts } from "@/lib/consent-texts";
import { consentTextsFor } from "@/lib/consent-texts";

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
     * The scripts that the last choice on this page started, by their key: they missed the event of
     * the page, which the site may send them now. Null until a choice starts one.
     */
    startedScripts: string[] | null;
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
    /** The tools on the page that hear about the choice, such as the pixels of the registry. */
    tools?: ConsentTool[];
}>;

const emptyParties: ConsentState["parties"] = { statistics: [], marketing: [] };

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
}: Props) {
    const { consent, tracking } = usePage<{ consent?: ConsentState; tracking?: TrackingState }>().props;
    const texts = useMemo(() => consentTextsFor(locale), [locale]);
    const parties = consent?.parties ?? emptyParties;
    const storage = consent?.storage;
    const visitorIds = tracking?.visitor_ids;

    const serverStatistics = consent?.choice?.statistics;
    const serverMarketing = consent?.choice?.marketing;
    const serverChoice = useMemo<ConsentCategories | null>(
        () =>
            serverStatistics === undefined || serverMarketing === undefined
                ? null
                : { statistics: serverStatistics, marketing: serverMarketing },
        [serverStatistics, serverMarketing],
    );
    // A choice saved on this page, before the next page brings it from the server.
    const [saved, setSaved] = useState<ConsentChoice | null>(null);
    const choice = saved ?? consent?.choice ?? null;
    const allowed: ConsentCategories = useMemo(
        () => ({ statistics: choice?.statistics ?? false, marketing: choice?.marketing ?? false }),
        [choice?.statistics, choice?.marketing],
    );
    const allowedNow = useRef(allowed);
    const toolsRef = useRef(tools);
    const [settingsOpen, setSettingsOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [failed, setFailed] = useState(false);
    const [startedScripts, setStartedScripts] = useState<string[] | null>(null);

    toolsRef.current = tools;

    const identifyTools = useCallback(() => {
        for (const tool of toolsRef.current) {
            const visitorId = visitorIds?.[tool.key];

            if (tool.identify && visitorId && allowedNow.current[tool.category]) {
                tool.identify(visitorId);
            }
        }
    }, [visitorIds]);

    useEffect(() => {
        allowedNow.current = allowed;
        identifyTools();
    }, [allowed, identifyTools]);

    // The scripts the server started get the choice.
    useEffect(() => {
        if (serverChoice) {
            toolsRef.current.forEach((tool) => tool.applyConsent(serverChoice));
        }
    }, [serverChoice]);

    // A tool may ask for the visitor id on every page, and an Inertia visit does not load the page again.
    useEffect(() => router.on("navigate", identifyTools), [identifyTools]);

    const save = useCallback<CookieConsentContextType["save"]>(
        async (next, method) => {
            const previous = allowed;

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
                    body: JSON.stringify({ ...next, method }),
                });

                if (!response.ok) {
                    throw new Error(`Status ${response.status}`);
                }

                const body = (await response.json()) as { consent: ConsentState };
                const stored = body.consent.choice;

                if (!stored) {
                    throw new Error("No choice stored");
                }

                const withdrawn = (["statistics", "marketing"] as const).filter(
                    (category) => previous[category] && !stored[category],
                );

                if (withdrawn.length > 0) {
                    // What already runs cannot be stopped: clear what it stored and start again without it.
                    toolsRef.current.forEach((tool) => tool.applyConsent(stored));
                    await clearConsentStorage(withdrawn.flatMap((category) => storage?.[category] ?? []));
                    window.location.reload();

                    return true;
                }

                setSaved(stored);
                setSettingsOpen(false);

                const started = activateConsentScripts(stored);
                toolsRef.current.forEach((tool) => tool.applyConsent(stored));

                if (started.length > 0) {
                    setStartedScripts(started);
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
        [allowed, storage, endpoint],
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
            statementUrl,
            texts,
        }),
        [choice, allowed, parties, settingsOpen, openSettings, closeSettings, save, saving, failed, startedScripts, statementUrl, texts],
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
