<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Seed only once per test process. */
    private static bool $seeded = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$seeded) {
            // DatabaseSeeder loads schema.sql (because DB_SEED_SCHEMA=true in
            // .env.testing), then the catalogue and the dummy data.
            $this->seed();

            self::$seeded = true;
        }
    }
}
