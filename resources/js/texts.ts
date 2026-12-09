/**
 * The words of the cookie notice and the cookie statement, per language. The provider picks one by
 * its locale prop and falls back to Dutch; its texts prop changes single words, or fills in another
 * language.
 */
export const consentTexts = {
    nl: {
        bannerTitle: "Mogen we cookies gebruiken?",
        bannerText: "We gebruiken cookies om de website te laten werken. Met je toestemming bekijken we ook je bezoeken per persoon, alleen voor ons",
        bannerMarketing: ", en meten advertentiediensten welke advertenties werken",
        bannerEnd: ". Je past het altijd aan onderaan de pagina.",
        statementLink: "Cookieverklaring",
        customize: "Aanpassen",
        acceptAll: "Alles accepteren",
        rejectAll: "Alles weigeren",
        saveChoice: "Keuze opslaan",
        saveFailed: "Opslaan lukte niet. Probeer het nog eens.",
        settingsTitle: "Cookie-instellingen",
        settingsText: "Kies zelf wat je goed vindt. Alles staat uit tot je het aanzet, en je past het altijd aan met de knop Cookie-instellingen onderaan elke pagina.",
        close: "Sluiten",
        necessaryTitle: "Noodzakelijk",
        necessaryText: "Om de website te laten werken en je cookiekeuze te onthouden. En om bezoeken te tellen, alleen in totalen.",
        alwaysOn: "Altijd aan",
        statisticsTitle: "Statistieken",
        statisticsText: "We zien per persoon welke pagina's je bekijkt en waar je vandaan komt, en koppelen dat aan je account als je inlogt. Zo helpen we je beter. Onze eigen statistieken delen we met niemand.",
        marketingTitle: "Marketing",
        marketingText: "Advertentie- en e-maildiensten meten welke advertenties en mails werken, en laten je advertenties zien die bij je passen. Ze krijgen daarvoor gegevens over je bezoek.",
        with: "Met",
        and: "en",
        whichCookies: "Welke cookies en diensten precies, staat in de",
        statementLinkInline: "cookieverklaring",
        consentId: "Je toestemmings-ID is",
        givenOn: "gegeven op",
        settingsButton: "Cookie-instellingen",
        yourChoiceTitle: "Jouw keuze",
        youChose: "Je koos",
        on: "op",
        noChoiceYet: "Je hebt nog geen keuze gemaakt. Tot je kiest, staan statistieken per persoon en marketing uit.",
        alwaysOnChoice: "Noodzakelijk en statistieken in totalen: altijd aan",
        statisticsChoice: "Statistieken per persoon",
        marketingChoice: "Marketing",
        allowed: "aan",
        refused: "uit",
        consentIdLabel: "Toestemmings-ID",
        noServices: "Nu geen diensten.",
        changeChoice: "Keuze aanpassen",
        allCookiesTitle: "Alle cookies op een rij",
        allCookiesText: "Per soort: wie de cookie plaatst, waarvoor en hoe lang hij blijft. Cookies van andere diensten staan soms op hun eigen domein; die verwijder je in je browser.",
        needsConsent: "Alleen met toestemming",
        noConsentNeeded: "Geen toestemming nodig",
        name: "Naam",
        purpose: "Waarvoor",
        duration: "Bewaard",
        privacyPolicy: "privacybeleid",
        dateLocale: "nl-NL",
    },
    en: {
        bannerTitle: "May we use cookies?",
        bannerText: "We use cookies to make the website work. With your consent we also look at your visits per person, for us only",
        bannerMarketing: ", and advertising services measure which ads work",
        bannerEnd: ". You can always change this at the bottom of the page.",
        statementLink: "Cookie statement",
        customize: "Customise",
        acceptAll: "Accept all",
        rejectAll: "Reject all",
        saveChoice: "Save choice",
        saveFailed: "Saving did not work. Please try again.",
        settingsTitle: "Cookie settings",
        settingsText: "Choose what you are comfortable with. Everything is off until you turn it on, and you can always change it with the Cookie settings button at the bottom of every page.",
        close: "Close",
        necessaryTitle: "Necessary",
        necessaryText: "To make the website work and remember your cookie choice. And to count visits, in totals only.",
        alwaysOn: "Always on",
        statisticsTitle: "Statistics",
        statisticsText: "We see per person which pages you view and where you come from, and link this to your account when you log in. This helps us help you. We share our own statistics with no one.",
        marketingTitle: "Marketing",
        marketingText: "Advertising and email services measure which ads and emails work, and show you ads that suit you. They get data about your visit for this.",
        with: "With",
        and: "and",
        whichCookies: "Which cookies and services exactly is in the",
        statementLinkInline: "cookie statement",
        consentId: "Your consent ID is",
        givenOn: "given on",
        settingsButton: "Cookie settings",
        yourChoiceTitle: "Your choice",
        youChose: "You chose",
        on: "on",
        noChoiceYet: "You have not made a choice yet. Until you choose, statistics per person and marketing are off.",
        alwaysOnChoice: "Necessary and statistics in totals: always on",
        statisticsChoice: "Statistics per person",
        marketingChoice: "Marketing",
        allowed: "on",
        refused: "off",
        consentIdLabel: "Consent ID",
        noServices: "No services at the moment.",
        changeChoice: "Change choice",
        allCookiesTitle: "All cookies at a glance",
        allCookiesText: "Per kind: who sets the cookie, what for and how long it stays. Cookies of other services are sometimes on their own domain; you remove those in your browser.",
        needsConsent: "Only with consent",
        noConsentNeeded: "No consent needed",
        name: "Name",
        purpose: "What for",
        duration: "Kept",
        privacyPolicy: "privacy policy",
        dateLocale: "en-GB",
    },
};

export type ConsentTexts = (typeof consentTexts)["nl"];

export function consentTextsFor(locale: string | undefined): ConsentTexts {
    const language = (locale ?? "nl").slice(0, 2) as keyof typeof consentTexts;

    return consentTexts[language] ?? consentTexts.nl;
}

/** "Meta, TikTok en Klaviyo". */
export function listNames(names: string[], and: string): string {
    return names.length <= 1 ? (names[0] ?? "") : `${names.slice(0, -1).join(", ")} ${and} ${names.at(-1)}`;
}

export function formatConsentDate(value: string | null, texts: ConsentTexts): string | null {
    return value
        ? new Intl.DateTimeFormat(texts.dateLocale, { day: "numeric", month: "long", year: "numeric" }).format(new Date(value))
        : null;
}
