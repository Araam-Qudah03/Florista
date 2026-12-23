<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * On the Windows workstation vendor/ is a junction to a folder outside OneDrive (scripts/dev-windows.ps1), so
     * Laravel would infer the app's folder from vendor's real path. Name the app's folder explicitly.
     */
    public function createApplication(): Application
    {
        $_ENV['APP_BASE_PATH'] = dirname(__DIR__);

        return parent::createApplication();
    }
}
