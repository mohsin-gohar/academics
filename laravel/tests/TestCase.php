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
    protected $baseUrl = 'http://localhost';

    protected function tearDown(): void
    {
        // The tenant binding is per-request; tests that set it directly must
        // not leak it into the next test.
        app()->forgetInstance('tenant.school_id');

        parent::tearDown();
    }
}
