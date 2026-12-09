import type { TrackingState } from "@/lib/consent";
import { MetaPixel } from "@/lib/meta-pixel";
import { TiktokPixel } from "@/lib/tiktok-pixel";

/**
 * The page view for the pixels that the admin lets measure events (the prop "tracking"). Pass only
 * to send it just to the scripts that started after consent on this page, as useCookieConsent()
 * gives them in startedScripts: they missed it. A pixel that is not on the page ignores it.
 */
export function trackPixelPageView({
    eventId,
    events,
    only,
}: {
    eventId?: string;
    events?: TrackingState["events"];
    only?: string[] | null;
}) {
    const sends = (key: string) => events?.[key] === true && (!only || only.includes(key));

    if (sends("meta")) {
        MetaPixel.trackPageView(eventId);
    }

    if (sends("tiktok")) {
        TiktokPixel.trackPageView(eventId);
    }
}
