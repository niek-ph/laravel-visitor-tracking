<?php

namespace NiekPH\LaravelVisitorTracking\Consent\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * One choice in the cookie notice, kept as proof of consent (GDPR article 7). The id is the consent
 * id the visitor sees in the notice. Kept for visitor-tracking.consent.record_retention_months,
 * then pruned (model:prune).
 *
 * @property string $id
 * @property int|string|null $visitor_id
 * @property int|string|null $user_id
 * @property bool $functional
 * @property bool $statistics
 * @property bool $marketing
 * @property string $method accept_all, reject_all, custom, or one of visitor-tracking.consent.methods
 * @property string $version
 * @property array<string, list<string>>|null $parties the services per category the notice named
 * @property string|null $locale the language the notice was shown in
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonInterface $created_at
 */
class ConsentRecord extends Model
{
    use HasUuids;
    use MassPrunable;

    public const string METHOD_ACCEPT_ALL = 'accept_all';

    public const string METHOD_REJECT_ALL = 'reject_all';

    public const string METHOD_CUSTOM = 'custom';

    public const UPDATED_AT = null;

    protected $fillable = [
        'visitor_id',
        'user_id',
        'functional',
        'statistics',
        'marketing',
        'method',
        'version',
        'parties',
        'locale',
        'ip_address',
        'user_agent',
    ];

    /**
     * The ways a choice can be made: the three of the notice, and those the site adds, such as a
     * question after a sign-up for a newsletter.
     *
     * @return list<string>
     */
    public static function methods(): array
    {
        return array_values(array_unique([
            self::METHOD_ACCEPT_ALL,
            self::METHOD_REJECT_ALL,
            self::METHOD_CUSTOM,
            ...(array) config('visitor-tracking.consent.methods', []),
        ]));
    }

    public function getTable(): string
    {
        return config('visitor-tracking.consent.tables.consent_records', 'consent_records');
    }

    public function getConnectionName()
    {
        return config('visitor-tracking.database.connection');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'functional' => 'boolean',
            'statistics' => 'boolean',
            'marketing' => 'boolean',
            'parties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(VisitorTracking::$visitorModel);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('visitor-tracking.users.model') ?? config('auth.providers.users.model') ?? User::class, 'user_id');
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subMonths((int) config('visitor-tracking.consent.record_retention_months', 36)));
    }
}
