<?php

namespace NiekPH\LaravelVisitorTracking;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class VisitorTrackingServiceProvider extends PackageServiceProvider
{
    public function bootingPackage(): void
    {
        $models = $this->app['config']->get('visitor-tracking.models');

        VisitorTracking::useVisitorModel($models['visitor']);
        VisitorTracking::useEventModel($models['visitor_event']);

        $this->app->terminating(fn () => $this->dispatchEvents());

        // A choice in the cookie notice (Consent::routes()): a person makes a few, a script many.
        RateLimiter::for('visitor-tracking-consent', fn (Request $request) => Limit::perMinute(20)->by((string) $request->ip()));

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../database/migrations/create_visitor_tracking_consent_tables.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_create_visitor_tracking_consent_tables.php'),
            ], 'visitor-tracking-consent-migrations');
        }
    }

    public function configurePackage(Package $package): void
    {
        $this->app->scoped(BatchedEventBuffer::class, fn () => new BatchedEventBuffer);
        // The settings of the services are read at most once per request.
        $this->app->scoped(TrackingScripts::class);
        $this->app->scoped(CookieStatement::class);

        $package
            ->name('laravel-visitor-tracking')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews()
            ->hasMigration('create_visitor_tracking_tables')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->publishAssets()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->askToStarRepoOnGitHub('niek-ph/laravel-visitor-tracking');
            });
    }

    /**
     * Dispatch the InsertEventsJob.
     * This method is called when the request is terminated.
     * Flushing the buffer manually is not needed since BatchedEventBuffer is bound as a scoped singleton and will be
     * flushed at the end of each request lifecycle.
     */
    private function dispatchEvents(): void
    {
        try {
            $buffer = App::make(BatchedEventBuffer::class);

            if ($buffer->isEmpty()) {
                return;
            }

            $events = $buffer->getAll();
            $buffer->flush();

            InsertEventsJob::dispatch($events);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
