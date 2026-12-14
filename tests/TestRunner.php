<?php

declare(strict_types=1);

/**
 * Runner minimalista de pruebas en PHP puro (cero dependencias externas).
 */
final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    /** @var array<int, array{suite:string, name:string, error:string}> */
    private array $failures = [];

    private string $currentSuite = 'General';

    public function suite(string $name): void
    {
        $this->currentSuite = $name;
        echo "\n\033[1;36m▶ {$name}\033[0m\n";
    }

    public function test(string $name, callable $fn): void
    {
        try {
            $fn($this);
            $this->passed++;
            echo "  \033[32m✓\033[0m {$name}\n";
        } catch (Throwable $e) {
            $this->failed++;
            $this->failures[] = [
                'suite' => $this->currentSuite,
                'name'  => $name,
                'error' => $e->getMessage(),
            ];
            echo "  \033[31m✗\033[0m {$name}\n    \033[31m{$e->getMessage()}\033[0m\n";
        }
    }

    public function assertTrue(bool $condition, string $message = 'Se esperaba true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertFalse(bool $condition, string $message = 'Se esperaba false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException(
                $prefix . 'Esperado ' . var_export($expected, true) . ', obtenido ' . var_export($actual, true)
            );
        }
    }

    public function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        if (!str_contains($haystack, $needle)) {
            $prefix = $message !== '' ? $message . ': ' : '';
            throw new RuntimeException("{$prefix}No se encontró '{$needle}' en '{$haystack}'");
        }
    }

    public function assertThrows(string $exceptionClass, callable $fn, string $message = ''): void
    {
        try {
            $fn();
        } catch (Throwable $e) {
            if ($e instanceof $exceptionClass) {
                return;
            }
            throw new RuntimeException(
                ($message !== '' ? $message . ': ' : '') .
                "Se esperaba {$exceptionClass}, pero se lanzó " . get_class($e) . ': ' . $e->getMessage()
            );
        }

        throw new RuntimeException(
            ($message !== '' ? $message . ': ' : '') . "Se esperaba excepción {$exceptionClass}, pero no se lanzó ninguna."
        );
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "\n========================================\n";
        if ($this->failed === 0) {
            echo "\033[1;32mOK: {$this->passed}/{$total} pruebas pasaron.\033[0m\n";
            return 0;
        }

        echo "\033[1;31mFALLÓ: {$this->failed} de {$total} pruebas fallaron.\033[0m\n";
        foreach ($this->failures as $f) {
            echo " - [{$f['suite']}] {$f['name']}: {$f['error']}\n";
        }
        return 1;
    }
}
