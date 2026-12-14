<?php

declare(strict_types=1);

namespace App\Services\Bible;

/**
 * Contrato que todo adaptador de formato JSON bíblico debe implementar.
 *
 * Estructura canónica devuelta por normalize():
 * [
 *   'meta' => [
 *     'format'      => string,   // identificador del adaptador
 *     'has_titles'  => bool,     // si esta versión incluye subtítulos/encabezados de sección
 *     'attribution' => string,   // texto de atribución / licencia si viene en el JSON
 *     'copyright'   => string,   // ej. "Public Domain"
 *     'title'       => string,
 *     'language'    => string,
 *   ],
 *   'books' => [
 *     [
 *       'code'     => string,         // código USFM opcional (ej. GEN, MAT)
 *       'name'     => string,         // nombre legible del libro
 *       'location' => 'old' | 'new',  // Antiguo o Nuevo Testamento
 *       'chapters' => [
 *         [
 *           'number' => int,
 *           'verses' => [
 *             [
 *               'number'  => int,
 *               'title'   => string,  // cadena vacía si la versión no trae títulos
 *               'content' => string,
 *             ],
 *           ],
 *         ],
 *       ],
 *     ],
 *   ],
 * ]
 */
interface BibleAdapterInterface
{
    public function getFormatId(): string;

    public function getFormatLabel(): string;

    public function supports(array $decoded): bool;

    public function validate(array $decoded): void;

    public function normalize(array $decoded): array;
}
