<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Logger;
use App\Repositories\ParameterRepository;
use App\Repositories\SongRepository;
use RuntimeException;

final class SongService
{
    private const DEFAULT_MAX_CHARS_PER_LINE = 45;

    private SongRepository $repo;
    private ParameterRepository $paramRepo;

    public function __construct()
    {
        $this->repo      = new SongRepository();
        $this->paramRepo = new ParameterRepository();
    }

    public function listSongs(): array
    {
        return $this->repo->findAllActive();
    }

    public function getSongForEdit(int $id): array
    {
        $song = $this->repo->findById($id);

        if ($song === null) {
            throw new RuntimeException('La canción solicitada no existe.');
        }

        if ((int) $song['editable'] !== 1 && !Auth::hasRole(['Administrador'])) {
            throw new RuntimeException('Esta canción está bloqueada contra edición.');
        }

        return $song;
    }

    public function createSong(array $input, int $userId): int
    {
        $clean = $this->validateAndNormalize($input, null);
        $songId = $this->repo->create($clean['data'], $clean['author_ids'], $clean['mix_song_ids'], $userId);

        Logger::info('Canción creada', [
            'id_cancion' => $songId,
            'codigo'     => $clean['data']['codigo'],
            'usuario_id' => $userId,
        ]);

        return $songId;
    }

    public function updateSong(int $songId, array $input, int $userId): void
    {
        $existing = $this->getSongForEdit($songId);
        $clean = $this->validateAndNormalize($input, $existing);

        // Solo un Administrador puede alterar los flags editable/eliminable; otros roles conservan el actual
        if (!Auth::hasRole(['Administrador'])) {
            $clean['data']['editable']   = (int) $existing['editable'];
            $clean['data']['eliminable'] = (int) $existing['eliminable'];
        }

        $this->repo->update($songId, $clean['data'], $clean['author_ids'], $clean['mix_song_ids'], $userId);

        Logger::info('Canción actualizada', [
            'id_cancion' => $songId,
            'version'    => (int) $existing['version'] + 1,
            'usuario_id' => $userId,
        ]);
    }

    public function deleteSong(int $songId, int $userId): void
    {
        $song = $this->repo->findById($songId);

        if ($song === null) {
            throw new RuntimeException('Canción no encontrada.');
        }

        if ((int) $song['eliminable'] !== 1 && !Auth::hasRole(['Administrador'])) {
            throw new RuntimeException('Esta canción está protegida y no puede eliminarse.');
        }

        $this->repo->softDelete($songId, $userId);

        Logger::warning('Canción eliminada (baja lógica)', [
            'id_cancion' => $songId,
            'codigo'     => $song['codigo'],
            'usuario_id' => $userId,
        ]);
    }

    private function validateAndNormalize(array $input, ?array $existingSong): array
    {
        $titulo    = trim((string) ($input['titulo'] ?? ''));
        $idTonoRaw = trim((string) ($input['id_tono'] ?? ''));
        $idTono    = ($idTonoRaw !== '' && (int) $idTonoRaw > 0) ? (int) $idTonoRaw : null;
        $contenido = trim((string) ($input['contenido'] ?? ''));
        $tipoId    = (int) ($input['id_tipo_cancion'] ?? 0);
        $mixIds    = is_array($input['mix_songs'] ?? null)
            ? array_values(array_filter(array_map('intval', $input['mix_songs']), static fn(int $id): bool => $id > 0))
            : [];

        if ($titulo === '') {
            throw new RuntimeException('El título de la canción es obligatorio.');
        }

        if ($tipoId <= 0) {
            throw new RuntimeException('Debes seleccionar un tipo de canción.');
        }

        $typeName = $this->repo->getTypeNameById($tipoId);
        if ($typeName === null) {
            throw new RuntimeException('El tipo de canción seleccionado no es válido.');
        }

        $isMixType = mb_strtolower(trim($typeName), 'UTF-8') === 'mix';

        if ($isMixType) {
            if (empty($mixIds)) {
                throw new RuntimeException('Debes seleccionar al menos una canción para el Mix.');
            }
            $contenido = '';
        } else {
            if ($contenido === '') {
                throw new RuntimeException('El contenido / letra de la canción no puede estar vacío.');
            }
            $this->validateLineLengths($contenido);
            $mixIds = [];
        }

        // El código se genera automáticamente al crear y se conserva al editar
        if ($existingSong !== null) {
            $codigo = (string) $existingSong['codigo'];
        } else {
            $prefixLetter = $this->extractCodeLetter($titulo);
            $codigo       = $this->repo->generateNextCode($prefixLetter);
        }

        $numero = null;
        if (isset($input['numero']) && trim((string) $input['numero']) !== '') {
            if (!is_numeric($input['numero']) || (int) $input['numero'] < 0) {
                throw new RuntimeException('El número de himnario no puede ser negativo.');
            }
            $numero = (int) $input['numero'];
        }

        $pagina = null;
        if (isset($input['pagina']) && trim((string) $input['pagina']) !== '') {
            if (!is_numeric($input['pagina']) || (int) $input['pagina'] < 0) {
                throw new RuntimeException('El número de página no puede ser negativo.');
            }
            $pagina = (int) $input['pagina'];
        }

        return [
            'data' => [
                'id_tipo_cancion' => $tipoId,
                'id_tono'         => $idTono,
                'codigo'          => $codigo,
                'titulo'          => $titulo,
                'pagina'          => $pagina,
                'numero'          => $numero,
                'obs'             => trim((string) ($input['obs'] ?? '')) ?: null,
                'contenido'       => $contenido,
                'editable'        => isset($input['editable']) ? 1 : 0,
                'eliminable'      => isset($input['eliminable']) ? 1 : 0,
            ],
            'author_ids'   => is_array($input['autores'] ?? null) ? $input['autores'] : [],
            'mix_song_ids' => $mixIds,
        ];
    }

