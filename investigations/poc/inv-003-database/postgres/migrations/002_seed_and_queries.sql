INSERT INTO repository (id, name) VALUES (1, 'codegenome');
INSERT INTO contributor (id, email, display_name) VALUES
  (1, 'alice@example.com', 'Alice'),
  (2, 'bob@example.com', 'Bob');

INSERT INTO commit_record (id, repository_id, sha, author_id, committed_at, message) VALUES
  (1, 1, 'c1', 1, '2026-12-01T10:00:00Z', 'init'),
  (2, 1, 'c2', 2, '2026-12-02T10:00:00Z', 'refactor');

INSERT INTO snapshot (id, repository_id, commit_id, captured_at) VALUES
  (1, 1, 2, '2026-12-02T10:05:00Z');

INSERT INTO file_change (id, commit_id, path, additions, deletions) VALUES
  (1, 1, 'src/a.php', 10, 0),
  (2, 2, 'src/a.php', 2, 3);

INSERT INTO code_entity (id, repository_id, entity_key, kind) VALUES
  (1, 1, 'src/a.php::fn_a', 'function'),
  (2, 1, 'src/b.php::fn_b', 'function');

INSERT INTO lineage_event (id, repository_id, entity_id, from_entity_id, commit_id, event_type, occurred_at) VALUES
  (1, 1, 1, NULL, 1, 'created', '2026-12-01T10:00:00Z'),
  (2, 1, 1, 2, 2, 'moved', '2026-12-02T10:00:00Z');

INSERT INTO metric_definition (id, code, version, description) VALUES
  (1, 'CHURN', 1, 'Initial churn'),
  (2, 'CHURN', 2, 'Churn v2');

INSERT INTO calculation_run (id, repository_id, snapshot_id, metric_definition_id, version_label, started_at) VALUES
  (1, 1, 1, 1, 'run-v1', '2026-12-02T10:06:00Z'),
  (2, 1, 1, 2, 'run-v2', '2026-12-02T10:07:00Z');

INSERT INTO metric_result (id, calculation_run_id, metric_definition_id, contributor_id, entity_id, value_numeric, metadata) VALUES
  (1, 1, 1, 1, 1, 5.00, '{"window":"30d"}'),
  (2, 2, 2, 2, 1, 2.00, '{"window":"30d","rule":"v2"}');

INSERT INTO evidence_record (id, metric_result_id, commit_id, file_change_id, entity_id, source_ref, payload) VALUES
  (1, 1, 1, 1, 1, 'commit:c1:src/a.php', '{"lines":[1,2]}'),
  (2, 2, 2, 2, 1, 'commit:c2:src/a.php', '{"lines":[3]}');
