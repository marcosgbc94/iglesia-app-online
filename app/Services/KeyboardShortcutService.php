<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

final class KeyboardShortcutService
{
    private const TABLE_NAME = 'atajo_teclado';
    private const LEGACY_STORAGE_PATH = __DIR__ . '/../../storage/keyboard_shortcuts.json';

    private static bool $tableReady = false;

    /** @var array<string, array{key: string, shift: bool, enabled: bool}>|null */
    private static ?array $cachedRows = null;

    /**
     * Safe keys that never collide with native Windows or macOS browser/OS shortcuts
     * when used alone or with Shift.
     *
     * @return list<string>
     */
    public static function allowedKeys(): array
    {
        return array_merge(
            range('A', 'Z'),
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            [
                'ArrowRight',
                'ArrowLeft',
                'ArrowUp',
                'ArrowDown',
                'PageDown',
                'PageUp',
                'Space',
                'Home',
                'End',
                'Delete',
                'Backspace',
                '/',
                '.',
                ',',
            ]
        );
    }

    /**
     * Full catalog of configurable keyboard shortcuts grouped by scope.
     *
     * @return array<string, array{
     *     scope: string,
     *     scope_label: string,
     *     scope_icon: string,
     *     label: string,
     *     description: string,
     *     default_key: string,
     *     default_shift: bool,
     *     default_enabled: bool
     * }>
     */
    public static function catalog(): array
    {
        return [
            // Visor de canciones
            'slides.next' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Siguiente diapositiva',
                'description' => 'Avanza a la siguiente diapositiva de la canción.',
                'default_key' => 'ArrowRight',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.prev' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Diapositiva anterior',
                'description' => 'Retrocede a la diapositiva anterior.',
                'default_key' => 'ArrowLeft',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.restart' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Ir a la primera diapositiva',
                'description' => 'Reinicia la canción desde la primera diapositiva.',
                'default_key' => 'Home',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.scroll_down' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Desplazar letra abajo',
                'description' => 'Desplaza hacia abajo la letra cuando está activo el modo scroll.',
                'default_key' => 'ArrowDown',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.scroll_up' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Desplazar letra arriba',
                'description' => 'Desplaza hacia arriba la letra cuando está activo el modo scroll.',
                'default_key' => 'ArrowUp',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.autoplay' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Reproducir / Pausar automático',
                'description' => 'Inicia o pausa la reproducción automática de la canción.',
                'default_key' => 'Space',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.loop' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Repetir canción en bucle',
                'description' => 'Activa o desactiva la repetición automática al terminar.',
                'default_key' => 'L',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.video_toggle' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Abrir / Cerrar reproductor de video',
                'description' => 'Abre o cierra el mini reproductor flotante de video o audio de la canción.',
                'default_key' => 'V',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.audio_toggle' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Reproducir / Pausar video o audio',
                'description' => 'Reproduce o pausa el reproductor flotante si está abierto; si no, el audio de referencia.',
                'default_key' => 'R',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.copy' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Copiar diapositiva actual',
                'description' => 'Copia al portapapeles el texto de la diapositiva visible.',
                'default_key' => 'C',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.external' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Abrir pantalla externa',
                'description' => 'Abre el visor limpio para proyectar en una segunda pantalla.',
                'default_key' => 'E',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.fullscreen' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Pantalla completa',
                'description' => 'Activa o sale del modo pantalla completa del escenario.',
                'default_key' => 'F',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'slides.toggle_mode' => [
                'scope' => 'slides',
                'scope_label' => 'Visor de canciones',
                'scope_icon' => 'bi-easel2',
                'label' => 'Cambiar vista Simple / Presentación',
                'description' => 'Alterna entre modo presentación y vista simple de lectura.',
                'default_key' => 'M',
                'default_shift' => false,
                'default_enabled' => true,
            ],

            // Visor de Biblia
            'bible.next' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Siguiente versículo',
                'description' => 'Avanza al siguiente versículo del capítulo actual.',
                'default_key' => 'ArrowRight',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.prev' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Versículo anterior',
                'description' => 'Retrocede al versículo anterior.',
                'default_key' => 'ArrowLeft',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.restart' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Primer versículo del capítulo',
                'description' => 'Vuelve al primer versículo del capítulo seleccionado.',
                'default_key' => 'Home',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.scroll_down' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Desplazar versículo abajo',
                'description' => 'Desplaza hacia abajo cuando el versículo es extenso.',
                'default_key' => 'ArrowDown',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.scroll_up' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Desplazar versículo arriba',
                'description' => 'Desplaza hacia arriba cuando el versículo es extenso.',
                'default_key' => 'ArrowUp',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.favorite' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Marcar versículo favorito',
                'description' => 'Agrega o quita el versículo actual de favoritos.',
                'default_key' => 'S',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.copy' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Copiar versículo actual',
                'description' => 'Copia la cita y texto del versículo al portapapeles.',
                'default_key' => 'C',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.external' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Abrir pantalla externa',
                'description' => 'Abre la ventana externa sincronizada para proyección.',
                'default_key' => 'E',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.fullscreen' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Pantalla completa',
                'description' => 'Activa o sale de pantalla completa en el visor bíblico.',
                'default_key' => 'F',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.search' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Buscar en la Biblia',
                'description' => 'Abre el buscador rápido de citas y palabras bíblicas.',
                'default_key' => 'B',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'bible.toggle_mode' => [
                'scope' => 'bible',
                'scope_label' => 'Visor de Biblia',
                'scope_icon' => 'bi-book',
                'label' => 'Cambiar vista Simple / Presentación',
                'description' => 'Alterna entre vista presentación y lectura simple.',
                'default_key' => 'M',
                'default_shift' => false,
                'default_enabled' => true,
            ],

            // Pantalla externa de proyección
            'projector.fullscreen' => [
                'scope' => 'projector',
                'scope_label' => 'Pantalla externa',
                'scope_icon' => 'bi-display',
                'label' => 'Pantalla completa en visor externo',
                'description' => 'Activa o sale de pantalla completa en la ventana de proyección.',
                'default_key' => 'F',
                'default_shift' => false,
                'default_enabled' => true,
            ],

            // Listado de canciones
            'songs.focus_search' => [
                'scope' => 'songs',
                'scope_label' => 'Listado de canciones',
                'scope_icon' => 'bi-music-note-list',
                'label' => 'Enfocar buscador',
                'description' => 'Lleva el cursor al campo de búsqueda en canciones, autores, tipos o tópicos.',
                'default_key' => 'B',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'songs.clear_search' => [
                'scope' => 'songs',
                'scope_label' => 'Listado de canciones',
                'scope_icon' => 'bi-music-note-list',
                'label' => 'Limpiar búsqueda y filtros',
                'description' => 'Borra el texto buscado y vuelve el filtro de categorías a Todos.',
                'default_key' => 'Delete',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'songs.open_export' => [
                'scope' => 'songs',
                'scope_label' => 'Listado de canciones',
                'scope_icon' => 'bi-music-note-list',
                'label' => 'Abrir Centro de exportación',
                'description' => 'Abre o cierra el panel del Centro de exportación.',
                'default_key' => 'E',
                'default_shift' => false,
                'default_enabled' => true,
            ],
            'songs.new_song' => [
                'scope' => 'songs',
                'scope_label' => 'Listado de canciones',
                'scope_icon' => 'bi-music-note-list',
                'label' => 'Nueva canción',
                'description' => 'Abre el formulario para crear una nueva canción.',
                'default_key' => 'N',
                'default_shift' => false,
                'default_enabled' => true,
            ],
        ];
    }

    /**
     * Load all shortcuts merged with saved overrides.
     *
     * @return array<string, array{
     *     action: string,
     *     scope: string,
     *     scope_label: string,
     *     scope_icon: string,
     *     label: string,
     *     description: string,
     *     key: string,
     *     shift: bool,
     *     enabled: bool,
     *     default_key: string,
     *     default_shift: bool,
     *     default_enabled: bool,
     *     is_custom: bool
     * }>
     */
    public static function getAll(): array
    {
        $catalog = self::catalog();
        $saved = self::readSavedRows();
        $allowed = array_flip(self::allowedKeys());

        $result = [];
        foreach ($catalog as $action => $meta) {
            $key = $meta['default_key'];
            $shift = $meta['default_shift'];
            $enabled = $meta['default_enabled'];

            if (isset($saved[$action]) && is_array($saved[$action])) {
                $candidateKey = self::normalizeKey((string) ($saved[$action]['key'] ?? ''));
                if ($candidateKey !== '' && isset($allowed[$candidateKey])) {
                    $key = $candidateKey;
                }
                if (array_key_exists('shift', $saved[$action])) {
                    $shift = (bool) $saved[$action]['shift'];
                }
                if (array_key_exists('enabled', $saved[$action])) {
                    $enabled = (bool) $saved[$action]['enabled'];
                }
            }

            $isCustom = (
                $key !== $meta['default_key']
                || $shift !== $meta['default_shift']
                || $enabled !== $meta['default_enabled']
            );

            $result[$action] = [
                'action' => $action,
                'scope' => $meta['scope'],
                'scope_label' => $meta['scope_label'],
                'scope_icon' => $meta['scope_icon'],
                'label' => $meta['label'],
                'description' => $meta['description'],
                'key' => $key,
                'shift' => $shift,
                'enabled' => $enabled,
                'default_key' => $meta['default_key'],
                'default_shift' => $meta['default_shift'],
                'default_enabled' => $meta['default_enabled'],
                'is_custom' => $isCustom,
            ];
        }

        return $result;
    }

    /**
     * Group shortcuts by scope for rendering in the Settings UI.
     *
     * @return array<string, array{
     *     scope: string,
     *     label: string,
     *     icon: string,
     *     items: list<array<string, mixed>>
     * }>
     */
    public static function getGrouped(): array
    {
        $groups = [];
        foreach (self::getAll() as $item) {
            $scope = $item['scope'];
            if (!isset($groups[$scope])) {
                $groups[$scope] = [
                    'scope' => $scope,
                    'label' => $item['scope_label'],
                    'icon' => $item['scope_icon'],
                    'items' => [],
                ];
            }
            $groups[$scope]['items'][] = $item;
        }
        return $groups;
    }

    /**
     * Compact JSON-ready payload injected into frontend views.
     *
     * @return array{
     *     actions: array<string, array{key: string, shift: bool, enabled: bool, label: string, scope: string}>
     * }
     */
    public static function getClientPayload(): array
    {
        $actions = [];
        $scopes = [];
        foreach (self::getAll() as $action => $item) {
            $scope = $item['scope'];
            if (!isset($scopes[$scope])) {
                $scopes[$scope] = [
                    'scope' => $scope,
                    'label' => $item['scope_label'],
                    'icon' => $item['scope_icon'],
                ];
            }
            $actions[$action] = [
                'key' => $item['key'],
                'shift' => $item['shift'],
                'enabled' => $item['enabled'],
                'label' => $item['label'],
                'description' => $item['description'],
                'scope' => $scope,
            ];
        }
        return [
            'actions' => $actions,
            'scopes' => array_values($scopes),
        ];
    }

    /**
     * Validate and persist submitted shortcuts from Settings.
     *
     * @param array<string, mixed> $submitted
     * @return array{ok: bool, error?: string}
     */
    public static function save(array $submitted): array
    {
        $catalog = self::catalog();
        $allowed = array_flip(self::allowedKeys());
        $toSave = [];
        $usedByScope = [];

        foreach ($catalog as $action => $meta) {
            $row = isset($submitted[$action]) && is_array($submitted[$action]) ? $submitted[$action] : [];
            $enabled = !empty($row['enabled']);
            $shift = !empty($row['shift']);
            $rawKey = (string) ($row['key'] ?? $meta['default_key']);
            $key = self::normalizeKey($rawKey);

            if ($key === '' || !isset($allowed[$key])) {
                return [
                    'ok' => false,
                    'error' => sprintf(
                        'La tecla configurada para "%s" no está permitida. Usa solo teclas seguras compatibles con Windows y macOS.',
                        $meta['label']
                    ),
                ];
            }

            if ($enabled) {
                $comboSig = ($shift ? 'Shift+' : '') . $key;
                $scope = $meta['scope'];
                if (isset($usedByScope[$scope][$comboSig])) {
                    return [
                        'ok' => false,
                        'error' => sprintf(
                            'Conflicto en %s: "%s" y "%s" comparten la misma tecla (%s).',
                            $meta['scope_label'],
                            $usedByScope[$scope][$comboSig],
                            $meta['label'],
                            self::formatComboLabel($key, $shift)
                        ),
                    ];
                }
                $usedByScope[$scope][$comboSig] = $meta['label'];
            }

            $toSave[$action] = [
                'key' => $key,
                'shift' => $shift,
                'enabled' => $enabled,
            ];
        }

        try {
            $db = Database::getConnection();
            self::ensureTable($db);
            self::persistRows($db, $toSave);
            self::$cachedRows = $toSave;
            if (is_file(self::LEGACY_STORAGE_PATH)) {
                @unlink(self::LEGACY_STORAGE_PATH);
            }
            return ['ok' => true];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'No se pudo guardar la configuración de atajos en la base de datos.'];
        }
    }

    /**
     * Restore built-in default shortcuts.
     */
    public static function reset(): bool
    {
        try {
            $db = Database::getConnection();
            self::ensureTable($db);
            $db->exec('DELETE FROM `' . self::TABLE_NAME . '`');
            self::$cachedRows = [];
            if (is_file(self::LEGACY_STORAGE_PATH)) {
                @unlink(self::LEGACY_STORAGE_PATH);
            }
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Normalize incoming key identifiers to canonical form.
     */
    public static function normalizeKey(string $key): string
    {
        $trimmed = trim($key);
        if ($trimmed === '' && $key === ' ') {
            return 'Space';
        }
        if ($trimmed === '') {
            return '';
        }

        $lower = strtolower($trimmed);
        $map = [
            'space' => 'Space',
            'spacebar' => 'Space',
            ' ' => 'Space',
            'arrowright' => 'ArrowRight',
            'right' => 'ArrowRight',
            'arrowleft' => 'ArrowLeft',
            'left' => 'ArrowLeft',
            'arrowup' => 'ArrowUp',
            'up' => 'ArrowUp',
            'arrowdown' => 'ArrowDown',
            'down' => 'ArrowDown',
            'pagedown' => 'PageDown',
            'pageup' => 'PageUp',
            'home' => 'Home',
            'end' => 'End',
            'delete' => 'Delete',
            'del' => 'Delete',
            'backspace' => 'Backspace',
        ];

        if (isset($map[$lower])) {
            return $map[$lower];
        }

        if (strlen($trimmed) === 1) {
            if (ctype_alpha($trimmed)) {
                return strtoupper($trimmed);
            }
            if (ctype_digit($trimmed) || in_array($trimmed, ['/', '.', ','], true)) {
                return $trimmed;
            }
        }

        return $trimmed;
    }

    /**
     * Human-readable Spanish label for server-side validation messages & initial render.
     */
    public static function formatComboLabel(string $key, bool $shift = false): string
    {
        $labels = [
            'ArrowRight' => '→',
            'ArrowLeft' => '←',
            'ArrowUp' => '↑',
            'ArrowDown' => '↓',
            'PageDown' => 'AvPág',
            'PageUp' => 'RePág',
            'Space' => 'Espacio',
            'Home' => 'Inicio',
            'End' => 'Fin',
            'Delete' => 'Supr',
            'Backspace' => 'Borrar',
        ];

        $keyLabel = $labels[$key] ?? $key;
        return $shift ? ('Shift + ' . $keyLabel) : $keyLabel;
    }

    private static function ensureTable(PDO $db): void
    {
        if (self::$tableReady) {
            return;
        }
        $db->exec(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLE_NAME . '` (
                `accion` VARCHAR(80) NOT NULL,
                `tecla` VARCHAR(32) NOT NULL,
                `requiere_shift` TINYINT(1) NOT NULL DEFAULT 0,
                `activo` TINYINT(1) NOT NULL DEFAULT 1,
                `fecha_mod` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`accion`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::$tableReady = true;
    }

    /**
     * @param array<string, array{key: string, shift: bool, enabled: bool}> $rows
     */
    private static function persistRows(PDO $db, array $rows): void
    {
        $startedTx = !$db->inTransaction();
        if ($startedTx) {
            $db->beginTransaction();
        }
        try {
            $stmt = $db->prepare(
                'INSERT INTO `' . self::TABLE_NAME . '` (`accion`, `tecla`, `requiere_shift`, `activo`)
                 VALUES (:accion, :tecla, :shift, :activo)
                 ON DUPLICATE KEY UPDATE
                    `tecla` = VALUES(`tecla`),
                    `requiere_shift` = VALUES(`requiere_shift`),
                    `activo` = VALUES(`activo`)'
            );
            foreach ($rows as $action => $item) {
                $stmt->execute([
                    'accion' => (string) $action,
                    'tecla' => (string) ($item['key'] ?? ''),
                    'shift' => !empty($item['shift']) ? 1 : 0,
                    'activo' => !empty($item['enabled']) ? 1 : 0,
                ]);
            }
            if ($startedTx) {
                $db->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, array{key: string, shift: bool, enabled: bool}>
     */
    private static function readSavedRows(): array
    {
        if (self::$cachedRows !== null) {
            return self::$cachedRows;
        }

        try {
            $db = Database::getConnection();
            self::ensureTable($db);
            $stmt = $db->query('SELECT `accion`, `tecla`, `requiere_shift`, `activo` FROM `' . self::TABLE_NAME . '`');
            $rows = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $action = (string) ($row['accion'] ?? '');
                if ($action === '') {
                    continue;
                }
                $rows[$action] = [
                    'key' => (string) ($row['tecla'] ?? ''),
                    'shift' => (int) ($row['requiere_shift'] ?? 0) === 1,
                    'enabled' => (int) ($row['activo'] ?? 1) === 1,
                ];
            }

            // Migración automática única desde el JSON legado si la tabla está vacía
            if ($rows === [] && is_file(self::LEGACY_STORAGE_PATH)) {
                $legacy = self::readLegacyFile();
                if ($legacy !== []) {
                    $allowed = array_flip(self::allowedKeys());
                    $catalog = self::catalog();
                    $migrated = [];
                    foreach ($catalog as $action => $meta) {
                        if (!isset($legacy[$action]) || !is_array($legacy[$action])) {
                            continue;
                        }
                        $k = self::normalizeKey((string) ($legacy[$action]['key'] ?? ''));
                        if ($k === '' || !isset($allowed[$k])) {
                            $k = $meta['default_key'];
                        }
                        $migrated[$action] = [
                            'key' => $k,
                            'shift' => (bool) ($legacy[$action]['shift'] ?? $meta['default_shift']),
                            'enabled' => (bool) ($legacy[$action]['enabled'] ?? $meta['default_enabled']),
                        ];
                    }
                    if ($migrated !== []) {
                        self::persistRows($db, $migrated);
                        $rows = $migrated;
                    }
                }
                @unlink(self::LEGACY_STORAGE_PATH);
            }

            self::$cachedRows = $rows;
            return $rows;
        } catch (Throwable) {
            $legacy = self::readLegacyFile();
            $fallback = [];
            foreach ($legacy as $action => $item) {
                if (is_array($item)) {
                    $fallback[(string) $action] = [
                        'key' => (string) ($item['key'] ?? ''),
                        'shift' => !empty($item['shift']),
                        'enabled' => array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true,
                    ];
                }
            }
            return $fallback;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function readLegacyFile(): array
    {
        if (!is_file(self::LEGACY_STORAGE_PATH)) {
            return [];
        }

        $raw = @file_get_contents(self::LEGACY_STORAGE_PATH);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        if (isset($decoded['shortcuts']) && is_array($decoded['shortcuts'])) {
            return $decoded['shortcuts'];
        }

        return [];
    }
}
