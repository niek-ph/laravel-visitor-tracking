import type { ConsentTool, TrackedEvent } from "@/lib/consent";
import { fromCents, withoutEmpty } from "@/lib/consent";

declare global {
    interface Window {
        fbq?: (...args: unknown[]) => void;
    }
}

/**
 * The Meta pixel in the browser, as <x-visitor-tracking::scripts /> loads it. Each call does nothing
 * while the pixel is not on the page; it starts with consent revoked.
 */
function call(...args: unknown[]) {
    if (typeof window !== "undefined" && typeof window.fbq === "function") {
        window.fbq(...args);
    }
}

/** The standard events of Meta per event of track(). */
const standardEvents: Record<string, string> = {
    page_view: "PageView",
    view_item: "ViewContent",
    add_to_cart: "AddToCart",
    begin_checkout: "InitiateCheckout",
    purchase: "Purchase",
    lead: "Lead",
    sign_up: "CompleteRegistration",
    contact: "Contact",
    search: "Search",
};

/** An event of track() in the words of Meta; any other name goes as a custom event. */
function track(event: TrackedEvent) {
    const standard = standardEvents[event.name];
    const items = event.items;
    const data =
        event.name === "page_view"
            ? event.properties
            : withoutEmpty({
                  value: fromCents(event.valueInCents),
                  currency: event.valueInCents === undefined ? undefined : event.currency,
                  content_ids: items.length > 0 ? items.map((item) => item.id) : undefined,
                  content_type: items.length > 0 ? "product" : undefined,
                  content_name: items.length === 1 ? items[0].name : undefined,
                  contents: items.length > 0 ? items.map((item) => ({ id: item.id, quantity: item.quantity ?? 1 })) : undefined,
                  num_items: items.length > 0 ? items.reduce((sum, item) => sum + (item.quantity ?? 1), 0) : undefined,
                  search_string: event.searchTerm,
                  ...event.properties,
              });

    call(standard ? "track" : "trackCustom", standard ?? event.name, data, { eventID: event.eventId });
}

export const MetaPixel = {
    grantConsent: () => call("consent", "grant"),
    revokeConsent: () => call("consent", "revoke"),
    track,
};

/** For CookieConsentProvider: consent with marketing, and the events of track(). */
export const metaPixelTool: ConsentTool = {
    key: "meta",
    category: "marketing",
    applyConsent: (allowed) => (allowed.marketing ? MetaPixel.grantConsent() : MetaPixel.revokeConsent()),
    track,
};
