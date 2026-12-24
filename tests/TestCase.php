<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase drops every table, so refuse to boot against anything
     * but the in-memory database.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']['database.default'];
        $database = $app['config']["database.connections.{$connection}.database"];

        if ($app->configurationIsCached() || $database !== ':memory:') {
            throw new RuntimeException('Refusing to run tests: the database is not the in-memory SQLite one.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
