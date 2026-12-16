<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class TrustProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_probe-ip', fn (Request $request) => ['ip' => $request->ip()]);
    }

    #[Test]
    public function forwarded_client_ip_is_ignored_when_no_proxy_is_trusted(): void
    {
        config(['security.trusted_proxies' => []]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->getJson('/_probe-ip', ['X-Forwarded-For' => '198.51.100.10'])
            ->assertOk()
            ->assertJson(['ip' => '203.0.113.50']);
    }

    #[Test]
    public function forwarded_client_ip_is_used_when_the_peer_is_a_trusted_proxy(): void
    {
        config(['security.trusted_proxies' => ['203.0.113.50']]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->getJson('/_probe-ip', ['X-Forwarded-For' => '198.51.100.10'])
            ->assertOk()
            ->assertJson(['ip' => '198.51.100.10']);
    }

    #[Test]
    public function a_forwarded_header_from_an_untrusted_peer_is_still_ignored(): void
    {
        config(['security.trusted_proxies' => ['203.0.113.50']]);

        // The connection comes from an address that is NOT a trusted proxy,
        // so its X-Forwarded-For must be treated as client-supplied garbage.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->getJson('/_probe-ip', ['X-Forwarded-For' => '198.51.100.10'])
            ->assertOk()
            ->assertJson(['ip' => '203.0.113.99']);
    }
}
