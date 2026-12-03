<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $application = parent::createApplication();

        $this->ensureDatabaseIsIsolated($application);

        $application['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));

        return $application;
    }

    /**
     * Se ejecuta antes de que RefreshDatabase pueda modificar una base de datos.
     */
    protected function ensureDatabaseIsIsolated(Application $application): void
    {
        $configuration = $application['config'];

        if (! $application->environment('testing')
            || $configuration->get('database.default') !== 'sqlite'
            || $configuration->get('database.connections.sqlite.driver') !== 'sqlite'
            || $configuration->get('database.connections.sqlite.database') !== ':memory:'
            || ! empty($configuration->get('database.connections.sqlite.url'))) {
            throw new RuntimeException('Las pruebas requieren APP_ENV=testing y SQLite :memory: sin DB_URL. No se modificó la base de datos.');
        }
    }
}
