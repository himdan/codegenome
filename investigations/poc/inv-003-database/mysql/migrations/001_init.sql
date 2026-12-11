CREATE TABLE repository (
  id BIGINT PRIMARY KEY,
  name VARCHAR(255) NOT NULL UNIQUE
);

CREATE TABLE contributor (
  id BIGINT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  display_name VARCHAR(255) NOT NULL
);

CREATE TABLE commit_record (
  id BIGINT PRIMARY KEY,
  repository_id BIGINT NOT NULL,
  sha VARCHAR(64) NOT NULL,
  author_id BIGINT NOT NULL,
  committed_at TIMESTAMP NOT NULL,
  message TEXT NOT NULL,
  UNIQUE (repository_id, sha),
  CONSTRAINT fk_commit_repo FOREIGN KEY (repository_id) REFERENCES repository(id),
  CONSTRAINT fk_commit_author FOREIGN KEY (author_id) REFERENCES contributor(id)
);

CREATE TABLE snapshot (
  id BIGINT PRIMARY KEY,
  repository_id BIGINT NOT NULL,
  commit_id BIGINT NOT NULL,
  captured_at TIMESTAMP NOT NULL,
  UNIQUE (repository_id, commit_id),
  CONSTRAINT fk_snapshot_repo FOREIGN KEY (repository_id) REFERENCES repository(id),
  CONSTRAINT fk_snapshot_commit FOREIGN KEY (commit_id) REFERENCES commit_record(id)
);

CREATE TABLE file_change (
  id BIGINT PRIMARY KEY,
  commit_id BIGINT NOT NULL,
  path VARCHAR(1024) NOT NULL,
  additions INT NOT NULL,
  deletions INT NOT NULL,
  CONSTRAINT chk_additions CHECK (additions >= 0),
  CONSTRAINT chk_deletions CHECK (deletions >= 0),
  CONSTRAINT fk_fc_commit FOREIGN KEY (commit_id) REFERENCES commit_record(id)
);

CREATE TABLE code_entity (
  id BIGINT PRIMARY KEY,
  repository_id BIGINT NOT NULL,
  entity_key VARCHAR(512) NOT NULL,
  kind VARCHAR(64) NOT NULL,
  UNIQUE (repository_id, entity_key),
  CONSTRAINT fk_entity_repo FOREIGN KEY (repository_id) REFERENCES repository(id)
);

CREATE TABLE lineage_event (
  id BIGINT PRIMARY KEY,
  repository_id BIGINT NOT NULL,
  entity_id BIGINT NOT NULL,
  from_entity_id BIGINT NULL,
  commit_id BIGINT NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  occurred_at TIMESTAMP NOT NULL,
  CONSTRAINT fk_lineage_repo FOREIGN KEY (repository_id) REFERENCES repository(id),
  CONSTRAINT fk_lineage_entity FOREIGN KEY (entity_id) REFERENCES code_entity(id),
  CONSTRAINT fk_lineage_from FOREIGN KEY (from_entity_id) REFERENCES code_entity(id),
  CONSTRAINT fk_lineage_commit FOREIGN KEY (commit_id) REFERENCES commit_record(id)
);

CREATE TABLE metric_definition (
  id BIGINT PRIMARY KEY,
  code VARCHAR(64) NOT NULL,
  version INT NOT NULL,
  description TEXT NOT NULL,
  UNIQUE (code, version),
  CONSTRAINT chk_metric_version CHECK (version > 0)
);

CREATE TABLE calculation_run (
  id BIGINT PRIMARY KEY,
  repository_id BIGINT NOT NULL,
  snapshot_id BIGINT NOT NULL,
  metric_definition_id BIGINT NOT NULL,
  version_label VARCHAR(128) NOT NULL,
  started_at TIMESTAMP NOT NULL,
  UNIQUE (repository_id, snapshot_id, metric_definition_id, version_label),
  CONSTRAINT fk_run_repo FOREIGN KEY (repository_id) REFERENCES repository(id),
  CONSTRAINT fk_run_snapshot FOREIGN KEY (snapshot_id) REFERENCES snapshot(id),
  CONSTRAINT fk_run_metric FOREIGN KEY (metric_definition_id) REFERENCES metric_definition(id)
);

CREATE TABLE metric_result (
  id BIGINT PRIMARY KEY,
  calculation_run_id BIGINT NOT NULL,
  metric_definition_id BIGINT NOT NULL,
  contributor_id BIGINT NOT NULL,
  entity_id BIGINT NULL,
  value_numeric DECIMAL(12,2) NOT NULL,
  metadata JSON NOT NULL,
  CONSTRAINT fk_result_run FOREIGN KEY (calculation_run_id) REFERENCES calculation_run(id),
  CONSTRAINT fk_result_metric FOREIGN KEY (metric_definition_id) REFERENCES metric_definition(id),
  CONSTRAINT fk_result_contributor FOREIGN KEY (contributor_id) REFERENCES contributor(id),
  CONSTRAINT fk_result_entity FOREIGN KEY (entity_id) REFERENCES code_entity(id)
);

CREATE TABLE evidence_record (
  id BIGINT PRIMARY KEY,
  metric_result_id BIGINT NOT NULL,
  commit_id BIGINT NOT NULL,
  file_change_id BIGINT NULL,
  entity_id BIGINT NULL,
  source_ref VARCHAR(512) NOT NULL,
  payload JSON NOT NULL,
  CONSTRAINT fk_evidence_result FOREIGN KEY (metric_result_id) REFERENCES metric_result(id),
  CONSTRAINT fk_evidence_commit FOREIGN KEY (commit_id) REFERENCES commit_record(id),
  CONSTRAINT fk_evidence_fc FOREIGN KEY (file_change_id) REFERENCES file_change(id),
  CONSTRAINT fk_evidence_entity FOREIGN KEY (entity_id) REFERENCES code_entity(id)
);

CREATE INDEX idx_commit_repo_time ON commit_record(repository_id, committed_at);
CREATE INDEX idx_file_change_commit ON file_change(commit_id);
CREATE INDEX idx_metric_result_run ON metric_result(calculation_run_id);
CREATE INDEX idx_metric_result_contributor ON metric_result(contributor_id);
CREATE INDEX idx_evidence_result ON evidence_record(metric_result_id);
CREATE INDEX idx_lineage_entity_time ON lineage_event(entity_id, occurred_at);
