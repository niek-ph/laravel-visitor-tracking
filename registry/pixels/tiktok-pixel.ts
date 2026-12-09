import type { ConsentTool, TrackedEvent } from "@/lib/consent";
import { fromCents, withoutEmpty } from "@/lib/consent";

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
 * The TikTok pixel in the browser, as <x-visitor-tracking::scripts /> loads it. Each call does
 * nothing while the pixel is not on the page; it holds consent until it is granted.
 */
const ttq = () => (typeof window !== "undefined" ? window.ttq : undefined);

/** The standard events of TikTok per event of track(). */
const standardEvents: Record<string, string> = {
    view_item: "ViewContent",
    add_to_cart: "AddToCart",
    begin_checkout: "InitiateCheckout",
    purchase: "CompletePayment",
    lead: "SubmitForm",
    sign_up: "CompleteRegistration",
    contact: "Contact",
    search: "Search",
};

/** An event of track() in the words of TikTok; any other name goes as it is. */
function track(event: TrackedEvent) {
    const options = { event_id: event.eventId };

    if (event.name === "page_view") {
        ttq()?.page(event.properties, options);

        return;
    }

    const data = withoutEmpty({
        contents:
            event.items.length > 0
                ? event.items.map((item) =>
                      withoutEmpty({
                          content_id: item.id,
                          content_type: "product",
                          content_name: item.name,
                          quantity: item.quantity ?? 1,
                          price: fromCents(item.priceInCents),
                      }),
                  )
                : undefined,
        value: fromCents(event.valueInCents),
        currency: event.valueInCents === undefined ? undefined : event.currency,
        query: event.searchTerm,
        ...event.properties,
    });

    ttq()?.track(standardEvents[event.name] ?? event.name, data, options);
}

export const TiktokPixel = {
    grantConsent: () => ttq()?.grantConsent(),
    revokeConsent: () => ttq()?.revokeConsent(),
    track,
};

/** For CookieConsentProvider: consent with marketing, and the events of track(). */
export const tiktokPixelTool: ConsentTool = {
    key: "tiktok",
    category: "marketing",
    applyConsent: (allowed) => (allowed.marketing ? TiktokPixel.grantConsent() : TiktokPixel.revokeConsent()),
    track,
};
