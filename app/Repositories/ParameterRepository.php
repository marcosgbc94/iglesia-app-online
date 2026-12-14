<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Auth;
use App\Core\Database;
use PDO;
use Throwable;

final class ParameterRepository
{
    public const DEFAULTS = [
        'MAX_CARACTERES_LINEA'       => ['45', 'Máximo de caracteres permitidos por línea en cada diapositiva (0 = sin límite)'],
        'PROYECTOR_BG_COLOR'         => ['#0f172a', 'Color de fondo por defecto del proyector de diapositivas (hexadecimal)'],
        'PROYECTOR_TEXT_COLOR'       => ['#f8fafc', 'Color de texto por defecto del proyector de diapositivas (hexadecimal)'],
        'PROYECTOR_TEXT_TITLE_COLOR' => ['#fbbf24', 'Color de títulos y secciones por defecto del proyector de diapositivas (hexadecimal)'],
        'HIMNARIO_FONT_SIZE'         => ['68', 'Tamaño base de letra (px) en el visor local del Himnario'],
        'HIMNARIO_MODO_DESBORDE'     => ['ajustar', 'Comportamiento con estrofas largas en el Himnario (ajustar = autoajustar a 1 diapositiva, paginar = dividir en diapositivas, scroll = desplazamiento sincronizado)'],
        'HIMNARIO_AJUSTE_LINEA'      => ['1', 'Ajustar líneas largas por palabra en el Himnario para permitir letra más grande (1 = activado, 0 = respetar saltos exactos)'],
        'BIBLIA_FONT_SIZE'           => ['52', 'Tamaño base de letra (px) en el visor local de Biblia'],
        'BIBLIA_MODO_DESBORDE'       => ['paginar', 'Comportamiento con versículos largos en la Biblia (paginar = dividir en diapositivas automáticamente, scroll = desplazamiento sincronizado)'],
        'BIBLIA_MAX_LECTURAS'        => ['10', 'Lecturas de biblia máxima consecutivas (abiertas simultáneamente)'],
        'PROYECTOR_FONT_SIZE'        => ['68', 'Tamaño base de letra (px) en el proyector (visor externo)'],
        'PROYECTOR_SALVAPANTALLAS'   => ['salvapantallas.svg', 'Imagen o video corto para el salvapantallas del proyector externo (public/assets/img/ o subido)'],
        'CCLI_NUMERO'                => ['', 'Número de licencia CCLI de la iglesia (opcional; se muestra en los créditos de proyección y reportes)'],
        'PROYECTOR_MOSTRAR_CREDITOS'  => ['1', 'Mostrar créditos de autor, copyright y licencia CCLI en la proyección (1 = activado, 0 = desactivado)'],
        'REGISTRO_PUBLICO_ACTIVO'     => ['1', 'Mostrar el formulario de registro público para nuevas iglesias y espacios personales (1 = activado, 0 = desactivado)'],
        'TRASPASO_CANCIONES_ACTIVO'   => ['1', 'Activar o desactivar el traspaso (copia) de canciones entre espacios (1 = activado, 0 = desactivado)'],
        'IGLESIA_MAX_ADMINISTRADORES' => ['2', 'Máximo de usuarios activos con rol Administrador por iglesia (0 = sin límite)'],
        'IGLESIA_MAX_EDITORES'        => ['3', 'Máximo de usuarios activos con rol Editor por iglesia (0 = sin límite)'],
        'IGLESIA_MAX_VISITANTES'      => ['20', 'Máximo de usuarios activos con rol Visualizador / Visitante por iglesia (0 = sin límite)'],
        'AUDIO_SISTEMA_ACTIVO'        => ['1', 'Activar o desactivar el sistema de audios de canciones en toda la aplicación (1 = activado, 0 = desactivado)'],
        'AUDIO_MAX_MB'                => ['10', 'Tamaño máximo en MB permitido por archivo de audio en canciones'],
        'AUDIO_CUOTA_MB'              => ['150', 'Espacio máximo total en MB para audios de canciones'],
        'AUDIO_CUOTA_ARCHIVOS'        => ['40', 'Cantidad máxima de archivos de audio permitidos'],
        'MEDIA_IMAGEN_MAX_MB'         => ['5', 'Tamaño máximo en MB para imágenes de fondo y salvapantallas'],
        'MEDIA_VIDEO_MAX_MB'          => ['15', 'Tamaño máximo en MB para videos de fondo y salvapantallas'],
        'HOSTING_CUOTA_MB'            => ['0', 'Capacidad total del hosting en MB (0 = detectar automáticamente del servidor; configura tu plan si el servidor no entrega la cuota real)'],
    ];

