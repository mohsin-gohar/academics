<?php

namespace Tests\Feature;

use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class CspHeaderTest extends TestCase
{
    #[Test]
    public function csp_is_report_only_when_configured(): void
    {
        config(['security.csp_enforce' => false]);

        $response = $this->get('/');

        $response->assertHeader('Content-Security-Policy-Report-Only');
        $response->assertHeaderMissing('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy-Report-Only'));
    }

    #[Test]
    public function csp_is_enforced_by_default(): void
    {
        $response = $this->get('/');

        $response->assertHeader('Content-Security-Policy');
        $response->assertHeaderMissing('Content-Security-Policy-Report-Only');
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    #[Test]
    public function script_src_has_no_unsafe_inline_and_requires_a_nonce(): void
    {
        $response = $this->get('/');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src [^;]*'nonce-[A-Za-z0-9+\/=]+'/", $csp);

        $scriptSrc = '';
        if (preg_match('/script-src ([^;]+);/', $csp, $m) === 1) {
            $scriptSrc = $m[1];
        }
        $this->assertStringNotContainsString('unsafe-inline', $scriptSrc);
    }

    #[Test]
    public function style_src_keeps_the_documented_unsafe_inline_exception(): void
    {
        $response = $this->get('/');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        if (preg_match('/style-src ([^;]+);/', $csp, $m) === 1) {
            $this->assertStringContainsString("'unsafe-inline'", $m[1]);
        } else {
            $this->fail('style-src directive missing from CSP');
        }
    }

    #[Test]
    public function inline_scripts_in_rendered_pages_carry_the_header_nonce(): void
    {
        $response = $this->get('/');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertSame(
            1,
            preg_match("/'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $m),
            'CSP header must contain a nonce'
        );
        $nonce = $m[1];

        $this->assertSame(
            1,
            preg_match('/<script nonce="' . preg_quote($nonce, '/') . '">/', (string) $response->getContent()),
            'Rendered inline scripts must carry the exact CSP nonce'
        );
    }

    #[Test]
    public function the_nonce_differs_between_requests(): void
    {
        $first = $this->get('/');
        $second = $this->get('/');

        preg_match("/'nonce-([A-Za-z0-9+\/=]+)'/", (string) $first->headers->get('Content-Security-Policy'), $a);
        preg_match("/'nonce-([A-Za-z0-9+\/=]+)'/", (string) $second->headers->get('Content-Security-Policy'), $b);

        $this->assertNotSame($a[1] ?? '', $b[1] ?? '', 'CSP nonces must be per-request');
    }
}
