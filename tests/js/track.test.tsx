import { afterEach, describe, expect, it, vi } from "vitest";
import { renderToString } from "react-dom/server";
import type { ConsentTool, TrackedEvent } from "../../resources/js/consent.js";

vi.mock("@inertiajs/react", () => ({
    router: { on: () => () => {} },
    usePage: () => ({
        props: {
            consent: { choice: null, parties: { functional: [], statistics: [], marketing: [] }, storage: { functional: [], statistics: [], marketing: [] } },
            tracking: { events: { meta: true, tiktok: false, clarity: true }, visitor_ids: {} },
        },
    }),
}));

const { CookieConsentProvider, useCookieConsent } = await import("../../resources/js/provider.js");

afterEach(() => vi.unstubAllGlobals());

describe("track()", () => {
    it("sends to the tools the script settings let measure, with one event id and the value of the items", () => {
        vi.stubGlobal("window", { location: { href: "https://example.test/p" } });
        const seen: Record<string, TrackedEvent[]> = { meta: [], tiktok: [], clarity: [] };
        const tool = (key: string, category: "statistics" | "marketing"): ConsentTool => ({ key, category, track: (event) => seen[key].push(event) });
        let returned = "";

        function Probe() {
            const { track } = useCookieConsent();
            returned = track("add_to_cart", { items: [{ id: "1", name: "Jacket", priceInCents: 2295, quantity: 2 }] });

            return null;
        }

        renderToString(
            <CookieConsentProvider tools={[tool("meta", "marketing"), tool("tiktok", "marketing"), tool("clarity", "statistics")]}>
                <Probe />
            </CookieConsentProvider>,
        );

        expect(seen.tiktok).toHaveLength(0);
        expect(seen.meta[0]).toMatchObject({ name: "add_to_cart", eventId: returned, valueInCents: 4590, currency: "EUR" });
        expect(seen.clarity[0].eventId).toBe(returned);
    });

    it("uses an event id from the server and the words of the site", () => {
        vi.stubGlobal("window", { location: { href: "https://example.test/p" } });
        let returned = "";
        let title = "";

        function Probe() {
            const { track, texts } = useCookieConsent();
            returned = track("lead", {}, { eventId: "server-id" });
            title = texts.bannerTitle;

            return null;
        }

        renderToString(
            <CookieConsentProvider locale="en" texts={{ bannerTitle: "Cookies?" }}>
                <Probe />
            </CookieConsentProvider>,
        );

        expect(returned).toBe("server-id");
        expect(title).toBe("Cookies?");
    });
});