    public const PERSONAL_DEFAULTS_OVERRIDE = [
        'AUDIO_CUOTA_MB'       => '50',
        'AUDIO_CUOTA_ARCHIVOS' => '15',
    ];

    public const SUPER_ADMIN_ONLY_KEYS = [
        'REGISTRO_PUBLICO_ACTIVO',
        'TRASPASO_CANCIONES_ACTIVO',
        'IGLESIA_MAX_ADMINISTRADORES',
        'IGLESIA_MAX_EDITORES',
        'IGLESIA_MAX_VISITANTES',
        'AUDIO_SISTEMA_ACTIVO',
        'AUDIO_MAX_MB',
        'AUDIO_CUOTA_MB',
        'AUDIO_CUOTA_ARCHIVOS',
        'MEDIA_IMAGEN_MAX_MB',
        'MEDIA_VIDEO_MAX_MB',
        'HOSTING_CUOTA_MB',
    ];

    private static bool $nullableChecked = false;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    private function ensureNullableChurchId(): void
    {
        if (self::$nullableChecked) {
            return;
        }
        self::$nullableChecked = true;
        try {
            $col = $this->db->query("SHOW COLUMNS FROM `parametro` LIKE 'id_iglesia'")->fetch();
            if ($col !== false && strtoupper((string) ($col['Null'] ?? 'NO')) === 'NO') {
                $this->db->exec('ALTER TABLE `parametro` MODIFY COLUMN `id_iglesia` INT DEFAULT NULL');
            }
        } catch (Throwable) {
        }
    }

    private function resolveReadChurchId(?int $churchId): ?int
    {
        if ($churchId !== null && $churchId > 0) {
            return $churchId;
        }
        return Auth::activeChurchId();
    }

    public function findAll(?int $churchId = null): array
    {
        try {
            $cid = $this->resolveReadChurchId($churchId);
            if ($cid !== null) {
                $stmt = $this->db->prepare(
                    'SELECT p.id, p.id_iglesia, i.nombre AS iglesia_nombre, p.clave, p.valor, p.descripcion, p.fecha_mod
                     FROM parametro p
                     LEFT JOIN iglesia i ON i.id = p.id_iglesia
                     WHERE p.activo = 1 AND p.vigencia = 1 AND p.id_iglesia = :church_id'
                );
                $stmt->execute(['church_id' => $cid]);
                $rows = $stmt->fetchAll();
            } else {
                $sql = 'SELECT p.id, p.id_iglesia, COALESCE(i.nombre, \'Espacio Personal\') AS iglesia_nombre, p.clave, p.valor, p.descripcion, p.fecha_mod
                        FROM parametro p
                        LEFT JOIN iglesia i ON i.id = p.id_iglesia
                        WHERE p.activo = 1 AND p.vigencia = 1';
                $rows = $this->db->query($sql)->fetchAll();
            }

            return $this->sortParametersCanonically($rows);
        } catch (Throwable) {
            return [];
        }
    }

