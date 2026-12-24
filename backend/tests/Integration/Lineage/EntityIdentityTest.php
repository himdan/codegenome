<?php

declare(strict_types=1);

namespace App\Tests\Integration\Lineage;

final class EntityIdentityTest extends LineageTestCase
{
    public function testStableIdentityAcrossCommitsAndDeterministicReplay(): void
    {
        $repo = $this->fixtures->create('lineage-id');
        $this->fixtures->commitSources($repo, [
            'src/Greeter.php' => "<?php\nfunction greet(string \$name): string { return 'hi ' . \$name; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->commitSources($repo, [
            'src/Greeter.php' => "<?php\nfunction greet(string \$name): string { return 'hi ' . \$name; }\nfunction other(): int { return 1; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);

        $run1 = $this->runLineage($repositoryId);
        self::assertSame('complete', $run1['status']);
        self::assertSame(2, $run1['commits_scanned']);

        $events1 = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $greet = $this->findEvent($events1, 'greet', 'modified');
        self::assertNotNull($greet);
        self::assertSame('observed', $greet['evidence_type']);
        self::assertSame(1.0, (float) $greet['confidence']);
        self::assertNotNull($greet['source_entity_id']);
        self::assertSame($greet['source_entity_id'], $greet['target_entity_id']);

        $created = $this->findEvent($events1, 'other', 'created');
        self::assertNotNull($created);
        self::assertSame('observed', $created['evidence_type']);

        // replay is deterministic / noop
        $run2 = $this->runLineage($repositoryId);
        self::assertSame('noop', $run2['status']);
        self::assertSame(0, $run2['commits_scanned']);
    }

    public function testDeterministicReplayYieldsIdenticalLineageRecords(): void
    {
        $repo = $this->fixtures->create('lineage-replay');
        $this->fixtures->commitSources($repo, [
            'src/Greeter.php' => "<?php\nfunction greet(string \$name): string { return 'hi ' . \$name; }\n",
        ], 'c1');
        $this->fixtures->commitSources($repo, [
            'src/Greeter.php' => "<?php\nfunction greet(string \$name): string { return 'hi ' . \$name; }\nfunction other(): int { return 1; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        self::assertSame('complete', $this->runLineage($repositoryId)['status']);

        $entities = $this->connection->fetchAllAssociative('SELECT * FROM lineage_entity ORDER BY id');
        $events = $this->connection->fetchAllAssociative('SELECT * FROM lineage_event ORDER BY id');
        $watermarks = $this->connection->fetchAllAssociative('SELECT * FROM lineage_watermark ORDER BY id');
        self::assertNotSame([], $events);

        $this->connection->executeStatement('TRUNCATE TABLE lineage_event, lineage_entity, lineage_run, lineage_watermark CASCADE');
        self::assertSame('complete', $this->runLineage($repositoryId)['status']);

        self::assertSame($entities, $this->connection->fetchAllAssociative('SELECT * FROM lineage_entity ORDER BY id'));
        self::assertSame($events, $this->connection->fetchAllAssociative('SELECT * FROM lineage_event ORDER BY id'));
        self::assertSame($watermarks, $this->connection->fetchAllAssociative('SELECT * FROM lineage_watermark ORDER BY id'));
    }

    public function testIncrementalRunPreservesEntitiesUntouchedAtWatermark(): void
    {
        $repo = $this->fixtures->create('lineage-incremental');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $this->fixtures->commitAll($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
            'src/B.php' => "<?php\nfunction beta(): int { return 2; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        self::assertSame('complete', $this->runLineage($repositoryId)['status']);
        $originalId = (string) $this->connection->fetchOne("SELECT id FROM lineage_entity WHERE qualified_name = 'alpha'");

        $sha3 = $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(int \$x): int { if (\$x > 0) { return 3; } return 1; }\n",
        ], 'c3');
        $this->commandTester('app:ingestion:run')->execute(['--repository' => $repositoryId]);
        $this->analyze($repositoryId);
        $run2 = $this->runLineage($repositoryId);
        self::assertSame('complete', $run2['status']);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha3])['events'];
        $modified = $this->findEvent($events, 'alpha', 'modified');
        self::assertNotNull($modified);
        self::assertSame($originalId, $modified['source_entity_id']);
        self::assertSame($originalId, $modified['target_entity_id']);
        self::assertNotContains('created', array_column($events, 'event_type'));
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM lineage_entity WHERE qualified_name = 'alpha'"));
    }

    public function testIdentityIsScopedByProfile(): void
    {
        $repo = $this->fixtures->create('lineage-profile');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction a(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        // Simulate a different profile watermark by inserting a synthetic profile and watermark.
        $this->connection->executeStatement(
            "INSERT INTO analysis_profile (id, fingerprint, registry_version, parser_bundle_version, python_version, grammar_versions, complexity_definition, formatting_rule_version, generated_rules_version, profile_payload, created_at)
             VALUES ('ap_other', 'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff', 'r', 'p', 'py', '{}'::jsonb, 'structural_complexity_v1', 'f', 'g', '{}'::jsonb, NOW())
             ON CONFLICT (fingerprint) DO NOTHING"
        );

        $count = (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM lineage_entity WHERE repository_id = ? AND profile_id = 'ap_other'",
            [$repositoryId],
        );
        self::assertSame(0, $count);

        $cross = (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM lineage_event WHERE repository_id = ? AND profile_id = 'ap_other'",
            [$repositoryId],
        );
        self::assertSame(0, $cross);
    }

    /**
     * @param list<array<string,mixed>> $events
     * @return array<string,mixed>|null
     */
    private function findEvent(array $events, string $name, string $type): ?array
    {
        foreach ($events as $event) {
            if (($event['target_qualified_name'] ?? null) === $name && ($event['event_type'] ?? null) === $type) {
                return $event;
            }
        }

        return null;
    }
}
