<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;

/**
 * Per service whether it is on, measures events and links visitors. Whoever may open the page may
 * change this; the ids need the gate (UpdateTrackingScriptIdentifierRequest).
 */
class UpdateTrackingScriptsRequest extends FormRequest
{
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
