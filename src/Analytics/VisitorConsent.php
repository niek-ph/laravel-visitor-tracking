<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use NiekPH\LaravelVisitorTracking\Consent\CookieConsentEvent;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * Whether a visitor allowed statistics, by their latest choice in the cookie notice (the
 * cookie_consent events of TrackCookieConsent). Without it a visitor should only count in totals: an
 * overview does not show their visits one by one and does not link their device to an account. With
 * it, their visits show from the start of the visit in which they gave it, as long as they do not
 * withdraw it. A bot is not a person: everything of a bot shows.
 */
class VisitorConsent
{
    /**
     * Events this far apart are separate visits.
     */
    public const int VISIT_GAP_SECONDS = 30 * 60;

    /**
     * How far before the consent the start of its visit is looked for.
     */
    private const int VISIT_LOOKBACK_HOURS = 6;

    /**
     * Per visitor whose visits may show one by one the moment from which they show: the start of the
     * visit in which they allowed statistics. Visitors without consent are not in the result; a bot
     * shows from the start.
     *
     * @param  list<int|string>  $visitorIds
     * @return array<int|string, CarbonImmutable>
     */
    public function statisticsSince(array $visitorIds): array
    {
        if ($visitorIds === []) {
            return [];
        }

        $since = [];
        $bots = VisitorTracking::$visitorModel::query()->whereIn('id', $visitorIds)->where('is_bot', true)->pluck('id')->all();

        foreach ($bots as $botId) {
            $since[$botId] = CarbonImmutable::createFromTimestamp(0);
        }

        $consentedAt = $this->consentedAt(array_values(array_diff($visitorIds, array_keys($since))));

        return $since + $this->visitStarts($consentedAt);
    }

    /**
     * Whether the visits of one visitor may show one by one.
     */
    public function allowsStatistics(int|string $visitorId): bool
    {
        return $this->statisticsSince([$visitorId]) !== [];
    }

    /**
     * Limits a query on rows with a visitor and a moment, such as events, to those that may show one
     * by one; none when no visitor may.
     *
     * @param  array<int|string, CarbonImmutable>  $since  from statisticsSince()
     */
    public static function constrain(Builder $query, array $since, string $visitorColumn = 'visitor_id', string $atColumn = 'created_at'): void
    {
        if ($since === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $query) use ($since, $visitorColumn, $atColumn): void {
            foreach ($since as $visitorId => $from) {
                $query->orWhere(fn (Builder $visitor): Builder => $visitor->where($visitorColumn, $visitorId)->where($atColumn, '>=', $from));
            }
        });
    }

    /**
     * Whether a recorded choice allows statistics; in a region without the duty to ask, everything is
     * allowed.
     *
     * @param  array<string, mixed>|null  $data
     */
    public static function allowsStatisticsIn(?array $data): bool
    {
        return ($data['statistics'] ?? false) === true || ($data['required_in_region'] ?? true) === false;
    }

    /**
     * Per visitor whose latest choice allows statistics the first choice of that unbroken run.
     *
     * @param  list<int|string>  $visitorIds
     * @return array<int|string, CarbonImmutable>
     */
    private function consentedAt(array $visitorIds): array
    {
        if ($visitorIds === []) {
            return [];
        }

        $since = [];

        $choices = VisitorTracking::$eventModel::query()
            ->whereIn('visitor_id', $visitorIds)
            ->where('name', CookieConsentEvent::NAME)
            ->orderBy('visitor_id')->oldest()
            ->orderBy('id')
            ->get(['visitor_id', 'data', 'created_at']);

        foreach ($choices as $choice) {
            $visitorId = $choice->visitor_id;

            if (! self::allowsStatisticsIn(is_array($choice->data) ? $choice->data : null) || $choice->created_at === null) {
                $since[$visitorId] = null;

                continue;
            }

            $since[$visitorId] ??= CarbonImmutable::parse($choice->created_at);
        }

        return array_filter($since);
    }

    /**
     * The start of the visit in which each visitor gave consent: the earliest event before it with no
     * more than half an hour between the events.
     *
     * @param  array<int|string, CarbonImmutable>  $consentedAt
     * @return array<int|string, CarbonImmutable>
     */
    private function visitStarts(array $consentedAt): array
    {
        if ($consentedAt === []) {
            return [];
        }

        $events = VisitorTracking::$eventModel::query()
            ->toBase()
            ->where(function (Builder $query) use ($consentedAt): void {
                foreach ($consentedAt as $visitorId => $at) {
                    $query->orWhere(fn (Builder $visitor): Builder => $visitor
                        ->where('visitor_id', $visitorId)
                        ->whereBetween('created_at', [$at->subHours(self::VISIT_LOOKBACK_HOURS), $at]));
                }
            })
            ->orderBy('visitor_id')->latest()
            ->get(['visitor_id', 'created_at'])
            ->groupBy('visitor_id');

        $starts = [];

        foreach ($consentedAt as $visitorId => $at) {
            $start = $at;

            foreach ($events->get($visitorId, collect()) as $event) {
                $eventAt = CarbonImmutable::parse((string) $event->created_at);

                if ($start->getTimestamp() - $eventAt->getTimestamp() > self::VISIT_GAP_SECONDS) {
                    break;
                }

                $start = $eventAt->lessThan($start) ? $eventAt : $start;
            }

            $starts[$visitorId] = $start;
        }

        return $starts;
    }
}
