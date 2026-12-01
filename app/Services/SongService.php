<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Logger;
use App\Repositories\SongRepository;
use RuntimeException;

final class SongService
{
    private SongRepository $repo;

    public function __construct()
    {
        $this->repo = new SongRepository();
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
        $clean = $this->validateAndNormalize($input, $songId);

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

    private function validateAndNormalize(array $input, ?int $excludeId): array
    {
        $codigo    = strtoupper(trim((string) ($input['codigo'] ?? '')));
        $titulo    = trim((string) ($input['titulo'] ?? ''));
        $tono      = trim((string) ($input['tono'] ?? ''));
        $contenido = trim((string) ($input['contenido'] ?? ''));
        $tipoId    = (int) ($input['id_tipo_cancion'] ?? 0);
        $mixIds    = is_array($input['mix_songs'] ?? null)
            ? array_values(array_filter(array_map('intval', $input['mix_songs']), static fn(int $id): bool => $id > 0))
            : [];

        if ($codigo === '' || strlen($codigo) > 5) {
            throw new RuntimeException('El código es obligatorio y debe tener máximo 5 caracteres.');
        }

        if ($titulo === '') {
            throw new RuntimeException('El título de la canción es obligatorio.');
        }

        if ($tipoId <= 0) {
            throw new RuntimeException('Debes seleccionar un tipo de canción.');
        }

        if ($contenido === '' && empty($mixIds)) {
            throw new RuntimeException('El contenido / letra no puede estar vacío, salvo que agregues canciones al Mix.');
        }

        if ($this->repo->codeExists($codigo, $excludeId)) {
            throw new RuntimeException("Ya existe otra canción con el código '{$codigo}'.");
        }

        $pagina = isset($input['pagina']) && $input['pagina'] !== '' ? (int) $input['pagina'] : null;
        $numero = isset($input['numero']) && $input['numero'] !== '' ? (int) $input['numero'] : null;

        return [
            'data' => [
                'id_tipo_cancion' => $tipoId,
                'codigo'          => $codigo,
                'titulo'          => $titulo,
                'tono'            => $tono !== '' ? $tono : null,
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

            $section = 'ESTROFA';

            // Si la primera línea viene entre corchetes, ej. [CORO] o [PUENTE], la extraemos como etiqueta
            if (!empty($lines) && preg_match('/^\[(.+)\]$/', $lines[0], $matches)) {
                $section = strtoupper(trim($matches[1]));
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

    public function getFormCatalogs(?int $excludeSongId = null): array
    {
        return [
            'types'          => $this->repo->getActiveTypes(),
            'authors'        => $this->repo->getActiveAuthors(),
            'availableSongs' => $this->repo->getAvailableSongsForMix($excludeSongId),
            'tones'          => ['C', 'Cm', 'C#', 'C#m', 'D', 'Dm', 'Eb', 'E', 'Em', 'F', 'Fm', 'F#', 'F#m', 'G', 'Gm', 'Ab', 'A', 'Am', 'Bb', 'B', 'Bm'],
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
