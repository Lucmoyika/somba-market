<?php

namespace Tests\Unit;

use Tests\TestCase;

class TestingDatabaseConfigurationTest extends TestCase
{
    public function test_tests_use_an_isolated_sqlite_database(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }
}
