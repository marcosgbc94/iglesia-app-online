<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\UserRepository;
use JsonException;
use PDO;
use RuntimeException;
use Throwable;

final class SongImportService
{
    private const MAX_FILE_BYTES = 5 * 1024 * 1024; // 5 MB
    private const MAX_SONGS      = 5000;
    private const MAX_SLIDES     = 200;

    private const REQUIRED_SONG_KEYS = ['code', 'name', 'info', 'type', 'desc', 'body'];
    private const ALLOWED_SONG_KEYS  = ['code', 'name', 'info', 'type', 'desc', 'body', 'createdAt', 'updatedAt', 'version'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Valida rigurosamente un archivo .js con estructura window.data = { "praise": [...] }
     * sin ejecutar código JavaScript, e importa las canciones dentro de una transacción.
     *
     * @param array<string, mixed> $uploadedFile Entrada de $_FILES['js_file']
     * @param string               $duplicateMode 'skip' | 'update'
     * @param int                  $userId
     * @param int                  $churchId
     * @return array{inserted:int, updated:int, skipped:int, recoded:int, authors_created:int, types_created:int, total_processed:int}
     */
    public function importFromUploadedFile(array $uploadedFile, string $duplicateMode, int $userId, int $churchId): array
    {
        if ($churchId <= 0) {
            throw new RuntimeException('Debes seleccionar una iglesia destino para importar las canciones.');
        }

        $duplicateMode = in_array($duplicateMode, ['skip', 'update'], true) ? $duplicateMode : 'skip';

        $rawContent = $this->readAndValidateUpload($uploadedFile);
        $praiseList = $this->parseAndValidateStructure($rawContent);

        return $this->persistSongs($praiseList, $duplicateMode, $userId, $churchId);
    }

    private function readAndValidateUpload(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir el archivo. Verifica que hayas seleccionado un archivo .js válido.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Archivo de carga inválido o no reconocido por el servidor.');
        }

        $originalName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext !== 'js') {
            throw new RuntimeException('Solo se permiten archivos con extensión .js.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            throw new RuntimeException('El archivo .js está vacío.');
        }
        if ($size > self::MAX_FILE_BYTES) {
            throw new RuntimeException('El archivo supera el tamaño máximo permitido de 5 MB.');
        }

        $raw = file_get_contents($tmpPath);
        if ($raw === false || trim($raw) === '') {
            throw new RuntimeException('No fue posible leer el contenido del archivo.');
        }

        if (str_contains($raw, "\0")) {
            throw new RuntimeException('El archivo contiene bytes binarios no permitidos.');
        }

        // Quitar BOM UTF-8 si existe
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        if (!mb_check_encoding($raw, 'UTF-8')) {
            throw new RuntimeException('El archivo debe estar codificado en UTF-8.');
        }

        return $raw;
    }