    public function findAllPersonal(): array
    {
        try {
            $this->ensureDefaultsForPersonal();
            $rows = $this->db->query(
                'SELECT p.id, p.id_iglesia, \'Espacio Personal\' AS iglesia_nombre, p.clave, p.valor, p.descripcion, p.fecha_mod
                 FROM parametro p
                 WHERE p.activo = 1 AND p.vigencia = 1 AND p.id_iglesia IS NULL'
            )->fetchAll();

            return $this->sortParametersCanonically($rows);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Ordena los parámetros según el orden fijo de self::DEFAULTS (y alfabéticamente cualquier clave extra),
     * garantizando que siempre se muestren en el mismo orden sin importar la iglesia ni su ID.
     */
    private function sortParametersCanonically(array $rows): array
    {
        $orderMap = array_flip(array_keys(self::DEFAULTS));
        usort($rows, static function (array $a, array $b) use ($orderMap): int {
            $churchCmp = strcasecmp((string) ($a['iglesia_nombre'] ?? ''), (string) ($b['iglesia_nombre'] ?? ''));
            if ($churchCmp !== 0) {
                return $churchCmp;
            }
            $keyA = (string) ($a['clave'] ?? '');
            $keyB = (string) ($b['clave'] ?? '');
            $posA = $orderMap[$keyA] ?? 9999;
            $posB = $orderMap[$keyB] ?? 9999;
            if ($posA !== $posB) {
                return $posA <=> $posB;
            }
            return strcasecmp($keyA, $keyB);
        });
        return $rows;
    }

    public function findById(int $id, ?int $churchId = null): ?array
    {
        try {
            $sql = 'SELECT id, id_iglesia, clave, valor, descripcion
                    FROM parametro
                    WHERE id = :id AND activo = 1 AND vigencia = 1';
            $params = ['id' => $id];

            if ($churchId !== null) {
                $sql .= ' AND id_iglesia = :church_id';
                $params['church_id'] = $churchId;
            }

            $sql .= ' LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();

            return $row !== false ? $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function updateValue(int $id, string $value, int $userId, ?int $churchId = null): void
    {
        $sql = 'UPDATE parametro
                SET valor = :valor,
                    fecha_mod = NOW(),
                    usuario_mod = :usuario_mod
                WHERE id = :id AND vigencia = 1';
        $params = [
            'valor'       => $value,
            'usuario_mod' => $userId,
            'id'          => $id,
        ];

        if ($churchId !== null) {
            $sql .= ' AND id_iglesia = :church_id';
            $params['church_id'] = $churchId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function updateValueByKey(string $key, string $value, int $userId, ?int $churchId = null): void
    {
        $defaultMeta = self::DEFAULTS[$key] ?? [$value, ''];
        $this->ensureDefault($key, (string) $defaultMeta[0], (string) $defaultMeta[1], $churchId);

        if ($churchId !== null && $churchId > 0) {
            $stmt = $this->db->prepare(
                'UPDATE parametro
                 SET valor = :valor,
                     fecha_mod = NOW(),
                     usuario_mod = :usuario_mod
                 WHERE clave = :clave AND id_iglesia = :church_id AND vigencia = 1'
            );
            $stmt->execute([
                'valor'       => $value,
                'usuario_mod' => $userId,
                'clave'       => $key,
                'church_id'   => $churchId,
            ]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE parametro
             SET valor = :valor,
                 fecha_mod = NOW(),
                 usuario_mod = :usuario_mod
             WHERE clave = :clave AND id_iglesia IS NULL AND vigencia = 1'
        );
        $stmt->execute([
            'valor'       => $value,
            'usuario_mod' => $userId,
            'clave'       => $key,
        ]);
    }

    /**
     * Actualiza (o crea si faltaba) un parámetro con el mismo valor en todas las iglesias vigentes
     * y en la configuración por defecto del Espacio Personal (id_iglesia IS NULL).
     * Retorna la cantidad de iglesias actualizadas.
     */
    public function updateValueForAllChurches(string $key, string $value, int $userId, ?string $description = null): int
    {
        $this->ensureNullableChurchId();

        $churchIds = $this->db->query('SELECT id FROM iglesia WHERE vigencia = 1')->fetchAll(PDO::FETCH_COLUMN);

        $desc = $description !== null && trim($description) !== ''
            ? $description
            : (self::DEFAULTS[$key][1] ?? '');

        $checkStmt = $this->db->prepare(
            'SELECT id FROM parametro WHERE id_iglesia = :church_id AND clave = :clave LIMIT 1'
        );
        $updateStmt = $this->db->prepare(
            'UPDATE parametro
             SET valor = :valor,
                 activo = 1,
                 vigencia = 1,
                 fecha_mod = NOW(),
                 usuario_mod = :usuario_mod
             WHERE id = :id'
        );
        $insertStmt = $this->db->prepare(
            'INSERT INTO parametro (uuid, id_iglesia, clave, valor, descripcion, fecha_cre, usuario_cre, fecha_mod, usuario_mod, activo, vigencia)
             VALUES (:uuid, :church_id, :clave, :valor, :descripcion, NOW(), :usuario_cre, NOW(), :usuario_mod, 1, 1)'
        );

        $updated = 0;
        foreach ($churchIds as $rawId) {
            $cid = (int) $rawId;
            if ($cid <= 0) {
                continue;
            }
            $checkStmt->execute(['church_id' => $cid, 'clave' => $key]);
            $existingId = $checkStmt->fetchColumn();
            if ($existingId !== false) {
                $updateStmt->execute([
                    'valor'       => $value,
                    'usuario_mod' => $userId,
                    'id'          => (int) $existingId,
                ]);
            } else {
                $insertStmt->execute([
                    'uuid'        => \App\Core\Uuid::v4(),
                    'church_id'   => $cid,
                    'clave'       => $key,
                    'valor'       => $value,
                    'descripcion' => $desc,
                    'usuario_cre' => $userId,
                    'usuario_mod' => $userId,
                ]);
            }
            $updated++;
        }

        // Actualizar o crear también el parámetro del Espacio Personal (id_iglesia IS NULL)
        try {
            $checkPersonal = $this->db->prepare(
                'SELECT id FROM parametro WHERE id_iglesia IS NULL AND clave = :clave LIMIT 1'
            );
            $checkPersonal->execute(['clave' => $key]);
            $personalId = $checkPersonal->fetchColumn();
            if ($personalId !== false) {
                $updateStmt->execute([
                    'valor'       => $value,
                    'usuario_mod' => $userId,
                    'id'          => (int) $personalId,
                ]);
            } else {
                $insertPersonal = $this->db->prepare(
                    'INSERT INTO parametro (uuid, id_iglesia, clave, valor, descripcion, fecha_cre, usuario_cre, fecha_mod, usuario_mod, activo, vigencia)
                     VALUES (:uuid, NULL, :clave, :valor, :descripcion, NOW(), :usuario_cre, NOW(), :usuario_mod, 1, 1)'
                );
                $insertPersonal->execute([
                    'uuid'        => \App\Core\Uuid::v4(),
                    'clave'       => $key,
                    'valor'       => $value,
                    'descripcion' => $desc,
                    'usuario_cre' => $userId,
                    'usuario_mod' => $userId,
                ]);
            }
        } catch (Throwable) {
        }

        return $updated;
    }

    public function getValue(string $key, ?string $default = null, ?int $churchId = null): ?string
    {
        try {
            if ($churchId === null && Auth::isPersonal()) {
                $stmt = $this->db->prepare(
                    'SELECT valor FROM parametro WHERE id_iglesia IS NULL AND clave = :clave AND activo = 1 AND vigencia = 1 LIMIT 1'
                );
                $stmt->execute(['clave' => $key]);
                $value = $stmt->fetchColumn();
                if ($value !== false) {
                    return (string) $value;
                }
                return $default;
            }

            $cid = $this->resolveReadChurchId($churchId);
            if ($cid !== null) {
                $stmt = $this->db->prepare(
                    'SELECT valor FROM parametro WHERE id_iglesia = :church_id AND clave = :clave AND activo = 1 AND vigencia = 1 LIMIT 1'
                );
                $stmt->execute(['church_id' => $cid, 'clave' => $key]);
                $value = $stmt->fetchColumn();
                if ($value !== false) {
                    return (string) $value;
                }
            }

            // Fallback (ej. Super Admin en vista global): tomar el primer valor vigente o default
            $stmt = $this->db->prepare(
                'SELECT valor FROM parametro WHERE clave = :clave AND activo = 1 AND vigencia = 1 ORDER BY id ASC LIMIT 1'
            );
            $stmt->execute(['clave' => $key]);
            $value = $stmt->fetchColumn();

            return $value !== false ? (string) $value : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public function getInt(string $key, int $default, ?int $churchId = null): int
    {
        $raw = $this->getValue($key, null, $churchId);
        if ($raw === null || !is_numeric(trim($raw))) {
            return $default;
        }

        return max(0, (int) trim($raw));
    }

    public function getIntForScope(string $key, int $default, ?int $churchId, bool $isPersonalScope = false): int
    {
        try {
            if ($isPersonalScope) {
                $stmt = $this->db->prepare(
                    'SELECT valor FROM parametro WHERE id_iglesia IS NULL AND clave = :clave AND activo = 1 AND vigencia = 1 LIMIT 1'
                );
                $stmt->execute(['clave' => $key]);
                $raw = $stmt->fetchColumn();
            } elseif ($churchId !== null && $churchId > 0) {
                $stmt = $this->db->prepare(
                    'SELECT valor FROM parametro WHERE id_iglesia = :church_id AND clave = :clave AND activo = 1 AND vigencia = 1 LIMIT 1'
                );
                $stmt->execute(['church_id' => $churchId, 'clave' => $key]);
                $raw = $stmt->fetchColumn();
            } else {
                $stmt = $this->db->prepare(
                    'SELECT valor FROM parametro WHERE clave = :clave AND activo = 1 AND vigencia = 1 ORDER BY id ASC LIMIT 1'
                );
                $stmt->execute(['clave' => $key]);
                $raw = $stmt->fetchColumn();
            }

            if ($raw === false || !is_numeric(trim((string) $raw))) {
                return $default;
            }
            return max(0, (int) trim((string) $raw));
        } catch (Throwable) {
            return $default;
        }
    }

    public function ensureDefault(string $key, string $defaultValue, string $description, ?int $churchId = null): void
    {
        $cid = $this->resolveReadChurchId($churchId);
        if ($cid === null || $cid <= 0) {
            return;
        }

        try {
            $stmt = $this->db->prepare('SELECT id FROM parametro WHERE id_iglesia = :church_id AND clave = :clave LIMIT 1');
            $stmt->execute(['church_id' => $cid, 'clave' => $key]);
            if ($stmt->fetchColumn() !== false) {
                return;
            }

            $insert = $this->db->prepare(
                'INSERT INTO parametro (uuid, id_iglesia, clave, valor, descripcion, activo, vigencia)
                 VALUES (:uuid, :church_id, :clave, :valor, :descripcion, 1, 1)'
            );
            $insert->execute([
                'uuid'        => \App\Core\Uuid::v4(),
                'church_id'   => $cid,
                'clave'       => $key,
                'valor'       => $defaultValue,
                'descripcion' => $description,
            ]);
        } catch (Throwable) {
            // No bloquear la vista si la tabla aún no existe
        }
    }

    public function ensureDefaultsForChurch(int $churchId): void
    {
        if ($churchId <= 0) {
            return;
        }
        foreach (self::DEFAULTS as $key => [$val, $desc]) {
            $this->ensureDefault($key, $val, $desc, $churchId);
        }
    }

    public function ensureDefaultsForPersonal(): void
    {
        $this->ensureNullableChurchId();
        try {
            $checkStmt = $this->db->prepare(
                'SELECT id FROM parametro WHERE id_iglesia IS NULL AND clave = :clave LIMIT 1'
            );
            $insertStmt = $this->db->prepare(
                'INSERT INTO parametro (uuid, id_iglesia, clave, valor, descripcion, activo, vigencia)
                 VALUES (:uuid, NULL, :clave, :valor, :descripcion, 1, 1)'
            );
            foreach (self::DEFAULTS as $key => [$val, $desc]) {
                $checkStmt->execute(['clave' => $key]);
                if ($checkStmt->fetchColumn() === false) {
                    $personalVal = self::PERSONAL_DEFAULTS_OVERRIDE[$key] ?? $val;
                    $insertStmt->execute([
                        'uuid'        => \App\Core\Uuid::v4(),
                        'clave'       => $key,
                        'valor'       => $personalVal,
                        'descripcion' => $desc,
                    ]);
                }
            }
        } catch (Throwable) {
        }
    }
}
