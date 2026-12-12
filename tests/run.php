<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$filter = $argv[1] ?? null;
$files = array_merge(glob(__DIR__ . '/unit/*Test.php') ?: [], glob(__DIR__ . '/integration/*Test.php') ?: []);
sort($files);
foreach ($files as $f) {
    require $f;
}

$pass = 0;
$fail = [];
$start = microtime(true);
echo 'OviLink tests · PHP ' . PHP_VERSION . ' · DB ' . (getenv('TEST_DB_DRIVER') ?: 'sqlite') . "\n\n";
foreach (T::$tests as [$name, $fn]) {
    if ($filter && stripos($name, $filter) === false) {
        continue;
    }
    try {
        $fn();
        $pass++;
        echo "  \033[32m✓\033[0m $name\n";
    } catch (Throwable $e) {
        $fail[] = [$name, $e];
        echo "  \033[31m✗ $name\033[0m\n    " . $e::class . ': ' . $e->getMessage() . "\n    at " . basename($e->getFile()) . ':' . $e->getLine() . "\n";
    }
}
printf("\n%d passed, %d failed, %d assertions in %.2fs\n", $pass, count($fail), T::$assertions, microtime(true) - $start);
exit($fail ? 1 : 0);
