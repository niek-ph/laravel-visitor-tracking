import { Link } from "@inertiajs/react";
import { ChevronRight, Lock } from "lucide-react";
import { useId, useState } from "react";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Switch } from "@/components/ui/switch";
import type { ConsentCategories, ConsentCategory, ConsentMethod } from "@/lib/consent";
import { formatConsentDate, listNames } from "@/lib/consent-texts";
import { useCookieConsent } from "@/components/cookie-consent-provider";

/**
 * The cookie notice. Until a choice it sits at the bottom of every page without blocking it, with
 * "Customise" next to "Accept all". "Customise" and the button in the footer
 * (CookieSettingsButton) open the settings, where "Reject all" is. A category without services is
 * not asked.
 */
export function CookieNotice() {
    const { choice } = useCookieConsent();

    return (
        <>
            {!choice && <CookieBanner />}
            <CookieSettingsDialog />
        </>
    );
}

function CookieBanner() {
    const { parties, save, saving, failed, openSettings, statementUrl, texts } = useCookieConsent();
    const titleId = useId();

    return (
        <section
            aria-labelledby={titleId}
            className="fixed inset-x-3 bottom-3 z-40 rounded-lg border bg-background p-4 text-foreground shadow-lg duration-300 animate-in fade-in-0 slide-in-from-bottom-4 motion-reduce:animate-none sm:right-auto sm:bottom-5 sm:left-5 sm:w-[min(440px,calc(100vw-40px))] sm:p-6"
        >
            <h2 id={titleId} className="text-lg leading-tight font-semibold">
                {texts.bannerTitle}
            </h2>
            <p className="mt-2 text-sm text-pretty text-muted-foreground">
                {texts.bannerText}
                {parties.marketing.length > 0 && texts.bannerMarketing}
                {texts.bannerEnd}{" "}
                <Link href={statementUrl} className="font-medium text-foreground underline underline-offset-4">
                    {texts.statementLink}
                </Link>
            </p>

            {failed && (
                <p role="alert" className="mt-3 text-sm text-destructive">
                    {texts.saveFailed}
                </p>
            )}

            <div className="mt-4 grid grid-cols-2 gap-2">
                <Button type="button" variant="outline" disabled={saving} onClick={openSettings}>
                    {texts.customize}
                    <ChevronRight aria-hidden="true" />
                </Button>
                <Button type="button" disabled={saving} onClick={() => save({ statistics: true, marketing: true }, "accept_all")}>
                    {texts.acceptAll}
                </Button>
            </div>
        </section>
    );
}

function CookieSettingsDialog() {
    const { settingsOpen, closeSettings, allowed } = useCookieConsent();

    return (
        <Dialog open={settingsOpen} onOpenChange={(open) => !open && closeSettings()}>
            <DialogContent className="max-h-[min(calc(100dvh-32px),760px)] overflow-y-auto sm:max-w-[560px]">
                {/* Fresh switches every time it opens: what counts now. */}
                {settingsOpen && <CookieSettingsForm initial={allowed} />}
            </DialogContent>
        </Dialog>
    );
}

function CookieSettingsForm({ initial }: { initial: ConsentCategories }) {
    const { parties, save, saving, failed, choice, statementUrl, texts } = useCookieConsent();
    const [selected, setSelected] = useState<ConsentCategories>(initial);
    const givenAt = formatConsentDate(choice?.given_at ?? null, texts);
    const categories: { key: ConsentCategory; title: string; text: string }[] = [
        { key: "statistics", title: texts.statisticsTitle, text: texts.statisticsText },
        { key: "marketing", title: texts.marketingTitle, text: texts.marketingText },
    ];

    function submit(next: ConsentCategories, method: ConsentMethod) {
        setSelected(next);
        void save(next, method);
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>{texts.settingsTitle}</DialogTitle>
                <DialogDescription>{texts.settingsText}</DialogDescription>
            </DialogHeader>

            <ul className="divide-y border-y">
                <li className="flex items-start justify-between gap-4 py-4">
                    <div>
                        <p className="font-medium">{texts.necessaryTitle}</p>
                        <p className="mt-0.5 text-sm text-pretty text-muted-foreground">{texts.necessaryText}</p>
                    </div>
                    <span className="inline-flex flex-none items-center gap-1.5 text-sm font-medium text-muted-foreground">
                        <Lock aria-hidden="true" className="size-3.5" />
                        {texts.alwaysOn}
                    </span>
                </li>
                {categories
                    .filter((category) => parties[category.key].length > 0)
                    .map((category) => (
                        <ConsentSwitchRow
                            key={category.key}
                            title={category.title}
                            text={category.text}
                            services={listNames(
                                parties[category.key].map((party) => party.name),
                                texts.and,
                            )}
                            on={selected[category.key]}
                            onToggle={(on) => setSelected((current) => ({ ...current, [category.key]: on }))}
                        />
                    ))}
            </ul>

            {failed && (
                <p role="alert" className="text-sm text-destructive">
                    {texts.saveFailed}
                </p>
            )}

            <div className="grid gap-2">
                <Button type="button" disabled={saving} onClick={() => submit(selected, "custom")}>
                    {texts.saveChoice}
                </Button>
                <div className="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={saving}
                        onClick={() => submit({ statistics: false, marketing: false }, "reject_all")}
                    >
                        {texts.rejectAll}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={saving}
                        onClick={() => submit({ statistics: true, marketing: true }, "accept_all")}
                    >
                        {texts.acceptAll}
                    </Button>
                </div>
            </div>

            <p className="text-sm text-muted-foreground">
                {texts.whichCookies}{" "}
                <Link href={statementUrl} className="font-medium text-foreground underline underline-offset-4">
                    {texts.statementLinkInline}
                </Link>
                .
                {choice?.id && (
                    <>
                        {" "}
                        {texts.consentId} <span className="font-mono text-xs break-all text-foreground">{choice.id}</span>
                        {givenAt && `, ${texts.givenOn} ${givenAt}`}.
                    </>
                )}
            </p>
        </>
    );
}

function ConsentSwitchRow({
    title,
    text,
    services,
    on,
    onToggle,
}: {
    title: string;
    text: string;
    services: string;
    on: boolean;
    onToggle: (on: boolean) => void;
}) {
    const { texts } = useCookieConsent();
    const id = useId();

    return (
        <li className="flex items-start justify-between gap-4 py-4">
            <div>
                <label htmlFor={id} className="font-medium">
                    {title}
                </label>
                <p id={`${id}-hint`} className="mt-0.5 text-sm text-pretty text-muted-foreground">
                    {text}
                    {services !== "" && (
                        <span className="mt-1 block text-foreground">
                            {texts.with}: {services}
                        </span>
                    )}
                </p>
            </div>
            <Switch id={id} checked={on} onCheckedChange={onToggle} aria-describedby={`${id}-hint`} className="mt-1" />
        </li>
    );
}
