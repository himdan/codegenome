from __future__ import annotations

import argparse
import base64
import json
import sys
import traceback
from importlib import metadata
from typing import Any

from .languages import LanguageRegistry
from .measurement import ast_fingerprint, classify_loc, extract_entities, structural_fingerprint


def _pkg_version(name: str) -> str:
    try:
        return metadata.version(name)
    except Exception:
        return 'unknown'


def load_profile(path: str) -> dict[str, Any]:
    with open(path, 'r', encoding='utf-8') as f:
        return json.load(f)


def profile_payload(profile: dict[str, Any]) -> dict[str, Any]:
    runtime_version = f"python-{sys.version_info.major}.{sys.version_info.minor}.{sys.version_info.micro};tree-sitter-{_pkg_version('tree-sitter')}"
    grammars = {}
    for lang in profile.get('languages', []):
        grammars[lang['name']] = {
            'name': lang['grammar'],
            'package': lang['grammar_package'],
            'version': _pkg_version(lang['grammar_package']),
            'language_function': lang['language_function'],
        }
    return {
        'runtime_version': runtime_version,
        'profile_id': profile.get('profile_id'),
        'complexity_definition': profile.get('complexity_definition'),
        'formatting_rule_version': profile.get('formatting_rule_version'),
        'generated_rules_version': profile.get('generated_rules_version'),
        'loc_rule_version': profile.get('loc_rule_version'),
        'grammars': grammars,
    }


def handle_profile(args: argparse.Namespace) -> int:
    profile = load_profile(args.profile)
    print(json.dumps(profile_payload(profile), ensure_ascii=False))
    return 0


def _decode_b64(value: str | None) -> bytes | None:
    if value is None:
        return None
    return base64.b64decode(value)


def analyze_one(registry: LanguageRegistry, item: dict[str, Any]) -> dict[str, Any]:
    path = item.get('path', '')
    blob_sha = item.get('blob_sha', '')
    language = item.get('language', '')
    grammar = item.get('grammar', language)
    base: dict[str, Any] = {
        'path': path,
        'blob_sha': blob_sha,
        'language': language,
        'grammar': {'name': grammar, 'version': _pkg_version(registry.config(language).grammar_package)},
        'runtime_version': f"python-{sys.version_info.major}.{sys.version_info.minor}.{sys.version_info.micro};tree-sitter-{_pkg_version('tree-sitter')}",
    }
    try:
        content = _decode_b64(item.get('content_b64'))
        if content is None:
            return {**base, 'status': 'not_analyzable', 'loc': None, 'entities': [], 'entity_status': 'unknown', 'ast_fingerprint': None, 'structural_fingerprint': None, 'parent_structural_fingerprint': None, 'embedded_regions_unknown': False, 'failure': {'category': 'internal', 'message': 'Missing content_b64.'}}
        # undecodable/invalid utf-8 for source text? keep bytes but mark undecodable when decode fails badly.
        try:
            content.decode('utf-8')
        except UnicodeDecodeError:
            return {**base, 'status': 'undecodable', 'loc': None, 'entities': [], 'entity_status': 'unknown', 'ast_fingerprint': None, 'structural_fingerprint': None, 'parent_structural_fingerprint': None, 'embedded_regions_unknown': False, 'failure': {'category': 'encoding', 'message': 'File is not valid UTF-8 text.'}}

        cfg = registry.config(language)
        parser = registry.parser(language)
        tree = parser.parse(content)
        root = tree.root_node
        has_error = root.has_error
        loc = classify_loc(content, root, cfg, has_error)
        entities = extract_entities(content, root, cfg)
        ast_fp = ast_fingerprint(root)
        struct_fp = structural_fingerprint(content, root, cfg)

        parent_struct_fp = None
        parent_b64 = item.get('parent_content_b64')
        if parent_b64 is not None:
            try:
                parent_content = _decode_b64(parent_b64)
                if parent_content is not None:
                    parent_content.decode('utf-8')
                    parent_tree = parser.parse(parent_content)
                    parent_struct_fp = structural_fingerprint(parent_content, parent_tree.root_node, cfg)
            except Exception:
                parent_struct_fp = None

        status = 'analyzed'
        entity_status = 'extracted' if not has_error else 'partial'
        failure = None
        if has_error:
            # LOC/entities may be approximate; still return analyzed evidence but mark partial entity extraction.
            failure = {'category': 'parse', 'message': 'Parse tree contains errors; measurements are approximate.'}
            # status remains analyzed for LOC (approximate) per contract allows; entity_status partial.
        return {
            **base,
            'status': status,
            'loc': loc,
            'entities': entities,
            'entity_status': entity_status,
            'ast_fingerprint': ast_fp,
            'structural_fingerprint': struct_fp,
            'parent_structural_fingerprint': parent_struct_fp,
            'embedded_regions_unknown': False,
            'failure': failure,
        }
    except KeyError:
        return {**base, 'status': 'not_analyzable', 'loc': None, 'entities': [], 'entity_status': 'unknown', 'ast_fingerprint': None, 'structural_fingerprint': None, 'parent_structural_fingerprint': None, 'embedded_regions_unknown': False, 'failure': {'category': 'internal', 'message': 'Unsupported parser language configuration.'}}
    except Exception as e:
        msg = str(e)
        if len(msg) > 200:
            msg = msg[:200]
        return {**base, 'status': 'parse_failed', 'loc': None, 'entities': [], 'entity_status': 'unknown', 'ast_fingerprint': None, 'structural_fingerprint': None, 'parent_structural_fingerprint': None, 'embedded_regions_unknown': False, 'failure': {'category': 'internal', 'message': f'Parser error: {type(e).__name__}'}}


def handle_analyze(args: argparse.Namespace) -> int:
    profile = load_profile(args.profile)
    registry = LanguageRegistry(profile)
    for line in sys.stdin:
        line = line.strip()
        if not line:
            continue
        try:
            item = json.loads(line)
            result = analyze_one(registry, item)
        except Exception:
            result = {
                'path': '',
                'blob_sha': '',
                'status': 'parse_failed',
                'loc': None,
                'entities': [],
                'entity_status': 'unknown',
                'ast_fingerprint': None,
                'structural_fingerprint': None,
                'parent_structural_fingerprint': None,
                'embedded_regions_unknown': False,
                'failure': {'category': 'internal', 'message': 'Invalid JSONL input.'},
            }
        print(json.dumps(result, ensure_ascii=False), flush=True)
    return 0


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(prog='codegenome-parser')
    sub = parser.add_subparsers(dest='cmd', required=True)

    p_profile = sub.add_parser('profile')
    p_profile.add_argument('--profile', required=True)
    p_profile.set_defaults(func=handle_profile)

    p_analyze = sub.add_parser('analyze')
    p_analyze.add_argument('--profile', required=True)
    p_analyze.set_defaults(func=handle_analyze)

    args = parser.parse_args(argv)
    return args.func(args)


if __name__ == '__main__':
    raise SystemExit(main())
