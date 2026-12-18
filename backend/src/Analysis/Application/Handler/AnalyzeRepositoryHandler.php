<?php

declare(strict_types=1);

namespace App\Analysis\Application\Handler;

use App\Analysis\Application\DTO\AnalyzeRepositoryResult;
use App\Analysis\Application\DTO\ParserInput;
use App\Analysis\Domain\Port\AnalysisStorePort;
use App\Analysis\Domain\Port\RepositoryEvidencePort;
use App\Analysis\Domain\Port\SourceParserPort;
use App\Analysis\Domain\Service\AnalysisProfileFingerprint;
use App\Analysis\Domain\Service\FormattingChangeClassifier;
use App\Analysis\Domain\Service\GeneratedCodeDetector;
use App\Analysis\Infrastructure\Persistence\ParserArtifactWriter;
use App\Ingestion\Application\DTO\SafeIngestionError;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;

final class AnalyzeRepositoryHandler
{
    public function __construct(
        private readonly RepositoryEvidencePort $evidence,
        private readonly SourceParserPort $parser,
        private readonly AnalysisStorePort $store,
        private readonly AnalysisProfileFingerprint $fingerprinter,
        private readonly ParserArtifactWriter $artifactWriter,
        private readonly SourceReferenceSanitizer $sanitizer,
        private readonly int $maxFilesPerRun,
        private readonly int $maxFileSizeBytes,
        private readonly int $maxRuntimeSeconds,
        private readonly string $profilePath,
    ) {
    }

