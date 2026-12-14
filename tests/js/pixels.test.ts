import { afterEach, describe, expect, it, vi } from "vitest";
import type { TrackedEvent } from "../../resources/js/consent.js";
import { clarityTool } from "../../resources/js/pixels/clarity.js";
import { klaviyoPixelTool } from "../../resources/js/pixels/klaviyo.js";
import { metaPixelTool } from "../../resources/js/pixels/meta.js";
import { tiktokPixelTool } from "../../resources/js/pixels/tiktok.js";

afterEach(() => vi.unstubAllGlobals());

function event(overrides: Partial<TrackedEvent>): TrackedEvent {
    return { name: "view_item", eventId: "e1", valueInCents: undefined, currency: "EUR", items: [], searchTerm: undefined, properties: {}, ...overrides };
}

describe("the pixels", () => {
    it("Meta gets its standard event with amounts in euros, and a custom event as custom", () => {
        const fbq = vi.fn();
        vi.stubGlobal("window", { fbq });

        metaPixelTool.track!(event({ name: "add_to_cart", valueInCents: 2295, items: [{ id: "22", name: "Jacket", quantity: 1 }] }));
        metaPixelTool.track!(event({ name: "quote_requested", eventId: "e2" }));

        expect(fbq).toHaveBeenNthCalledWith(
            1,
            "track",
            "AddToCart",
            { value: 22.95, currency: "EUR", content_ids: ["22"], content_type: "product", content_name: "Jacket", contents: [{ id: "22", quantity: 1 }], num_items: 1 },
            { eventID: "e1" },
        );
        expect(fbq).toHaveBeenNthCalledWith(2, "trackCustom", "quote_requested", {}, { eventID: "e2" });
    });

    it("Meta grants and revokes consent with marketing", () => {
        const fbq = vi.fn();
        vi.stubGlobal("window", { fbq });

        metaPixelTool.applyConsent!({ functional: false, statistics: true, marketing: false });
        metaPixelTool.applyConsent!({ functional: false, statistics: false, marketing: true });

        expect(fbq.mock.calls).toEqual([["consent", "revoke"], ["consent", "grant"]]);
    });

    it("TikTok gets page() for a page view and SubmitForm for a lead", () => {
        const ttq = { page: vi.fn(), track: vi.fn(), grantConsent: vi.fn(), revokeConsent: vi.fn() };
        vi.stubGlobal("window", { ttq });

        tiktokPixelTool.track!(event({ name: "page_view" }));
        tiktokPixelTool.track!(event({ name: "lead", eventId: "e3" }));

        expect(ttq.page).toHaveBeenCalledWith({}, { event_id: "e1" });
        expect(ttq.track).toHaveBeenCalledWith("SubmitForm", {}, { event_id: "e3" });
    });

    it("Klaviyo gets a viewed product and skips a page view", () => {
        const learnq: unknown[] = [];
        vi.stubGlobal("window", { _learnq: learnq });

        klaviyoPixelTool.track!(event({ name: "page_view" }));
        klaviyoPixelTool.track!(event({ items: [{ id: "11", name: "Jacket", priceInCents: 2295 }] }));

        expect(learnq).toEqual([["track", "Viewed Product", { ProductName: "Jacket", ProductID: "11", Price: 22.95, $event_id: "e1" }]]);
    });

    it("Klaviyo keeps sending once klaviyo.js put its own queue in place", () => {
        const push = vi.fn();
        vi.stubGlobal("window", { _learnq: { push } });

        klaviyoPixelTool.track!(event({ name: "quote_requested" }));

        expect(push).toHaveBeenCalledWith(["track", "quote_requested", { $event_id: "e1" }]);
    });

    it("Clarity marks the recording, but not for a page view", () => {
        const clarity = vi.fn();
        vi.stubGlobal("window", { clarity });

        clarityTool.track!(event({ name: "page_view" }));
        clarityTool.track!(event({ name: "begin_checkout" }));

        expect(clarity.mock.calls).toEqual([["event", "begin_checkout"]]);
    });

    it("does nothing while a pixel is not on the page", () => {
        vi.stubGlobal("window", {});

        expect(() => metaPixelTool.track!(event({}))).not.toThrow();
        expect(() => tiktokPixelTool.track!(event({}))).not.toThrow();
        expect(() => klaviyoPixelTool.track!(event({}))).not.toThrow();
        expect(() => clarityTool.track!(event({}))).not.toThrow();
    });
});
