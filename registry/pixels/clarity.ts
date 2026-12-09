import type { ConsentCategories, ConsentTool, TrackedEvent } from "@/lib/consent";

declare global {
    interface Window {
        clarity?: (command: string, ...args: unknown[]) => void;
    }
}

function call(command: string, ...args: unknown[]) {
    if (typeof window !== "undefined" && typeof window.clarity === "function") {
        window.clarity(command, ...args);
    }
}

const storage = (allowed: boolean) => (allowed ? "granted" : "denied");

export const Clarity = {
    /**
     * Passes the choice on to Clarity (consent API v2): statistics allows its analytics cookies,
     * marketing its ad cookies. Without consent Clarity sets no cookies, so every page view is a
     * session of its own.
     */
    updateConsent: (allowed: ConsentCategories) =>
        call("consentv2", { ad_Storage: storage(allowed.marketing), analytics_Storage: storage(allowed.statistics) }),

    /**
     * Links the session to the visitor tracking (TrackingVisitorId). Clarity hashes the id again in
     * the browser, and asks for it on every page.
     */
    identify: (visitorId: string) => call("identify", visitorId),

    /** A moment to filter recordings on in Clarity, such as "add_to_cart". */
    trackEvent: (name: string) => call("event", name),
};

/**
 * Marks the recording with the event, to filter on in Clarity. Clarity records the page itself, so a
 * page_view is left out.
 */
function track(event: TrackedEvent) {
    if (event.name !== "page_view") {
        Clarity.trackEvent(event.name);
    }
}

/** For CookieConsentProvider: the choice, the visitor id after consent for statistics, and the events of track(). */
export const clarityTool: ConsentTool = {
    key: "clarity",
    category: "statistics",
    applyConsent: Clarity.updateConsent,
    identify: Clarity.identify,
    track,
};
