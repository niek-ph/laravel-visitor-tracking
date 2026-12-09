/** A service in the head of the site, as on "Scripts en pixels" (TrackingScriptController). */
export type TrackingScriptItem = {
    key: string;
    label: string;
    description: string;
    /** The id in use: changed in the script settings, or else from the config. */
    identifier: string | null;
    identifier_label: string;
    identifier_example: string;
    /** What else changes with the id, or null. */
    identifier_warning: string | null;
    /** Where a new id goes. */
    identifier_url: string;
    /** Null while the id comes from the config of the server. */
    identifier_changed: { by: string | null; at: string | null; previous: string | null } | null;
    enabled: boolean;
    tracks_events: boolean;
    links_visitors: boolean;
    supports_events: boolean;
    events_description: string | null;
    supports_visitor_linking: boolean;
    visitor_linking_description: string | null;
    requires_consent: boolean;
    consent_category: "statistics" | "marketing" | null;
    /** Whether the script is in the head of the site now. */
    loads: boolean;
};

export type TrackingScriptToggles = Pick<TrackingScriptItem, "enabled" | "tracks_events" | "links_visitors">;

/** The props of the page. */
export type ScriptSettingsPageProps = {
    scripts: TrackingScriptItem[];
    /** Only with the gate visitor-tracking.consent.script_settings.change_identifiers_gate. */
    canChangeIdentifiers: boolean;
    updateUrl: string;
};
