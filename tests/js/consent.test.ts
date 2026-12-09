import { afterEach, describe, expect, it, vi } from "vitest";
import { xsrfToken } from "../../resources/js/consent.js";
import { consentTextsFor, listNames } from "../../resources/js/texts.js";

afterEach(() => vi.unstubAllGlobals());

describe("consent helpers", () => {
    it("reads the XSRF token Laravel puts in a cookie", () => {
        vi.stubGlobal("document", { cookie: "a=1; XSRF-TOKEN=abc%3D; b=2" });

        expect(xsrfToken()).toBe("abc=");
    });

    it("picks the texts by language and falls back to Dutch", () => {
        expect(consentTextsFor("en-GB").acceptAll).toBe("Accept all");
        expect(consentTextsFor("fr").acceptAll).toBe("Alles accepteren");
        expect(listNames(["Meta", "TikTok", "Klaviyo"], "en")).toBe("Meta, TikTok en Klaviyo");
    });
});
