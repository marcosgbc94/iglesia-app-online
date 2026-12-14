<?php

declare(strict_types=1);

return static function (TestRunner $t): void {
    $root = dirname(__DIR__);
    $t->suite('Auditoría Estática e Invariantes de Seguridad');

    $t->test('Todas las rutas en public/index.php apuntan a un Controller@method existente', static function (TestRunner $t) use ($root): void {
        $indexCode = (string) file_get_contents($root . '/public/index.php');
        preg_match_all("/\\\$router->(?:get|post)\\('([^']+)',\\s*'([^@]+)@([^']+)'\\)/", $indexCode, $matches, PREG_SET_ORDER);
        $t->assertTrue(count($matches) > 50, 'Deben existir más de 50 rutas registradas');

        foreach ($matches as $m) {
            $class  = 'App\\Controllers\\' . $m[2];
            $method = $m[3];
            $t->assertTrue(class_exists($class), "Controlador no encontrado: {$class} (ruta {$m[1]})");
            $t->assertTrue(method_exists($class, $method), "Método no encontrado: {$class}::{$method} (ruta {$m[1]})");
        }
    });

    $t->test('Cumplimiento PSR-4 y sensibilidad a mayúsculas (Linux cPanel)', static function (TestRunner $t) use ($root): void {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app', FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/app/')));
            if (str_starts_with($rel, 'Views/')) {
                continue;
            }
            $expectedClass = basename($rel, '.php');
            $dirPart       = dirname($rel);
            $expectedNs    = 'App' . ($dirPart !== '.' ? '\\' . str_replace('/', '\\', $dirPart) : '');
            $code          = (string) file_get_contents($file->getPathname());

            $t->assertTrue(
                preg_match('/namespace\s+' . preg_quote($expectedNs, '/') . '\s*;/', $code) === 1,
                "Namespace incorrecto en app/{$rel} (esperado {$expectedNs})"
            );
            $t->assertTrue(
                preg_match('/(?:final\s+|abstract\s+)?(?:class|interface|trait)\s+' . preg_quote($expectedClass, '/') . '\b/', $code) === 1,
                "Nombre de clase/interfaz incorrecto en app/{$rel} (esperado {$expectedClass})"
            );
        }
    });

    $t->test('Todos los formularios POST en app/Views/ incluyen token CSRF', static function (TestRunner $t) use ($root): void {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app/Views', FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match_all('/<form\b[^>]*method\s*=\s*[\'"]post[\'"][^>]*>(.*?)<\/form>/is', $code, $forms)) {
                foreach ($forms[1] as $body) {
                    $hasCsrf = str_contains($body, 'Csrf::field') || str_contains($body, '_token');
                    $t->assertTrue($hasCsrf, 'Formulario POST sin token CSRF en ' . $file->getPathname());
                }
            }
        }
    });

    $t->test('Capas de protección de almacenamiento de Biblias presentes', static function (TestRunner $t) use ($root): void {
        $t->assertTrue(is_file($root . '/storage/.htaccess'), 'Falta storage/.htaccess');
        $t->assertTrue(is_file($root . '/storage/bibles/.htaccess'), 'Falta storage/bibles/.htaccess');
        $t->assertTrue(is_file($root . '/storage/bibles/index.php'), 'Falta storage/bibles/index.php');

        $repoCode = (string) file_get_contents($root . '/app/Repositories/BibleRepository.php');
        $t->assertFalse(str_contains($repoCode, 'fallbackFromFilesystem'), 'BibleRepository no debe contener fallbackFromFilesystem');
    });
};
