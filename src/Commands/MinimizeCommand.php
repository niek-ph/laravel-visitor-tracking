<?php

namespace NiekPH\LaravelVisitorTracking\Commands;

use Illuminate\Console\Command;
use NiekPH\LaravelVisitorTracking\Analytics\Minimization;

class MinimizeCommand extends Command
{
    protected $signature = 'visitor-tracking:minimize';

    protected $description = 'Remove what points to a person from the tracking of visitors without consent for statistics';

    public function handle(Minimization $minimization): int
    {
        ['visitors' => $visitors, 'events' => $events] = $minimization->run();

        $this->components->info("Minimized {$visitors} ".($visitors === 1 ? 'visitor' : 'visitors')." and {$events} ".($events === 1 ? 'event' : 'events').'.');

        return self::SUCCESS;
    }
}