    /**
     * @param array<string,mixed> $options
     */
    public function handle(
        string $repositoryReference,
        string $requestedScope,
        ?string $requestedCommitSha,
        string $analysisMode,
        bool $reanalyze,
        array $options = [],
    ): AnalyzeRepositoryResult {
        $startedAt = new \DateTimeImmutable();
        $runId = $this->ulid('run');

        $repo = $this->evidence->findRepository($repositoryReference);
        if ($repo === null) {
            return $this->failedResult($runId, $requestedScope, $requestedCommitSha, $analysisMode, 'not_ingested', 'Repository is not registered or ingested.', $startedAt, options: $options);
        }
        $repositoryId = (string) $repo['id'];
        $sourceReference = (string) $repo['source_reference'];
        $scopeRef = $requestedScope !== '' ? $requestedScope : 'default_branch_head';
        $analysisProfile = $this->fingerprinter->build($this->parser->probeProfile());
        $profile = $this->store->upsertProfile($analysisProfile, $startedAt);
        $profileId = (string) $profile['id'];
        $watermark = $this->store->findWatermark($repositoryId, $scopeRef);
        $ingestionWatermark = $this->evidence->findIngestionWatermark($repositoryId, $scopeRef);
        $headSha = $requestedCommitSha ?? ($ingestionWatermark['last_ingested_commit_sha'] ?? null);
        if ($headSha === null) {
            return $this->failedResult($runId, $scopeRef, $requestedCommitSha, $analysisMode, 'ingestion_evidence_missing', 'No ingested head commit is available for this scope.', $startedAt, $profileId, $analysisProfile['fingerprint'], options: $options);
        }

        if ($watermark !== null && !$reanalyze) {
            if ($watermark['profile_id'] !== $profileId) {
                return $this->failedResult($runId, $scopeRef, $requestedCommitSha, $analysisMode, 'profile_mismatch', 'Analysis profile changed; explicit re-analysis is required.', $startedAt, $profileId, $analysisProfile['fingerprint'], options: $options);
            }
            $lastSha = (string) $watermark['last_analyzed_commit_sha'];
            if (!$this->evidence->isAncestor($sourceReference, $lastSha, $headSha)) {
                return $this->failedResult($runId, $scopeRef, $requestedCommitSha, $analysisMode, 'history_rewrite', 'Previously analyzed commit is not an ancestor of the requested head.', $startedAt, $profileId, $analysisProfile['fingerprint'], options: $options);
            }
        }

        $fromSha = ($watermark !== null && !$reanalyze && $analysisMode !== 'full') ? (string) $watermark['last_analyzed_commit_sha'] : null;
        $commits = $this->evidence->listCommitRange($sourceReference, $headSha, $fromSha);
        if (count($commits) > $this->maxFilesPerRun) {
            return $this->failedResult($runId, $scopeRef, $requestedCommitSha, $analysisMode, 'limit_exceeded', 'Analysis scope exceeds the configured file limit.', $startedAt, $profileId, $analysisProfile['fingerprint'], options: $options);
        }

        $config = $this->loadProfile();
        $this->store->createRun([
            'id' => $runId,
            'repository_id' => $repositoryId,
            'profile_id' => $profileId,
            'trigger_type' => (string) ($options['trigger_type'] ?? 'manual'),
            'execution_mode' => (string) ($options['execution_mode'] ?? 'synchronous'),
            'analysis_mode' => $analysisMode,
            'requested_scope' => $scopeRef,
            'requested_commit_sha' => $requestedCommitSha,
            'from_commit_sha' => $fromSha,
            'resolved_head_sha' => $headSha,
            'status' => 'running',
            'actor' => $options['actor'] ?? null,
            'config_snapshot' => [
                'max_files_per_run' => $this->maxFilesPerRun,
                'max_file_size_bytes' => $this->maxFileSizeBytes,
                'max_runtime_seconds' => $this->maxRuntimeSeconds,
                'profile' => $analysisProfile,
            ],
            'parser_runtime_version' => (string) ($analysisProfile['payload']['parser_runtime_version'] ?? 'unknown'),
        ], $startedAt);

        $counts = [
            'commits_discovered' => count($commits),
            'commits_analyzed' => 0,
            'commits_skipped' => 0,
            'files_total' => 0,
            'files_analyzed' => 0,
            'files_reused' => 0,
            'files_unsupported' => 0,
            'files_not_analyzable' => 0,
            'files_failed' => 0,
            'files_generated' => 0,
            'formatting_only_files' => 0,
            'semantic_change_files' => 0,
            'unknown_formatting_files' => 0,
            'entity_count' => 0,
            'raw_total_lines' => 0,
            'raw_blank_lines' => 0,
            'raw_comment_lines' => 0,
            'raw_code_lines' => 0,
            'authored_total_lines' => 0,
            'authored_blank_lines' => 0,
            'authored_comment_lines' => 0,
            'authored_code_lines' => 0,
        ];
        $completeness = ['raw_loc' => 'complete', 'authored_loc' => 'complete'];
        $artifactRows = [];
        $pendingCommits = [];
        $seenFiles = [];
        $terminalStatus = 'succeeded';
        $errorCategory = null;
        $errorMessage = null;
        $generator = new GeneratedCodeDetector((array) ($config['generated_rules'] ?? []));
        $formatter = new FormattingChangeClassifier();

        foreach ($commits as $commitSha) {
            $tree = $this->evidence->listTree($sourceReference, $commitSha);
            if (count($tree) > $this->maxFilesPerRun) {
                $errorCategory = 'limit_exceeded';
                $errorMessage = 'Commit tree exceeds the configured file limit.';
                $terminalStatus = 'failed';
                break;
            }
            $newFiles = [];
            $reusedFiles = [];
            $reusedPaths = [];
            $commitFiles = [];
            $entities = [];
            $commitId = $this->ulid('cm');
            $commitCounts = $this->emptyCommitCounts(count($tree));
            $treeFingerprint = $this->treeFingerprint($tree);
            $languageMap = $this->languageMap($config);

            $changeContext = $this->evidence->getCommitContext($repositoryId, $commitSha);
            $parentSha = $changeContext['parent_sha'];
            $changeTypeByPath = [];
            foreach ($changeContext['file_changes'] as $change) {
                $changeTypeByPath[(string) $change['path']] = (string) $change['change_type'];
            }
            $parentBlobByPath = [];
            if ($parentSha !== null) {
                foreach ($this->evidence->listTree($sourceReference, $parentSha) as $parentEntry) {
                    $parentBlobByPath[(string) $parentEntry['path']] = (string) $parentEntry['blob_sha'];
                }
            }

            foreach ($tree as $entry) {
                $path = (string) $entry['path'];
                $blobSha = (string) $entry['blob_sha'];
                $kind = (string) $entry['kind'];
                $size = $entry['size'];
                $generated = $generator->detect($path, '');
                $fileKey = $repositoryId . '|' . $path . '|' . $blobSha . '|' . $profileId;
                $existing = $seenFiles[$fileKey] ?? $this->store->findFileAnalysis($repositoryId, $path, $blobSha, $profileId);
                if ($existing !== null) {
                    $newFiles[] = $this->reusedFileRow($existing, $repositoryId, $profileId, $runId, $commitSha, $generated);
                    $reusedFiles[] = $newFiles[array_key_last($newFiles)];
                    $reusedPaths[$path] = true;
                    $commitCounts['files_reused']++;
                    continue;
                }

                if ($kind !== 'blob' || ($size !== null && $size > $this->maxFileSizeBytes)) {
                    if ($size !== null && $size > $this->maxFileSizeBytes) {
                        $errorCategory = 'limit_exceeded';
                        $errorMessage = 'A file exceeds the configured size limit.';
                        $terminalStatus = 'failed';
                        break 2;
                    }
                    $preClassified = $this->preClassifiedRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, $kind, $generated);
                    $newFiles[] = $preClassified;
                    $commitCounts['files_not_analyzable']++;
                    continue;
                }

                $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $languageConfig = $languageMap[$extension] ?? null;
                $languageName = $languageConfig['language'] ?? null;
                if ($languageName === null) {
                    $newFiles[] = $this->unsupportedRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, $extension, $generated);
                    $commitCounts['files_unsupported']++;
                    continue;
                }

                $content = $this->evidence->readBlob($sourceReference, $blobSha);
                if ($content === '' || str_contains($content, "\0")) {
                    $newFiles[] = $this->binaryOrEmptyRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, $content, $generated);
                    $commitCounts[str_contains($content, "\0") ? 'files_not_analyzable' : 'files_analyzed']++;
                    continue;
                }
                if (strlen($content) > $this->maxFileSizeBytes) {
                    $errorCategory = 'limit_exceeded';
                    $errorMessage = 'A file exceeds the configured size limit.';
                    $terminalStatus = 'failed';
                    break 2;
                }

