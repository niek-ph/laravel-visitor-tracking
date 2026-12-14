<?php

namespace NiekPH\LaravelVisitorTracking\Tests;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Application;
use Inertia\ServiceProvider as InertiaServiceProvider;
use NiekPH\LaravelVisitorTracking\Consent\Consent;
use NiekPH\LaravelVisitorTracking\Consent\CookieStatement;
use NiekPH\LaravelVisitorTracking\Consent\Http\Middleware\TrackCookieConsent;
use NiekPH\LaravelVisitorTracking\Consent\Services\Meta;
use NiekPH\LaravelVisitorTracking\Middleware\TrackPageView;
use NiekPH\LaravelVisitorTracking\Tests\Fixtures\User;
use NiekPH\LaravelVisitorTracking\VisitorTrackingServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

use function Orchestra\Testbench\load_migration_paths;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        CookieStatement::flushNecessary();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'NiekPH\\LaravelVisitorTracking\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app): array
    {
        return [
            VisitorTrackingServiceProvider::class,
            InertiaServiceProvider::class,
        ];
    }

    /**
     * Register the package migration, so RefreshDatabase runs it on the test connection.
     */
    protected function defineDatabaseMigrations(): void
    {
        load_migration_paths($this->app, __DIR__.'/database/migrations');
        $this->app['view']->addLocation(__DIR__.'/views');
    }

    /**
     * Define environment setup.
     *
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        // SQLite in memory by default. DB_CONNECTION=pgsql or DB_CONNECTION=mysql runs the tests on that
        // database, configured through DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
        tap($app['config'], function (Repository $config) {
            $config->set('session.encrypt', false);
            $config->set('auth.providers.users.model', User::class);
            $config->set('inertia.testing.ensure_pages_exist', false);
            // Known while the package boots, for the cookies the server reads; without an id it does not load.
            $config->set('visitor-tracking.consent.services', [Meta::class => null]);
            // TEST_ID_TYPE=uuid or ulid runs the tests with string keys for visitors, events and users.
            $config->set('visitor-tracking.database.id_type', testIdType());
            $config->set('visitor-tracking.users.id_type', testIdType());
            $config->set('database.default', env('DB_CONNECTION', 'testbench'));
            $config->set('database.connections.testbench', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);

        });
    }

    protected function defineRoutes($router): void
    {
        $router->group([
            'middleware' => [AddQueuedCookiesToResponse::class, TrackPageView::class],
        ], function ($router) {
            $router->get('/', function () {
                return response('<html><body>Test Page</body></html>')
                    ->header('Content-Type', 'text/html; charset=UTF-8');
            })
                ->name('test.home');

            $router->get('/test-json', function () {
                return response()->json(['message' => 'success']);
            })
                ->name('test.json');

            $router->post('/test-post', function () {
                return response('<html><body>Posted</body></html>')
                    ->header('Content-Type', 'text/html; charset=UTF-8');
            })
                ->name('test.post');
        });

        $router->middleware(['web', TrackCookieConsent::class])->group(function ($router) {
            Consent::routes();

            $router->get('/page', fn () => response('<html><body>Page</body></html>'))->name('test.page');

            $router->view('/with-scripts', 'test-scripts')->name('test.scripts');

            $router->get('/read-cookie/{name}', fn (string $name) => response()->json(['value' => request()->cookie($name)]))->name('test.read-cookie');

            $router->prefix('settings')->name('settings.')->middleware('auth')->group(function () {
                Consent::scriptSettingsRoutes();
            });
        });

    }
}
