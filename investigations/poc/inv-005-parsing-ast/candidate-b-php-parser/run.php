<?php
require __DIR__ . '/vendor/autoload.php';

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use PhpParser\NodeDumper;

$code = file_get_contents('/work/investigations/poc/inv-005-parsing-ast/fixture/hello.php');
$parser = (new ParserFactory())->createForNewestSupportedVersion();
try {
    $stmts = $parser->parse($code);
} catch (Error $e) {
    echo json_encode(['error' => $e->getMessage()]) . PHP_EOL;
    exit(1);
}
$names = [];
$traverser = new NodeTraverser();
$traverser->addVisitor(new class($names) extends NodeVisitorAbstract {
    public array $names;
    public function __construct(&$names) { $this->names = &$names; }
    public function enterNode(Node $node) {
        if ($node instanceof Node\Stmt\Function_) {
            $this->names[] = ['kind' => 'function', 'name' => $node->name->toString()];
        }
        if ($node instanceof Node\Stmt\Class_) {
            $this->names[] = ['kind' => 'class', 'name' => $node->name ? $node->name->toString() : null];
        }
        if ($node instanceof Node\Stmt\ClassMethod) {
            $this->names[] = ['kind' => 'method', 'name' => $node->name->toString()];
        }
        return null;
    }
});
$traverser->traverse($stmts);
$dumper = new NodeDumper(['dumpComments' => false]);
$dump = $dumper->dump($stmts);
$result = [
    'root' => 'stmts',
    'statement_count' => count($stmts),
    'extracted' => $names,
    'dump_sha256' => hash('sha256', $dump),
    'dump_preview' => substr($dump, 0, 220),
];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
