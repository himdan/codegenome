# Contract: Source Parser Port (tree-sitter CLI)

**Type**: internal process/protocol contract behind `App\Analysis\Domain\Port\SourceParserPort`
**Feature**: `003-source-code-analysis`
**Status**: Planned

## Purpose

Define the language-agnostic boundary between the PHP analysis application and the pinned Python tree-sitter runtime. Domain code never sees tree-sitter node types, Python objects, or grammar APIs.

## Port shape

```php
interface SourceParserPort
{
    /** @return array{runtime_version:string, grammars:array<string,string>} */
    public function probeProfile(): array;

    /**
     * @param list<ParserInput> $batch  bounded by files/size limits
     * @return list<FileParseResult>    same order as input
     * @throws ParserRuntimeFailed      when the process cannot run or violates the protocol
     */
    public function parseBatch(array $batch): array;
}
```

`ParserInput` carries `path`, `blob_sha`, `language`, `grammar`, `content` (bytes), and optional `parent_content` (bytes). It never carries credentials or repository remotes.

## CLI invocation

```bash
/opt/parser-venv/bin/python -m codegenome_parser.cli --profile-json <path> --batch-size <n>
```

- Request: one UTF-8 JSON object per line on stdin.
- Response: one UTF-8 JSON object per line on stdout, in request order.
- stderr is diagnostics only; it is summarized and sanitized before logging/storage.
- The adapter bounds each batch (default 100 files or 8 MiB of request content) so memory stays bounded.
- A non-zero exit, missing response line, or malformed JSON fails the current file batch as `internal`; the run commits no evidence.

## Request line

```json
{
  "path": "src/Calculator.php",
  "blob_sha": "<sha>",
  "language": "php",
  "grammar": "tree-sitter-php@0.25.2",
  "content_b64": "<base64 bytes>",
  "parent_content_b64": "<base64 bytes or null>",
  "options": {
    "record_embedded_unknown": true
  }
}
```

- `content_b64` is required; invalid base64 or invalid UTF-8 yields an `undecodable` response, not a crash.
- `parent_content_b64` is present only for formatting comparison of a modified file.
- `language`/`grammar` come from the PHP language registry; the parser does not guess a language.

## Response line

```json
{
  "path": "src/Calculator.php",
  "blob_sha": "<sha>",
  "status": "analyzed",
  "runtime_version": "tree-sitter-0.27.0/python-3.14.11",
  "grammar": {"name": "tree-sitter-php", "version": "0.25.2"},
  "language": "php",
  "loc": {
    "total": 120,
    "blank": 12,
    "comment": 8,
    "code": 100,
    "exactness": "exact",
    "basis": "tree_sitter_comment_spans",
    "evidence": "observed"
  },
  "entities": [
    {
      "ordinal": 1,
      "kind": "class",
      "name": "Calculator",
      "qualified_name": "App.Calculator",
      "parent_ordinal": null,
      "start_line": 5,
      "start_column": 1,
      "end_line": 90,
      "end_column": 2,
      "branch_points": 7,
      "max_nesting_depth": 3,
      "complexity_value": 8,
      "complexity_definition": "structural_complexity_v1",
      "evidence": "observed"
    }
  ],
  "entity_status": "extracted",
  "ast_fingerprint": "<sha256>",
  "structural_fingerprint": "<sha256>",
  "parent_structural_fingerprint": "<sha256 or null>",
  "embedded_regions_unknown": false,
  "failure": null
}
```

### Statuses

| Status | Meaning | LOC | Entities |
|---|---|---|---|
| `analyzed` | Clean parse | exact observed (or approximate only if the runtime reports an error-tolerant measurement) | observed |
| `parse_failed` | `root.has_error = true` | approximate or null | `entity_status = unknown`, no entity rows |
| `undecodable` | Not valid UTF-8 | null | unknown |
| `not_analyzable` | Cannot evaluate (binary/symlink/submodule is normally decided in PHP; parser uses this for defensive cases) | null | unknown |

Binary and symlink/submodule detection is decided by the PHP adapter from Git mode/content; those files never enter the parser batch. Unsupported languages never enter the parser batch.
The PHP application maps pre-classified cases to FileAnalysis.status values `unsupported|binary|not_analyzable`; the parser CLI returns only the statuses in the table above.

## Determinism requirements

- Entity order: start position, then kind, then name; `ordinal` assigned after sorting.
- Fingerprints: SHA-256 over canonical JSON/S-expression with no positions, comments, timestamps, hostnames, or environment data.
- Same `content` + grammar versions + options => byte-identical response (except no volatile fields).
- Python/runtime version is reported and captured in the analysis profile; a change requires `--reanalyze`.

## Failure policy

- One file's parse failure never aborts the batch; it returns `parse_failed` with a safe `failure` object.
- A malformed response or process failure is a runtime failure for the batch, not a fabricated per-file result.
- Error messages include at most node type and line/column; source text, secrets, and full stderr are never echoed.
