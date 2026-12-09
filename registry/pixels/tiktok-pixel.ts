import type { ConsentTool } from "@/lib/consent";

declare global {
    interface Window {
        ttq?: {
            track: (...args: unknown[]) => void;
            page: (...args: unknown[]) => void;
            grantConsent: () => void;
            revokeConsent: () => void;
        };
    }
}

/**
 * The TikTok pixel in the browser, as <x-visitor-tracking::scripts /> loads it: consent and the page
 * view. Send other events with TiktokPixel.track(). Each call does nothing while the pixel is not
 * on the page.
 */
const ttq = () => (typeof window !== "undefined" ? window.ttq : undefined);

export const TiktokPixel = {
    grantConsent: () => ttq()?.grantConsent(),
    revokeConsent: () => ttq()?.revokeConsent(),
    trackPageView: (eventId?: string) => ttq()?.page({ event_id: eventId }, { event_id: eventId }),
    track: (name: string, data: Record<string, unknown> = {}, eventId?: string) => ttq()?.track(name, data, { event_id: eventId }),
};

/** For CookieConsentProvider: grants consent with marketing and revokes it without. */
export const tiktokPixelTool: ConsentTool = {
    key: "tiktok",
    category: "marketing",
    applyConsent: (allowed) => (allowed.marketing ? TiktokPixel.grantConsent() : TiktokPixel.revokeConsent()),
};
