<?php

declare(strict_types=1);

use App\Services\Bible\BibleAdapterRegistry;
use App\Services\Bible\LegacyBooksAdapter;
use App\Services\Bible\OnlyBibleFlatAdapter;
use App\Services\BibleService;

return static function (TestRunner $t): void {
    $t->suite('Bible Adapters y Resolución de Ruta');

    $t->test('LegacyBooksAdapter detecta y normaliza formato clásico books[]', static function (TestRunner $t): void {
        $raw = [
            'books' => [
                [
                    'name'     => 'Génesis',
                    'location' => 'old',
                    'chapters' => [
                        [
                            'verses' => [
                                ['number' => 1, 'title' => 'La creación', 'content' => 'En el principio creó Dios los cielos y la tierra.'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $adapter = new LegacyBooksAdapter();
        $t->assertTrue($adapter->supports($raw));
        $norm = $adapter->normalize($raw);
        $t->assertSame(1, count($norm['books']));
        $t->assertTrue((bool) $norm['meta']['has_titles']);
        $t->assertSame('En el principio creó Dios los cielos y la tierra.', $norm['books'][0]['chapters'][0]['verses'][0]['content']);
    });

    $t->test('OnlyBibleFlatAdapter detecta RV 1909 sin títulos, clasifica AT/NT y extrae derechos', static function (TestRunner $t): void {
        $raw = [
            'meta' => [
                'id'     => 'rv1909',
                'title'  => 'Reina Valera 1909',
                'rights' => [
                    'copyright'   => 'Public Domain',
                    'attribution' => 'Reina-Valera 1909 — dominio público.',
                ],
            ],
            'verses' => [
                ['code' => 'GEN', 'book' => 'Génesis', 'chapter' => 1, 'verse' => 1, 'text' => 'EN el principio crió Dios los cielos y la tierra.'],
                ['code' => 'JHN', 'book' => 'Juan', 'chapter' => 3, 'verse' => 16, 'text' => 'Porque de tal manera amó Dios al mundo.'],
            ],
        ];

        $adapter = new OnlyBibleFlatAdapter();
        $t->assertTrue($adapter->supports($raw));

        $norm = $adapter->normalize($raw);
        $t->assertSame(2, count($norm['books']));
        $t->assertSame('old', $norm['books'][0]['location']);
        $t->assertSame('new', $norm['books'][1]['location']);
        $t->assertFalse((bool) $norm['meta']['has_titles']);
        $t->assertContains('dominio público', $norm['meta']['attribution']);
        $t->assertSame(16, $norm['books'][1]['chapters'][0]['verses'][0]['number']);
    });

    $t->test('BibleAdapterRegistry rechaza estructuras JSON desconocidas', static function (TestRunner $t): void {
        $registry = new BibleAdapterRegistry();
        $t->assertThrows(RuntimeException::class, static function () use ($registry): void {
            $registry->normalize(['foo' => 'bar']);
        });
    });

    $t->test('BibleService::resolveBiblesDir retorna una ruta válida', static function (TestRunner $t): void {
        $dir = BibleService::resolveBiblesDir();
        $t->assertTrue($dir !== '' && !str_ends_with($dir, '/'));
    });
};
