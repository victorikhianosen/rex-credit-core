<?php

namespace Tests;

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        static::assertSafeTestDatabase($app);

        return $app;
    }

    /**
     * Refuses to run against anything but a dedicated, disposable test
     * database. RefreshDatabase drops every table in it, and a mistyped or
     * unset DB_DATABASE has already wiped a working database once — so the
     * name must end in "_test" AND differ from the database .env points at.
     */
    protected static function assertSafeTestDatabase(Application $app): void
    {
        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against database \"{$database}\": the test database name must end in \"_test\". "
                .'Set DB_DATABASE in phpunit.xml (or the environment) to a disposable database such as rexcore_test.'
            );
        }

        $envFile = $app->basePath('.env');
        if (is_file($envFile)) {
            $workingDatabase = Dotenv::parse((string) file_get_contents($envFile))['DB_DATABASE'] ?? null;
            if ($workingDatabase !== null && $workingDatabase === $database) {
                throw new RuntimeException(
                    "Refusing to run tests: the test database \"{$database}\" is the same database .env uses. "
                    .'Tests drop every table in their database.'
                );
            }
        }
    }
}
