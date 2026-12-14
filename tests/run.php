<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

date_default_timezone_set('America/Santiago');

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefix  = 'App\\';
    $baseDir = BASE_PATH . '/app/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file          = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/TestRunner.php';

$runner = new TestRunner();
$suites = glob(__DIR__ . '/*Test.php') ?: [];
sort($suites);

foreach ($suites as $suiteFile) {
    $fn = require $suiteFile;
    if (is_callable($fn)) {
        $fn($runner);
    }
}

exit($runner->summary());
