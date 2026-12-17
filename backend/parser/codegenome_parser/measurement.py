from __future__ import annotations

import hashlib
import json
from typing import Any

from .languages import LanguageConfig


def sha256_text(value: str) -> str:
    return hashlib.sha256(value.encode('utf-8')).hexdigest()


def canonical_json(value: Any) -> str:
    return json.dumps(value, ensure_ascii=False, sort_keys=True, separators=(',', ':'))


def line_ranges(source: bytes) -> list[tuple[int, int]]:
    # Returns (start_byte, end_byte_exclusive_of_newline) per 1-based line.
    ranges: list[tuple[int, int]] = []
    start = 0
    i = 0
    n = len(source)
    while i < n:
        if source[i] == 10:  # \n
            end = i
            if end > start and source[end - 1] == 13:  # \r
                end -= 1
            ranges.append((start, end))
            start = i + 1
        i += 1
    if start < n or (n == 0):
        # last line without trailing newline, or empty file => one empty line? 
        # empty file should be total=0? but spec says "An empty file..." counts as measured zeros
        if n == 0:
            return []
        end = n
        if end > start and source[end - 1] == 13:
            end -= 1
        ranges.append((start, end))
    elif n > 0 and source[-1] == 10:
        # file ends with newline: no extra empty line
        pass
    return ranges


def _collect_comment_spans(node: Any, comment_nodes: set[str], spans: list[tuple[int, int]]) -> None:
    if node.type in comment_nodes:
        spans.append((node.start_byte, node.end_byte))
        return
    for child in node.children:
        _collect_comment_spans(child, comment_nodes, spans)


def _merge_spans(spans: list[tuple[int, int]]) -> list[tuple[int, int]]:
    if not spans:
        return []
    spans = sorted(spans)
    merged = [spans[0]]
    for s, e in spans[1:]:
        ls, le = merged[-1]
        if s <= le:
            merged[-1] = (ls, max(le, e))
        else:
            merged.append((s, e))
    return merged


def _line_is_comment_only(start: int, end: int, source: bytes, spans: list[tuple[int, int]]) -> bool:
    # every non-whitespace byte must fall within some comment span
    i = start
    saw_non_ws = False
    while i < end:
        b = source[i]
        if b in (32, 9, 11, 12, 13):
            i += 1
            continue
        saw_non_ws = True
        in_comment = any(s <= i < e for s, e in spans)
        if not in_comment:
            return False
        i += 1
    return saw_non_ws


def classify_loc(source: bytes, root_node: Any, cfg: LanguageConfig, has_error: bool) -> dict[str, Any]:
    ranges = line_ranges(source)
    spans: list[tuple[int, int]] = []
    _collect_comment_spans(root_node, cfg.comment_nodes, spans)
    spans = _merge_spans(spans)

    total = len(ranges)
    blank = 0
    comment = 0
    code = 0
    for start, end in ranges:
        line_bytes = source[start:end]
        if line_bytes.strip() == b'':
            blank += 1
            continue
        # code wins: if any non-whitespace char is outside comment span => code
        if _line_is_comment_only(start, end, source, spans):
            comment += 1
        else:
            code += 1

    # invariant guard
    assert total == blank + comment + code
    exactness = 'approximate' if has_error else 'exact'
    basis = 'tree_sitter_error_tolerant' if has_error else 'tree_sitter_comment_spans'
    evidence = 'inferred' if has_error else 'observed'
    return {
        'total': total,
        'blank': blank,
        'comment': comment,
        'code': code,
        'exactness': exactness,
        'basis': basis,
        'evidence': evidence,
    }


def _node_text(source: bytes, node: Any) -> str:
    return source[node.start_byte:node.end_byte].decode('utf-8', errors='replace')


def _name_for_node(source: bytes, node: Any) -> str | None:
    # Common field names
    for field in ('name', 'property', 'identifier'):
        child = node.child_by_field_name(field)
        if child is not None and child.text:
            return child.text.decode('utf-8', errors='replace')
    # Fallback: find identifier-ish child
    for child in node.children:
        if child.type in ('identifier', 'name', 'type_identifier', 'property_identifier', 'field_identifier', 'constant'):
            return child.text.decode('utf-8', errors='replace')
    # Python/JS sometimes first named child
    for child in node.named_children:
        if child.type in ('identifier', 'name', 'type_identifier', 'property_identifier'):
            return child.text.decode('utf-8', errors='replace')
    return None


def _qualified_name(parent_qn: str | None, name: str) -> str:
    return name if not parent_qn else f'{parent_qn}.{name}'