    private function extractCodeLetter(string $title): string
    {
        $upper = mb_strtoupper(trim($title), 'UTF-8');
        $normalized = strtr($upper, [
            'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
            'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
            'Ñ' => 'N',
        ]);

        if (preg_match('/[A-Z]/', $normalized, $matches)) {
            return $matches[0];
        }

        return 'X';
    }

    public function registerView(int $songId): void
    {
        $this->repo->incrementViews($songId);
    }

    public function buildSlidesPayload(int $songId): array
    {
        $song = $this->repo->findById($songId);

        if ($song === null) {
            throw new RuntimeException('La canción solicitada no existe.');
        }

        $mixChildren = $this->repo->findMixChildren($songId);
        $isMix = !empty($mixChildren);

        $slides = [];
        $slideIndex = 1;

        if ($isMix) {
            // Si es un Mix: cada canción hija aporta sus diapositivas en orden
            foreach ($mixChildren as $child) {
                $blocks = $this->splitContentIntoBlocks($child['contenido']);

                foreach ($blocks as $blockIndex => $block) {
                    $slides[] = [
                        'slide'        => $slideIndex++,
                        'codigo'       => $child['codigo'],
                        'titulo'       => $child['titulo'],
                        'tono'         => $child['tono'],
                        'autores'      => $child['autores'] ?? '',
                        'mix_titulo'   => $song['titulo'],
                        'seccion'      => $block['section'],
                        'es_inicio'    => $blockIndex === 0,
                        'texto'        => $block['text'],
                        'lineas'       => $block['lines'],
                    ];
                }
            }
        } else {
            // Canción individual
            $blocks = $this->splitContentIntoBlocks($song['contenido']);
            $authorsText = $this->getAuthorsLabel($songId);

            foreach ($blocks as $blockIndex => $block) {
                $slides[] = [
                    'slide'      => $slideIndex++,
                    'codigo'     => $song['codigo'],
                    'titulo'     => $song['titulo'],
                    'tono'       => $song['tono'],
                    'autores'    => $authorsText,
                    'mix_titulo' => null,
                    'seccion'    => $block['section'],
                    'es_inicio'  => $blockIndex === 0,
                    'texto'      => $block['text'],
                    'lineas'     => $block['lines'],
                ];
            }
        }

        return [
            'song'   => $song,
            'is_mix' => $isMix,
            'slides' => $slides,
        ];
    }

