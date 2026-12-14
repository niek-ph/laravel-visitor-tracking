<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\Http\Requests\UpdateTrackingScriptIdentifierRequest;
use NiekPH\LaravelVisitorTracking\Consent\Http\Requests\UpdateTrackingScriptsRequest;
use NiekPH\LaravelVisitorTracking\Consent\Models\TrackingScriptSetting;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;

/**
 * "Scripts en pixels", an Inertia page (visitor-tracking.consent.script_settings.page): per service in the head
 * of the site whether it is on, measures events and links visitors to the visitor tracking, and its
 * id. Whoever may open the page turns services on and off; only the gate changes an id, confirmed
 * twice. Needs inertiajs/inertia-laravel.
 *
 * The routes come from Consent::scriptSettingsRoutes(); the name prefix of their group is taken from the
 * route of the request, so the page links back to its own routes.
 */
class TrackingScriptController extends Controller
{
    public function edit(Request $request, TrackingScripts $trackingScripts): Response
    {
        abort_unless(UpdateTrackingScriptsRequest::canManage(), 403);

        $settings = Consent::settingModel()::query()
            ->with('identifierChangedBy')
            ->get()
            ->keyBy('script');
        $prefix = $this->routePrefix($request, 'scripts.edit');

        return Inertia::render((string) config('visitor-tracking.consent.script_settings.page', 'settings/scripts'), [
            'scripts' => array_values(array_map(fn (ConsentService $service): array => $this->script(
                $service,
                $settings->get($service->key()),
                $trackingScripts,
                $prefix,
            ), $trackingScripts->services())),
            'canChangeIdentifiers' => UpdateTrackingScriptIdentifierRequest::canChangeIdentifiers(),
            'updateUrl' => route($prefix.'scripts.update'),
        ]);
    }

    public function update(UpdateTrackingScriptsRequest $request): RedirectResponse
    {
        foreach ($request->settings() as $script => $setting) {
            Consent::settingModel()::query()->updateOrCreate(['script' => $script], $setting);
        }

        $this->flash(__('visitor-tracking::script_settings.saved'));

        return to_route($this->routePrefix($request, 'scripts.update').'scripts.edit');
    }

    public function updateIdentifier(UpdateTrackingScriptIdentifierRequest $request, TrackingScripts $trackingScripts): RedirectResponse
    {
        $service = $request->service();
        /** @var Model $user */
        $user = $request->user(config('visitor-tracking.consent.script_settings.guard'));
        $previous = $trackingScripts->identifier($service);

        // A new row keeps the service as it was.
        $setting = Consent::settingModel()::query()->firstOrNew(['script' => $service->key()], ['enabled' => $trackingScripts->isEnabled($service)]);
        $setting->forceFill([
            'identifier' => $request->identifier(),
            'previous_identifier' => $previous,
            'identifier_changed_by' => $user->getKey(),
            'identifier_changed_at' => now(),
        ])->save();

        Log::info('The id of a tracking script was changed.', [
            'script' => $service->key(),
            'from' => $previous,
            'to' => $setting->identifier,
            'user_id' => $user->getKey(),
        ]);

        $this->flash(__('visitor-tracking::script_settings.identifier_changed', ['identifier' => $service->identifierLabel(), 'service' => $service->label()]));

        return to_route($this->routePrefix($request, 'scripts.identifier.update').'scripts.edit');
    }

    /**
     * Tells the user it worked. Override it for another kind of message than an Inertia flash
     * "toast" of type success.
     */
    protected function flash(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function script(ConsentService $service, ?TrackingScriptSetting $setting, TrackingScripts $trackingScripts, string $prefix): array
    {
        $changedBy = $setting?->identifierChangedBy;

        return [
            'key' => $service->key(),
            'label' => $service->label(),
            'description' => $service->description(),
            'identifier' => $trackingScripts->identifier($service),
            'identifier_label' => $service->identifierLabel(),
            'identifier_example' => $service->identifierExample(),
            'identifier_warning' => $service->identifierWarning(),
            'identifier_url' => route($prefix.'scripts.identifier.update', $service->key()),
            // Changed in the script settings; otherwise the id comes from the config of the server.
            'identifier_changed' => $trackingScripts->identifierIsChanged($service) ? [
                'by' => $changedBy instanceof Model ? $changedBy->getAttribute('name') : null,
                'at' => $setting?->identifier_changed_at?->toIso8601String(),
                'previous' => $setting?->previous_identifier,
            ] : null,
            'enabled' => $trackingScripts->isEnabled($service),
            'tracks_events' => $setting->tracks_events ?? $service->supportsEvents(),
            'links_visitors' => $setting->links_visitors ?? $service->supportsVisitorLinking(),
            'supports_events' => $service->supportsEvents(),
            'events_description' => $service->eventsDescription(),
            'supports_visitor_linking' => $service->supportsVisitorLinking(),
            'visitor_linking_description' => $service->visitorLinkingDescription(),
            'requires_consent' => $service->requiresConsent(),
            'consent_category' => $service->category()?->value,
            'loads' => $trackingScripts->shouldLoad($service),
        ];
    }

    /**
     * The name prefix of the group the routes are in, such as "settings.".
     */
    private function routePrefix(Request $request, string $name): string
    {
        $routeName = (string) $request->route()?->getName();

        return str_ends_with($routeName, $name) ? substr($routeName, 0, -strlen($name)) : '';
    }
}
