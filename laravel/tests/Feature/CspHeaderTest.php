<?php

namespace Tests\Feature;

use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CspHeaderTest extends TestCase
{
    #[Test]
    public function csp_is_report_only_by_default(): void
    {
        config(['security.csp_enforce' => false]);

        $response = $this->get('/');

        $response->assertHeader('Content-Security-Policy-Report-Only');
        $response->assertHeaderMissing('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy-Report-Only'));
    }

    #[Test]
    public function csp_is_enforced_when_configured(): void
    {
        config(['security.csp_enforce' => true]);

        $response = $this->get('/');

        $response->assertHeader('Content-Security-Policy');
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
    }
}
