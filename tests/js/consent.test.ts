import { afterEach, describe, expect, it, vi } from "vitest";
import type { ConsentState } from "../../resources/js/consent.js";
import { everyCategory, xsrfToken } from "../../resources/js/consent.js";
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
