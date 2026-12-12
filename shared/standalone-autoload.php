<?php

declare(strict_types=1);

$vendor = dirname(__DIR__) . '/vendor';
require_once $vendor . '/composer/ClassLoader.php';

$loader = new Composer\Autoload\ClassLoader($vendor);
foreach (
    require $vendor . '/composer/autoload_psr4.php'
    as $prefix => $paths
) {
    if ($prefix !== 'App\\') {
        $loader->setPsr4($prefix, $paths);
    }
}
foreach (
    require $vendor . '/composer/autoload_namespaces.php'
    as $prefix => $paths
) {
    $loader->set($prefix, $paths);
}
$loader->addClassMap(
    array_filter(
        require $vendor . '/composer/autoload_classmap.php',
        static fn($class) => !str_starts_with($class, 'App\\'),
        ARRAY_FILTER_USE_KEY,
    ),
);
$loader->register();

foreach (require $vendor . '/composer/autoload_files.php' as $file) {
    $path = str_replace('\\', '/', $file);
    if (
        str_contains($path, '/symfony/') ||
        str_contains($path, '/illuminate/collections/') ||
        str_ends_with($path, '/illuminate/support/functions.php')
    ) {
        require_once $file;
    }
}
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/DateWindow.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Identity.php';
