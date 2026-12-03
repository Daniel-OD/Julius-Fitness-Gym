<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        // Symfony keeps the host allowlist in a static, which would otherwise
        // leak from one test's APP_URL into the next test.
        Request::setTrustedHosts([]);

        parent::tearDown();
    }
}
