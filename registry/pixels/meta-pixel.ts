import type { ConsentTool } from "@/lib/consent";

declare global {
    interface Window {
        fbq?: (...args: unknown[]) => void;
    }
}

/**
 * The Meta pixel in the browser, as <x-visitor-tracking::scripts /> loads it: consent and the page
 * view. Send other events, such as ViewContent, with MetaPixel.track(). Each call does nothing while
 * the pixel is not on the page.
 */
function call(...args: unknown[]) {
    if (typeof window !== "undefined" && typeof window.fbq === "function") {
        window.fbq(...args);
    }
}

/**
 * An event, with an event id when the server sends the same event through the Conversions API.
 */
function track(name: string, data: Record<string, unknown> = {}, eventId?: string) {
    call("track", name, data, eventId ? { eventID: eventId } : {});
}

export const MetaPixel = {
    grantConsent: () => call("consent", "grant"),
    revokeConsent: () => call("consent", "revoke"),
    trackPageView: (eventId?: string) => track("PageView", {}, eventId),
    track,
};

/** For CookieConsentProvider: grants consent with marketing and revokes it without. */
export const metaPixelTool: ConsentTool = {
    key: "meta",
    category: "marketing",
    applyConsent: (allowed) => (allowed.marketing ? MetaPixel.grantConsent() : MetaPixel.revokeConsent()),
};