                $parentContent = null;
                $parentBlob = $parentBlobByPath[$path] ?? null;
                if ($parentBlob !== null && isset($changeTypeByPath[$path])) {
                    $parentContent = $this->evidence->readBlob($sourceReference, $parentBlob);
                }
                $parseInput = new ParserInput($path, $blobSha, $languageName, (string) ($languageConfig['grammar'] ?? ''), $content, $parentContent);
                $parsed = $this->parser->parseBatch([$parseInput]);
                if ($parsed === []) {
                    $newFiles[] = $this->failedRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, $languageName, 'internal', $generated);
                    $commitCounts['files_failed']++;
                    $completeness['raw_loc'] = 'partial';
                    $completeness['authored_loc'] = 'partial';
                    continue;
                }
                $r = $parsed[0];
                $generated = $generator->detect($path, $content);
                $generatedLabel = $generated['label'];
                $row = $this->parsedFileRow($r, $repositoryId, $profileId, $runId, $commitSha, $languageName, $generated);
                $row['parent_structural_fingerprint'] = $r->parentStructuralFingerprint;
                $newFiles[] = $row;
                $seenFiles[$fileKey] = $row;
                $parseFailure = $r->failure;
                if ($r->status !== 'analyzed') {
                    $commitCounts['files_failed']++;
                    $completeness['raw_loc'] = 'partial';
                    if ($generatedLabel !== 'generated' && $generatedLabel !== 'vendored') {
                        $completeness['authored_loc'] = 'partial';
                    }
                } else {
                    $commitCounts['files_analyzed']++;
                }
                $commitCounts['entity_count'] += count($r->entities);
                $loc = $r->loc;
                if (is_array($loc)) {
                    $this->addLoc($commitCounts, $loc, 'raw_');
                    if ($generatedLabel === 'generated' || $generatedLabel === 'vendored' || $generatedLabel === 'minified') {
                        $commitCounts['files_generated']++;
                    } else {
                        $this->addLoc($commitCounts, $loc, 'authored_');
                    }
                }
                $artifactRows[] = [
                    'run_id' => $runId,
                    'commit_sha' => $commitSha,
                    'path' => $path,
                    'blob_sha' => $blobSha,
                    'status' => $r->status,
                    'loc' => $loc,
                    'failure' => $parseFailure === null ? null : ['category' => $parseFailure['category'] ?? 'internal', 'message' => $this->sanitizer->sanitize((string) ($parseFailure['message'] ?? ''))],
                ];
                foreach ($r->entities as $entity) {
                    $entities[] = [
                        'id' => $this->ulid('ent'),
                        'file_analysis_id' => $row['id'],
                        'parent_ordinal' => $entity['parent_ordinal'] ?? null,
                        'ordinal' => $entity['ordinal'],
                        'kind' => $entity['kind'],
                        'name' => $entity['name'],
                        'qualified_name' => $entity['qualified_name'],
                        'start_line' => $entity['start_line'],
                        'start_column' => $entity['start_column'],
                        'end_line' => $entity['end_line'],
                        'end_column' => $entity['end_column'],
                        'branch_points' => $entity['branch_points'],
                        'max_nesting_depth' => $entity['max_nesting_depth'],
                        'complexity_value' => $entity['complexity_value'],
                        'complexity_definition' => $entity['complexity_definition'],
                        'evidence_type' => $entity['evidence'],
                        'created_at' => $startedAt->format('Y-m-d H:i:sP'),
                    ];
                }
            }

            $ordinalToId = [];
            foreach ($entities as $entity) {
                $ordinalToId[$entity['ordinal']] = $entity['id'];
            }
            foreach ($entities as $i => $entity) {
                $parent = $entity['parent_ordinal'];
                $entities[$i]['parent_entity_id'] = $parent === null ? null : ($ordinalToId[$parent] ?? null);
                unset($entities[$i]['parent_ordinal']);
            }

            // One analysis_commit_file row per changed path, classified from structural fingerprints.
            foreach ($changeContext['file_changes'] as $change) {
                if ($change['change_type'] === 'delete') {
                    continue;
                }
                $path = (string) $change['path'];
                $oldPath = isset($change['old_path']) ? (string) $change['old_path'] : null;
                $row = $this->findFileRowByPath($newFiles, $path) ?? $this->findFileRowByPath($reusedFiles, $path);
                $formatting = $formatter->classify(
                    isset($row['structural_fingerprint']) ? (string) $row['structural_fingerprint'] : null,
                    isset($row['parent_structural_fingerprint']) ? (string) $row['parent_structural_fingerprint'] : null,
                );
                $parentBlob = $parentBlobByPath[$path] ?? ($oldPath !== null ? ($parentBlobByPath[$oldPath] ?? null) : null);
                $commitFiles[] = [
                    'id' => $this->ulid('cf'),
                    'analysis_run_id' => $runId,
                    'analysis_commit_id' => $commitId,
                    'repository_id' => $repositoryId,
                    'commit_sha' => $commitSha,
                    'path' => $path,
                    'old_path' => $oldPath,
                    'change_type' => $change['change_type'],
                    'blob_sha' => $this->findBlobByPath($tree, $path),
                    'parent_blob_sha' => $parentBlob,
                    'file_analysis_id' => (string) ($row['id'] ?? ''),
                    'reused' => isset($reusedPaths[$path]),
                    'formatting_label' => $formatting['label'],
                    'formatting_basis' => $formatting['basis'],
                    'formatting_evidence' => $formatting['evidence'],
                    'created_at' => $startedAt->format('Y-m-d H:i:sP'),
                ];
                if ($formatting['label'] === 'formatting_only') {
                    $commitCounts['formatting_only_files']++;
                } elseif ($formatting['label'] === 'semantic_change') {
                    $commitCounts['semantic_change_files']++;
                } else {
                    $commitCounts['unknown_formatting_files']++;
                }
            }

            $pendingCommits[] = [
                'commit' => [
                    'id' => $commitId,
                    'analysis_run_id' => $runId,
                    'repository_id' => $repositoryId,
                    'commit_sha' => $commitSha,
                    'parent_sha' => $parentSha,
                    'tree_fingerprint' => $treeFingerprint,
                ] + $commitCounts + ['created_at' => $startedAt->format('Y-m-d H:i:sP')],
                'files' => $newFiles,
                'commit_files' => $commitFiles,
                'entities' => $entities,
            ];
            foreach ($counts as $key => $value) {
                if (isset($commitCounts[$key])) {
                    $counts[$key] += $commitCounts[$key];
                }
            }
            $counts['commits_analyzed']++;
        }

        $artifactRef = $this->artifactWriter->write($runId, $artifactRows);
        $finishedAt = new \DateTimeImmutable();
        if ($errorCategory !== null) {
            // A failed run persists no evidence: no commit, file, entity or watermark rows.
            $this->store->markRunTerminal($runId, 'failed', $counts + [
                'raw_loc_completeness' => $completeness['raw_loc'],
                'authored_loc_completeness' => $completeness['authored_loc'],
                'error_category' => $errorCategory,
                'safe_error_message' => $errorMessage,
                'parser_artifact_ref' => $artifactRef,
            ], $finishedAt);

            return $this->failedRunResult($runId, $repositoryId, $profileId, $analysisProfile['fingerprint'], $scopeRef, $requestedCommitSha, $analysisMode, (string) $errorCategory, (string) $errorMessage, $startedAt, $finishedAt, $artifactRef, $counts, $completeness);
        }

        if ($counts['files_failed'] > 0 || $completeness['raw_loc'] === 'partial') {
            $terminalStatus = 'partial';
        }
        $terminalCounts = $counts + [
            'raw_loc_completeness' => $completeness['raw_loc'],
            'authored_loc_completeness' => $completeness['authored_loc'],
            'parser_artifact_ref' => $artifactRef,
        ];
        $this->store->transactional(function () use ($pendingCommits, $runId, $repositoryId, $scopeRef, $headSha, $profileId, $terminalStatus, $terminalCounts, $finishedAt): void {
            foreach ($pendingCommits as $pending) {
                $this->store->persistCommitAnalysis($pending['commit'], $pending['files'], $pending['commit_files'], $pending['entities']);
            }
            $this->store->markRunTerminal($runId, $terminalStatus, $terminalCounts, $finishedAt);
            $this->store->upsertWatermark($repositoryId, $scopeRef, $headSha, $runId, $profileId, $finishedAt);
        });

        return new AnalyzeRepositoryResult(
            runId: $runId,
            repositoryId: $repositoryId,
            profileId: $profileId,
            profileFingerprint: $analysisProfile['fingerprint'],
            status: $terminalStatus,
            analysisMode: $analysisMode,
            requestedScope: $scopeRef,
            requestedCommitSha: $requestedCommitSha,
            fromCommitSha: $fromSha,
            resolvedHeadSha: $headSha,
            counts: $counts,
            completeness: $completeness,
            versions: $analysisProfile['payload'],
            startedAt: $startedAt,
            finishedAt: $finishedAt,
            parserArtifactRef: $artifactRef,
        );
    }

    /**
     * @param array<string,mixed> $options
     */
    private function failedResult(
        string $runId,
        string $scope,
        ?string $commitSha,
        string $mode,
        string $category,
        string $message,
        \DateTimeImmutable $startedAt,
        ?string $profileId = null,
        ?string $fingerprint = null,
        ?string $artifactRef = null,
        array $options = [],
    ): AnalyzeRepositoryResult {
        $this->store->createRun([
            'id' => $runId,
            'repository_id' => '',
            'profile_id' => $profileId ?? '',
            'trigger_type' => (string) ($options['trigger_type'] ?? 'manual'),
            'execution_mode' => (string) ($options['execution_mode'] ?? 'synchronous'),
            'analysis_mode' => $mode,
            'requested_scope' => $scope,
            'requested_commit_sha' => $commitSha,
            'from_commit_sha' => null,
            'resolved_head_sha' => null,
            'status' => 'failed',
            'actor' => $options['actor'] ?? null,
            'config_snapshot' => [],
            'parser_runtime_version' => 'unknown',
        ], $startedAt);
        $finishedAt = new \DateTimeImmutable();
        $this->store->markRunTerminal($runId, 'failed', [
            'error_category' => $category,
            'safe_error_message' => $message,
            'parser_artifact_ref' => $artifactRef,
        ], $finishedAt);

        return $this->failedRunResult($runId, '', $profileId, $fingerprint, $scope, $commitSha, $mode, $category, $message, $startedAt, $finishedAt, $artifactRef);
    }

    /**
     * @param array<string,int> $counts
     * @param array<string,string> $completeness
     */
    private function failedRunResult(
        string $runId,
        ?string $repositoryId,
        ?string $profileId,
        ?string $fingerprint,
        string $scope,
        ?string $commitSha,
        string $mode,
        string $category,
        string $message,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $finishedAt,
        ?string $artifactRef,
        array $counts = [],
        array $completeness = [],
    ): AnalyzeRepositoryResult {
        return new AnalyzeRepositoryResult(
            runId: $runId,
            repositoryId: $repositoryId ?? '',
            profileId: $profileId,
            profileFingerprint: $fingerprint,
            status: 'failed',
            analysisMode: $mode,
            requestedScope: $scope,
            requestedCommitSha: $commitSha,
            fromCommitSha: null,
            resolvedHeadSha: null,
            counts: $counts,
            completeness: $completeness,
            versions: [],
            startedAt: $startedAt,
            finishedAt: $finishedAt,
            parserArtifactRef: $artifactRef,
            error: new SafeIngestionError($category, $message),
        );
    }

    /** @param list<array{path:string,blob_sha:string,kind:string,size:int|null}> $tree */
    private function findBlobByPath(array $tree, string $path): string
    {
        foreach ($tree as $entry) {
            if ($entry['path'] === $path) {
                return (string) $entry['blob_sha'];
            }
        }

        return '';
    }

    /** @param list<array{path:string,blob_sha:string,kind:string,size:int|null}> $tree */
    private function treeFingerprint(array $tree): string
    {
        $parts = [];
        foreach ($tree as $entry) {
            $parts[] = $entry['path'] . "\0" . $entry['blob_sha'];
        }
        sort($parts, SORT_STRING);

        return hash('sha256', implode("\0", $parts));
    }

    /**
     * @param array<string,mixed> $config
     * @return array<string,array<string,string>>
     */
    private function languageMap(array $config): array
    {
        $map = [];
        foreach ((array) ($config['languages'] ?? []) as $lang) {
            if (!is_array($lang)) {
                continue;
            }
            $name = (string) $lang['name'];
            foreach ((array) ($lang['extensions'] ?? []) as $extension) {
                $map[ltrim(strtolower((string) $extension), '.')] = [
                    'language' => $name,
                    'grammar' => (string) ($lang['grammar'] ?? $name),
                ];
            }
        }

        return $map;
    }

    /** @return array<string,mixed> */
    private function loadProfile(): array
    {
        $raw = file_get_contents($this->profilePath);
        if ($raw === false) {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @return array<string,int|string> */
    private function emptyCommitCounts(int $filesTotal): array
    {
        return [
            'files_total' => $filesTotal,
            'files_analyzed' => 0,
            'files_reused' => 0,
            'files_unsupported' => 0,
            'files_not_analyzable' => 0,
            'files_failed' => 0,
            'files_generated' => 0,
            'formatting_only_files' => 0,
            'semantic_change_files' => 0,
            'unknown_formatting_files' => 0,
            'entity_count' => 0,
            'raw_total_lines' => 0,
            'raw_blank_lines' => 0,
            'raw_comment_lines' => 0,
            'raw_code_lines' => 0,
            'authored_total_lines' => 0,
            'authored_blank_lines' => 0,
            'authored_comment_lines' => 0,
            'authored_code_lines' => 0,
            'raw_loc_completeness' => 'complete',
            'authored_loc_completeness' => 'complete',
        ];
    }

    /**
     * @param array<string,mixed> $counts
     * @param array<string,mixed> $loc
     * @return void
     */
    private function addLoc(array &$counts, array $loc, string $prefix = ''): void
    {
        foreach (['total' => 'total_lines', 'blank' => 'blank_lines', 'comment' => 'comment_lines', 'code' => 'code_lines'] as $from => $to) {
            $key = $prefix . $to;
            $counts[$key] = ($counts[$key] ?? 0) + (int) ($loc[$from] ?? 0);
        }
    }

    /**
     * @param list<array<string,mixed>> $rows
     * @return array<string,mixed>|null
     */
    private function findFileRowByPath(array $rows, string $path): ?array
    {
        foreach ($rows as $row) {
            if (($row['path'] ?? null) === $path) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $loc
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function baseFileRow(string $repositoryId, string $profileId, string $runId, string $commitSha, string $path, string $blobSha, array $loc, array $generated): array
    {
        return [
            'id' => $this->ulid('fa'),
            'repository_id' => $repositoryId,
            'profile_id' => $profileId,
            'analysis_run_id' => $runId,
            'first_analyzed_commit_sha' => $commitSha,
            'path' => $path,
            'blob_sha' => $blobSha,
            'language' => null,
            'language_basis' => null,
            'language_evidence' => 'unknown',
            'status' => 'not_analyzable',
            'status_reason' => null,
            'is_binary' => false,
            'encoding' => null,
            'total_lines' => $loc['total'] ?? null,
            'blank_lines' => $loc['blank'] ?? null,
            'comment_lines' => $loc['comment'] ?? null,
            'code_lines' => $loc['code'] ?? null,
            'loc_exactness' => $loc['exactness'] ?? 'unknown',
            'loc_basis' => $loc['basis'] ?? null,
            'loc_evidence' => $loc['evidence'] ?? 'unknown',
            'entity_status' => 'unknown',
            'entity_count' => 0,
            'parser_name' => null,
            'grammar_name' => null,
            'grammar_version' => null,
            'ast_fingerprint' => null,
            'structural_fingerprint' => null,
            'embedded_regions_unknown' => false,
            'generated_label' => $generated['label'] ?? 'unknown',
            'generated_basis' => $generated['basis'] ?? null,
            'generated_evidence' => $generated['evidence'] ?? null,
            'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:sP'),
        ];
    }

    /**
     * @param array<string,mixed> $existing
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function reusedFileRow(array $existing, string $repositoryId, string $profileId, string $runId, string $commitSha, array $generated): array
    {
        $row = $existing;
        $row['analysis_run_id'] = $runId;
        $row['first_analyzed_commit_sha'] = $existing['first_analyzed_commit_sha'] ?? $commitSha;
        $row['generated_label'] = $generated['label'] ?? ($existing['generated_label'] ?? 'unknown');
        $row['generated_basis'] = $generated['basis'] ?? null;
        $row['generated_evidence'] = $generated['evidence'] ?? null;
        $row['created_at'] = (new \DateTimeImmutable())->format('Y-m-d H:i:sP');

        return $row;
    }

    /**
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function preClassifiedRow(string $repositoryId, string $profileId, string $runId, string $commitSha, string $path, string $blobSha, string $kind, array $generated): array
    {
        $status = $kind === 'commit' ? 'not_analyzable' : ($kind === 'symlink' ? 'not_analyzable' : 'not_analyzable');
        $row = $this->baseFileRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, [], $generated);
        $row['status'] = $status;
        $row['status_reason'] = 'not_analyzable:git_mode';

        return $row;
    }

    /**
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function unsupportedRow(string $repositoryId, string $profileId, string $runId, string $commitSha, string $path, string $blobSha, string $extension, array $generated): array
    {
        $row = $this->baseFileRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, [], $generated);
        $row['status'] = 'unsupported';
        $row['status_reason'] = 'unsupported:extension';
        $row['language_basis'] = 'extension';
        $row['language_evidence'] = 'unknown';

        return $row;
    }

    /**
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function binaryOrEmptyRow(string $repositoryId, string $profileId, string $runId, string $commitSha, string $path, string $blobSha, string $content, array $generated): array
    {
        $isBinary = str_contains($content, "\0");
        $row = $this->baseFileRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, [], $generated);
        $row['is_binary'] = $isBinary;
        $row['status'] = $isBinary ? 'binary' : 'analyzed';
        $row['status_reason'] = $isBinary ? 'binary:nul_bytes' : null;
        if (!$isBinary) {
            $loc = ['total' => 0, 'blank' => 0, 'comment' => 0, 'code' => 0, 'exactness' => 'exact', 'basis' => 'empty_file', 'evidence' => 'observed'];
            foreach ($loc as $k => $v) {
                $row[$k] = $v;
            }
        }

        return $row;
    }

    /**
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function failedRow(string $repositoryId, string $profileId, string $runId, string $commitSha, string $path, string $blobSha, string $language, string $reason, array $generated): array
    {
        $row = $this->baseFileRow($repositoryId, $profileId, $runId, $commitSha, $path, $blobSha, [], $generated);
        $row['status'] = 'parse_failed';
        $row['status_reason'] = $this->sanitizer->sanitize($reason);
        $row['language'] = $language;
        $row['language_basis'] = 'extension';
        $row['language_evidence'] = 'observed';

        return $row;
    }

    /**
     * @param array<string,mixed> $generated
     * @return array<string,mixed>
     */
    private function parsedFileRow(\App\Analysis\Application\DTO\FileParseResult $r, string $repositoryId, string $profileId, string $runId, string $commitSha, string $language, array $generated): array
    {
        $loc = $r->loc ?? [];
        $row = $this->baseFileRow($repositoryId, $profileId, $runId, $commitSha, $r->path, $r->blobSha, $loc, $generated);
        $row['status'] = $r->status;
        $row['entity_status'] = $r->entityStatus;
        $row['entity_count'] = count($r->entities);
        $row['language'] = $language;
        $row['language_basis'] = 'extension';
        $row['language_evidence'] = 'observed';
        $row['parser_name'] = 'tree-sitter';
        $row['grammar_name'] = $r->grammarName;
        $row['grammar_version'] = $r->grammarVersion;
        $row['ast_fingerprint'] = $r->astFingerprint;
        $row['structural_fingerprint'] = $r->structuralFingerprint;
        $row['embedded_regions_unknown'] = $r->embeddedRegionsUnknown;
        if ($r->failure !== null) {
            $row['status_reason'] = $this->sanitizer->sanitize((string) ($r->failure['category'] ?? 'internal') . ':' . (string) ($r->failure['message'] ?? ''));
        }

        return $row;
    }

    private function ulid(string $prefix): string
    {
        return $prefix . '_' . bin2hex(random_bytes(12));
    }
}
