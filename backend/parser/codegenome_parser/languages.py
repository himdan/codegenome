from __future__ import annotations

from dataclasses import dataclass
from typing import Any

from tree_sitter import Language, Parser
import tree_sitter_javascript
import tree_sitter_php
import tree_sitter_python
import tree_sitter_typescript


@dataclass(frozen=True)
class LanguageConfig:
    name: str
    grammar: str
    grammar_package: str
    grammar_version: str
    language_function: str
    entity_nodes: dict[str, list[str]]
    comment_nodes: set[str]
    branch_nodes: set[str]
    nesting_nodes: set[str]

    def kind_for_node(self, node_type: str, parent_kind: str | None) -> str | None:
        for kind, node_types in self.entity_nodes.items():
            if node_type in node_types:
                if kind == 'function' and parent_kind in {'class', 'interface', 'trait', 'enum'}:
                    return 'method'
                return kind
        return None


def _load_language(lang: LanguageConfig) -> Language:
    if lang.grammar_package == 'tree-sitter-php':
        fn = getattr(tree_sitter_php, lang.language_function)
        return Language(fn())
    if lang.grammar_package == 'tree-sitter-python':
        return Language(tree_sitter_python.language())
    if lang.grammar_package == 'tree-sitter-javascript':
        return Language(tree_sitter_javascript.language())
    if lang.grammar_package == 'tree-sitter-typescript':
        fn = getattr(tree_sitter_typescript, lang.language_function)
        return Language(fn())
    raise ValueError(f'Unsupported grammar package: {lang.grammar_package}')


class LanguageRegistry:
    def __init__(self, profile: dict[str, Any]):
        self.profile = profile
        self._configs: dict[str, LanguageConfig] = {}
        self._parsers: dict[str, Parser] = {}
        for raw in profile.get('languages', []):
            cfg = LanguageConfig(
                name=raw['name'],
                grammar=raw['grammar'],
                grammar_package=raw['grammar_package'],
                grammar_version=raw['grammar_version'],
                language_function=raw['language_function'],
                entity_nodes={k: list(v) for k, v in raw.get('entity_nodes', {}).items()},
                comment_nodes=set(raw.get('comment_nodes', ['comment'])),
                branch_nodes=set(raw.get('branch_nodes', [])),
                nesting_nodes=set(raw.get('nesting_nodes', [])),
            )
            self._configs[cfg.name] = cfg

    def config(self, name: str) -> LanguageConfig:
        if name not in self._configs:
            raise KeyError(name)
        return self._configs[name]

    def parser(self, name: str) -> Parser:
        if name not in self._parsers:
            cfg = self.config(name)
            self._parsers[name] = Parser(_load_language(cfg))
        return self._parsers[name]
