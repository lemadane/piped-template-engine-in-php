<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use PtePhp\Engine\PteEngine;

$tmpDir = sys_get_temp_dir() . '/pte_benchmarks_' . uniqid();
$templateDir = $tmpDir . '/templates';
$cacheDir = $tmpDir . '/cache';

@mkdir($templateDir, 0755, true);
@mkdir($cacheDir, 0755, true);

// Create benchmark templates
file_put_contents($templateDir . '/simple.pte', '<h1>|title|</h1><p>|content|</p>');
file_put_contents($templateDir . '/escaping.pte', '<div>|html_content|</div><span>|html html_content|</span>');
file_put_contents($templateDir . '/loop.pte', '<ul>|each items as item|<li>|item.id|: |item.name|</li>|/each|</ul>');
file_put_contents($templateDir . '/for.pte', '|for i from 1 to count step 1|<span>|i|</span>|/for|');

$layoutTpl = <<<'PTE'
<!DOCTYPE html>
<html>
<head><title>|yield "title" "Default"|</title></head>
<body>
    <main>|yield "content"|</main>
</body>
</html>
PTE;
file_put_contents($templateDir . '/layout.pte', $layoutTpl);

$pageTpl = <<<'PTE'
|layout "layout"|
|section "title"|Page Title|/section|
|section "content"|
    <h1>Welcome |user.name|</h1>
    |include "simple" with {"title": "Sub", "content": "Partial"}|
|/section|
PTE;
file_put_contents($templateDir . '/page.pte', $pageTpl);

$compTpl = <<<'PTE'
<div class="card">
    <div class="header">|slot "header"|Default Header|/slot|</div>
    <div class="body">|slot "default"|Default Body|/slot|</div>
</div>
PTE;
file_put_contents($templateDir . '/card.pte', $compTpl);

$useCompTpl = <<<'PTE'
|component "card"|
    |slot "header"|<h2>Card Title</h2>|/slot|
    <p>Card body content</p>
|/component|
PTE;
file_put_contents($templateDir . '/use_card.pte', $useCompTpl);

$engineDev = new PteEngine([
    'template_path' => $templateDir,
    'cache_path' => $cacheDir,
    'development' => true,
]);

$engineProd = new PteEngine([
    'template_path' => $templateDir,
    'cache_path' => $cacheDir,
    'development' => false,
]);

// Warmup cache for prod mode
$engineProd->precompileAll();

echo "===================================================\n";
echo "           PTE-PHP PERFORMANCE BENCHMARKS           \n";
echo "===================================================\n\n";

function runBenchmark(string $name, callable $fn, int $iterations = 1000): void {
    // Warmup
    for ($i = 0; $i < 10; $i++) {
        $fn();
    }

    $start = microtime(true);
    for ($i = 0; $i < $iterations; $i++) {
        $fn();
    }
    $elapsed = microtime(true) - $start;

    $opsPerSec = number_format($iterations / $elapsed, 2);
    $msPerOp = number_format(($elapsed / $iterations) * 1000, 4);

    echo sprintf("%-30s | %8d ops | %10s ops/s | %8s ms/op\n", $name, $iterations, $opsPerSec, $msPerOp);
}

runBenchmark('Cold Compilation', function () use ($engineDev, $cacheDir) {
    $engineDev->clearCache();
    $engineDev->render('simple', ['title' => 'Cold', 'content' => 'Test']);
}, 100);

runBenchmark('Cached Render (Simple)', function () use ($engineProd) {
    $engineProd->render('simple', ['title' => 'Hello', 'content' => 'World']);
}, 5000);

runBenchmark('Escaping Operations', function () use ($engineProd) {
    $engineProd->render('escaping', ['html_content' => '<script>alert("xss")</script> & "quotes"']);
}, 5000);

$largeCollection = [];
for ($i = 0; $i < 1000; $i++) {
    $largeCollection[] = ['id' => $i, 'name' => "User {$i}"];
}

runBenchmark('Large Collection (1,000 items)', function () use ($engineProd, $largeCollection) {
    $engineProd->render('loop', ['items' => $largeCollection]);
}, 200);

runBenchmark('Numeric Loop (100 iterations)', function () use ($engineProd) {
    $engineProd->render('for', ['count' => 100]);
}, 2000);

runBenchmark('Layout & Include Nesting', function () use ($engineProd) {
    $engineProd->render('page', ['user' => ['name' => 'Alice']]);
}, 3000);

runBenchmark('Component & Slot Rendering', function () use ($engineProd) {
    $engineProd->render('use_card');
}, 3000);

echo "\nBenchmark complete.\n";

// Cleanup
$engineDev->clearCache();
array_map('unlink', glob("{$templateDir}/*"));
@rmdir($templateDir);
@rmdir($cacheDir);
@rmdir($tmpDir);
