PRAGMA foreign_keys = ON;

CREATE TABLE repository (
  id INTEGER PRIMARY KEY,
  name TEXT NOT NULL UNIQUE
);
CREATE TABLE contributor (
  id INTEGER PRIMARY KEY,
  email TEXT NOT NULL UNIQUE,
  display_name TEXT NOT NULL
);
CREATE TABLE commit_record (
  id INTEGER PRIMARY KEY,
  repository_id INTEGER NOT NULL REFERENCES repository(id),
  sha TEXT NOT NULL,
  author_id INTEGER NOT NULL REFERENCES contributor(id),
  committed_at TEXT NOT NULL,
  message TEXT NOT NULL,
  UNIQUE (repository_id, sha)
);
CREATE TABLE snapshot (
  id INTEGER PRIMARY KEY,
  repository_id INTEGER NOT NULL REFERENCES repository(id),
  commit_id INTEGER NOT NULL REFERENCES commit_record(id),
  captured_at TEXT NOT NULL,
  UNIQUE (repository_id, commit_id)
);
CREATE TABLE file_change (
  id INTEGER PRIMARY KEY,
  commit_id INTEGER NOT NULL REFERENCES commit_record(id),
  path TEXT NOT NULL,
  additions INTEGER NOT NULL CHECK (additions >= 0),
  deletions INTEGER NOT NULL CHECK (deletions >= 0)
);
CREATE TABLE code_entity (
  id INTEGER PRIMARY KEY,
  repository_id INTEGER NOT NULL REFERENCES repository(id),
  entity_key TEXT NOT NULL,
  kind TEXT NOT NULL,
  UNIQUE (repository_id, entity_key)
);
CREATE TABLE lineage_event (
  id INTEGER PRIMARY KEY,
  repository_id INTEGER NOT NULL REFERENCES repository(id),
  entity_id INTEGER NOT NULL REFERENCES code_entity(id),
  from_entity_id INTEGER REFERENCES code_entity(id),
  commit_id INTEGER NOT NULL REFERENCES commit_record(id),
  event_type TEXT NOT NULL,
  occurred_at TEXT NOT NULL
);
CREATE TABLE metric_definition (
  id INTEGER PRIMARY KEY,
  code TEXT NOT NULL,
  version INTEGER NOT NULL CHECK (version > 0),
  description TEXT NOT NULL,
  UNIQUE (code, version)
);
CREATE TABLE calculation_run (
  id INTEGER PRIMARY KEY,
  repository_id INTEGER NOT NULL REFERENCES repository(id),
  snapshot_id INTEGER NOT NULL REFERENCES snapshot(id),
  metric_definition_id INTEGER NOT NULL REFERENCES metric_definition(id),
  version_label TEXT NOT NULL,
  started_at TEXT NOT NULL,
  UNIQUE (repository_id, snapshot_id, metric_definition_id, version_label)
);
CREATE TABLE metric_result (
  id INTEGER PRIMARY KEY,
  calculation_run_id INTEGER NOT NULL REFERENCES calculation_run(id),
  metric_definition_id INTEGER NOT NULL REFERENCES metric_definition(id),
  contributor_id INTEGER NOT NULL REFERENCES contributor(id),
  entity_id INTEGER REFERENCES code_entity(id),
  value_numeric NUMERIC NOT NULL,
  metadata TEXT NOT NULL DEFAULT '{}'
);
CREATE TABLE evidence_record (
  id INTEGER PRIMARY KEY,
  metric_result_id INTEGER NOT NULL REFERENCES metric_result(id),
  commit_id INTEGER NOT NULL REFERENCES commit_record(id),
  file_change_id INTEGER REFERENCES file_change(id),
  entity_id INTEGER REFERENCES code_entity(id),
  source_ref TEXT NOT NULL,
  payload TEXT NOT NULL DEFAULT '{}'
);
CREATE INDEX idx_commit_repo_time ON commit_record(repository_id, committed_at);
CREATE INDEX idx_file_change_commit ON file_change(commit_id);
CREATE INDEX idx_metric_result_run ON metric_result(calculation_run_id);
CREATE INDEX idx_metric_result_contributor ON metric_result(contributor_id);
CREATE INDEX idx_evidence_result ON evidence_record(metric_result_id);
CREATE INDEX idx_lineage_entity_time ON lineage_event(entity_id, occurred_at);