    private function splitContentIntoBlocks(string $rawContent): array
    {
        // Normalizar saltos de línea Windows/Mac/Linux
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawContent));

        // Dividir por una o más líneas en blanco
        $rawBlocks = preg_split('/\n\s*\n/', $normalized) ?: [];
        $result = [];

        foreach ($rawBlocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $block)),
                static fn(string $l): bool => $l !== ''
            ));

            $section = '';

            // Si la primera línea viene entre corchetes, ej. [CORO] o [PUENTE], la extraemos como etiqueta
            if (!empty($lines) && preg_match('/^\[(.+)\]$/', $lines[0], $matches)) {
                $section = mb_strtoupper(trim($matches[1]), 'UTF-8');
                array_shift($lines);
            }

            if (!empty($lines)) {
                $result[] = [
                    'section' => $section,
                    'text'    => implode("\n", $lines),
                    'lines'   => $lines,
                ];
            }
        }

        return $result;
    }

    private function getAuthorsLabel(int $songId): string
    {
        $all = $this->repo->findAllActive();
        foreach ($all as $item) {
            if ((int) $item['id'] === $songId) {
                return (string) ($item['autores'] ?? '');
            }
        }
        return '';
    }

    private function validateLineLengths(string $rawContent): void
    {
        $maxChars = $this->paramRepo->getInt('MAX_CARACTERES_LINEA', self::DEFAULT_MAX_CHARS_PER_LINE);
        if ($maxChars <= 0) {
            return;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $rawContent);
        $lines      = explode("\n", $normalized);

        foreach ($lines as $index => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || preg_match('/^\[.+\]$/', $trimmed)) {
                continue;
            }

            $length = mb_strlen($trimmed, 'UTF-8');
            if ($length > $maxChars) {
                $lineNumber = $index + 1;
                throw new RuntimeException(
                    "La línea {$lineNumber} supera el límite de {$maxChars} caracteres permitidos ({$length} caracteres)."
                );
            }
        }
    }

    public function getProjectorConfig(): array
    {
        $bgColor       = trim((string) $this->paramRepo->getValue('PROYECTOR_BG_COLOR', '#0f172a'));
        $textColor     = trim((string) $this->paramRepo->getValue('PROYECTOR_TEXT_COLOR', '#f8fafc'));
        $fontSize      = $this->paramRepo->getInt('PROYECTOR_FONT_SIZE', 68);
        $bibleFontSize = $this->paramRepo->getInt('BIBLIA_FONT_SIZE', 52);

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $bgColor)) {
            $bgColor = '#0f172a';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $textColor)) {
            $textColor = '#f8fafc';
        }
        if ($fontSize < 24 || $fontSize > 140) {
            $fontSize = 68;
        }
        if ($bibleFontSize < 20 || $bibleFontSize > 140) {
            $bibleFontSize = 52;
        }

        return [
            'bg_color'        => $bgColor,
            'text_color'      => $textColor,
            'font_size'       => $fontSize,
            'bible_font_size' => $bibleFontSize,
        ];
    }

    public function getFormCatalogs(?int $excludeSongId = null): array
    {
        return [
            'types'               => $this->repo->getActiveTypes(),
            'authors'             => $this->repo->getActiveAuthors(),
            'availableSongs'      => $this->repo->getAvailableSongsForMix($excludeSongId),
            'tones'               => $this->repo->getActiveTones(),
            'nextNumbersByLetter' => $this->repo->getNextNumbersByLetter(),
            'maxCharsPerLine'     => $this->paramRepo->getInt('MAX_CARACTERES_LINEA', self::DEFAULT_MAX_CHARS_PER_LINE),
        ];
    }

    public function buildRepertoirePayload(array $songIds = [], bool $exportAll = false): array
    {
        if ($exportAll) {
            $allSongs = $this->repo->findAllActive();
            $songIds  = array_map(static fn(array $s): int => (int) $s['id'], $allSongs);
        } else {
            $songIds = array_values(array_unique(array_filter(
                array_map('intval', $songIds),
                static fn(int $id): bool => $id > 0
            )));
        }

        if (empty($songIds)) {
            throw new RuntimeException('No hay canciones seleccionadas para exportar.');
        }

        $repertoire = [];
        $allSlides  = [];
        $globalSlideNumber = 1;

        foreach ($songIds as $orderIndex => $songId) {
            $payload = $this->buildSlidesPayload($songId);
            $song    = $payload['song'];

            $songSlides = [];
            foreach ($payload['slides'] as $slide) {
                $slide['slide_global'] = $globalSlideNumber++;
                $songSlides[]          = $slide;
                $allSlides[]           = $slide;
            }

            $repertoire[] = [
                'orden'        => $orderIndex + 1,
                'id'           => (int) $song['id'],
                'codigo'       => $song['codigo'],
                'titulo'       => $song['titulo'],
                'tono'         => $song['tono'],
                'tipo'         => $song['tipo_nombre'],
                'es_mix'       => $payload['is_mix'],
                'diapositivas' => $songSlides,
            ];
        }

        return [
            'generado_el'     => date('Y-m-d H:i:s'),
            'total_canciones' => count($repertoire),
            'total_slides'    => count($allSlides),
            'canciones'       => $repertoire,
            'diapositivas'    => $allSlides,
        ];
    }

}
