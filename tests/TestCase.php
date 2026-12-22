<?php

namespace Tests;

use App\Helpers\Helpers;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Module switches saved in the local settings file must not decide
        // which tests pass: every test starts without them and falls back to
        // MODULES_DEFAULT_ENABLED from phpunit.xml.
        $settings = Helpers::getSettings();
        unset($settings['modules']);
        Helpers::setTestSettingsOverride($settings);
    }

    protected function tearDown(): void
    {
        Helpers::setTestSettingsOverride(null);

        // Symfony keeps the host allowlist in a static, which would otherwise
        // leak from one test's APP_URL into the next test.
        Request::setTrustedHosts([]);

        parent::tearDown();
    }
}
