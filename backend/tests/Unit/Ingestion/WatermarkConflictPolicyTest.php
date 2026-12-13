<?php

declare(strict_types=1);

namespace App\Tests\Unit\Ingestion;

use App\Ingestion\Domain\Service\WatermarkConflictPolicy;
use PHPUnit\Framework\TestCase;

final class WatermarkConflictPolicyTest extends TestCase
{
    private WatermarkConflictPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new WatermarkConflictPolicy();
    }

    public function testNoWatermarkMeansNoConflictAndFullScan(): void
    {
        self::assertSame(
            ['conflict' => false, 'after_sha' => null],
            $this->policy->evaluate(null, 'head', true)
        );
    }

    public function testAncestorWatermarkEnablesIncrementalScan(): void
    {
        self::assertSame(
            ['conflict' => false, 'after_sha' => 'watermark'],
            $this->policy->evaluate('watermark', 'head', true)
        );
    }

    public function testSameHeadIsANoOpButNotAConflict(): void
    {
        self::assertSame(
            ['conflict' => false, 'after_sha' => 'head'],
            $this->policy->evaluate('head', 'head', false)
        );
    }

    public function testNonAncestorWatermarkIsAConflict(): void
    {
        self::assertSame(
            ['conflict' => true, 'after_sha' => null],
            $this->policy->evaluate('watermark', 'head', false)
        );
    }
}
