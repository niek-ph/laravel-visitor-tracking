<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use NiekPH\LaravelVisitorTracking\VisitorTracking;

/**
 * What the visitor tracking keeps of a visitor without consent for statistics, after
 * visitor-tracking.analytics.minimize_after_hours: only what totals need. Their visitor loses the IP
 * address and user agent (device, browser and country stay), and the links of their events lose what
 * points to them as a person: the value of an ad's click id, which the platform can trace back to the
 * person who clicked (the parameter stays, so the channel still shows), and the parameters that name
 * the recipient of an e-mail. Bots keep their user agent. A visitor who gives consent later keeps what
 * was already removed.
 */
class Minimization
{
    /**
     * The value a click id gets: TrafficSource only looks at whether it is there.
     */
    public const string MASK = '-';

    /** The rows per batch. */
    private const int BATCH = 1000;

    public static function afterHours(): int
    {
        return max(1, (int) config('visitor-tracking.analytics.minimize_after_hours', 24));
    }

    /**
     * @return array{visitors: int, events: int}
     */
    public function run(): array
    {
        return ['visitors' => $this->minimizeVisitors(), 'events' => $this->minimizeEvents()];
    }

    /**
     * Clears the IP address and user agent of people without consent for statistics.
     */
    public function minimizeVisitors(): int
    {
        $minimized = 0;
        $model = VisitorTracking::$visitorModel;

        $model::query()
            ->where(fn (Builder $human): Builder => $human->where('is_bot', false)->orWhereNull('is_bot'))
            ->where('created_at', '<', $this->cutoff())
            ->where(fn (Builder $data): Builder => $data->whereNotNull('ip_address')->orWhereNotNull('user_agent'))
            ->withoutStatisticsConsent()
            ->select('id')
            ->chunkById(self::BATCH, function ($visitors) use (&$minimized, $model): void {
                // Without touching updated_at: that is when the visitor was last active.
                $minimized += $model::query()->toBase()->whereIn('id', $visitors->modelKeys())->update(['ip_address' => null, 'user_agent' => null]);
            });

        return $minimized;
    }

    /**
     * Masks the click ids and removes the e-mail recipient in the links of the events of visitors
     * without consent for statistics.
     */
    public function minimizeEvents(): int
    {
        $minimized = 0;
        $model = VisitorTracking::$eventModel;
        $recipients = self::recipientParameters();

        $model::query()
            ->where('created_at', '<', $this->cutoff())
            ->where(function (Builder $url) use ($recipients): void {
                // A cheap first filter: the exact parameters are checked one by one below.
                foreach (array_keys(TrafficSource::CLICK_IDS) as $clickId) {
                    $url->orWhere(fn (Builder $unmasked): Builder => $unmasked
                        ->where('url', 'like', "%{$clickId}=%")
                        ->where('url', 'not like', "%{$clickId}=".self::MASK.'%'));
                }

                foreach ($recipients as $parameter) {
                    $url->orWhere('url', 'like', "%{$parameter}=%");
                }
            })
            ->whereIn('visitor_id', VisitorTracking::$visitorModel::query()->withoutStatisticsConsent()->select('id'))
            ->select(['id', 'url'])
            ->chunkById(self::BATCH, function ($events) use (&$minimized, $model): void {
                foreach ($events as $event) {
                    $url = self::minimizeUrl((string) $event->url);

                    if ($url !== $event->url) {
                        $model::query()->toBase()->where('id', $event->id)->update(['url' => $url]);
                        $minimized++;
                    }
                }
            });

        return $minimized;
    }

    /**
     * The link without what points to a person: click ids keep their name with a masked value, the
     * recipient of an e-mail goes. Everything else stays exactly as it was.
     */
    public static function minimizeUrl(string $url): string
    {
        $queryStart = strpos($url, '?');

        if ($queryStart === false) {
            return $url;
        }

        $fragmentStart = strpos($url, '#', $queryStart);
        $query = substr($url, $queryStart + 1, $fragmentStart === false ? null : $fragmentStart - $queryStart - 1);
        $fragment = $fragmentStart === false ? '' : substr($url, $fragmentStart);
        $recipients = self::recipientParameters();
        $parameters = [];

        foreach (explode('&', $query) as $parameter) {
            $name = strtolower(urldecode(explode('=', $parameter, 2)[0]));

            if (in_array($name, $recipients, true)) {
                continue;
            }

            $parameters[] = array_key_exists($name, TrafficSource::CLICK_IDS) ? $name.'='.self::MASK : $parameter;
        }

        $base = substr($url, 0, $queryStart);

        return ($parameters === [] ? $base : $base.'?'.implode('&', $parameters)).$fragment;
    }

    /**
     * @return list<string>
     */
    private static function recipientParameters(): array
    {
        return array_values(array_map(strtolower(...), (array) config('visitor-tracking.analytics.recipient_parameters', [])));
    }

    private function cutoff(): string
    {
        return Date::now()->subHours(self::afterHours())->toDateTimeString();
    }
}
