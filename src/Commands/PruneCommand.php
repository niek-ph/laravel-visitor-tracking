<?php

namespace NiekPH\LaravelVisitorTracking\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use NiekPH\LaravelVisitorTracking\Analytics\Retention;

class PruneCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'visitor-tracking:prune
        {--months= : The full months to keep besides the current one (default: visitor-tracking.analytics.retention_months)}
        {--without-archive : Remove old months without archiving them}
        {--force : Run without asking in production}';

    protected $description = 'Archive and remove the visitor events older than the retention, and the visitors that left long ago';

    public function handle(Retention $retention): int
    {
        $months = filled($this->option('months')) ? max(1, (int) $this->option('months')) : $retention->months();

        if ($months === null) {
            $this->components->info('There is no retention: set visitor-tracking.analytics.retention_months or pass --months. Nothing removed.');

            return self::SUCCESS;
        }

        $disk = config('visitor-tracking.analytics.archive_disk');

        if (blank($disk) && ! $this->option('without-archive')) {
            $this->components->error('There is no archive disk. Set visitor-tracking.analytics.archive_disk to a private disk, or run with --without-archive.');

            return self::FAILURE;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        foreach ($retention->expiredMonths($months) as $month) {
            $result = $retention->pruneMonth($month, $this->option('without-archive') ? null : (string) $disk);

            $this->components->twoColumnDetail(
                $month->format('Y-m'),
                "{$result['events']} events removed".($result['archive'] !== null ? ", archived to {$result['archive']}" : ''),
            );
        }

        $visitors = $retention->pruneVisitors($months);
        $this->components->info("Kept {$months} months besides this one; {$visitors} old visitors removed.");

        return self::SUCCESS;
    }
}
