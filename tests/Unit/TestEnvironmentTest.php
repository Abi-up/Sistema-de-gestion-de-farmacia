<?php

namespace Tests\Unit;

use RuntimeException;
use Tests\TestCase;

class TestEnvironmentTest extends TestCase
{
    public function test_suite_uses_an_in_memory_database_and_array_sessions(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->assertSame('array', config('session.driver'));
    }

    public function test_guard_rejects_a_mariadb_connection(): void
    {
        config(['database.default' => 'mariadb']);

        $this->expectException(RuntimeException::class);

        $this->ensureDatabaseIsIsolated($this->app);
    }

    public function test_guard_rejects_a_persistent_sqlite_database(): void
    {
        config(['database.connections.sqlite.database' => '/tmp/vitalis-not-a-test.sqlite']);

        $this->expectException(RuntimeException::class);

        $this->ensureDatabaseIsIsolated($this->app);
    }

    public function test_guard_rejects_a_database_url(): void
    {
        config(['database.connections.sqlite.url' => 'sqlite:///tmp/vitalis-not-a-test.sqlite']);

        $this->expectException(RuntimeException::class);

        $this->ensureDatabaseIsIsolated($this->app);
    }

    public function test_guard_rejects_a_non_testing_environment(): void
    {
        $this->app->instance('env', 'local');

        $this->expectException(RuntimeException::class);

        $this->ensureDatabaseIsIsolated($this->app);
    }
}
