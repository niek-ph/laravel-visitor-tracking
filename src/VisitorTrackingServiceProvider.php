<?php

namespace NiekPH\LaravelVisitorTracking;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
use NiekPH\LaravelVisitorTracking\Consent\Services\ConsentService;
use NiekPH\LaravelVisitorTracking\Consent\TrackingScripts;
use NiekPH\LaravelVisitorTracking\Jobs\InsertEventsJob;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Symfony\Component\HttpFoundation\IpUtils;

class VisitorTrackingServiceProvider extends PackageServiceProvider
{
    public function bootingPackage(): void
    {
        $models = $this->app['config']->get('visitor-tracking.models');

        VisitorTracking::useVisitorModel($models['visitor']);
        VisitorTracking::useEventModel($models['visitor_event']);

        $this->app->terminating(fn () => $this->dispatchEvents());

        // A choice in the cookie notice (Consent::routes()): a person makes a few, a script many. By the
        // address from the proxy header, and for IPv6 by its /64 network, which one client controls.
        RateLimiter::for('visitor-tracking-consent', fn (Request $request) => Limit::perMinute(20)->by(self::rateLimitKey($request)));

        $this->allowServerReadableCookies();
        $this->pruneConsentRecords();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../database/migrations/create_visitor_tracking_consent_tables.php.stub' => $this->consentMigrationPath(),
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

    private static function rateLimitKey(Request $request): string
    {
        $ipAddress = (string) ClientData::ipAddress($request);

        return filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? IpUtils::anonymize($ipAddress, 1, 8)
            : $ipAddress;
    }

    /**
     * Where the consent migration is published: the file a site published before, so publishing again
     * makes no copy, or else one timestamped after the base migration, which Spatie's package tools
     * time one second from now: the consent tables refer to the visitors table.
     */
    private function consentMigrationPath(): string
    {
        $published = glob(database_path('migrations/*_create_visitor_tracking_consent_tables.php')) ?: [];

        if ($published !== []) {
            return $published[0];
        }

        return database_path('migrations/'.now()->addSeconds(2)->format('Y_m_d_His').'_create_visitor_tracking_consent_tables.php');
    }

    /**
     * Leaves the cookies that the scripts of the site set in the browser and the server reads, such as
     * _fbp of the Meta pixel, out of the cookie encryption, so the server gets their value instead of
     * null. Only for the services in visitor-tracking.consent.services.
     */
    private function allowServerReadableCookies(): void
    {
        $cookies = [];

        foreach (array_keys((array) $this->app['config']->get('visitor-tracking.consent.services', [])) as $class) {
            if (is_string($class) && is_subclass_of($class, ConsentService::class)) {
                array_push($cookies, ...$this->app->make($class)->serverReadableCookies());
            }
        }

        if ($cookies !== []) {
            EncryptCookies::except($cookies);
        }
    }

    /**
     * Removes proof of consent older than visitor-tracking.consent.record_retention_months, every
     * day. model:prune only finds the models in app/Models by itself. Only on a database with the
     * table, so a site without the cookie notice runs nothing.
     */
    private function pruneConsentRecords(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $model = Consent::recordModel();

            $schedule->command('model:prune', ['--model' => [$model]])
                ->daily()
                ->when(function () use ($model): bool {
                    try {
                        return Schema::connection(config('visitor-tracking.database.connection'))->hasTable(new $model()->getTable());
                    } catch (\Throwable $exception) {
                        // Without the database, skip this task, not the tasks of the site after it.
                        report($exception);

                        return false;
                    }
                });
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
