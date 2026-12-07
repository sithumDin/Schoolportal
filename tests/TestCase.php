<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A fixed Wednesday, so weekdays and term dates are predictable.
        $this->travelTo('2026-12-09 09:00:00');
        $this->withoutVite();
    }
}
