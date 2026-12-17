<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

final class EntityExtractionTest extends AnalysisTestCase
{
    public function testNestedEntitiesCarryComplexityAndEvidence(): void
    {
        $repository = $this->fixtures->create('entities');
        $this->fixtures->commitSources($repository, [
            'src/Nested.php' => "<?php\nclass C {\n    public function a(\$x) {\n        if (\$x > 0) {\n            foreach (\$x as \$v) {\n                if (\$v) { return \$v; }\n            }\n        }\n        return 0;\n    }\n}\n",
        ]);
        $repositoryId = $this->registerAndIngest($repository);

        $result = $this->analyze($repositoryId);
        self::assertSame('succeeded', $result['status']);

        $entities = $this->connection->fetchAllAssociative(
            'SELECT e.* FROM structural_entity e JOIN file_analysis f ON f.id = e.file_analysis_id WHERE f.path = :path ORDER BY e.ordinal',
            ['path' => 'src/Nested.php']
        );
        self::assertNotEmpty($entities);
        self::assertSame(range(1, count($entities)), array_map('intval', array_column($entities, 'ordinal')));

        $kinds = array_column($entities, 'kind');
        self::assertContains('class', $kinds);
        self::assertContains('method', $kinds);

        foreach ($entities as $entity) {
            self::assertContains($entity['evidence_type'], ['observed', 'inferred', 'probabilistic', 'unknown']);
            self::assertSame('structural_complexity_v1', $entity['complexity_definition']);
            self::assertSame((int) $entity['complexity_value'], 1 + (int) $entity['branch_points']);
            self::assertGreaterThanOrEqual(0, (int) $entity['max_nesting_depth']);
            self::assertGreaterThanOrEqual((int) $entity['start_line'], (int) $entity['end_line']);
        }

        $method = null;
        foreach ($entities as $entity) {
            if ($entity['kind'] === 'method') {
                $method = $entity;
                break;
            }
        }
        self::assertNotNull($method);
        self::assertGreaterThanOrEqual(3, (int) $method['branch_points']);
        self::assertGreaterThanOrEqual(2, (int) $method['max_nesting_depth']);
        self::assertNotNull($method['parent_entity_id']);
    }
}
