import { Button } from "@/components/ui/button";
import { formatConsentDate } from "@/lib/consent-texts";
import { useCookieConsent } from "@/components/cookie-consent-provider";

/** A cookie or storage key (StoredItem on the server). */
export type CookieStatementItem = {
    name: string;
    purpose: string;
    duration: string;
    /** cookie, local_storage, session_storage or indexed_db. */
    kind: string;
    /** The kind in the language of the request. */
    kind_label: string;
};

export type CookieStatementParty = {
    key: string;
    name: string;
    company: string;
    location: string;
    purpose: string;
    privacy_url: string | null;
    items: CookieStatementItem[];
    note: string | null;
};

/** A category of the cookie statement (CookieStatement::categories() on the server). */
export type CookieStatementCategory = {
    key: string;
    title: string;
    description: string;
    /** Whether it needs consent. */
    consent: boolean;
    parties: CookieStatementParty[];
};

/**
 * The part of the cookie statement that comes from the site itself: the choice of the visitor with
 * the way to change it, and every cookie per category and service, from the services that are on.
 * Pass it CookieStatement::categories() from the controller of the page.
 */
export function CookieStatement({ categories }: { categories: CookieStatementCategory[] }) {
    const { texts } = useCookieConsent();

    return (
        <div className="space-y-10">
            <YourChoice />

            <section aria-labelledby="all-cookies" className="space-y-6">
                <div className="space-y-2">
                    <h2 id="all-cookies" className="text-2xl font-semibold">
                        {texts.allCookiesTitle}
                    </h2>
                    <p className="text-muted-foreground">{texts.allCookiesText}</p>
                </div>

                {categories.map((category) => (
                    <section key={category.key} aria-labelledby={`cookies-${category.key}`} className="space-y-3">
                        <h3 id={`cookies-${category.key}`} className="flex flex-wrap items-center gap-x-3 gap-y-1 text-lg font-semibold">
                            {category.title}
                            <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground">
                                {category.consent ? texts.needsConsent : texts.noConsentNeeded}
                            </span>
                        </h3>
                        <p>{category.description}</p>

                        {category.parties.length === 0 ? (
                            <p className="text-muted-foreground">{texts.noServices}</p>
                        ) : (
                            category.parties.map((party) => <PartyDetails key={`${category.key}-${party.key}`} party={party} />)
                        )}
                    </section>
                ))}
            </section>
        </div>
    );
}

function YourChoice() {
    const { choice, openSettings, texts } = useCookieConsent();
    const givenAt = formatConsentDate(choice?.given_at ?? null, texts);

    return (
        <section aria-labelledby="your-choice" className="space-y-3">
            <h2 id="your-choice" className="text-2xl font-semibold">
                {texts.yourChoiceTitle}
            </h2>
            {choice ? (
                <>
                    <p>
                        {texts.youChose}
                        {givenAt && ` ${texts.on} ${givenAt}`}:
                    </p>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>{texts.alwaysOnChoice}</li>
                        <li>
                            {texts.statisticsChoice}: <strong>{choice.statistics ? texts.allowed : texts.refused}</strong>
                        </li>
                        <li>
                            {texts.marketingChoice}: <strong>{choice.marketing ? texts.allowed : texts.refused}</strong>
                        </li>
                    </ul>
                    {choice.id && (
                        <p className="text-sm text-muted-foreground">
                            {texts.consentIdLabel}: <span className="font-mono text-xs break-all text-foreground">{choice.id}</span>
                        </p>
                    )}
                </>
            ) : (
                <p>{texts.noChoiceYet}</p>
            )}
            <Button type="button" onClick={openSettings}>
                {choice ? texts.changeChoice : texts.settingsButton}
            </Button>
        </section>
    );
}

function PartyDetails({ party }: { party: CookieStatementParty }) {
    const { texts } = useCookieConsent();

    return (
        <div className="rounded-md border bg-muted/40 px-4 py-3.5">
            <p className="font-semibold">{party.name}</p>
            <p className="mt-0.5 text-sm text-muted-foreground">
                {party.company} · {party.location}
                {party.privacy_url && (
                    <>
                        {" · "}
                        <a
                            href={party.privacy_url}
                            rel="noopener noreferrer"
                            target={party.privacy_url.startsWith("/") ? undefined : "_blank"}
                            className="underline underline-offset-4"
                        >
                            {texts.privacyPolicy}
                        </a>
                    </>
                )}
            </p>
            <p className="mt-2 text-sm">{party.purpose}</p>
            {party.note && <p className="mt-2 text-sm text-muted-foreground">{party.note}</p>}
            {party.items.length > 0 && (
                <div className="mt-3 overflow-x-auto rounded-md border bg-background">
                    <table className="w-full text-sm">
                        <thead className="text-left">
                            <tr className="border-b">
                                <th scope="col" className="px-3 py-2 font-medium">
                                    {texts.name}
                                </th>
                                <th scope="col" className="px-3 py-2 font-medium">
                                    {texts.purpose}
                                </th>
                                <th scope="col" className="px-3 py-2 font-medium">
                                    {texts.duration}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {party.items.map((item) => (
                                <tr key={item.name}>
                                    <td className="px-3 py-2 align-top font-mono text-xs whitespace-nowrap">
                                        {item.name}
                                        {item.kind !== "cookie" && (
                                            <span className="block font-sans text-xs text-muted-foreground">{item.kind_label}</span>
                                        )}
                                    </td>
                                    <td className="px-3 py-2 align-top">{item.purpose}</td>
                                    <td className="px-3 py-2 align-top whitespace-nowrap">{item.duration}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}
