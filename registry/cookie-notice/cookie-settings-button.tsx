import { cn } from "@/lib/utils";
import { useCookieConsent } from "@/components/cookie-consent-provider";

/**
 * "Cookie settings" for the footer: changing or withdrawing consent is as easy as giving it.
 */
export function CookieSettingsButton({ className }: { className?: string }) {
    const { openSettings, texts } = useCookieConsent();

    return (
        <button
            type="button"
            onClick={openSettings}
            className={cn("bg-transparent text-sm underline-offset-4 hover:underline", className)}
        >
            {texts.settingsButton}
        </button>
    );
}
