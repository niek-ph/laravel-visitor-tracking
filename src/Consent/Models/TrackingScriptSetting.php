<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Models\Concerns\UsesConfiguredIdType;

/**
 * A service in the head of the site as set in the script settings. A service without a row keeps its
 * defaults: on, measuring events, sending the visitor id, with the id from the config. Read through
 * TrackingScripts, which caches these rows; that cache is cleared whenever a row is saved.
 *
 * @property string $script the key of the service
 * @property bool $enabled
 * @property bool $tracks_events
 * @property bool $links_visitors
 * @property string|null $identifier
 * @property string|null $previous_identifier
 * @property int|string|null $identifier_changed_by the key of the user of script_settings.guard
 * @property CarbonInterface|null $identifier_changed_at
 */
class TrackingScriptSetting extends Model
{
    use UsesConfiguredIdType;

    protected $fillable = [
        'script',
        'enabled',
        'tracks_events',
        'links_visitors',
    ];

    protected static function booted(): void
    {
        static::saved(TrackingScripts::forget(...));
        static::deleted(TrackingScripts::forget(...));
    }

    public function getTable(): string
    {
        return config('visitor-tracking.consent.tables.tracking_script_settings', 'tracking_script_settings');
    }

    public function getConnectionName()
    {
        return config('visitor-tracking.database.connection');
    }

    /**
     * The user who last changed the id: of the guard of the script settings
     * (visitor-tracking.consent.script_settings.guard), or else of the default guard.
     */
    public function identifierChangedBy(): BelongsTo
    {
        $guard = config('visitor-tracking.consent.script_settings.guard') ?? config('auth.defaults.guard');
        $provider = config("auth.guards.{$guard}.provider");

        return $this->belongsTo(config("auth.providers.{$provider}.model") ?? User::class, 'identifier_changed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'tracks_events' => 'boolean',
            'links_visitors' => 'boolean',
            'identifier_changed_at' => 'datetime',
        ];
    }
}
