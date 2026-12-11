<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

use Gitonomy\Git\Repository;

$repoPath = $argv[1] ?? '/tmp/repo';
$repo = new Repository($repoPath);

echo "==COMMITS==\n";
$log = $repo->getLog();
$commits = [];
foreach ($log->getCommits() as $commit) {
    $commits[] = $commit;
}
// reverse to chronological
$commits = array_reverse($commits);
foreach ($commits as $c) {
    $parents = array_map(fn($p) => $p->getHash(), $c->getParentHashes() ? $c->getParents() : []);
    echo $c->getHash();
    echo " parents=" . implode(',', $parents);
    echo " | " . trim($c->getSubjectMessage()) . "\n";
    echo "  author=" . $c->getAuthorName() . " <" . $c->getAuthorEmail() . "> " . $c->getAuthorDate()->format(DATE_ATOM) . "\n";
    echo "  committer=" . $c->getCommitterName() . " <" . $c->getCommitterEmail() . "> " . $c->getCommitterDate()->format(DATE_ATOM) . "\n";
}

function findBySubject(array $commits, string $subject) {
    foreach ($commits as $c) { if (trim($c->getSubjectMessage()) === $subject) return $c; }
    throw new RuntimeException('not found: '.$subject);
}

$rename = findBySubject($commits, 'move readme and rename hello');
$bin = findBySubject($commits, 'modify binary and delete notes');
$merge = findBySubject($commits, 'merge feature/multi');

echo "==RENAME_COMMIT==\n";
echo $rename->getHash() . "\n";
$diff = $rename->getDiff();
echo $diff->getRawDiff() ? "--raw diff present--\n" : "--no raw diff--\n";
// name-status via files
foreach ($diff->getFiles() as $f) {
    $changes = $f->getChanges();
    $addCount = null;
    $delCount = null;
    if (is_array($changes)) {
        $addCount = 0; $delCount = 0;
        foreach ($changes as $change) {
            $addCount += count($change->getLines());
        }
        // gitonomy returns per-range changes; additions/deletions not directly exposed as totals
    }
    echo "file old=" . ($f->getOldName() ?? '') . " new=" . ($f->getNewName() ?? '') . " isRename=" . ($f->isRename() ? 'yes':'no') . " isBinary=" . ($f->isBinary() ? 'yes':'no') . " changeRanges=" . (is_array($changes)?count($changes):'null') . "\n";
}

echo "==BINARY_COMMIT==\n";
foreach ($bin->getDiff()->getFiles() as $f) {
    $changes = $f->getChanges();
    echo "file old=" . ($f->getOldName() ?? '') . " new=" . ($f->getNewName() ?? '') . " isDelete=" . ($f->isDelete() ? 'yes':'no') . " isBinary=" . ($f->isBinary() ? 'yes':'no') . " changeRanges=" . (is_array($changes)?count($changes):'null') . "\n";
}

echo "==MERGE==\n";
echo "parent_count=" . count($merge->getParents()) . "\n";
foreach ($merge->getParents() as $p) { echo "parent=" . $p->getHash() . "\n"; }

echo "==BLAME_CAPABILITY==\n";
try {
    // Gitonomy has blame support? check method
    if (method_exists($repo, 'getBlame')) {
        $blame = $repo->getBlame('HEAD', 'src/hello-renamed.txt');
        echo "blame_supported=yes\n";
    } else {
        echo "blame_supported=no-method\n";
    }
} catch (Throwable $e) {
    echo "blame_error=" . $e->getMessage() . "\n";
}

echo "==EMPTY_FILE==\n";
$tree = $repo->getHeadCommit()->getTree();
try {
    $entry = $tree->getEntry('empty.txt');
    echo "empty_exists=yes mode=" . $entry->getMode() . "\n";
} catch (Throwable $e) {
    echo "empty_error=" . $e->getMessage() . "\n";
}
