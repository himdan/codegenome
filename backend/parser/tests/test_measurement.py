"""Parser measurement tests (stdlib unittest, no extra dependency)."""

from __future__ import annotations

import json
import os
import sys
import unittest
from pathlib import Path

PROFILE_PATH = Path(os.environ.get(
    "CODEGENOME_ANALYSIS_PROFILE",
    str(Path(__file__).resolve().parents[2] / "config" / "analysis" / "profile.json"),
))

# Make the parser package importable both from /app and from the repository root.
for candidate in (Path("/app/parser"), str(Path(__file__).resolve().parents[1])):
    if candidate not in sys.path:
        sys.path.insert(0, str(candidate))

from codegenome_parser.languages import LanguageRegistry  # noqa: E402
from codegenome_parser.measurement import (  # noqa: E402
    ast_fingerprint,
    classify_loc,
    complexity_for_node,
    extract_entities,
    structural_fingerprint,
)


PROFILE = json.loads(PROFILE_PATH.read_text())


class MeasurementTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.registry = LanguageRegistry(PROFILE)

    def cfg(self, language: str):
        return self.registry.config(language)

    def parse(self, language: str, source: str):
        return self.registry.parser(language).parse(source.encode())

    def test_loc_counts_blank_comment_and_code_once_per_line(self) -> None:
        source = "\n".join([
            "<?php",
            "// a comment",
            "",
            "function f() {",
            "    return 1; // trailing code",
            "}",
        ]).encode()
        root = self.registry.parser("php").parse(source).root_node
        loc = classify_loc(source, root, self.cfg("php"), root.has_error)
        self.assertEqual(loc["total"], 6)
        self.assertEqual(loc["blank"], 1)
        self.assertEqual(loc["comment"], 1)
        self.assertEqual(loc["code"], 4)
        self.assertEqual(loc["total"], loc["blank"] + loc["comment"] + loc["code"])
        self.assertEqual(loc["exactness"], "exact")
        self.assertEqual(loc["evidence"], "observed")

    def test_entities_are_deterministic_and_nested(self) -> None:
        source = "\n".join([
            "<?php",
            "class C {",
            "    public function a($x) {",
            "        if ($x) { return 1; }",
            "        return 0;",
            "    }",
            "    public function b() { return 2; }",
            "}",
        ]).encode()
        root = self.registry.parser("php").parse(source).root_node
        entities = extract_entities(source, root, self.cfg("php"))
        self.assertGreaterEqual(len(entities), 3)
        self.assertEqual([e["ordinal"] for e in entities], list(range(1, len(entities) + 1)))
        kinds = [e["kind"] for e in entities]
        self.assertIn("class", kinds)
        self.assertEqual(kinds.count("method"), 2)
        for entity in entities:
            self.assertIn(entity["evidence"], {"observed", "inferred", "probabilistic", "unknown"})
            self.assertGreaterEqual(entity["end_line"], entity["start_line"])

    def test_structural_complexity_is_one_plus_branch_points(self) -> None:
        source = "\n".join([
            "<?php",
            "function f($x) {",
            "    if ($x > 0) {",
            "        foreach ($x as $v) {",
            "            if ($v) { return $v; }",
            "        }",
            "    }",
            "    return 0;",
            "}",
        ]).encode()
        root = self.registry.parser("php").parse(source).root_node
        entities = extract_entities(source, root, self.cfg("php"))
        func = next(e for e in entities if e["kind"] == "function")
        self.assertGreaterEqual(func["branch_points"], 3)
        self.assertEqual(func["complexity_value"], 1 + func["branch_points"])
        self.assertEqual(func["complexity_definition"], "structural_complexity_v1")
        self.assertGreaterEqual(func["max_nesting_depth"], 2)

    def test_fingerprints_stable_and_formatting_insensitive(self) -> None:
        first = b"<?php\nfunction f() {\n    return 1;\n}\n"
        reformatted = b"<?php\n\nfunction f() {\n    return   1;\n}\n"
        semantic = b"<?php\nfunction f() {\n    return 2;\n}\n"

        def fp(source: bytes) -> str:
            root = self.registry.parser("php").parse(source).root_node
            return structural_fingerprint(source, root, self.cfg("php"))

        def afp(source: bytes) -> str:
            root = self.registry.parser("php").parse(source).root_node
            return ast_fingerprint(root)

        self.assertEqual(fp(first), fp(first))
        self.assertEqual(afp(first), afp(first))
        self.assertEqual(fp(first), fp(reformatted))
        self.assertNotEqual(fp(first), fp(semantic))

    def test_empty_file_is_measured_zeros_not_missing_evidence(self) -> None:
        source = b""
        root = self.registry.parser("php").parse(source).root_node
        loc = classify_loc(source, root, self.cfg("php"), root.has_error)
        self.assertEqual(loc["total"], 0)
        self.assertEqual(loc["blank"], 0)
        self.assertEqual(loc["comment"], 0)
        self.assertEqual(loc["code"], 0)
        self.assertEqual(loc["exactness"], "exact")
        self.assertEqual(loc["evidence"], "observed")

    def test_parse_failure_is_reported_not_zeroed(self) -> None:
        source = b"<?php\nfunction f( {\n"
        root = self.registry.parser("php").parse(source).root_node
        loc = classify_loc(source, root, self.cfg("php"), root.has_error)
        self.assertTrue(root.has_error)
        self.assertEqual(loc["exactness"], "approximate")
        self.assertEqual(loc["evidence"], "inferred")
        self.assertEqual(loc["total"], loc["blank"] + loc["comment"] + loc["code"])


if __name__ == "__main__":
    unittest.main()
