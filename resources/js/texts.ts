/**
 * The words of the cookie notice and the cookie statement, per language: Dutch, English, German and
 * Spanish. The provider picks one by its locale prop and falls back to Dutch; its texts prop changes
 * single words, or fills in another language. The banner says one sentence per category that has
 * services, so it never claims what the site does not do.
 */
import type { ConsentState } from "./consent.js";

const nl = {
    bannerTitle: "Mogen we cookies gebruiken?",
    bannerIntro: "We gebruiken cookies om de website te laten werken.",
    bannerFunctional: "Met je toestemming laden we ook inhoud van andere diensten, zoals video's of kaarten.",
    bannerStatisticsOwn: "Met je toestemming bekijken we je bezoeken ook per persoon, alleen voor ons.",
    bannerStatisticsShared: "Met je toestemming meten wij en andere diensten hoe je de website gebruikt.",
    bannerMarketing: "Met je toestemming meten advertentiediensten welke advertenties werken.",
    bannerEnd: "Je past het altijd aan onderaan de pagina.",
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
    necessaryText: "Om de website te laten werken en je cookiekeuze te onthouden.",
    alwaysOn: "Altijd aan",
    functionalTitle: "Functioneel",
    functionalText: "Inhoud en hulpmiddelen van andere diensten die je op de website gebruikt, zoals video's, kaarten of een chat. Die diensten plaatsen daarvoor hun eigen cookies.",
    statisticsTitle: "Statistieken",
    statisticsText: "We zien per persoon welke pagina's je bekijkt en waar je vandaan komt. Zo verbeteren we de website.",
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
    youChose: "Je koos:",
    youChoseOn: "Je koos op {date}:",
    noChoiceYet: "Je hebt nog geen keuze gemaakt. Tot je kiest, staat alles uit waar toestemming voor nodig is.",
    alwaysOnChoice: "Noodzakelijk: altijd aan",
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
};

export type ConsentTexts = typeof nl;

