import json, hashlib
from tree_sitter_languages import get_parser

files = {
    "python": "investigations/poc/inv-005-parsing-ast/fixture/hello.py",
    "php": "investigations/poc/inv-005-parsing-ast/fixture/hello.php",
    "javascript": "investigations/poc/inv-005-parsing-ast/fixture/hello.js",
}

def collect(node, out):
    out.append(node.type)
    for c in node.children:
        collect(c, out)

results = {}
for lang, path in files.items():
    parser = get_parser(lang)
    src = open(path, "rb").read()
    tree = parser.parse(src)
    root = tree.root_node
    types = []
    collect(root, types)
    names = []
    def walk(n):
        if n.type in ("function_definition","class_definition","function_declaration","class_declaration","method_definition"):
            for c in n.children:
                if c.type in ("identifier","name","property_identifier"):
                    names.append({"kind": n.type, "name": c.text.decode("utf-8", errors="replace")})
                    break
        for c in n.children:
            walk(c)
    walk(root)
    sexp = root.sexp()
    results[lang] = {
        "root_type": root.type,
        "named_node_count": len([t for t in types if not t.startswith('_')]),
        "node_type_count": len(types),
        "sexp_sha256": hashlib.sha256(sexp.encode()).hexdigest(),
        "sexp_preview": sexp[:220],
        "extracted": names,
        "has_error": root.has_error,
    }
print(json.dumps(results, indent=2, ensure_ascii=False))
