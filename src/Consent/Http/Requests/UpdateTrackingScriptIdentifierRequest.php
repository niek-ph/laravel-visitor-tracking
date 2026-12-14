<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A new id for a service: it decides where the measurements of the site go. Only with the gate in
 * visitor-tracking.consent.script_settings.change_identifiers_gate, and confirmed twice: the id typed again,
 * and the password of the user.
 */
class UpdateTrackingScriptIdentifierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return self::canChangeIdentifiers();
    }

    /**
     * Whether the user of the request may change ids. Without a gate in the config nobody may.
     */
    public static function canChangeIdentifiers(): bool
    {
        $gate = config('visitor-tracking.consent.script_settings.change_identifiers_gate');

        return is_string($gate) && $gate !== ''
            && Gate::forUser(request()->user(config('visitor-tracking.consent.script_settings.guard')))->allows($gate);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $service = $this->service();
        $guard = config('visitor-tracking.consent.script_settings.guard');

        return [
            'identifier' => [
                'required',
                'string',
                'max:255',
                "regex:{$service->identifierPattern()}",
                Rule::notIn(array_filter([resolve(TrackingScripts::class)->identifier($service)])),
                'confirmed',
            ],
            'password' => ['required', 'string', is_string($guard) ? "current_password:{$guard}" : 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $service = $this->service();
        $replace = ['identifier' => $service->identifierLabel(), 'service' => $service->label(), 'example' => $service->identifierExample()];

        return [
            'identifier.required' => __('visitor-tracking::script_settings.validation.identifier_required', $replace),
            'identifier.regex' => __('visitor-tracking::script_settings.validation.identifier_regex', $replace),
            'identifier.not_in' => __('visitor-tracking::script_settings.validation.identifier_not_in', $replace),
            'identifier.confirmed' => __('visitor-tracking::script_settings.validation.identifier_confirmed', $replace),
            'password.required' => __('visitor-tracking::script_settings.validation.password_required'),
            'password.current_password' => __('visitor-tracking::script_settings.validation.password_current'),
        ];
    }

    public function service(): ConsentService
    {
        $key = (string) $this->route('script');

        return resolve(TrackingScripts::class)->find($key) ?? throw new NotFoundHttpException;
    }

    public function identifier(): string
    {
        return $this->string('identifier')->toString();
    }
}
