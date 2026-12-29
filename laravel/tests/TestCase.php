<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * The base URL to use while testing the application.
     *
     * @var string
     */
    protected function setUp(): void
    {
        parent::setUp();
        // HTTP feature tests are independent of front-end artifacts; a separate
        // production build and Chromium suite exercise the real Vite assets.
        $this->withoutVite();
    }

    protected $baseUrl = 'http://localhost';
}
