<?php

namespace Tests\Unit;

use App\Services\ProductionMailPolicy;
use PHPUnit\Framework\TestCase;

final class ProductionMailPolicyTest extends TestCase
{
    public function test_real_delivery_and_nested_delivery_only_composites_are_permitted(): void
    {
        $mailers = [
            'primary' => ['transport' => 'smtp'],
            'secondary' => ['transport' => 'ses'],
            'rotation' => ['transport' => 'roundrobin', 'mailers' => ['primary', 'secondary']],
            'failover' => ['transport' => 'failover', 'mailers' => ['rotation', 'primary']],
        ];
        self::assertTrue(ProductionMailPolicy::permitsDelivery('primary', $mailers));
        self::assertTrue(ProductionMailPolicy::permitsDelivery('failover', $mailers));
    }

    public function test_non_delivery_aliases_and_nested_logging_fallbacks_fail_closed(): void
    {
        $mailers = [
            'smtp' => ['transport' => 'smtp'],
            'alias' => ['transport' => 'log'],
            'memory' => ['transport' => 'array'],
            'nested' => ['transport' => 'roundrobin', 'mailers' => ['smtp', 'memory']],
            'failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'alias']],
            'outer' => ['transport' => 'failover', 'mailers' => ['smtp', 'nested']],
        ];
        foreach (['alias', 'memory', 'nested', 'failover', 'outer'] as $mailer) {
            self::assertFalse(ProductionMailPolicy::permitsDelivery($mailer, $mailers));
        }
    }

    public function test_invalid_unknown_and_cyclic_configuration_is_rejected(): void
    {
        $mailers = [
            'cycle-a' => ['transport' => 'failover', 'mailers' => ['cycle-b']],
            'cycle-b' => ['transport' => 'roundrobin', 'mailers' => ['cycle-a']],
            'empty' => ['transport' => 'failover', 'mailers' => []],
            'missing' => ['transport' => 'failover', 'mailers' => ['unconfigured']],
            'bogus' => ['transport' => 'unknown-transport'],
        ];
        foreach (['cycle-a', 'cycle-b', 'empty', 'missing', 'bogus', 'not-present', '', null] as $mailer) {
            self::assertFalse(ProductionMailPolicy::permitsDelivery($mailer, $mailers));
        }
        self::assertFalse(ProductionMailPolicy::permitsDelivery('smtp', null));
    }
    public function test_url_overrides_are_checked_as_effective_transport(): void
    {
        self::assertTrue(ProductionMailPolicy::permitsDelivery('primary', ['primary'=>['transport'=>'smtp','url'=>'smtp://mail.example.test:587']]));
        foreach (['', 'log://mail.example.test', 'array://mail.example.test','smtp://mail.example.test?driver=log','not-a-valid-provider'] as $url) {
            self::assertFalse(ProductionMailPolicy::permitsDelivery('primary', ['primary'=>['transport'=>'smtp','url'=>$url]]));
        }
        self::assertFalse(ProductionMailPolicy::permitsDelivery('fallback',['fallback'=>['transport'=>'failover','mailers'=>['primary']],'primary'=>['transport'=>'smtp','url'=>'smtp://mail.example.test?driver=array']]));
    }
}
