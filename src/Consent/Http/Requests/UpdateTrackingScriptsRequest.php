<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;

/**
 * Per service whether it is on, measures events and links visitors. Whoever may open the page may
 * change this; the ids need the gate (UpdateTrackingScriptIdentifierRequest).
 */
class UpdateTrackingScriptsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return self::canManage();
    }

    /**
     * Whether the user of the request may open the script settings and turn services on and off:
     * with the gate in visitor-tracking.consent.script_settings.gate, or, without one, whoever the
     * routes around Consent::scriptSettingsRoutes() let in.
     */
    public static function canManage(): bool
    {
        $gate = config('visitor-tracking.consent.script_settings.gate');

        return ! is_string($gate) || $gate === ''
            || Gate::forUser(request()->user(config('visitor-tracking.consent.script_settings.guard')))->allows($gate);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $services = resolve(TrackingScripts::class)->services();

        $rules = [
            'scripts' => ['required', 'array:'.implode(',', array_keys($services))],
        ];

        foreach (array_keys($services) as $key) {
            $rules["scripts.{$key}"] = ['required', 'array:enabled,tracks_events,links_visitors'];
            $rules["scripts.{$key}.enabled"] = ['required', 'boolean'];
            $rules["scripts.{$key}.tracks_events"] = ['required', 'boolean'];
            $rules["scripts.{$key}.links_visitors"] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * The settings per service, with what a service does not support left off.
     *
     * @return array<string, array{enabled: bool, tracks_events: bool, links_visitors: bool}>
     */
    public function settings(): array
    {
        $settings = [];

        foreach (resolve(TrackingScripts::class)->services() as $key => $service) {
            $settings[$key] = [
                'enabled' => $this->boolean("scripts.{$key}.enabled"),
                'tracks_events' => $service->supportsEvents() && $this->boolean("scripts.{$key}.tracks_events"),
                'links_visitors' => $service->supportsVisitorLinking() && $this->boolean("scripts.{$key}.links_visitors"),
            ];
        }

        return $settings;
    }
}