export const consentTexts: Record<"nl" | "en" | "de" | "es", ConsentTexts> = {
    nl,
    en: {
        bannerTitle: "May we use cookies?",
        bannerIntro: "We use cookies to make the website work.",
        bannerFunctional: "With your consent we also load content from other services, such as videos or maps.",
        bannerStatisticsOwn: "With your consent we also look at your visits per person, for us only.",
        bannerStatisticsShared: "With your consent we and other services measure how you use the website.",
        bannerMarketing: "With your consent advertising services measure which ads work.",
        bannerEnd: "You can always change this at the bottom of the page.",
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
        necessaryText: "To make the website work and remember your cookie choice.",
        alwaysOn: "Always on",
        functionalTitle: "Functional",
        functionalText: "Content and tools of other services that you use on the website, such as videos, maps or a chat. Those services set their own cookies for this.",
        statisticsTitle: "Statistics",
        statisticsText: "We see per person which pages you view and where you come from. This helps us improve the website.",
        marketingTitle: "Marketing",
        marketingText: "Advertising and email services measure which ads and emails work, and show you ads that suit you. They get data about your visit for this.",
        with: "With",
        and: "and",
        whichCookies: "Which cookies and services exactly are listed in the",
        statementLinkInline: "cookie statement",
        consentId: "Your consent ID is",
        givenOn: "given on",
        settingsButton: "Cookie settings",
        yourChoiceTitle: "Your choice",
        youChose: "You chose:",
        youChoseOn: "You chose on {date}:",
        noChoiceYet: "You have not made a choice yet. Until you do, everything that needs consent is off.",
        alwaysOnChoice: "Necessary: always on",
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
    de: {
        bannerTitle: "Dürfen wir Cookies verwenden?",
        bannerIntro: "Wir verwenden Cookies, damit die Website funktioniert.",
        bannerFunctional: "Mit deiner Einwilligung laden wir auch Inhalte anderer Dienste, etwa Videos oder Karten.",
        bannerStatisticsOwn: "Mit deiner Einwilligung sehen wir uns deine Besuche auch einzeln an, nur für uns.",
        bannerStatisticsShared: "Mit deiner Einwilligung messen wir und andere Dienste, wie du die Website nutzt.",
        bannerMarketing: "Mit deiner Einwilligung messen Werbedienste, welche Anzeigen wirken.",
        bannerEnd: "Du kannst das jederzeit unten auf der Seite ändern.",
        statementLink: "Cookie-Erklärung",
        customize: "Anpassen",
        acceptAll: "Alle akzeptieren",
        rejectAll: "Alle ablehnen",
        saveChoice: "Auswahl speichern",
        saveFailed: "Das Speichern hat nicht geklappt. Bitte versuche es noch einmal.",
        settingsTitle: "Cookie-Einstellungen",
        settingsText: "Entscheide selbst, was für dich in Ordnung ist. Alles ist aus, bis du es einschaltest, und du kannst es jederzeit über die Schaltfläche Cookie-Einstellungen unten auf jeder Seite ändern.",
        close: "Schließen",
        necessaryTitle: "Notwendig",
        necessaryText: "Damit die Website funktioniert und sich deine Cookie-Auswahl merkt.",
        alwaysOn: "Immer an",
        functionalTitle: "Funktional",
        functionalText: "Inhalte und Werkzeuge anderer Dienste, die du auf der Website nutzt, etwa Videos, Karten oder ein Chat. Diese Dienste setzen dafür eigene Cookies.",
        statisticsTitle: "Statistiken",
        statisticsText: "Wir sehen einzeln, welche Seiten du ansiehst und woher du kommst. So verbessern wir die Website.",
        marketingTitle: "Marketing",
        marketingText: "Werbe- und E-Mail-Dienste messen, welche Anzeigen und E-Mails wirken, und zeigen dir passende Werbung. Dafür erhalten sie Daten über deinen Besuch.",
        with: "Mit",
        and: "und",
        whichCookies: "Welche Cookies und Dienste genau, steht in der",
        statementLinkInline: "Cookie-Erklärung",
        consentId: "Deine Einwilligungs-ID ist",
        givenOn: "erteilt am",
        settingsButton: "Cookie-Einstellungen",
        yourChoiceTitle: "Deine Auswahl",
        youChose: "Deine Auswahl:",
        youChoseOn: "Deine Auswahl vom {date}:",
        noChoiceYet: "Du hast noch keine Auswahl getroffen. Bis dahin ist alles aus, wofür eine Einwilligung nötig ist.",
        alwaysOnChoice: "Notwendig: immer an",
        allowed: "an",
        refused: "aus",
        consentIdLabel: "Einwilligungs-ID",
        noServices: "Derzeit keine Dienste.",
        changeChoice: "Auswahl ändern",
        allCookiesTitle: "Alle Cookies im Überblick",
        allCookiesText: "Nach Art: wer das Cookie setzt, wofür und wie lange es bleibt. Cookies anderer Dienste liegen manchmal auf deren eigener Domain; die löschst du in deinem Browser.",
        needsConsent: "Nur mit Einwilligung",
        noConsentNeeded: "Keine Einwilligung nötig",
        name: "Name",
        purpose: "Wofür",
        duration: "Gespeichert",
        privacyPolicy: "Datenschutzerklärung",
        dateLocale: "de-DE",
    },
    es: {
        bannerTitle: "¿Podemos usar cookies?",
        bannerIntro: "Usamos cookies para que la web funcione.",
        bannerFunctional: "Con tu consentimiento, también cargamos contenido de otros servicios, como vídeos o mapas.",
        bannerStatisticsOwn: "Con tu consentimiento, también vemos tus visitas de forma individual, solo para nosotros.",
        bannerStatisticsShared: "Con tu consentimiento, nosotros y otros servicios medimos cómo usas la web.",
        bannerMarketing: "Con tu consentimiento, los servicios de publicidad miden qué anuncios funcionan.",
        bannerEnd: "Puedes cambiarlo cuando quieras al final de la página.",
        statementLink: "Política de cookies",
        customize: "Personalizar",
        acceptAll: "Aceptar todo",
        rejectAll: "Rechazar todo",
        saveChoice: "Guardar elección",
        saveFailed: "No se ha podido guardar. Inténtalo de nuevo.",
        settingsTitle: "Configuración de cookies",
        settingsText: "Elige lo que te parezca bien. Todo está desactivado hasta que lo actives, y puedes cambiarlo cuando quieras con el botón Configuración de cookies al final de cada página.",
        close: "Cerrar",
        necessaryTitle: "Necesarias",
        necessaryText: "Para que la web funcione y recuerde tu elección de cookies.",
        alwaysOn: "Siempre activas",
        functionalTitle: "Funcionales",
        functionalText: "Contenido y herramientas de otros servicios que usas en la web, como vídeos, mapas o un chat. Esos servicios ponen sus propias cookies para ello.",
        statisticsTitle: "Estadísticas",
        statisticsText: "Vemos de forma individual qué páginas visitas y de dónde vienes. Así mejoramos la web.",
        marketingTitle: "Marketing",
        marketingText: "Los servicios de publicidad y de correo miden qué anuncios y correos funcionan, y te muestran anuncios que encajan contigo. Para ello reciben datos sobre tu visita.",
        with: "Con",
        and: "y",
        whichCookies: "Qué cookies y servicios exactamente, lo encontrarás en la",
        statementLinkInline: "política de cookies",
        consentId: "Tu ID de consentimiento es",
        givenOn: "dado el",
        settingsButton: "Configuración de cookies",
        yourChoiceTitle: "Tu elección",
        youChose: "Elegiste:",
        youChoseOn: "Elegiste el {date}:",
        noChoiceYet: "Aún no has elegido. Hasta entonces, todo lo que necesita consentimiento está desactivado.",
        alwaysOnChoice: "Necesarias: siempre activas",
        allowed: "sí",
        refused: "no",
        consentIdLabel: "ID de consentimiento",
        noServices: "Ahora no hay servicios.",
        changeChoice: "Cambiar elección",
        allCookiesTitle: "Todas las cookies",
        allCookiesText: "Por tipo: quién pone la cookie, para qué y cuánto tiempo se guarda. Las cookies de otros servicios a veces están en su propio dominio; esas las borras en tu navegador.",
        needsConsent: "Solo con consentimiento",
        noConsentNeeded: "No necesita consentimiento",
        name: "Nombre",
        purpose: "Para qué",
        duration: "Se guarda",
        privacyPolicy: "política de privacidad",
        dateLocale: "es-ES",
    },
};

export function consentTextsFor(locale: string | undefined): ConsentTexts {
    const language = (locale ?? "nl").slice(0, 2).toLowerCase();

    return language in consentTexts ? consentTexts[language as keyof typeof consentTexts] : consentTexts.nl;
}

/**
 * What the banner says: what the cookies are for, and one sentence per category that has parties.
 * Statistics are "for us only" while only the site itself is there; with another service it says
 * so.
 */
export function bannerText(parties: ConsentState["parties"], texts: ConsentTexts): string {
    const sentences = [texts.bannerIntro];

    if (parties.functional.length > 0) {
        sentences.push(texts.bannerFunctional);
    }

    if (parties.statistics.length > 0) {
        sentences.push(parties.statistics.every((party) => party.key === "own") ? texts.bannerStatisticsOwn : texts.bannerStatisticsShared);
    }

    if (parties.marketing.length > 0) {
        sentences.push(texts.bannerMarketing);
    }

    sentences.push(texts.bannerEnd);

    return sentences.join(" ");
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