    /**
     * Extrae únicamente el objeto JSON asignado a window.data sin ejecutar JS
     * y valida de forma estricta la estructura esperada.
     *
     * @return array<int, array<string, mixed>>
     */
    private function parseAndValidateStructure(string $raw): array
    {
        // Permitir únicamente comentarios de línea opcionales al inicio (// ...) y luego window.data = { ... };
        $trimmed = trim($raw);
        $trimmed = (string) preg_replace('/^(?:\s*\/\/[^\r\n]*\r?\n)+/', '', $trimmed);
        $trimmed = trim($trimmed);

        if (!preg_match('/^window\.data\s*=\s*(\{.*\})\s*;?\s*$/s', $trimmed, $matches)) {
            throw new RuntimeException(
                'Estructura inválida: el archivo debe contener únicamente la asignación "window.data = { \"praise\": [ ... ] };" sin código adicional.'
            );
        }

        $jsonPayload = $matches[1];

        try {
            $decoded = json_decode($jsonPayload, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException(
                'El objeto asignado a window.data no es JSON estricto válido (' . $e->getMessage() . '). Revisa comillas dobles o comas sobrantes al final.'
            );
        }

        if (!is_array($decoded) || array_keys($decoded) !== ['praise']) {
            throw new RuntimeException(
                'Estructura inválida: window.data debe contener únicamente la clave raíz "praise".'
            );
        }

        $praise = $decoded['praise'];
        if (!is_array($praise) || !array_is_list($praise) || empty($praise)) {
            throw new RuntimeException(
                'Estructura inválida: "praise" debe ser una lista no vacía de canciones.'
            );
        }

        if (count($praise) > self::MAX_SONGS) {
            throw new RuntimeException(
                'El archivo excede el límite máximo de ' . self::MAX_SONGS . ' canciones por importación.'
            );
        }

        $validated = [];
        foreach ($praise as $idx => $item) {
            $pos = $idx + 1;
            if (!is_array($item)) {
                throw new RuntimeException("Canción #{$pos}: el elemento debe ser un objeto JSON.");
            }

            foreach (self::REQUIRED_SONG_KEYS as $reqKey) {
                if (!array_key_exists($reqKey, $item)) {
                    throw new RuntimeException("Canción #{$pos}: falta la propiedad obligatoria \"{$reqKey}\".");
                }
            }

            $extraKeys = array_diff(array_keys($item), self::ALLOWED_SONG_KEYS);
            if (!empty($extraKeys)) {
                throw new RuntimeException(
                    "Canción #{$pos}: propiedades no permitidas (" . implode(', ', $extraKeys) . ').'
                );
            }

            $code = is_string($item['code']) ? trim($item['code']) : '';
            if ($code === '' || !preg_match('/^[a-zA-Z0-9_-]{1,16}$/', $code)) {
                throw new RuntimeException("Canción #{$pos}: \"code\" debe ser alfanumérico de 1 a 16 caracteres.");
            }

            $name = is_string($item['name']) ? trim($item['name']) : '';
            if ($name === '' || mb_strlen($name, 'UTF-8') > 200) {
                throw new RuntimeException("Canción #{$pos} ({$code}): \"name\" es obligatorio y máximo 200 caracteres.");
            }

            if (!is_string($item['info']) || mb_strlen($item['info'], 'UTF-8') > 255) {
                throw new RuntimeException("Canción #{$pos} ({$code}): \"info\" debe ser texto de máximo 255 caracteres.");
            }

            $type = is_string($item['type']) ? trim($item['type']) : '';
            if ($type === '' || mb_strlen($type, 'UTF-8') > 64) {
                throw new RuntimeException("Canción #{$pos} ({$code}): \"type\" es obligatorio y máximo 64 caracteres.");
            }

            if (!is_string($item['desc']) || mb_strlen($item['desc'], 'UTF-8') > 1000) {
                throw new RuntimeException("Canción #{$pos} ({$code}): \"desc\" debe ser texto de máximo 1000 caracteres.");
            }

            $body = $item['body'];
            if (!is_array($body) || !array_is_list($body) || empty($body)) {
                throw new RuntimeException("Canción #{$pos} ({$code}): \"body\" debe ser una lista no vacía de slides.");
            }
            if (count($body) > self::MAX_SLIDES) {
                throw new RuntimeException("Canción #{$pos} ({$code}): excede el máximo de " . self::MAX_SLIDES . ' slides.');
            }

            foreach ($body as $sIdx => $slideObj) {
                $sPos = $sIdx + 1;
                if (!is_array($slideObj) || array_keys($slideObj) !== ['slide'] || !is_string($slideObj['slide'])) {
                    throw new RuntimeException("Canción #{$pos} ({$code}), slide #{$sPos}: debe ser un objeto con únicamente la clave de texto \"slide\".");
                }
                if (mb_strlen($slideObj['slide'], 'UTF-8') > 4000) {
                    throw new RuntimeException("Canción #{$pos} ({$code}), slide #{$sPos}: supera los 4000 caracteres permitidos.");
                }
            }

            $version = 1;
            if (array_key_exists('version', $item)) {
                if (!is_int($item['version']) || $item['version'] < 1 || $item['version'] > 9999) {
                    throw new RuntimeException("Canción #{$pos} ({$code}): \"version\" debe ser un número entero positivo.");
                }
                $version = $item['version'];
            }

            $createdDate = date('Y-m-d');
            if (array_key_exists('createdAt', $item) && $item['createdAt'] !== null) {
                if (!is_string($item['createdAt'])) {
                    throw new RuntimeException("Canción #{$pos} ({$code}): \"createdAt\" debe ser una fecha en formato texto.");
                }
                $ts = strtotime($item['createdAt']);
                if ($ts !== false) {
                    $createdDate = date('Y-m-d', $ts);
                }
            }

            $updatedDate = null;
            if (array_key_exists('updatedAt', $item) && $item['updatedAt'] !== null) {
                if (!is_string($item['updatedAt'])) {
                    throw new RuntimeException("Canción #{$pos} ({$code}): \"updatedAt\" debe ser una fecha en formato texto.");
                }
                $tsUpd = strtotime($item['updatedAt']);
                if ($tsUpd !== false) {
                    $updatedDate = date('Y-m-d', $tsUpd);
                }
            }

            $validated[] = [
                'code'        => $code,
                'name'        => $name,
                'info'        => trim($item['info']),
                'type'        => $type,
                'desc'        => trim($item['desc']),
                'body'        => $body,
                'version'     => $version,
                'createdDate' => $createdDate,
                'updatedDate' => $updatedDate,
            ];
        }

        return $validated;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array{inserted:int, updated:int, skipped:int, recoded:int, authors_created:int, types_created:int, total_processed:int}
     */
    private function persistSongs(array $items, string $duplicateMode, int $userId, int $churchId): array
    {
        $inserted       = 0;
        $updated        = 0;
        $skipped        = 0;
        $recoded        = 0;
        $authorsCreated = 0;
        $typesCreated   = 0;

        // Separar canciones normales primero y mixes después para poder enlazar hijos por título
        $regularItems = [];
        $mixItems     = [];
        foreach ($items as $item) {
            if (mb_strtolower($item['type'], 'UTF-8') === 'mix') {
                $mixItems[] = $item;
            } else {
                $regularItems[] = $item;
            }
        }
        $orderedItems = array_merge($regularItems, $mixItems);

        $this->db->beginTransaction();

        try {
            // Cargar mapas en memoria filtrados por iglesia destino
            $typeMap     = $this->loadTypeMap();
            $codeMap     = $this->loadActiveCodeMap($churchId);
            $identityMap = $this->loadActiveIdentityMap($churchId);
            $titleMap    = $this->loadActiveTitleMap($churchId);

            $stmtInsertSong = $this->db->prepare(
                'INSERT INTO cancion (
                    uuid, id_iglesia, id_tipo_cancion, id_tono, codigo, titulo, pagina, numero,
                    obs, contenido, version, fecha_cre, usuario_cre, fecha_mod,
                    activo, vigencia, editable, eliminable
                ) VALUES (
                    :uuid, :id_iglesia, :id_tipo_cancion, NULL, :codigo, :titulo, :pagina, :numero,
                    :obs, :contenido, :version, :fecha_cre, :usuario_cre, :fecha_mod,
                    1, 1, 1, 0
                )'
            );

            $stmtUpdateSong = $this->db->prepare(
                'UPDATE cancion
                 SET id_tipo_cancion = :id_tipo_cancion,
                     titulo          = :titulo,
                     pagina          = :pagina,
                     numero          = :numero,
                     obs             = :obs,
                     contenido       = :contenido,
                     version         = version + 1,
                     fecha_mod       = CURDATE(),
                     usuario_mod     = :usuario_mod
                 WHERE id = :id AND id_iglesia = :id_iglesia AND vigencia = 1'
            );

            $stmtClearMix = $this->db->prepare(
                'UPDATE cancion_mix SET activo = 0, vigencia = 0, fecha_mod = CURDATE(), usuario_mod = :u
                 WHERE id_cancion_mix = :mix_id AND vigencia = 1'
            );
            $stmtInsertMix = $this->db->prepare(
                'INSERT INTO cancion_mix (uuid, id_cancion_mix, id_cancion, orden, fecha_cre, usuario_cre, activo, vigencia)
                 VALUES (:uuid, :mix_id, :song_id, :orden, CURDATE(), :usuario_cre, 1, 1)'
            );

            foreach ($orderedItems as $item) {
                $rawCode = (string) $item['code'];
                $codeKey = mb_strtolower($rawCode, 'UTF-8');
                $typeKey = mb_strtolower($item['type'], 'UTF-8');
                $isMix   = $typeKey === 'mix';

                // 1. Resolver título limpio y clave de identidad (título sin tildes/signos + mix/song)
                //    para unificar canciones aunque vengan con códigos distintos desde otro sistema
                $titulo      = $this->normalizeTitle($item['name']);
                $identityKey = $this->buildIdentityKey($titulo, $isMix);
                $existingId  = $identityMap[$identityKey] ?? null;

                if ($existingId !== null && $duplicateMode === 'skip') {
                    $skipped++;
                    continue;
                }

                // 2. Resolver tipo_cancion
                if (!isset($typeMap[$typeKey])) {
                    $newTypeName = $this->formatDisplayLabel($item['type']);
                    $typeMap[$typeKey] = $this->createSongType($newTypeName, $userId);
                    $typesCreated++;
                }
                $typeId = $typeMap[$typeKey];

                // 3. Parsear info (solo página / número; autores quedan vacíos)
                $meta = $this->parseInfoField($item['info'], $isMix);

                // 4. Convertir slides HTML a texto plano seguro con [SECCIÓN] y /slashes/
                $contenido = $this->extractLyricsFromBody($item['body']);

                // 5. Resolver hijos del Mix si desc trae títulos separados por <br />
                $mixChildIds = [];
                if ($isMix && $item['desc'] !== '') {
                    $descText = (string) preg_replace('/<br\s*\/?>/i', "\n", $item['desc']);
                    $descText = html_entity_decode(strip_tags($descText), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    foreach (explode("\n", $descText) as $rawChildTitle) {
                        $childNorm = $this->normalizeComparableText($rawChildTitle);
                        if ($childNorm !== '' && isset($titleMap[$childNorm])) {
                            $mixChildIds[] = $titleMap[$childNorm];
                        }
                    }
                }

                // 6. Observaciones (solo si hay desc en canción no-mix)
                $obs = null;
                if (!$isMix && $item['desc'] !== '') {
                    $cleanDesc = trim(html_entity_decode(strip_tags($item['desc']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if ($cleanDesc !== '') {
                        $obs = mb_substr($cleanDesc, 0, 200, 'UTF-8');
                    }
                }

                // 7. Insertar o actualizar canción unificada
                if ($existingId !== null) {
                    $stmtUpdateSong->execute([
                        'id_tipo_cancion' => $typeId,
                        'titulo'          => $titulo,
                        'pagina'          => $meta['pagina'],
                        'numero'          => $meta['numero'],
                        'obs'             => $obs,
                        'contenido'       => $contenido,
                        'usuario_mod'     => $userId,
                        'id'              => $existingId,
                        'id_iglesia'      => $churchId,
                    ]);
                    $songId = $existingId;
                    $updated++;
                } else {
                    // Si es canción nueva pero su código ya lo ocupa otra canción distinta en la iglesia,
                    // le asignamos el siguiente código libre de su letra para no chocar ni pisar nada
                    $finalCode = $rawCode;
                    if (isset($codeMap[$codeKey])) {
                        $finalCode = $this->generateNextFreeCode($titulo, $codeMap);
                        $codeKey   = mb_strtolower($finalCode, 'UTF-8');
                        $recoded++;
                    }

                    $stmtInsertSong->execute([
                        'uuid'            => \App\Core\Uuid::v4(),
                        'id_iglesia'      => $churchId,
                        'id_tipo_cancion' => $typeId,
                        'codigo'          => $finalCode,
                        'titulo'          => $titulo,
                        'pagina'          => $meta['pagina'],
                        'numero'          => $meta['numero'],
                        'obs'             => $obs,
                        'contenido'       => $contenido,
                        'version'         => $item['version'],
                        'fecha_cre'       => $item['createdDate'],
                        'usuario_cre'     => $userId,
                        'fecha_mod'       => $item['updatedDate'],
                    ]);
                    $songId = (int) $this->db->lastInsertId();
                    $codeMap[$codeKey] = $songId;
                    $identityMap[$identityKey] = $songId;
                    $inserted++;
                }

                $normTitle = $this->normalizeComparableText($titulo);
                if (!$isMix && $normTitle !== '' && !isset($titleMap[$normTitle])) {
                    $titleMap[$normTitle] = $songId;
                }

                // 8. Asociar canciones hijas si es Mix y se encontraron coincidencias
                if ($isMix && !empty($mixChildIds)) {
                    $stmtClearMix->execute(['u' => $userId, 'mix_id' => $songId]);
                    $orden = 1;
                    foreach ($mixChildIds as $childId) {
                        if ($childId !== $songId) {
                            $stmtInsertMix->execute([
                                'uuid'        => \App\Core\Uuid::v4(),
                                'mix_id'      => $songId,
                                'song_id'     => $childId,
                                'orden'       => $orden++,
                                'usuario_cre' => $userId,
                            ]);
                        }
                    }
                }
            }

            $this->db->commit();

            if ($inserted > 0 || $updated > 0) {
                (new UserRepository())->incrementChanges($userId);
            }

            Logger::info('Importación masiva JS completada', [
                'admin_id'        => $userId,
                'id_iglesia'      => $churchId,
                'mode'            => $duplicateMode,
                'inserted'        => $inserted,
                'updated'         => $updated,
                'skipped'         => $skipped,
                'recoded'         => $recoded,
                'authors_created' => $authorsCreated,
                'types_created'   => $typesCreated,
            ]);

            return [
                'inserted'        => $inserted,
                'updated'         => $updated,
                'skipped'         => $skipped,
                'recoded'         => $recoded,
                'authors_created' => $authorsCreated,
                'types_created'   => $typesCreated,
                'total_processed' => count($orderedItems),
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Convierte el arreglo body de slides HTML al formato de texto plano del Himnario:
     * - Omite la portada inicial (<h4>...<h1>...) y el cierre final (<h1>fin</h1>).
     * - Convierte <h4>sección</h4> en [SECCIÓN].
     * - Convierte <br /> en saltos de línea y preserva /slashes/ de <i>//</i>.
     * - Elimina cualquier otra etiqueta HTML para prevenir XSS.
     *
     * @param array<int, array{slide:string}> $body
     */
    private function extractLyricsFromBody(array $body): string
    {
        $blocks = [];
        $total  = count($body);

        foreach ($body as $idx => $slideObj) {
            $rawHtml = trim((string) $slideObj['slide']);
            if ($rawHtml === '') {
                continue;
            }

            // Omitir portada inicial (contiene <h1> y normalmente <h4>)
            if ($idx === 0 && preg_match('/<h1\b/i', $rawHtml)) {
                continue;
            }

            // Omitir diapositiva final "fin"
            $plainCheck = mb_strtolower(trim(html_entity_decode(strip_tags($rawHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 'UTF-8');
            if ($idx === $total - 1 && $plainCheck === 'fin') {
                continue;
            }

            $section = '';
            $working = $rawHtml;

            // Extraer encabezado de sección inicial <h4>coro</h4> -> [CORO]
            if (preg_match('/^\s*<h4\b[^>]*>(.*?)<\/h4>\s*/is', $working, $h4Match)) {
                $secPlain = trim(html_entity_decode(strip_tags($h4Match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($secPlain !== '') {
                    $section = '[' . mb_strtoupper($secPlain, 'UTF-8') . ']';
                }
                $working = substr($working, strlen($h4Match[0]));
            }

            // Convertir saltos de línea HTML en \n y preservar contenido de <i>/</i>
            $working = (string) preg_replace('/<br\s*\/?>/i', "\n", $working);
            $working = strip_tags($working);
            $working = html_entity_decode($working, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $working = str_replace("\xC2\xA0", ' ', $working);

            $lines = array_values(array_filter(
                array_map('trim', preg_split('/\r\n|\r|\n/', $working) ?: []),
                static fn(string $line): bool => $line !== ''
            ));

            if (empty($lines)) {
                continue;
            }

            if ($section !== '') {
                array_unshift($lines, $section);
            }

            $blocks[] = implode("\n", $lines);
        }

        return implode("\n\n", $blocks);
    }

    /**
     * Extrae únicamente página y número desde info (los autores se dejan vacíos).
     * @return array{pagina:?int, numero:?int}
     */
    private function parseInfoField(string $info, bool $isMix): array
    {
        $clean = trim(html_entity_decode(strip_tags($info), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($clean === '' || $isMix) {
            return ['pagina' => null, 'numero' => null];
        }

        $pagina = null;
        $numero = null;

        if (preg_match('/p[aá]gina\s+(\d+)/iu', $clean, $mPag)) {
            $pagina = (int) $mPag[1];
        }
        if (preg_match('/n[uú]mero\s+(\d+)/iu', $clean, $mNum)) {
            $numero = (int) $mNum[1];
        }

        return ['pagina' => $pagina, 'numero' => $numero];
    }

    private function normalizeTitle(string $raw): string
    {
        $clean = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $clean === '' ? '' : \App\Core\TextFormat::songTitle($clean);
    }

    private function formatDisplayLabel(string $raw): string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return 'Otros';
        }
        return mb_strtoupper(mb_substr($clean, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr(mb_strtolower($clean, 'UTF-8'), 1, null, 'UTF-8');
    }

    private function formatAuthorName(string $raw): string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return '';
        }
        if ($clean === mb_strtolower($clean, 'UTF-8')) {
            return mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');
        }
        return $clean;
    }

    /** @return array<string, int> */
    private function loadTypeMap(): array
    {
        $rows = $this->db->query('SELECT id, nombre FROM tipo_cancion WHERE vigencia = 1')->fetchAll();
        $map  = [];
        foreach ($rows as $row) {
            $map[mb_strtolower(trim((string) $row['nombre']), 'UTF-8')] = (int) $row['id'];
        }
        return $map;
    }

    /** @return array<string, int> */
    private function loadAuthorMap(int $churchId): array
    {
        $stmt = $this->db->prepare('SELECT id, nombre FROM autor WHERE vigencia = 1 AND id_iglesia = :iglesia');
        $stmt->execute(['iglesia' => $churchId]);
        $rows = $stmt->fetchAll();
        $map  = [];
        foreach ($rows as $row) {
            $map[mb_strtolower(trim((string) $row['nombre']), 'UTF-8')] = (int) $row['id'];
        }
        return $map;
    }

    /** @return array<string, int> */
    private function loadActiveCodeMap(int $churchId): array
    {
        $stmt = $this->db->prepare('SELECT id, codigo FROM cancion WHERE vigencia = 1 AND id_iglesia = :iglesia');
        $stmt->execute(['iglesia' => $churchId]);
        $rows = $stmt->fetchAll();
        $map  = [];
        foreach ($rows as $row) {
            $map[mb_strtolower(trim((string) $row['codigo']), 'UTF-8')] = (int) $row['id'];
        }
        return $map;
    }

    /** @return array<string, int> */
    private function loadActiveIdentityMap(int $churchId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.titulo, tc.nombre AS tipo_nombre
             FROM cancion c
             INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
             WHERE c.vigencia = 1 AND c.activo = 1 AND c.id_iglesia = :iglesia'
        );
        $stmt->execute(['iglesia' => $churchId]);
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $isMix = mb_strtolower(trim((string) $row['tipo_nombre']), 'UTF-8') === 'mix';
            $key   = $this->buildIdentityKey((string) $row['titulo'], $isMix);
            if (!isset($map[$key])) {
                $map[$key] = (int) $row['id'];
            }
        }
        return $map;
    }

    /** @return array<string, int> */
    private function loadActiveTitleMap(int $churchId): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.id, c.titulo
             FROM cancion c
             INNER JOIN tipo_cancion tc ON tc.id = c.id_tipo_cancion
             WHERE c.vigencia = 1 AND c.activo = 1 AND c.id_iglesia = :iglesia AND LOWER(tc.nombre) != 'mix'"
        );
        $stmt->execute(['iglesia' => $churchId]);
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $norm = $this->normalizeComparableText((string) $row['titulo']);
            if ($norm !== '' && !isset($map[$norm])) {
                $map[$norm] = (int) $row['id'];
            }
        }
        return $map;
    }

    private function buildIdentityKey(string $title, bool $isMix): string
    {
        return $this->normalizeComparableText($title) . '|' . ($isMix ? 'mix' : 'song');
    }

    private function normalizeComparableText(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $noAccents = strtr($lower, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);
        $clean = (string) preg_replace('/[^a-z0-9\s]+/', ' ', $noAccents);
        return trim((string) preg_replace('/\s+/', ' ', $clean));
    }

    /** @param array<string, int> $codeMap */
    private function generateNextFreeCode(string $title, array $codeMap): string
    {
        $norm = $this->normalizeComparableText($title);
        $letter = preg_match('/([a-z])/', $norm, $m) ? strtoupper($m[1]) : 'X';
        $maxNum = 0;
        $prefixLower = strtolower($letter);

        foreach (array_keys($codeMap) as $existingCode) {
            if (str_starts_with($existingCode, $prefixLower)) {
                $numPart = substr($existingCode, 1);
                if ($numPart !== '' && ctype_digit($numPart)) {
                    $maxNum = max($maxNum, (int) $numPart);
                }
            }
        }

        do {
            $maxNum++;
            $candidate = $letter . str_pad((string) $maxNum, 4, '0', STR_PAD_LEFT);
        } while (isset($codeMap[strtolower($candidate)]));

        return $candidate;
    }

    private function createSongType(string $name, int $userId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tipo_cancion (uuid, nombre, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:uuid, :nombre, CURDATE(), :usuario_cre, 1, 1)'
        );
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'nombre'      => mb_substr($name, 0, 64, 'UTF-8'),
            'usuario_cre' => $userId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    private function createAuthor(string $name, int $userId, int $churchId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO autor (uuid, id_iglesia, nombre, fecha_cre, usuario_cre, activo, vigencia)
             VALUES (:uuid, :id_iglesia, :nombre, CURDATE(), :usuario_cre, 1, 1)'
        );
        $stmt->execute([
            'uuid'        => \App\Core\Uuid::v4(),
            'id_iglesia'  => $churchId,
            'nombre'      => mb_substr($name, 0, 128, 'UTF-8'),
            'usuario_cre' => $userId,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
