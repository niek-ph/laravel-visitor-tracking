import { afterEach, describe, expect, it, vi } from "vitest";
import type { ConsentState, TrackedEvent } from "../../resources/js/consent.js";
import { createReplayBuffer, everyCategory, storageToClear, xsrfToken } from "../../resources/js/consent.js";
import { bannerText, consentTexts, consentTextsFor, listNames } from "../../resources/js/texts.js";

afterEach(() => vi.unstubAllGlobals());

function parties(overrides: Partial<ConsentState["parties"]>): ConsentState["parties"] {
    return { functional: [], statistics: [], marketing: [], ...overrides };
}

describe("consent helpers", () => {
    it("reads the XSRF token Laravel puts in a cookie", () => {
        vi.stubGlobal("document", { cookie: "a=1; XSRF-TOKEN=abc%3D; b=2" });

        expect(xsrfToken()).toBe("abc=");
    });

    it("gives every category the same answer", () => {
        expect(everyCategory(true)).toEqual({ functional: true, statistics: true, marketing: true });
    });
});

describe("texts", () => {
    it("picks the texts by language and falls back to Dutch", () => {
        expect(consentTextsFor("en-GB").acceptAll).toBe("Accept all");
        expect(consentTextsFor("de").acceptAll).toBe("Alle akzeptieren");
        expect(consentTextsFor("es_ES").acceptAll).toBe("Aceptar todo");
        expect(consentTextsFor("fr").acceptAll).toBe("Alles accepteren");
        expect(listNames(["Meta", "TikTok", "Klaviyo"], "en")).toBe("Meta, TikTok en Klaviyo");
    });

    it("has every word in every language", () => {
        const keys = Object.keys(consentTexts.nl).sort();

        for (const texts of Object.values(consentTexts)) {
            expect(Object.keys(texts).sort()).toEqual(keys);
            expect(Object.values(texts).every((text) => text !== "")).toBe(true);
        }
    });

    it("says in the banner only what the site does", () => {
        const texts = consentTextsFor("en");
        const own = { key: "own", name: "The shop" };

        expect(bannerText(parties({ statistics: [own] }), texts)).toBe(
            `${texts.bannerIntro} ${texts.bannerStatisticsOwn} ${texts.bannerEnd}`,
        );
        expect(bannerText(parties({ statistics: [own, { key: "clarity", name: "Clarity" }], marketing: [{ key: "meta", name: "Meta" }] }), texts)).toBe(
            `${texts.bannerIntro} ${texts.bannerStatisticsShared} ${texts.bannerMarketing} ${texts.bannerEnd}`,
        );
    });
});

describe("after a choice", () => {
    const allowed = (categories: Partial<Record<"functional" | "statistics" | "marketing", boolean>>) => ({ ...everyCategory(false), ...categories });
    const choice = (categories: Partial<Record<"functional" | "statistics" | "marketing", boolean>>) => ({ id: "a", given_at: null, categories: allowed(categories) });

    it("clears a withdrawn category and loads the page again", () => {
        expect(storageToClear(choice({ statistics: true, marketing: true }), allowed({ statistics: true }))).toEqual({ categories: ["marketing"], reload: true });
    });

    it("clears every refused category when the notice asked again, without loading the page", () => {
        expect(storageToClear(null, allowed({ statistics: true }))).toEqual({ categories: ["functional", "marketing"], reload: false });
    });

    it("clears nothing when nothing is withdrawn", () => {
        expect(storageToClear(choice({ marketing: true }), allowed({ statistics: true, marketing: true }))).toEqual({ categories: [], reload: false });
    });
});

describe("the events of a page", () => {
    const event = (eventId: string): TrackedEvent => ({ name: "view_item", eventId, valueInCents: undefined, currency: "EUR", items: [], searchTerm: undefined, properties: {} });

    it("forgets them when the visitor goes to another page, so a page visited again sends them once", () => {
        const buffer = createReplayBuffer();

        buffer.add("/product/1", event("first"));
        buffer.leaveFor("/cart", "/product/1");
        buffer.leaveFor("/product/1", "/cart");
        buffer.add("/product/1", event("second"));

        expect(buffer.eventsFor("/product/1").map((replayed) => replayed.eventId)).toEqual(["second"]);
    });

    it("keeps them on a reload of the same page", () => {
        const buffer = createReplayBuffer();

        buffer.add("/product/1", event("first"));
        buffer.leaveFor("/product/1", "/product/1");

        expect(buffer.eventsFor("/product/1")).toHaveLength(1);
    });
});
