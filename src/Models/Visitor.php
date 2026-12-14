<?php

namespace NiekPH\LaravelVisitorTracking\Models;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use NiekPH\LaravelVisitorTracking\ClientData;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;
use NiekPH\LaravelVisitorTracking\Database\Factories\VisitorFactory;
use NiekPH\LaravelVisitorTracking\Models\Concerns\UsesConfiguredIdType;
use NiekPH\LaravelVisitorTracking\VisitorTag;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

class Visitor extends Model
{
    use HasFactory, UsesConfiguredIdType;

    public function getTable(): string
    {
        return config('visitor-tracking.database.tables.visitors', 'visitors');
    }

    public function getConnectionName()
    {
        return config('visitor-tracking.database.connection');
    }

    protected static function newFactory(): VisitorFactory
    {
        return VisitorFactory::new();
    }

    protected $fillable = [
        'tag',
        'ip_address',
        'user_agent',
        'user_id',
        'is_bot',
        'device',
        'browser',
        'platform',
        'platform_version',
        'geo_country',
        'geo_region',
        'geo_city',
        'geo_latitude',
        'geo_longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_bot' => 'boolean',
        ];
    }

    /**
     * The account the visitor is linked to: the configured model, or the model of the default user provider.
     */
    public function user(): BelongsTo
    {
        $userModel = config('visitor-tracking.users.model') ?? config('auth.providers.users.model') ?? User::class;
        $userColumn = config('visitor-tracking.users.column') ?? 'id';

        return $this->belongsTo($userModel, 'user_id', $userColumn);
    }

    public function events(): HasMany
    {
        return $this->hasMany(VisitorTracking::$eventModel);
    }

    /**
     * Creates or retrieves an instance based on the provided request.
     *
     * @param  Request  $request  The HTTP request instance containing the incoming client data.
     * @return static The created or retrieved instance populated with data extracted from the request.
     */
    public static function fromRequest(Request $request): static
    {
        $userId = VisitorTracking::userIdFromRequest($request);

        $tag = new VisitorTag($request)->getTag();
        $clientData = new ClientData($request)->detect();

        return static::query()->firstOrCreate(
            ['tag' => $tag],
            [
                'tag' => $tag,
                'user_id' => $userId,
                'user_agent' => $clientData->getUserAgent(),
                'ip_address' => $clientData->getIpAddress(),
                'is_bot' => $clientData->isBot(),
                'device' => $clientData->getDevice(),
                'browser' => $clientData->getBrowser(),
                'platform' => $clientData->getPlatform(),
                'platform_version' => $clientData->getPlatformVersion(),
                'geo_country' => $clientData->getCountryCode(),
                'geo_region' => $clientData->getRegion(),
                'geo_city' => $clientData->getCity(),
                'geo_latitude' => $clientData->getLatitude(),
                'geo_longitude' => $clientData->getLongitude(),
            ]
        );
    }

    /**
     * Visitors whose latest choice in the cookie notice allows statistics: their visits may show one
     * by one (VisitorConsent).
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithStatisticsConsent(Builder $query): void
    {
        $query->whereExists($this->latestChoiceAllowing('statistics'));
    }

    /**
     * Visitors without consent for statistics: no choice yet, or a latest choice that refuses it.
     * They only count in the totals.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithoutStatisticsConsent(Builder $query): void
    {
        $query->whereNotExists($this->latestChoiceAllowing('statistics'));
    }

    /**
     * Visitors whose latest choice in the cookie notice allows marketing.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithMarketingConsent(Builder $query): void
    {
        $query->whereExists($this->latestChoiceAllowing('marketing'));
    }

    /**
     * Visitors who made a choice in the cookie notice, whatever it was.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithConsentChoice(Builder $query): void
    {
        $events = new (VisitorTracking::$eventModel)()->getTable();
        $visitorId = $this->qualifyColumn('id');

        $query->whereExists(fn (QueryBuilder $choice): QueryBuilder => $choice->from($events, 'choice')
            ->whereColumn('choice.visitor_id', $visitorId)
            ->where('choice.name', CookieConsentEvent::NAME));
    }

    /**
     * Visitors that visitor-tracking:prune removes: without an account and last active before the
     * cutoff. Override it to keep more, such as visitors with a cart, and call the parent.
     *
     * @param  Builder<static>  $query
     */
    public function scopeExpired(Builder $query, \DateTimeInterface $before): void
    {
        $query->whereNull('user_id')->where('updated_at', '<', $before);
    }

    /**
     * The latest cookie_consent event of the visitor, when it allows the category: in a region without
     * the duty to ask, everything is allowed.
     *
     * @return Closure(QueryBuilder): void
     */
    private function latestChoiceAllowing(string $category): Closure
    {
        $events = new (VisitorTracking::$eventModel)()->getTable();
        $visitorId = $this->qualifyColumn('id');

        return function (QueryBuilder $choice) use ($events, $visitorId, $category): void {
            $choice->from($events, 'choice')
                ->whereColumn('choice.visitor_id', $visitorId)
                ->where('choice.name', CookieConsentEvent::NAME)
                ->whereNotExists(fn (QueryBuilder $later): QueryBuilder => $later->from($events, 'later')
                    ->whereColumn('later.visitor_id', 'choice.visitor_id')
                    ->where('later.name', CookieConsentEvent::NAME)
                    ->whereColumn('later.id', '>', 'choice.id'))
                ->where(fn (QueryBuilder $allows): QueryBuilder => $allows
                    ->where("choice.data->{$category}", true)
                    ->orWhere('choice.data->required_in_region', false));
        };
    }
}
