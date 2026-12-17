<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

final class GoldenLanguageLocTest extends AnalysisTestCase
{
    public function testInitialAnalysisMeasuresLocAndEntitiesForSupportedLanguages(): void
    {
        $repository = $this->fixtures->create('golden');
        $this->fixtures->commitSources($repository, [
            'src/Greeter.php' => "<?php\nclass Greeter {\n    public function greet(\$name) {\n        if (\$name) {\n            return \$name;\n        }\n        return 'hi';\n    }\n}\n",
            'src/calc.py' => "def double(x):\n    if x > 0:\n        return x * 2\n    return 0\n",
            'README.md' => "# Demo\nhello\n",
        ]);
        $repositoryId = $this->registerAndIngest($repository);

        $result = $this->analyze($repositoryId);

        self::assertSame('succeeded', $result['status']);
        self::assertContains($result['analysisMode'], ['change', 'full']);
        $counts = $result['counts'];
        self::assertSame(6, $counts['files_total']);
        self::assertSame(2, $counts['files_analyzed']);
        self::assertSame(1, $counts['files_unsupported']);
        self::assertSame(0, $counts['files_failed']);
        self::assertGreaterThan(0, $counts['entity_count']);
        self::assertSame('complete', $result['completeness']['raw_loc']);
        self::assertSame('complete', $result['completeness']['authored_loc']);

        $versions = $result['versions'];
        self::assertArrayHasKey('python_version', $versions);
        self::assertArrayHasKey('tree_sitter_version', $versions);
        self::assertArrayHasKey('grammar_versions', $versions);
        self::assertNotEmpty($versions['grammar_versions']);

        $files = $this->connection->fetchAllAssociative('SELECT path, status, total_lines, code_lines, loc_exactness, loc_evidence, entity_status FROM file_analysis ORDER BY path');
        $byPath = array_column($files, null, 'path');

        self::assertSame('analyzed', $byPath['src/Greeter.php']['status']);
        self::assertSame(9, (int) $byPath['src/Greeter.php']['total_lines']);
        self::assertSame(9, (int) $byPath['src/Greeter.php']['code_lines']);
        self::assertSame('exact', $byPath['src/Greeter.php']['loc_exactness']);
        self::assertSame('observed', $byPath['src/Greeter.php']['loc_evidence']);

        self::assertSame('analyzed', $byPath['src/calc.py']['status']);
        self::assertSame(4, (int) $byPath['src/calc.py']['total_lines']);
        self::assertSame('observed', $byPath['src/calc.py']['loc_evidence']);

        self::assertSame('unsupported', $byPath['README.md']['status']);
        self::assertNull($byPath['README.md']['total_lines']);
    }

    public function testStatusReturnsSafelySanitizedEvidence(): void
    {
        $repository = $this->fixtures->create('status-safe');
        $this->fixtures->commitSources($repository, ['src/A.php' => "<?php\nfunction a() { return 1; }\n"]);
        $repositoryId = $this->registerAndIngest($repository);
        $run = $this->analyze($repositoryId);

        $status = $this->analysisStatus($repositoryId, ['--files' => true]);

        self::assertSame($run['runId'], $status['run']['id']);
        self::assertSame('succeeded', $status['run']['status']);
        self::assertNotEmpty($status['commits']);
        self::assertNotEmpty($status['versions']);
        $serialized = json_encode($status, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('/tmp/', $serialized);
        self::assertStringNotContainsString('CODEGENOME_GIT_HTTPS_TOKEN', $serialized);
    }
}
