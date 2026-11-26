<?php
require_once __DIR__ . '/../db.php';
$count = (int)$db->query("SELECT COUNT(*) FROM polls")->fetchColumn();
assert($count >= 1, "Expected seeded polls in quickpoll");
echo "quickpoll smoke test PASSED (polls={$count})\n";
