<?php

declare(strict_types=1);

namespace App\Tests\Unit\Analysis;

use App\Analysis\Domain\Service\FormattingChangeClassifier;
use PHPUnit\Framework\TestCase;

final class FormattingChangeClassifierTest extends TestCase
{
    private FormattingChangeClassifier $classifier;

    protected function setUp(): void
    {
        $this->classifier = new FormattingChangeClassifier();
    }

    public function testEqualStructuralFingerprintsAreFormattingOnly(): void
    {
        $result = $this->classifier->classify('abc123', 'abc123');

        self::assertSame('formatting_only', $result['label']);
        self::assertSame('observed:structural_fingerprint_equal', $result['basis']);
        self::assertNotNull($result['evidence']);
    }

    public function testChangedStructuralFingerprintsAreSemanticChange(): void
    {
        $result = $this->classifier->classify('abc123', 'def456');

        self::assertSame('semantic_change', $result['label']);
        self::assertSame('observed:structural_fingerprint_changed', $result['basis']);
        self::assertNotNull($result['evidence']);
    }

    /** @return iterable<string,array{?string,?string}> */
    public static function missingFingerprintCases(): iterable
    {
        yield 'no current' => [null, 'abc123'];
        yield 'no parent' => ['abc123', null];
        yield 'both missing' => [null, null];
    }

    /** @dataProvider missingFingerprintCases */
    public function testMissingFingerprintIsUnknownNotZero(?string $current, ?string $parent): void
    {
        $result = $this->classifier->classify($current, $parent);

        self::assertSame('unknown', $result['label']);
        self::assertSame('unknown:missing_structural_fingerprint', $result['basis']);
        self::assertNull($result['evidence']);
    }
}
