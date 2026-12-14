<?php

namespace NiekPH\LaravelVisitorTracking\Analytics;

/**
 * How long the package keeps the data of visitors and what happens after, for a page about retention:
 * read from the same settings the cleanups use, so such a page never says other terms than the
 * scheduled commands keep.
 */
class RetentionOverview
{
    public function __construct(private readonly Retention $retention) {}

    /**
     * Months and dates are null when everything is kept.
     *
     * @return array{
     *     events: array{months: int|null, kept_from: string|null, archived: bool},
     *     visitors: array{months: int|null, inactive_before: string|null},
     *     consent_records: array{months: int},
     *     without_consent: array{hours: int},
     *     ip_anonymized: bool
     * }
     */
    public function toArray(): array
    {
        $months = $this->retention->months();
        $cutoff = $this->retention->cutoff()?->toDateString();

        return [
            'events' => [
                'months' => $months,
                'kept_from' => $cutoff,
                'archived' => filled(config('visitor-tracking.analytics.archive_disk')),
            ],
            'visitors' => [
                'months' => $months,
                'inactive_before' => $cutoff,
            ],
            // Every choice in the cookie notice, as proof of consent (model:prune).
            'consent_records' => ['months' => (int) config('visitor-tracking.consent.record_retention_months')],
            // What a visitor without consent for statistics loses after this time (visitor-tracking:minimize).
            'without_consent' => ['hours' => Minimization::afterHours()],
            'ip_anonymized' => (bool) config('visitor-tracking.anonymize_ip_address'),
        ];
    }
}
