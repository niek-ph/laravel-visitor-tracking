<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
use NiekPH\LaravelVisitorTracking\VisitorTrackingServiceProvider;

/**
 * The scheduled commands of the package, by command.
 *
 * @return Collection<string, Event>
 */
function scheduledAnalytics(): Collection
{
    return collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'visitor-tracking:'))
        ->keyBy(fn (Event $event): string => preg_replace('/^.*(visitor-tracking:\w+).*$/', '$1', (string) $event->command));
}

it('schedules nothing unless the site turns it on', function (): void {
    expect(scheduledAnalytics())->toBeEmpty();
});

it('schedules the totals, the minimizing and the pruning when the site turns it on', function (): void {
    config(['visitor-tracking.analytics.schedule' => true]);
    app()->forgetInstance(Schedule::class);
    new VisitorTrackingServiceProvider(app())->bootingPackage();

    $events = scheduledAnalytics();

    expect($events->keys()->sort()->values()->all())->toBe(['visitor-tracking:minimize', 'visitor-tracking:prune', 'visitor-tracking:rollup'])
        ->and($events['visitor-tracking:rollup']->expression)->toBe('0 * * * *')
        ->and($events['visitor-tracking:minimize']->expression)->toBe('0 0 * * *')
        ->and($events['visitor-tracking:prune']->expression)->toBe('0 0 1 * *')
        // Pruning only runs with a retention.
        ->and($events['visitor-tracking:prune']->filtersPass(app()))->toBeFalse();

    config(['visitor-tracking.analytics.retention_months' => 13]);

    expect($events['visitor-tracking:prune']->filtersPass(app()))->toBeTrue();
});
