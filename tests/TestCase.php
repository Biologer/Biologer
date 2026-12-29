<?php

namespace Tests;

use App\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, CustomAssertArraySubset;

    use RefreshDatabase {
        refreshTestDatabase as traitRefreshTestDatabase;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
        ]);
    }

    protected function refreshTestDatabase()
    {
        if (in_array(
            DB::connection()->getDriverName(),
            ['mysql', 'mariadb'],
            true
        )) {
            return $this->refreshMySQLTestDatabase();
        }

        return $this->traitRefreshTestDatabase();
    }

    private function refreshMySQLTestDatabase()
    {
        if (! RefreshDatabaseState::$migrated) {
            if (! Schema::hasTable('users')) {
                DB::unprepared(
                    file_get_contents(
                        database_path('migrations_2025_11_23.sql')
                    )
                );
            }

            $this->artisan('migrate:fresh');

            $this->app[Kernel::class]->setArtisan(null);

            RefreshDatabaseState::$migrated = true;
        }

        $this->beginDatabaseTransaction();
    }
}
