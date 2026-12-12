#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/tests/bootstrap.php';

$testClasses = [
    Tests\Unit\CartServiceTest::class,
    Tests\Unit\Group1FeatureUnitTest::class,
    Tests\Unit\RouterTest::class,
    Tests\Feature\RouteAndMiddlewareTest::class,
    Tests\Integration\RepositoryAndServiceIntegrationTest::class,
];

$passed = 0;
$failed = 0;

foreach ($testClasses as $class) {
    $instance = new $class();
    $methods = array_filter(get_class_methods($instance), static fn(string $m): bool => str_starts_with($m, 'test'));

    foreach ($methods as $method) {
        try {
            $instance->$method();
            echo "[PASS] {$class}::{$method}\n";
            $passed++;
        } catch (Throwable $e) {
            echo "[FAIL] {$class}::{$method} -> {$e->getMessage()}\n";
            $failed++;
        }
    }
}

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);

