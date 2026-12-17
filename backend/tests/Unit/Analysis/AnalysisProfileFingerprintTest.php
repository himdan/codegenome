<?php

declare(strict_types=1);

namespace App\Tests\Unit\Analysis;

use App\Analysis\Domain\Service\AnalysisProfileFingerprint;
use PHPUnit\Framework\TestCase;

final class AnalysisProfileFingerprintTest extends TestCase
{
    /** @return array<string,mixed> */
    private function parserProfile(): array
    {
        return [
            'runtime_version' => 'python-3.14.11;tree-sitter-0.27.0',
            'grammars' => [
                'php' => ['name' => 'tree-sitter-php', 'version' => '0.25.2'],
                'python' => ['name' => 'tree-sitter-python', 'version' => '0.25.0'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function profilePayload(): array
    {
        return [
            'profile_id' => 'codegenome-analysis-v1',
            'complexity_definition' => 'structural_complexity_v1',
            'formatting_rule_version' => 'formatting_v1_structural_fingerprint',
            'generated_rules_version' => 'generated_v1_markers_paths',
            'loc_rule_version' => 'loc_v1_code_wins',
            'languages' => [
                ['name' => 'php', 'extensions' => ['.php'], 'grammar' => 'tree-sitter-php', 'grammar_package' => 'tree-sitter-php'],
            ],
        ];
    }

    private function fingerprintService(): AnalysisProfileFingerprint
    {
        $path = tempnam(sys_get_temp_dir(), 'cg-profile-');
        self::assertIsString($path);
        file_put_contents($path, json_encode($this->profilePayload(), JSON_THROW_ON_ERROR));

        return new AnalysisProfileFingerprint($path);
    }

    public function testFingerprintIsStableForSameProfile(): void
    {
        $service = $this->fingerprintService();
        $first = $service->build($this->parserProfile());
        $second = $service->build($this->parserProfile());

        self::assertSame($first['fingerprint'], $second['fingerprint']);
        self::assertSame($first['id'], $second['id']);
        self::assertSame(64, strlen($first['fingerprint']));
        self::assertStringStartsWith('ap_', $first['id']);
    }

    public function testFingerprintChangesWhenGrammarVersionChanges(): void
    {
        $service = $this->fingerprintService();
        $baseline = $service->build($this->parserProfile());
        $changed = $this->parserProfile();
        $changed['grammars']['php']['version'] = '0.26.0';
        $result = $service->build($changed);

        self::assertNotSame($baseline['fingerprint'], $result['fingerprint']);
        self::assertNotSame($baseline['id'], $result['id']);
    }

    public function testPayloadCarriesAllVersionDimensions(): void
    {
        $payload = $this->fingerprintService()->build($this->parserProfile())['payload'];

        foreach (['python_version', 'tree_sitter_version', 'grammar_versions', 'complexity_definition', 'formatting_rule_version', 'generated_rules_version', 'loc_rule_version'] as $key) {
            self::assertArrayHasKey($key, $payload);
        }
        self::assertSame('3.14.11', $payload['python_version']);
        self::assertSame('0.27.0', $payload['tree_sitter_version']);
    }
}
