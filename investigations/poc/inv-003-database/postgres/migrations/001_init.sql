CREATE TABLE repository (
  id BIGSERIAL PRIMARY KEY,
  name TEXT NOT NULL UNIQUE
);

CREATE TABLE contributor (
  id BIGSERIAL PRIMARY KEY,
  email TEXT NOT NULL UNIQUE,
  display_name TEXT NOT NULL
);

CREATE TABLE commit_record (
  id BIGSERIAL PRIMARY KEY,
  repository_id BIGINT NOT NULL REFERENCES repository(id),
  sha TEXT NOT NULL,
  author_id BIGINT NOT NULL REFERENCES contributor(id),
  committed_at TIMESTAMPTZ NOT NULL,
  message TEXT NOT NULL,
  UNIQUE (repository_id, sha)
);

CREATE TABLE snapshot (
  id BIGSERIAL PRIMARY KEY,
  repository_id BIGINT NOT NULL REFERENCES repository(id),
  commit_id BIGINT NOT NULL REFERENCES commit_record(id),
  captured_at TIMESTAMPTZ NOT NULL,
  UNIQUE (repository_id, commit_id)
);

CREATE TABLE file_change (
  id BIGSERIAL PRIMARY KEY,
  commit_id BIGINT NOT NULL REFERENCES commit_record(id),
  path TEXT NOT NULL,
  additions INT NOT NULL CHECK (additions >= 0),
  deletions INT NOT NULL CHECK (deletions >= 0)
);

CREATE TABLE code_entity (
  id BIGSERIAL PRIMARY KEY,
  repository_id BIGINT NOT NULL REFERENCES repository(id),
  entity_key TEXT NOT NULL,
  kind TEXT NOT NULL,
  UNIQUE (repository_id, entity_key)
);

CREATE TABLE lineage_event (
  id BIGSERIAL PRIMARY KEY,
  repository_id BIGINT NOT NULL REFERENCES repository(id),
  entity_id BIGINT NOT NULL REFERENCES code_entity(id),
  from_entity_id BIGINT NULL REFERENCES code_entity(id),
  commit_id BIGINT NOT NULL REFERENCES commit_record(id),
  event_type TEXT NOT NULL,
  occurred_at TIMESTAMPTZ NOT NULL
);

CREATE TABLE metric_definition (
  id BIGSERIAL PRIMARY KEY,
  code TEXT NOT NULL,
  version INT NOT NULL CHECK (version > 0),
  description TEXT NOT NULL,
  UNIQUE (code, version)
);

CREATE TABLE calculation_run (
  id BIGSERIAL PRIMARY KEY,
  repository_id BIGINT NOT NULL REFERENCES repository(id),
  snapshot_id BIGINT NOT NULL REFERENCES snapshot(id),
  metric_definition_id BIGINT NOT NULL REFERENCES metric_definition(id),
  version_label TEXT NOT NULL,
  started_at TIMESTAMPTZ NOT NULL,
  UNIQUE (repository_id, snapshot_id, metric_definition_id, version_label)
);

CREATE TABLE metric_result (
  id BIGSERIAL PRIMARY KEY,
  calculation_run_id BIGINT NOT NULL REFERENCES calculation_run(id),
  metric_definition_id BIGINT NOT NULL REFERENCES metric_definition(id),
  contributor_id BIGINT NOT NULL REFERENCES contributor(id),
  entity_id BIGINT NULL REFERENCES code_entity(id),
  value_numeric NUMERIC(12,2) NOT NULL,
  metadata JSONB NOT NULL DEFAULT '{}'::jsonb
);

CREATE TABLE evidence_record (
  id BIGSERIAL PRIMARY KEY,
  metric_result_id BIGINT NOT NULL REFERENCES metric_result(id),
  commit_id BIGINT NOT NULL REFERENCES commit_record(id),
  file_change_id BIGINT NULL REFERENCES file_change(id),
  entity_id BIGINT NULL REFERENCES code_entity(id),
  source_ref TEXT NOT NULL,
  payload JSONB NOT NULL DEFAULT '{}'::jsonb
);

CREATE INDEX idx_commit_repo_time ON commit_record(repository_id, committed_at);
CREATE INDEX idx_file_change_commit ON file_change(commit_id);
CREATE INDEX idx_metric_result_run ON metric_result(calculation_run_id);
CREATE INDEX idx_metric_result_contributor ON metric_result(contributor_id);
CREATE INDEX idx_evidence_result ON evidence_record(metric_result_id);
CREATE INDEX idx_lineage_entity_time ON lineage_event(entity_id, occurred_at);
