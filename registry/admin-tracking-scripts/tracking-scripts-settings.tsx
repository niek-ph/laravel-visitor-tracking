import type { FormEvent } from "react";
import { useForm } from "@inertiajs/react";
import { Info, Lock } from "lucide-react";
import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { TrackingScriptIdentifierDialog } from "@/components/tracking-script-identifier-dialog";
import type { TrackingScriptItem, TrackingScriptsPageProps, TrackingScriptToggles } from "@niek-ph/laravel-visitor-tracking";

/**
 * "Scripts en pixels": per service whether it is on, measures events and gets the visitor id, and its
 * id. Render it in the page of visitor-tracking.consent.admin.page, inside the admin layout of the site:
 *
 *     export default function ScriptsPage(props: TrackingScriptsPageProps) {
 *         return <TrackingScriptsSettings {...props} />;
 *     }
 */
export function TrackingScriptsSettings({ scripts, canChangeIdentifiers, updateUrl }: TrackingScriptsPageProps) {
    const form = useForm<{ scripts: Record<string, TrackingScriptToggles> }>({
        scripts: Object.fromEntries(
            scripts.map((script) => [
                script.key,
                { enabled: script.enabled, tracks_events: script.tracks_events, links_visitors: script.links_visitors },
            ]),
        ),
    });

    const setToggle = (key: string, toggle: keyof TrackingScriptToggles, value: boolean) => {
        form.setData("scripts", { ...form.data.scripts, [key]: { ...form.data.scripts[key], [toggle]: value } });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.put(updateUrl, { preserveScroll: true, onSuccess: () => form.setDefaults() });
    };

    return (
        <div className="space-y-6">
            <div className="space-y-1">
                <h2 className="text-xl font-semibold">Scripts en pixels</h2>
                <p className="text-sm text-muted-foreground">
                    Zet de scripts van de website aan of uit, en kies per tool wat hij meet en of hij de bezoeker-ID krijgt. Een wijziging
                    geldt bij het volgende bezoek.
                </p>
            </div>

            <Alert>
                <Info />
                <AlertTitle>Wat is de bezoeker-ID?</AlertTitle>
                <AlertDescription>
                    Een vaste code per bezoeker, gemaakt uit onze eigen bezoekerscookie. Er zit geen naam, e-mail of klantnummer in, en
                    buiten de website kan niemand hem terugrekenen. Een tool krijgt hem alleen als de bezoeker daar in de cookiemelding
                    toestemming voor geeft.
                </AlertDescription>
            </Alert>

            <form onSubmit={submit} className="space-y-6">
                <ul className="@container divide-y rounded-lg border bg-card">
                    {scripts.map((script) => (
                        <ScriptRow
                            key={script.key}
                            script={script}
                            toggles={form.data.scripts[script.key]}
                            onToggle={(toggle, value) => setToggle(script.key, toggle, value)}
                            canChangeIdentifier={canChangeIdentifiers}
                        />
                    ))}
                </ul>

                <Button type="submit" disabled={form.processing || !form.isDirty}>
                    Opslaan
                </Button>
            </form>
        </div>
    );
}

function ScriptRow({
    script,
    toggles,
    onToggle,
    canChangeIdentifier,
}: {
    script: TrackingScriptItem;
    toggles: TrackingScriptToggles;
    onToggle: (toggle: keyof TrackingScriptToggles, value: boolean) => void;
    canChangeIdentifier: boolean;
}) {
    const prefix = `script-${script.key}`;

    return (
        <li className="space-y-4 px-4 py-4">
            <div className="flex flex-col gap-3 @lg:flex-row @lg:items-start @lg:justify-between">
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h3 className="font-medium">{script.label}</h3>
                        <StatusBadge script={script} />
                    </div>
                    <p className="text-sm text-muted-foreground">{script.description}</p>
                </div>

                <ToggleField id={`${prefix}-enabled`} label="Aan" checked={toggles.enabled} onChange={(value) => onToggle("enabled", value)} />
            </div>

            <div className="flex flex-col gap-2 rounded-md bg-muted/40 px-3 py-2.5 text-sm @lg:flex-row @lg:items-center @lg:justify-between">
                <div className="min-w-0 space-y-0.5">
                    <p>
                        <span className="text-muted-foreground">{script.identifier_label}: </span>
                        <span className="font-mono break-all">{script.identifier ?? "Niet ingesteld"}</span>
                    </p>
                    <p className="text-xs text-muted-foreground">
                        <IdentifierSource script={script} />
                    </p>
                </div>

                {canChangeIdentifier ? (
                    <TrackingScriptIdentifierDialog script={script} />
                ) : (
                    <p className="flex shrink-0 items-center gap-1.5 text-xs text-muted-foreground">
                        <Lock aria-hidden="true" className="size-3.5" />
                        Alleen een super admin wijzigt de ID
                    </p>
                )}
            </div>

            {(script.supports_events || script.supports_visitor_linking) && (
                <div className="grid gap-4">
                    {script.supports_events && (
                        <ToggleField
                            id={`${prefix}-events`}
                            label="Events meten"
                            description={script.events_description ?? undefined}
                            checked={toggles.enabled && toggles.tracks_events}
                            disabled={!toggles.enabled}
                            onChange={(value) => onToggle("tracks_events", value)}
                        />
                    )}
                    {script.supports_visitor_linking && (
                        <ToggleField
                            id={`${prefix}-link`}
                            label="Bezoeker-ID meesturen"
                            description={script.visitor_linking_description ?? undefined}
                            checked={toggles.enabled && toggles.links_visitors}
                            disabled={!toggles.enabled}
                            onChange={(value) => onToggle("links_visitors", value)}
                        />
                    )}
                </div>
            )}
        </li>
    );
}

function ToggleField({
    id,
    label,
    description,
    checked,
    disabled = false,
    onChange,
}: {
    id: string;
    label: string;
    description?: string;
    checked: boolean;
    disabled?: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <div className="flex max-w-prose items-start gap-3">
            <Switch
                id={id}
                checked={checked}
                disabled={disabled}
                onCheckedChange={onChange}
                aria-describedby={description ? `${id}-description` : undefined}
                className="mt-0.5"
            />
            <div className="space-y-0.5">
                <Label htmlFor={id} className="font-medium">
                    {label}
                </Label>
                {description && (
                    <p id={`${id}-description`} className="text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
        </div>
    );
}

function StatusBadge({ script }: { script: TrackingScriptItem }) {
    if (script.loads) {
        return <Badge variant="secondary">Actief</Badge>;
    }

    return <Badge variant="outline">{script.enabled ? "Geen ID" : "Uit"}</Badge>;
}

function IdentifierSource({ script }: { script: TrackingScriptItem }) {
    const changed = script.identifier_changed;

    if (!changed) {
        return <>Uit de serverinstellingen</>;
    }

    const at = changed.at
        ? new Intl.DateTimeFormat("nl-NL", { dateStyle: "medium", timeStyle: "short" }).format(new Date(changed.at))
        : null;

    return (
        <>
            Gewijzigd door {changed.by ?? "een verwijderde gebruiker"}
            {at && ` op ${at}`}
            {changed.previous && (
                <>
                    , was <span className="font-mono break-all">{changed.previous}</span>
                </>
            )}
        </>
    );
}
