import type { FormEvent } from "react";
import { useState } from "react";
import { useForm } from "@inertiajs/react";
import { TriangleAlert } from "lucide-react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import type { TrackingScriptItem } from "@niek-ph/laravel-visitor-tracking";

type FormData = {
    identifier: string;
    identifier_confirmation: string;
    password: string;
};

/**
 * Changing the id of a script, for those who pass the gate. Confirmed twice: first the new id typed again,
 * then a summary of old and new with the password. The server checks both as well.
 */
export function ScriptIdentifierDialog({
    script,
}: {
    script: TrackingScriptItem;
}) {
    const [open, setOpen] = useState(false);
    const [step, setStep] = useState<"identifier" | "confirm">("identifier");
    const form = useForm<FormData>({
        identifier: "",
        identifier_confirmation: "",
        password: "",
    });

    const identifier = form.data.identifier.trim();
    const repeated = form.data.identifier_confirmation.trim();
    const mismatch =
        identifier !== "" && repeated !== "" && identifier !== repeated;
    const unchanged = identifier !== "" && identifier === script.identifier;
    const canContinue =
        identifier !== "" && identifier === repeated && !unchanged;
    const prefix = `identifier-${script.key}`;

    const changeOpen = (value: boolean) => {
        setOpen(value);

        if (!value) {
            form.reset();
            form.clearErrors();
            setStep("identifier");
        }
    };

    // The dialog sits inside the form of the page in the React tree, and React events bubble
    // through the portal: without this, submitting here also saves the switches of the page.
    const next = (event: FormEvent) => {
        event.preventDefault();
        event.stopPropagation();

        if (canContinue) {
            setStep("confirm");
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        event.stopPropagation();

        form.put(script.identifier_url, {
                preserveScroll: true,
                onSuccess: () => changeOpen(false),
                onError: (errors) => {
                    form.reset("password");

                    if (errors.identifier || errors.identifier_confirmation) {
                        setStep("identifier");
                    }
                },
            });
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="shrink-0 self-start @lg:self-center"
                >
                    Wijzigen
                </Button>
            </DialogTrigger>
            <DialogContent>
                {step === "identifier" ? (
                    <form onSubmit={next} className="grid gap-6">
                        <DialogHeader>
                            <DialogTitle>
                                {script.identifier_label} van {script.label}{" "}
                                wijzigen
                            </DialogTitle>
                            <DialogDescription>
                                Alle metingen van de website gaan naar het
                                account bij deze ID. Kopieer hem uit{" "}
                                {script.label} en vul hem twee keer in.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-new`}>
                                Nieuwe {script.identifier_label}
                            </Label>
                            <Input
                                id={`${prefix}-new`}
                                value={form.data.identifier}
                                onChange={(event) =>
                                    form.setData(
                                        "identifier",
                                        event.target.value,
                                    )
                                }
                                placeholder={script.identifier_example}
                                autoComplete="off"
                                spellCheck={false}
                                className="font-mono"
                                aria-invalid={
                                    !!form.errors.identifier || unchanged
                                }
                                autoFocus
                            />
                            <InputError
                                message={
                                    unchanged
                                        ? "Dit is de ID die nu al in gebruik is."
                                        : form.errors.identifier
                                }
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-repeat`}>
                                Nieuwe {script.identifier_label} nog een keer
                            </Label>
                            <Input
                                id={`${prefix}-repeat`}
                                value={form.data.identifier_confirmation}
                                onChange={(event) =>
                                    form.setData(
                                        "identifier_confirmation",
                                        event.target.value,
                                    )
                                }
                                autoComplete="off"
                                spellCheck={false}
                                className="font-mono"
                                aria-invalid={mismatch}
                            />
                            <InputError
                                message={
                                    mismatch
                                        ? "De twee ID's zijn niet gelijk."
                                        : undefined
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => changeOpen(false)}
                            >
                                Annuleren
                            </Button>
                            <Button type="submit" disabled={!canContinue}>
                                Volgende
                            </Button>
                        </DialogFooter>
                    </form>
                ) : (
                    <form onSubmit={submit} className="grid gap-6">
                        <DialogHeader>
                            <DialogTitle>Weet je het zeker?</DialogTitle>
                            <DialogDescription>
                                Vanaf nu meet {script.label} met de nieuwe ID.
                                Bezoekers die de website al open hebben, houden
                                de oude tot ze de pagina opnieuw laden.
                            </DialogDescription>
                        </DialogHeader>

                        <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg border p-4 text-sm">
                            <dt className="text-muted-foreground">Nu</dt>
                            <dd className="font-mono break-all">
                                {script.identifier ?? "Niet ingesteld"}
                            </dd>
                            <dt className="text-muted-foreground">Nieuw</dt>
                            <dd className="font-mono font-medium break-all">
                                {identifier}
                            </dd>
                        </dl>

                        {script.identifier_warning && (
                            <Alert>
                                <TriangleAlert />
                                <AlertDescription>
                                    {script.identifier_warning}
                                </AlertDescription>
                            </Alert>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor={`${prefix}-password`}>
                                Bevestig met je wachtwoord
                            </Label>
                            <Input
                                id={`${prefix}-password`}
                                type="password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData("password", event.target.value)
                                }
                                autoComplete="current-password"
                                aria-invalid={!!form.errors.password}
                                autoFocus
                            />
                            <InputError message={form.errors.password} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setStep("identifier")}
                                disabled={form.processing}
                            >
                                Terug
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={
                                    form.processing || form.data.password === ""
                                }
                            >
                                Ja, wijzig de ID
                            </Button>
                        </DialogFooter>
                    </form>
                )}
            </DialogContent>
        </Dialog>
    );
}

function InputError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-destructive">{message}</p> : null;
}