def _walk_entities(source: bytes, node: Any, cfg: LanguageConfig, parent_kind: str | None, parent_qn: str | None, parent_ordinal: int | None, out: list[dict[str, Any]], counter: list[int]) -> None:
    kind = cfg.kind_for_node(node.type, parent_kind)
    current_ordinal = parent_ordinal
    current_qn = parent_qn
    current_kind = parent_kind
    if kind is not None:
        name = _name_for_node(source, node) or f'<anonymous@{node.start_point.row + 1}>'
        qn = _qualified_name(parent_qn, name)
        branch_points, max_nesting = complexity_for_node(node, cfg, kind)
        counter[0] += 1
        out.append({
            '_ordinal_tmp': counter[0],
            'kind': kind,
            'name': name,
            'qualified_name': qn,
            'parent_ordinal': parent_ordinal,
            'start_line': node.start_point.row + 1,
            'start_column': node.start_point.column + 1,
            'end_line': node.end_point.row + 1,
            'end_column': node.end_point.column + 1,
            'branch_points': branch_points,
            'max_nesting_depth': max_nesting,
            'complexity_value': 1 + branch_points,
            'complexity_definition': 'structural_complexity_v1',
            'evidence': 'observed',
        })
        current_ordinal = counter[0]
        current_qn = qn
        current_kind = kind
    for child in node.named_children:
        _walk_entities(source, child, cfg, current_kind, current_qn, current_ordinal, out, counter)


def complexity_for_node(node: Any, cfg: LanguageConfig, self_kind: str) -> tuple[int, int]:
    # Count branch points in this entity's subtree, excluding nested entity bodies.
    branch_points = 0
    max_depth = 0

    def walk(n: Any, depth: int) -> None:
        nonlocal branch_points, max_depth
        for child in n.children:
            child_kind = cfg.kind_for_node(child.type, self_kind)
            if child_kind is not None and child is not node:
                # skip nested entity bodies
                continue
            next_depth = depth
            if child.type in cfg.branch_nodes:
                branch_points += 1
                if child.type in cfg.nesting_nodes:
                    next_depth = depth + 1
                    if next_depth > max_depth:
                        max_depth = next_depth
            if child.type in cfg.nesting_nodes and child.type not in cfg.branch_nodes:
                next_depth = depth + 1
                if next_depth > max_depth:
                    max_depth = next_depth
            walk(child, next_depth)

    walk(node, 0)
    return branch_points, max_depth


def extract_entities(source: bytes, root_node: Any, cfg: LanguageConfig) -> list[dict[str, Any]]:
    out: list[dict[str, Any]] = []
    _walk_entities(source, root_node, cfg, None, None, None, out, [0])
    # deterministic order by start pos then kind/name
    out.sort(key=lambda e: (e['start_line'], e['start_column'], e['kind'], e['name'], e['end_line'], e['end_column']))
    ordinal_map: dict[int, int] = {}
    for i, e in enumerate(out, start=1):
        ordinal_map[e['_ordinal_tmp']] = i
    normalized: list[dict[str, Any]] = []
    for i, e in enumerate(out, start=1):
        parent = e['parent_ordinal']
        normalized.append({
            'ordinal': i,
            'kind': e['kind'],
            'name': e['name'],
            'qualified_name': e['qualified_name'],
            'parent_ordinal': ordinal_map.get(parent) if parent is not None else None,
            'start_line': e['start_line'],
            'start_column': e['start_column'],
            'end_line': e['end_line'],
            'end_column': e['end_column'],
            'branch_points': e['branch_points'],
            'max_nesting_depth': e['max_nesting_depth'],
            'complexity_value': e['complexity_value'],
            'complexity_definition': e['complexity_definition'],
            'evidence': e['evidence'],
        })
    return normalized


def ast_fingerprint(root_node: Any) -> str:
    # tree-sitter 0.27 has no Node.sexp(); canonical node-type traversal is stable.
    parts: list[str] = []

    def walk(node: Any) -> None:
        parts.append('(')
        parts.append(node.type)
        for child in node.children:
            walk(child)
        parts.append(')')

    walk(root_node)
    return sha256_text(''.join(parts))


def structural_fingerprint(source: bytes, root_node: Any, cfg: LanguageConfig) -> str:
    # Canonical traversal of named nodes excluding comments and positions.
    parts: list[str] = []

    def walk(node: Any) -> None:
        if node.type in cfg.comment_nodes:
            return
        if not node.is_named:
            # include punctuation only for anonymous nodes? no, skip
            for child in node.children:
                walk(child)
            return
        parts.append('(')
        parts.append(node.type)
        if node.child_count == 0:
            # leaf: include text (identifiers/literals matter)
            text = source[node.start_byte:node.end_byte].decode('utf-8', errors='replace')
            parts.append(':')
            parts.append(json.dumps(text, ensure_ascii=False))
        else:
            for child in node.named_children:
                walk(child)
        parts.append(')')

    walk(root_node)
    return sha256_text(''.join(parts))
