<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isAdmin         = \App\Core\Auth::hasRole(['Administrador']);
$canViewSongInfo = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$currentUserId   = \App\Core\Auth::id();
$isOwner         = $currentUserId !== null && (int) ($song['usuario_cre'] ?? 0) === $currentUserId;
$isDeletedSong   = (int) ($song['vigencia'] ?? 1) === 0 || (int) ($song['activo'] ?? 1) === 0;
$isDraftSong     = !$isDeletedSong && (int) ($song['borrador'] ?? 0) === 1;
$isHiddenSong    = !$isDeletedSong && (int) ($song['visible'] ?? 1) === 0;
$canEdit         = !$isDeletedSong && $canViewSongInfo && ((int) ($song['editable'] ?? 1) === 1 || $isAdmin || $isOwner);
$config     = $projectorConfig ?? [
    'bg_color'     => '#0f172a',
    'text_color'   => '#f8fafc',
    'accent_color' => '#fbbf24',
    'font_size'    => 68,
];

$formatSongTitle = static fn(string $rawTitle): string => \App\Core\TextFormat::songTitle($rawTitle);

$formattedTitle = $formatSongTitle((string) ($song['titulo'] ?? ''));
$formattedSlides = array_map(static function (array $s) use ($formatSongTitle): array {
    if (isset($s['titulo'])) {
        $s['titulo'] = $formatSongTitle((string) $s['titulo']);
    }
    if (!empty($s['mix_titulo'])) {
        $s['mix_titulo'] = $formatSongTitle((string) $s['mix_titulo']);
    }
    return $s;
}, $slides ?? []);

$isNoteType    = in_array(mb_strtolower(trim((string) ($song['tipo_nombre'] ?? '')), 'UTF-8'), ['nota', 'notas'], true);
$songVideoUrl  = trim((string) ($song['video_url'] ?? ''));
$hasSongVideo  = $songVideoUrl !== '';
$audioSystemEnabled = \App\Services\SongAudioService::isEnabled();
$songAudioPath      = trim((string) ($song['audio_path'] ?? ''));
$songAudioUrl       = $audioSystemEnabled ? \App\Services\SongAudioService::resolvePublicUrl($songAudioPath, $baseUrl) : '';
$songAudioSize      = $audioSystemEnabled ? (int) ($song['audio_size'] ?? 0) : 0;
$hasSongAudio       = $songAudioUrl !== '';

$songMeta = [
    'codigo'          => (string) ($song['codigo'] ?? ''),
    'titulo'          => $formattedTitle,
    'tipo_nombre'     => (string) ($song['tipo_nombre'] ?? ''),
    'tono'            => (string) ($song['tono'] ?? ''),
    'numero'          => !empty($song['numero']) ? (int) $song['numero'] : null,
    'pagina'          => !empty($song['pagina']) ? (int) $song['pagina'] : null,
    'autores'         => (string) ($formattedSlides[0]['autores'] ?? ''),
    'es_mix'          => (bool) ($isMix ?? false),
    'es_nota'         => $isNoteType,
    'video_url'       => $songVideoUrl,
    'dominio_publico' => (int) ($song['dominio_publico'] ?? 0) === 1,
    'copyright'       => trim((string) ($song['copyright'] ?? '')),
    'ccli_cancion'    => trim((string) ($song['ccli_cancion'] ?? '')),
];

$hasAnyChords = false;
foreach ($formattedSlides as $fs) {
    if (!empty($fs['tiene_acordes'])) {
        $hasAnyChords = true;
        break;
    }
}

$jsonFlags    = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$slidesJson       = json_encode($formattedSlides, $jsonFlags);
$configJson       = json_encode($config, $jsonFlags);
$songMetaJson     = json_encode($songMeta, $jsonFlags);
$praiseExportJson = json_encode($praiseExport ?? ['praise' => []], $jsonFlags);
$breadcrumbs = [
    ['label' => 'Canciones', 'url' => $baseUrl . '/songs'],
];
if ($isDeletedSong) {
    $breadcrumbs[] = ['label' => 'Eliminadas', 'url' => $baseUrl . '/songs?eliminadas=1'];
} elseif ($isDraftSong) {
    $breadcrumbs[] = ['label' => 'Borradores', 'url' => $baseUrl . '/songs?borradores=1'];
}
$breadcrumbs[] = ['label' => $formattedTitle, 'url' => null];
$backUrl       = $baseUrl . ($isDeletedSong ? '/songs?eliminadas=1' : ($isDraftSong ? '/songs?borradores=1' : '/songs'));
$backTitle     = 'Volver';
ob_start();
?>

<!-- Encabezado y acciones -->
<?php
$headerSubParts = [];
if (!empty($song['tipo_nombre'])) {
    $headerSubParts[] = (string) $song['tipo_nombre'];
}
if (!empty($song['pagina'])) {
    $headerSubParts[] = 'Pág. ' . (int) $song['pagina'];
}
if (!empty($song['numero'])) {
    $headerSubParts[] = 'N° ' . (int) $song['numero'];
}
?>
<div class="hm-page-header flex-nowrap align-items-start align-items-md-center">
    <div class="min-w-0 flex-grow-1">
        <h1 class="hm-page-title d-flex flex-wrap align-items-center gap-2">
            <span><?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (!empty($song['tono'])): ?>
                <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fw-medium" style="font-size: 0.72rem;">
                    Tono: <?= htmlspecialchars($song['tono'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
            <?php if ($isDraftSong): ?>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-medium" style="font-size: 0.72rem;"><i class="bi bi-file-earmark-text me-1"></i>Borrador</span>
                <?php if ($isAdmin): ?>
                    <?php
                    $draftOwnerName  = trim((string) ($song['creado_por_nombre'] ?? ''));
                    $draftOwnerUser  = trim((string) ($song['creado_por_usuario'] ?? ''));
                    $draftOwnerLabel = $draftOwnerName !== ''
                        ? ($draftOwnerUser !== '' ? "{$draftOwnerName} (@{$draftOwnerUser})" : $draftOwnerName)
                        : ($draftOwnerUser !== '' ? "@{$draftOwnerUser}" : 'Sin usuario');
                    ?>
                    <span class="badge rounded-pill bg-body-tertiary text-body-secondary border fw-normal" style="font-size: 0.72rem;" title="Propietario del borrador">
                        <i class="bi bi-person me-1"></i><?= htmlspecialchars($draftOwnerLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($isHiddenSong): ?>
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border fw-medium" style="font-size: 0.72rem;" title="Solo visible para el creador y el Administrador"><i class="bi bi-eye-slash me-1"></i>Oculta</span>
            <?php endif; ?>
            <?php if ($isDeletedSong): ?>
                <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle fw-medium" style="font-size: 0.72rem;">Eliminada</span>
            <?php endif; ?>
        </h1>
        <?php if (!empty($headerSubParts)): ?>
            <div class="text-muted small mt-1">
                <?= htmlspecialchars(implode(' · ', $headerSubParts), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($song['tags']) && is_array($song['tags'])): ?>
            <div class="d-flex flex-wrap align-items-center gap-1 mt-2" aria-label="Tópicos de la canción">
                <?php foreach ($song['tags'] as $tg): ?>
                    <?php $tagBadgeCls = \App\Repositories\TagRepository::badgeClasses($tg['color'] ?? 'primary'); ?>
                    <span class="badge rounded-pill <?= $tagBadgeCls ?> fw-normal">
                        #<?= htmlspecialchars((string) $tg['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="d-flex align-items-center gap-1 flex-shrink-0">
        <button type="button"
                id="btnCopyFullSong"
                class="hm-back-btn d-none d-md-inline-flex"
                title="Copiar alabanza completa al portapapeles"
                aria-label="Copiar alabanza completa">
            <i class="bi bi-clipboard"></i>
        </button>
        <?php if (!$isDeletedSong): ?>
            <button type="button"
                    id="btnToggleSlideFavorite"
                    class="hm-back-btn d-none d-md-inline-flex <?= !empty($isFavorite) ? 'is-favorite' : '' ?>"
                    aria-pressed="<?= !empty($isFavorite) ? 'true' : 'false' ?>"
                    title="<?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>"
                    aria-label="<?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>">
                <i class="bi <?= !empty($isFavorite) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
            </button>
        <?php endif; ?>
        <?php if ($isDeletedSong && $isAdmin): ?>
            <form action="<?= htmlspecialchars($baseUrl . '/songs/restore/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>" method="POST" class="m-0"
                  data-confirm="¿Restablecer esta canción al himnario activo?"
                  data-confirm-title="Restablecer canción"
                  data-confirm-ok="Restablecer"
                  data-confirm-variant="success">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-success btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                </button>
            </form>
        <?php endif; ?>
        <?php if ($canEdit): ?>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
               class="hm-back-btn hm-back-btn-primary d-none d-md-inline-flex"
               title="Editar canción" aria-label="Editar canción">
                <i class="bi bi-pencil-square"></i>
            </a>
        <?php endif; ?>
        <div class="dropdown">
            <button type="button" class="hm-back-btn"
                    data-bs-toggle="dropdown" aria-expanded="false"
                    title="Más opciones" aria-label="Más opciones">
                <i class="bi bi-three-dots-vertical"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="d-md-none">
                    <button type="button" id="btnCopyFullSongMobile" class="dropdown-item">
                        <i class="bi bi-clipboard me-2 text-secondary"></i>Copiar alabanza
                    </button>
                </li>
                <?php if (!$isDeletedSong): ?>
                    <li class="d-md-none">
                        <button type="button"
                                id="btnToggleSlideFavoriteMobile"
                                class="dropdown-item"
                                aria-pressed="<?= !empty($isFavorite) ? 'true' : 'false' ?>">
                            <i class="bi <?= !empty($isFavorite) ? 'bi-heart-fill text-danger' : 'bi-heart text-secondary' ?> me-2"></i>
                            <span class="hm-fav-mobile-label"><?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?></span>
                        </button>
                    </li>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <li class="d-md-none">
                        <a href="<?= htmlspecialchars($baseUrl . '/songs/edit/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
                           class="dropdown-item">
                            <i class="bi bi-pencil-square me-2 text-primary"></i>Editar canción
                        </a>
                    </li>
                <?php endif; ?>
                <li class="d-md-none"><hr class="dropdown-divider"></li>
                <li>
                    <a href="<?= htmlspecialchars($baseUrl . '/songs/export-pdf/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
                       class="dropdown-item">
                        <i class="bi bi-file-earmark-pdf me-2 text-danger"></i>Exportar a PDF
                    </a>
                </li>
                <li>
                    <a href="<?= htmlspecialchars($baseUrl . '/songs/print/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank" rel="noopener"
                       class="dropdown-item">
                        <i class="bi bi-printer me-2 text-secondary"></i>Imprimir
                    </a>
                </li>
                <?php if (!$isDeletedSong && !empty($transferTargets)): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#transferSongModal">
                            <i class="bi bi-arrow-left-right me-2 text-primary"></i>Copiar a otro espacio
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (!empty($canExportJs)): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button" id="btnCopyJs" class="dropdown-item">
                            <i class="bi bi-clipboard-check me-2 text-secondary"></i>Copiar JS
                        </button>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($baseUrl . '/songs/export-js/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
                           class="dropdown-item">
                            <i class="bi bi-filetype-js me-2 text-success"></i>Descargar .js
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($canViewSongInfo): ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#songInfoModal">
                            <i class="bi bi-info-circle me-2 text-primary"></i>Información de la canción
                        </button>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small mb-3">
        <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small mb-3">
        <i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (!empty($setlistNav) && is_array($setlistNav)): ?>
    <?php
    $slNavDateRaw = trim((string) ($setlistNav['fecha_culto'] ?? ''));
    $slNavDateFmt = '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $slNavDateRaw, $slDm)) {
        $slNavDateFmt = $slDm[3] . '/' . $slDm[2] . '/' . $slDm[1];
    }
    $slNavId   = (int) ($setlistNav['id'] ?? 0);
    $slNavPrev = $setlistNav['prev'] ?? null;
    $slNavNext = $setlistNav['next'] ?? null;
    ?>
    <div class="hm-slides-setlist-bar mb-3" aria-label="Navegación de lista de culto">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <i class="bi bi-music-note-list text-primary flex-shrink-0"></i>
            <div class="min-w-0">
                <div class="small fw-semibold text-truncate">
                    <?= htmlspecialchars((string) ($setlistNav['nombre'] ?? 'Lista de culto'), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($slNavDateFmt !== ''): ?>
                        <span class="text-muted fw-normal"> · <?= htmlspecialchars($slNavDateFmt, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <span class="badge hm-badge-count flex-shrink-0">
                <?= (int) ($setlistNav['position'] ?? 1) ?> / <?= (int) ($setlistNav['total'] ?? 1) ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-auto">
            <?php if (!empty($slNavPrev['id'])): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . (int) $slNavPrev['id'] . '?setlist=' . $slNavId, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                   title="Anterior: <?= htmlspecialchars((string) ($slNavPrev['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-chevron-left"></i><span class="d-none d-md-inline">Anterior</span>
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" disabled>
                    <i class="bi bi-chevron-left"></i><span class="d-none d-md-inline">Anterior</span>
                </button>
            <?php endif; ?>
            <select id="setlistSongJump" class="form-select form-select-sm hm-slides-setlist-select" aria-label="Ir a canción de la lista">
                <?php foreach (($setlistNav['items'] ?? []) as $slIdx => $slItem): ?>
                    <?php
                    $slItemId    = (int) ($slItem['id'] ?? 0);
                    $slItemTitle = (string) ($slItem['title'] ?? 'Canción');
                    $slItemTone  = trim((string) ($slItem['tone'] ?? ''));
                    $slOptLabel  = ($slIdx + 1) . '. ' . $slItemTitle . ($slItemTone !== '' ? " ({$slItemTone})" : '');
                    $slOptUrl    = $baseUrl . '/songs/slides/' . $slItemId . '?setlist=' . $slNavId;
                    ?>
                    <option value="<?= htmlspecialchars($slOptUrl, ENT_QUOTES, 'UTF-8') ?>" <?= $slItemId === (int) $song['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($slOptLabel, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($slNavNext['id'])): ?>
                <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . (int) $slNavNext['id'] . '?setlist=' . $slNavId, ENT_QUOTES, 'UTF-8') ?>"
                   class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1"
                   title="Siguiente: <?= htmlspecialchars((string) ($slNavNext['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <span class="d-none d-md-inline">Siguiente</span><i class="bi bi-chevron-right"></i>
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" disabled>
                    <span class="d-none d-md-inline">Siguiente</span><i class="bi bi-chevron-right"></i>
                </button>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/slides/' . (int) $song['id'], ENT_QUOTES, 'UTF-8') ?>"
               class="hm-back-btn"
               title="Salir de la lista de culto"
               aria-label="Salir de la lista de culto">
                <i class="bi bi-x-lg"></i>
            </a>
        </div>
    </div>
<?php else: ?>
    <div id="quickQueueNavBar" class="hm-slides-setlist-bar d-none mb-3" aria-label="Navegación de lista rápida"></div>
<?php endif; ?>

<!-- Selector de modo: Simple / Presentación (a la derecha; solo íconos en móvil y pantallas angostas) -->
<div class="hm-slides-toolbar d-flex flex-nowrap justify-content-between align-items-center gap-2 mb-3">
    <?php if ($hasSongAudio): ?>
        <div class="hm-audio-player flex-grow-1 min-w-0" data-hm-audio-player style="max-width: 560px;">
            <audio id="songAudioPlayer" class="hm-audio-native" preload="metadata" src="<?= htmlspecialchars($songAudioUrl, ENT_QUOTES, 'UTF-8') ?>"></audio>
            <button type="button" class="hm-audio-play-btn" tabindex="-1" aria-label="Reproducir audio" title="Reproducir audio" data-shortcut-action="slides.audio_toggle" data-shortcut-label="Reproducir audio">
                <i class="bi bi-play-fill" aria-hidden="true"></i>
            </button>
            <span class="hm-audio-time hm-audio-time-current">0:00</span>
            <div class="hm-audio-track" role="slider" aria-label="Progreso del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <div class="hm-audio-track-rail">
                    <div class="hm-audio-track-buffer"></div>
                    <div class="hm-audio-track-fill"></div>
                </div>
                <div class="hm-audio-track-thumb"></div>
                <div class="hm-audio-track-tooltip" aria-hidden="true">0:00</div>
            </div>
            <span class="hm-audio-time hm-audio-time-duration">0:00</span>
            <div class="hm-audio-vol-wrap">
                <button type="button" class="hm-audio-vol-btn" tabindex="-1" aria-label="Silenciar" title="Silenciar">
                    <i class="bi bi-volume-up-fill" aria-hidden="true"></i>
                </button>
                <div class="hm-audio-vol-popover">
                    <div class="hm-audio-vol-track" aria-label="Volumen">
                        <div class="hm-audio-vol-rail">
                            <div class="hm-audio-vol-fill"></div>
                        </div>
                        <div class="hm-audio-vol-thumb"></div>
                    </div>
                </div>
            </div>
            <?php if ($songAudioSize > 0): ?>
                <span class="hm-audio-size d-none d-lg-inline">
                    <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes($songAudioSize), ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div></div>
    <?php endif; ?>
    <div class="d-flex align-items-center gap-1 gap-md-2 ms-auto flex-shrink-0">
        <button type="button" id="btnOpenSongVideo" class="btn <?= $hasSongVideo ? 'btn-outline-primary' : 'btn-outline-secondary' ?> btn-sm d-inline-flex align-items-center gap-1" title="Reproducir o proyectar video o audio" data-shortcut-action="slides.video_toggle" data-shortcut-label="Abrir o cerrar reproductor de video o audio" aria-label="Reproducir o proyectar video o audio">
            <i class="bi bi-play-btn"></i><span class="d-none d-md-inline"><?= $hasSongVideo ? 'Video' : 'Media' ?></span><kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-1" data-shortcut-badge></kbd>
        </button>
        <div class="hm-mode-switch" role="group" aria-label="Modo de visualización">
            <button type="button" id="btnModeSimple" class="hm-mode-btn d-inline-flex align-items-center" aria-pressed="false" title="Vista simple (texto completo)" data-shortcut-action="slides.toggle_mode" data-shortcut-label="Vista simple (texto completo)" aria-label="Vista simple">
                <i class="bi bi-file-text"></i><span class="d-none d-md-inline ms-1">Simple</span><kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
            </button>
            <button type="button" id="btnModePresentation" class="hm-mode-btn active d-inline-flex align-items-center" aria-pressed="true" title="Modo presentación (diapositivas)" data-shortcut-action="slides.toggle_mode" data-shortcut-label="Modo presentación (diapositivas)" aria-label="Modo presentación">
                <i class="bi bi-easel"></i><span class="d-none d-md-inline ms-1">Presentación</span><kbd class="hm-kbd-inline d-none d-lg-inline-flex ms-2" data-shortcut-badge></kbd>
            </button>
        </div>
    </div>
</div>

<!-- Modo Vista Simple (texto plano continuo, por defecto en móvil) -->
<?php
$simpleMetaParts = [];
if (!empty($song['tipo_nombre'])) {
    $simpleMetaParts[] = (string) $song['tipo_nombre'];
}
if (!empty($song['numero'])) {
    $simpleMetaParts[] = 'N° ' . (int) $song['numero'];
}
if (!empty($song['pagina'])) {
    $simpleMetaParts[] = 'Pág. ' . (int) $song['pagina'];
}
$simpleAuthors = trim((string) ($formattedSlides[0]['autores'] ?? ''));
if ($simpleAuthors !== '') {
    $simpleMetaParts[] = $simpleAuthors;
}
?>
<div id="simpleViewSection" class="d-none">
    <div class="card">
        <div class="card-header py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted text-truncate">
                <i class="bi bi-file-text me-1 text-primary"></i>
                <?= !empty($simpleMetaParts) ? htmlspecialchars(implode(' · ', $simpleMetaParts), ENT_QUOTES, 'UTF-8') : 'Vista simple' ?>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                <?php if ($hasAnyChords): ?>
                    <button type="button" id="btnSimpleToggleChords" class="btn btn-primary btn-sm px-2 py-0" style="font-size: 0.76rem; height: 26px;" title="Mostrar u ocultar acordes">
                        <i class="bi bi-music-note-beamed me-1"></i>Acordes
                    </button>
                    <div id="simpleChordTransposeGroup" class="btn-group btn-group-sm" role="group" aria-label="Transponer acordes">
                        <button type="button" id="btnChordTransposeDown" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.76rem; height: 26px;" title="Bajar medio tono">-½</button>
                        <span id="chordTransposeLabel" class="btn btn-outline-secondary py-0 px-2 disabled" style="font-size: 0.76rem; height: 26px; opacity: 1; min-width: 34px;">0</span>
                        <button type="button" id="btnChordTransposeUp" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.76rem; height: 26px;" title="Subir medio tono">+½</button>
                        <button type="button" id="btnChordTransposeReset" class="btn btn-outline-secondary py-0 px-1 d-none" style="font-size: 0.74rem; height: 26px;" title="Tono original"><i class="bi bi-arrow-counterclockwise"></i></button>
                    </div>
                <?php endif; ?>
                <button type="button" id="btnSimpleFontDown" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Reducir tamaño de texto" aria-label="Reducir texto">
                    <i class="bi bi-dash"></i>
                </button>
                <button type="button" id="btnSimpleFontUp" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round" title="Aumentar tamaño de texto" aria-label="Aumentar texto">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
        </div>
        <div id="simpleViewBody" class="card-body p-3 p-md-4 hm-simple-view-body">
            <?php $lastSimpleMixTitle = ''; ?>
            <?php $simpleSlideNum = 0; ?>
            <?php foreach ($formattedSlides as $slIdx => $sl): ?>
                <?php
                $slTitle = trim((string) ($sl['titulo'] ?? ''));
                if ($isMix && $slTitle !== '' && $slTitle !== $lastSimpleMixTitle):
                    $lastSimpleMixTitle = $slTitle;
                    $slTone = trim((string) ($sl['tono'] ?? ''));
                ?>
                    <div class="hm-simple-mix-title">
                        <span><?= htmlspecialchars($slTitle, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($slTone !== ''): ?>
                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fw-medium" style="font-size: 0.72em;">
                                Tono: <?= htmlspecialchars($slTone, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php
                $slSection     = trim((string) ($sl['seccion'] ?? ''));
                $slText        = trim((string) ($sl['texto'] ?? ''));
                if ($slText === '') continue;
                $simpleSlideNum++;
                $stageSlideIdx = $isNoteType ? $slIdx : ($slIdx + 1);
                $slHtml        = preg_replace('/(\/+)/', '<span class="hm-simple-slash">$1</span>', htmlspecialchars($slText, ENT_QUOTES, 'UTF-8'));
                ?>
                <div class="hm-simple-block"
                     data-stage-idx="<?= (int) $stageSlideIdx ?>"
                     data-lyric-idx="<?= (int) $slIdx ?>"
                     data-has-chords="<?= !empty($sl['tiene_acordes']) ? '1' : '0' ?>"
                     data-raw-chords="<?= htmlspecialchars((string) ($sl['texto_acordes'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                     data-clean-text="<?= htmlspecialchars($slText, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="hm-simple-block-content">
                        <div class="hm-simple-section">
                            <span>#<?= $simpleSlideNum ?></span><?php if ($slSection !== ''): ?> &middot; <?= htmlspecialchars($slSection, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        </div>
                        <div class="hm-simple-lyrics"><?= $slHtml ?></div>
                    </div>
                    <button type="button" class="hm-simple-copy-btn" title="Copiar diapositiva <?= $simpleSlideNum ?>" aria-label="Copiar diapositiva <?= $simpleSlideNum ?>">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Layout de 2 columnas: listado vertical a la izquierda, visor grande a la derecha -->
<div id="projectorViewSection" class="row g-3 g-lg-4 hm-projector-layout">
    <!-- Columna izquierda: listado vertical de diapositivas -->
    <div class="col-12 col-lg-4 col-xl-3 order-2 order-lg-1">
        <div class="card h-100 d-flex flex-column">
            <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center gap-2 flex-shrink-0">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="small fw-semibold text-truncate"><i class="bi bi-collection me-1 text-primary"></i>Diapositivas</span>
                    <span class="badge hm-badge-count flex-shrink-0" id="sidebarCount"><?= count($slides) + ($isNoteType ? 0 : 2) ?></span>
                </div>
                <button type="button" id="btnLocateCurrentSlide" class="btn btn-outline-secondary btn-sm rounded-circle hm-mini-round flex-shrink-0" title="Ir a la diapositiva actual" aria-label="Ir a la diapositiva actual">
                    <i class="bi bi-crosshair"></i>
                </button>
            </div>
            <div class="hm-slides-sidebar-wrap">
                <div class="hm-slides-sidebar p-2" id="thumbsList" role="listbox" aria-label="Listado de diapositivas"></div>
            </div>
        </div>
    </div>

    <!-- Columna derecha: visor grande + barra de controles -->
    <div class="col-12 col-lg-8 col-xl-9 order-1 order-lg-2">
        <!-- Escenario / Proyector de tamaño fijo -->
        <div id="stageContainer"
             class="stage-box mb-3"
             style="background-color: <?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>;">

            <div class="stage-topbar d-flex justify-content-between align-items-center gap-2 small">
                <span id="stageSongMeta" class="text-truncate opacity-75"></span>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span id="stageTimerBadge" class="badge bg-primary bg-opacity-75 border border-light border-opacity-25 d-none font-monospace"></span>
                    <span id="stageToneBadge" class="badge bg-info bg-opacity-25 border border-info border-opacity-50 d-none"></span>
                    <span id="stageCounter" class="badge bg-dark bg-opacity-50 border border-light border-opacity-25"></span>
                </div>
            </div>

            <div id="stageViewport" class="stage-lyrics-viewport">
                <div id="stageLyrics" class="stage-lyrics"></div>
            </div>

            <div id="stageCopyrightFooter" class="hm-stage-copyright-footer d-none" aria-live="off"></div>

            <div class="stage-controls hm-stage-controls pt-2">
                <div class="hm-stage-pill-group hm-stage-nav">
                    <button type="button" id="btnPrev" class="hm-circle-btn" title="Diapositiva anterior" data-shortcut-action="slides.prev" data-shortcut-label="Diapositiva anterior" aria-label="Anterior">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" id="btnRestart" class="hm-circle-btn hm-circle-btn-sm" title="Reiniciar a la primera diapositiva" data-shortcut-action="slides.restart" data-shortcut-label="Reiniciar a la primera diapositiva" aria-label="Reiniciar a la primera diapositiva">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                    <button type="button" id="btnNext" class="hm-circle-btn" title="Siguiente diapositiva" data-shortcut-action="slides.next" data-shortcut-label="Siguiente diapositiva" aria-label="Siguiente">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <div class="hm-stage-pill-group hm-stage-playback">
                    <button type="button" id="btnAutoplayToggle" class="hm-circle-btn hm-circle-btn-sm" title="Reproducción automática" data-shortcut-action="slides.autoplay" data-shortcut-label="Reproducción automática" aria-label="Reproducción automática" aria-pressed="false">
                        <i class="bi bi-play-fill" id="iconAutoplay"></i>
                    </button>
                    <button type="button" id="btnAutoplayLoop" class="hm-circle-btn hm-circle-btn-sm" title="Repetir canción al finalizar" data-shortcut-action="slides.loop" data-shortcut-label="Repetir canción al finalizar" aria-label="Repetir en bucle" aria-pressed="false">
                        <i class="bi bi-repeat"></i>
                    </button>
                    <?php if ($canEdit): ?>
                        <button type="button" id="btnRecordTimings" class="hm-circle-btn hm-circle-btn-sm" title="Grabar tiempos por diapositiva en vivo" aria-label="Grabar tiempos" aria-pressed="false">
                            <i class="bi bi-record-circle" id="iconRecordTimings"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="hm-stage-pill-group hm-stage-actions">
                    <button type="button" id="btnStageSongVideo" class="hm-circle-btn hm-circle-btn-sm" title="Reproducir o proyectar video o audio" data-shortcut-action="slides.video_toggle" data-shortcut-label="Abrir o cerrar reproductor de video o audio" aria-label="Video o audio de la canción">
                        <i class="bi bi-play-btn"></i>
                    </button>
                    <button type="button" id="btnCopyCurrentSlide" class="hm-circle-btn hm-circle-btn-sm" title="Copiar diapositiva actual" data-shortcut-action="slides.copy" data-shortcut-label="Copiar diapositiva actual" aria-label="Copiar diapositiva actual">
                        <i class="bi bi-clipboard"></i>
                    </button>
                    <button type="button" id="btnOpenProjectorStage" class="hm-circle-btn d-none d-md-inline-flex" title="Abrir pantalla externa sincronizada" data-shortcut-action="slides.external" data-shortcut-label="Abrir pantalla externa sincronizada" aria-label="Pantalla externa">
                        <i class="bi bi-display"></i>
                    </button>
                    <button type="button" id="btnFullscreen" class="hm-circle-btn hm-circle-btn-primary" title="Pantalla completa" data-shortcut-action="slides.fullscreen" data-shortcut-label="Pantalla completa" aria-label="Pantalla completa">
                        <i class="bi bi-arrows-fullscreen" id="iconFullscreen"></i>
                    </button>
                </div>
            </div>

            <div id="stageAutoplayProgress" class="stage-progress-track d-none" aria-hidden="true">
                <div id="stageAutoplayProgressFill" class="stage-progress-fill"></div>
            </div>
        </div>

        <?php if ($canEdit): ?>
        <div id="recordingBanner" class="hm-recording-banner d-none mb-3" role="status" aria-live="polite">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="hm-rec-dot" aria-hidden="true"></span>
                    <div class="small min-w-0">
                        <strong class="text-danger">Grabando tiempos</strong>
                        <span class="text-muted d-none d-sm-inline">· Avanza con <kbd>→</kbd> o <kbd>Espacio</kbd> al ritmo de la canción</span>
                        <span id="recordingElapsedBadge" class="badge rounded-pill bg-danger-subtle text-danger-emphasis border border-danger-subtle ms-1 font-monospace">0s</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <button type="button" id="btnSaveRecording" class="btn btn-danger btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Guardar tiempos
                    </button>
                    <button type="button" id="btnCancelRecording" class="btn btn-outline-secondary btn-sm">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Set de controles de apariencia del proyector (compacto y desplegable) -->
        <div class="card hm-viewer-controls-card">
            <div class="hm-viewer-controls-bar">
                <button type="button"
                        class="hm-viewer-collapse-toggle"
                        data-bs-toggle="collapse"
                        data-bs-target="#songViewerAppearanceCollapse"
                        aria-expanded="false"
                        aria-controls="songViewerAppearanceCollapse">
                    <i class="bi bi-sliders2 text-primary"></i>
                    <span>Apariencia y ajustes</span>
                    <i class="bi bi-chevron-down hm-viewer-chevron"></i>
                </button>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <label for="fontSizeSelect" class="small fw-semibold text-muted mb-0 d-none d-sm-inline">Tamaño</label>
                    <select id="fontSizeSelect" class="form-select form-select-sm hm-viewer-quick-select" title="Elegir tamaño base de letra" aria-label="Tamaño de letra">
                        <?php
                        $songDefaultFont = (int) $config['font_size'];
                        $fontSizeOptions = [24, 28, 32, 36, 40, 44, 48, 52, 56, 60, 64, 68, 72, 76, 80, 88, 96, 108, 120, 132, 140];
                        if (!in_array($songDefaultFont, $fontSizeOptions, true)) {
                            $fontSizeOptions[] = $songDefaultFont;
                            sort($fontSizeOptions);
                        }
                        foreach ($fontSizeOptions as $fsOpt):
                        ?>
                            <option value="<?= $fsOpt ?>" <?= $fsOpt === $songDefaultFont ? 'selected' : '' ?>><?= $fsOpt ?>px</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="collapse" id="songViewerAppearanceCollapse">
                <div class="hm-viewer-controls-body">
                    <div class="hm-viewer-ctrl-grid">
                        <!-- Grupo 1: Colores -->
                        <div class="hm-viewer-ctrl-group">
                            <div class="hm-viewer-ctrl-label">Colores</div>
                            <div class="hm-viewer-swatches">
                                <label class="hm-viewer-swatch" for="bgColorPicker">
                                    <input type="color" id="bgColorPicker" class="form-control form-control-color form-control-sm"
                                           value="<?= htmlspecialchars($config['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                                           title="Elegir color de fondo">
                                    <span>Fondo</span>
                                </label>
                                <label class="hm-viewer-swatch" for="textColorPicker">
                                    <input type="color" id="textColorPicker" class="form-control form-control-color form-control-sm"
                                           value="<?= htmlspecialchars($config['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                                           title="Elegir color de texto">
                                    <span>Texto</span>
                                </label>
                                <label class="hm-viewer-swatch" for="accentColorPicker">
                                    <input type="color" id="accentColorPicker" class="form-control form-control-color form-control-sm"
                                           value="<?= htmlspecialchars($config['accent_color'] ?? '#fbbf24', ENT_QUOTES, 'UTF-8') ?>"
                                           title="Elegir color de títulos y secciones">
                                    <span>Títulos</span>
                                </label>
                            </div>
                        </div>

                        <!-- Grupo 2: Tipografía -->
                        <div class="hm-viewer-ctrl-group">
                            <div class="hm-viewer-ctrl-label">Tipografía</div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select id="fontFamilySelect" class="form-select form-select-sm flex-grow-1" style="min-width: 135px;" title="Elegir fuente de letra del visor" aria-label="Fuente de letra">
                                    <option value="system">Sistema</option>
                                    <option value="montserrat">Montserrat</option>
                                    <option value="jakarta">Plus Jakarta Sans</option>
                                    <option value="lato">Lato</option>
                                    <option value="lora">Lora (Serif)</option>
                                    <option value="outfit">Outfit</option>
                                    <option value="dancing">Dancing Script</option>
                                    <option value="changa">Changa One</option>
                                </select>
                                <div class="form-check form-switch mb-0 flex-shrink-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="textBoldSwitch" checked>
                                    <label class="form-check-label small fw-semibold text-muted" for="textBoldSwitch">Negrita</label>
                                </div>
                            </div>
                        </div>

                        <!-- Grupo 3: Efectos -->
                        <div class="hm-viewer-ctrl-group">
                            <div class="hm-viewer-ctrl-label">Efectos</div>
                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="textShadowSwitch">
                                        <label class="form-check-label small fw-semibold text-muted" for="textShadowSwitch">Sombra</label>
                                    </div>
                                    <input type="color" id="textShadowColorPicker" class="form-control form-control-color form-control-sm"
                                           value="#000000"
                                           title="Elegir color de sombra del texto" aria-label="Color de sombra">
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="textStrokeSwitch">
                                        <label class="form-check-label small fw-semibold text-muted" for="textStrokeSwitch">Borde</label>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <input type="color" id="textStrokeColorPicker" class="form-control form-control-color form-control-sm"
                                               value="#000000"
                                               title="Elegir color del borde de la letra" aria-label="Color de borde">
                                        <select id="textStrokeWidthSelect" class="form-select form-select-sm" style="width: auto;" title="Grosor del borde de la letra" aria-label="Grosor de borde">
                                            <option value="1">1px</option>
                                            <option value="2" selected>2px</option>
                                            <option value="3">3px</option>
                                            <option value="4">4px</option>
                                            <option value="5">5px</option>
                                            <option value="6">6px</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pie del panel: Autoavance, Desborde, Ajuste de línea y Restablecer -->
                    <div class="hm-viewer-ctrl-footer">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2" title="Segundos por diapositiva cuando no tiene tiempo propio">
                                <label for="defaultSlideSecondsInput" class="small fw-semibold text-muted mb-0 text-nowrap">
                                    <i class="bi bi-stopwatch me-1"></i>Autoavance
                                </label>
                                <div class="input-group input-group-sm" style="width: 92px;">
                                    <input type="number" id="defaultSlideSecondsInput" class="form-control form-control-sm text-center"
                                           min="1" max="3600" step="1" value="8" aria-label="Segundos por defecto por diapositiva">
                                    <span class="input-group-text px-2">s</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2" title="Cómo mostrar estrofas largas que exceden la pantalla">
                                <label for="hymnalOverflowModeSelect" class="small fw-semibold text-muted mb-0 text-nowrap">Estrofas largas</label>
                                <select id="hymnalOverflowModeSelect" class="form-select form-select-sm" style="width: auto;" aria-label="Modo para estrofas largas">
                                    <option value="ajustar">Autoajustar letra</option>
                                    <option value="paginar">Dividir en diapositivas</option>
                                    <option value="scroll">Scroll sincronizado</option>
                                </select>
                            </div>
                            <div class="form-check form-switch mb-0" title="Si está activo, las líneas largas pasan a la siguiente fila entre palabras sin cortar letras">
                                <input class="form-check-input" type="checkbox" role="switch" id="hymnalLineWrapSwitch" checked>
                                <label class="form-check-label small fw-semibold text-muted text-nowrap" for="hymnalLineWrapSwitch">Ajuste de línea</label>
                            </div>
                        </div>
                        <button type="button" id="btnResetStyle" class="btn btn-outline-secondary btn-sm" title="Volver a los colores y tamaño configurados en la base de datos">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canViewSongInfo): ?>
<?php
$createdRel   = \App\Core\TextFormat::relativeTime($song['fecha_cre'] ?? null);
$modifiedRel  = \App\Core\TextFormat::relativeTime($song['fecha_mod'] ?? null);
$creatorName  = trim((string) ($song['creado_por_nombre'] ?? ''));
$creatorUser  = trim((string) ($song['creado_por_usuario'] ?? ''));
$creatorLabel = $creatorName !== ''
    ? ($creatorUser !== '' ? "{$creatorName} (@{$creatorUser})" : $creatorName)
    : ($creatorUser !== '' ? "@{$creatorUser}" : 'Sistema / No registrado');

$modifierName  = trim((string) ($song['modificado_por_nombre'] ?? ''));
$modifierUser  = trim((string) ($song['modificado_por_usuario'] ?? ''));
$hasModified   = !empty($song['fecha_mod']) || $modifierUser !== '' || $modifierName !== '';
$modifierLabel = $modifierName !== ''
    ? ($modifierUser !== '' ? "{$modifierName} (@{$modifierUser})" : $modifierName)
    : ($modifierUser !== '' ? "@{$modifierUser}" : 'No registrado');
?>
<div class="modal fade" id="songInfoModal" tabindex="-1" aria-labelledby="songInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="songInfoModalLabel">
                    <i class="bi bi-info-circle me-2 text-primary"></i>Información de la Canción
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <!-- Contenedor 1: Datos generales de la canción -->
                    <div class="col-md-6">
                        <div class="hm-section-panel h-100">
                            <div class="hm-section-panel-header">
                                <i class="bi bi-music-note-beamed me-1 text-primary"></i>Datos de la Canción
                            </div>
                            <div class="list-group list-group-flush small">
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Código</span>
                                    <span class="fw-semibold font-monospace text-end"><?= htmlspecialchars((string) ($song['codigo'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Título</span>
                                    <span class="fw-semibold text-end"><?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Tipo</span>
                                    <span class="fw-semibold text-end"><?= htmlspecialchars((string) ($song['tipo_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Idioma</span>
                                    <span class="fw-semibold text-end"><?= htmlspecialchars((string) ($song['idioma_nombre'] ?? 'Español'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Tono</span>
                                    <span class="fw-semibold text-end"><?= !empty($song['tono']) ? htmlspecialchars((string) $song['tono'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted fw-normal">—</span>' ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Autor / Intérprete</span>
                                    <span class="fw-semibold text-end"><?= $simpleAuthors !== '' ? htmlspecialchars($simpleAuthors, ENT_QUOTES, 'UTF-8') : '<span class="text-muted fw-normal">—</span>' ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Página</span>
                                    <span class="fw-semibold text-end"><?= !empty($song['pagina']) ? (int) $song['pagina'] : '<span class="text-muted fw-normal">—</span>' ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">N° Himnario</span>
                                    <span class="fw-semibold text-end"><?= !empty($song['numero']) ? (int) $song['numero'] : '<span class="text-muted fw-normal">—</span>' ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Derechos de autor</span>
                                    <span class="text-end">
                                        <?php if ((int) ($song['dominio_publico'] ?? 0) === 1): ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                                                <i class="bi bi-globe2 me-1"></i>Dominio público
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted fw-normal">Protegida / con licencia</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <?php if (!empty($song['copyright'])): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                        <span class="text-muted">Copyright / Editorial</span>
                                        <span class="fw-semibold text-end"><?= htmlspecialchars((string) $song['copyright'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($song['ccli_cancion'])): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                        <span class="text-muted">N.º CCLI canción</span>
                                        <span class="fw-semibold font-monospace text-end">CCLI #<?= htmlspecialchars((string) $song['ccli_cancion'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($song['tags']) && is_array($song['tags'])): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                        <span class="text-muted">Tags</span>
                                        <span class="d-flex flex-wrap justify-content-end gap-1">
                                            <?php foreach ($song['tags'] as $tg): ?>
                                                <?php $tagBadgeCls = \App\Repositories\TagRepository::badgeClasses($tg['color'] ?? 'primary'); ?>
                                                <span class="badge rounded-pill <?= $tagBadgeCls ?> fw-normal">#<?= htmlspecialchars((string) $tg['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($song['obs'])): ?>
                                    <div class="list-group-item">
                                        <div class="text-muted mb-1">Observaciones</div>
                                        <div class="text-dark"><?= htmlspecialchars((string) $song['obs'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($hasSongVideo): ?>
                                    <div class="list-group-item">
                                        <div class="text-muted mb-1">Video</div>
                                        <?php if (preg_match('#^https?://#i', $songVideoUrl)): ?>
                                            <a href="<?= htmlspecialchars($songVideoUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-break"><?= htmlspecialchars($songVideoUrl, ENT_QUOTES, 'UTF-8') ?></a>
                                        <?php else: ?>
                                            <code class="text-break"><?= htmlspecialchars($songVideoUrl, ENT_QUOTES, 'UTF-8') ?></code>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($hasSongAudio): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-muted">Audio</span>
                                        <a href="<?= htmlspecialchars($songAudioUrl, ENT_QUOTES, 'UTF-8') ?>" download class="text-decoration-none fw-semibold">
                                            <i class="bi bi-download me-1"></i>Descargar<?= $songAudioSize > 0 ? ' (' . htmlspecialchars(\App\Services\SongAudioService::formatBytes($songAudioSize), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Contenedor 2: Datos de auditoría -->
                    <div class="col-md-6">
                        <div class="hm-section-panel h-100">
                            <div class="hm-section-panel-header">
                                <i class="bi bi-shield-check me-1 text-primary"></i>Auditoría
                            </div>
                            <div class="list-group list-group-flush small">
                                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <span class="text-muted">Versión</span>
                                    <span class="fw-semibold">v<?= (int) ($song['version'] ?? 1) ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Creado por</span>
                                    <span class="fw-semibold text-end"><?= htmlspecialchars($creatorLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Fecha de creación</span>
                                    <span class="text-end">
                                        <?php if ($createdRel['relative'] !== ''): ?>
                                            <span class="fw-semibold d-block"><?= htmlspecialchars(ucfirst($createdRel['relative']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="text-muted" style="font-size: 0.78rem;"><?= htmlspecialchars($createdRel['exact'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <span class="text-muted">Última modificación</span>
                                    <?php if ($hasModified): ?>
                                        <span class="text-end">
                                            <span class="fw-semibold d-block"><?= htmlspecialchars($modifierLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($modifiedRel['relative'] !== ''): ?>
                                                <span class="d-block"><?= htmlspecialchars(ucfirst($modifiedRel['relative']), ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="text-muted" style="font-size: 0.78rem;"><?= htmlspecialchars($modifiedRel['exact'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic text-end">Sin modificaciones</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (array_key_exists('vistas', $song)): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-muted">Vistas registradas</span>
                                        <span class="fw-semibold"><?= number_format((int) ($song['vistas'] ?? 0)) ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <span class="text-muted">Estado y Visibilidad</span>
                                    <span class="d-flex flex-wrap justify-content-end gap-1">
                                        <?php if ($isDraftSong): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Borrador</span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Publicada</span>
                                        <?php endif; ?>
                                        <span class="badge <?= !$isHiddenSong ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-secondary-subtle text-secondary-emphasis border' ?>">
                                            <?= !$isHiddenSong ? 'Visible para todos' : 'Solo creador y Admin' ?>
                                        </span>
                                    </span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <span class="text-muted">Permisos Editores</span>
                                    <span class="d-flex flex-wrap justify-content-end gap-1">
                                        <span class="badge <?= (int) ($song['editable'] ?? 0) === 1 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border' ?>">
                                            <?= (int) ($song['editable'] ?? 0) === 1 ? 'Editable' : 'Bloq. edición' ?>
                                        </span>
                                        <span class="badge <?= (int) ($song['eliminable'] ?? 0) === 1 ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border' ?>">
                                            <?= (int) ($song['eliminable'] ?? 0) === 1 ? 'Eliminable' : 'Bloq. eliminación' ?>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$isDeletedSong && !empty($transferTargets)): ?>
<div class="modal fade" id="transferSongModal" tabindex="-1" aria-labelledby="transferSongModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= htmlspecialchars($baseUrl . '/songs/transfer/' . (int) $song['id'], ENT_QUOTES, 'UTF-8') ?>"
              method="POST"
              class="modal-content">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="redirect" value="slides">
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold" id="transferSongModalLabel">
                    <i class="bi bi-arrow-left-right me-2 text-primary"></i>Copiar alabanza a otro espacio
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small mb-3">
                    Alabanza: <strong><?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
                <div class="mb-3">
                    <label for="transfer_target_church_id" class="form-label small fw-semibold">Destino *</label>
                    <select class="form-select" id="transfer_target_church_id" name="target_church_id" required>
                        <?php if (count($transferTargets) > 1): ?>
                            <option value="">— Selecciona un destino —</option>
                        <?php endif; ?>
                        <?php foreach ($transferTargets as $tChurch): ?>
                            <option value="<?= htmlspecialchars((string) $tChurch['id'], ENT_QUOTES, 'UTF-8') ?>" <?= count($transferTargets) === 1 ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $tChurch['nombre'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $tChurch['rol_nombre'], ENT_QUOTES, 'UTF-8') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alert alert-light border small text-muted mb-2">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Se creará una <strong>copia independiente</strong> en el destino seleccionado (letra, tono, autores, tópicos y mix si aplica), asociada a tu usuario. <strong>No</strong> se copian los favoritos ni queda enlazada a la canción original.
                </div>
                <div class="alert alert-warning border-warning-subtle small mb-0 py-2">
                    <i class="bi bi-shield-exclamation me-1"></i>
                    <strong>Cumplimiento de licencias (CCLI):</strong> entre dos iglesias distintas solo se permite copiar canciones marcadas como <strong>Dominio público</strong>, ya que las licencias no son transferibles entre congregaciones. Las copias hacia o desde tu <strong>Espacio Personal</strong> siguen habilitadas sin transferir derechos ni licencias.
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-copy me-1"></i>Copiar alabanza
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<aside id="songVideoPip" class="hm-video-pip" role="dialog" aria-modal="false" aria-labelledby="songVideoPipLabel" aria-hidden="true">
    <div id="songVideoPipHeader" class="hm-video-pip-header" title="Arrastra para mover">
        <div class="hm-video-pip-title" id="songVideoPipLabel">
            <i class="bi bi-play-btn text-primary flex-shrink-0"></i>
            <span class="hm-video-pip-title-text"><?= htmlspecialchars($formattedTitle, ENT_QUOTES, 'UTF-8') ?></span>
            <span id="songVideoProjectedBadge" class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle flex-shrink-0 d-none"><i class="bi bi-broadcast me-1"></i>Proyectando</span>
        </div>
        <div class="hm-video-pip-actions">
            <button type="button" id="btnToggleVideoPipSize" class="hm-video-pip-btn" title="Agrandar reproductor" aria-label="Agrandar reproductor" aria-pressed="false">
                <i class="bi bi-arrows-angle-expand"></i>
            </button>
            <button type="button" id="btnCloseSongVideoPip" class="hm-video-pip-btn" title="Cerrar reproductor" aria-label="Cerrar reproductor">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
    <div class="hm-video-pip-body">
        <div id="songVideoProjectedPanel" class="text-center py-3 px-3 border rounded bg-body-tertiary d-none">
            <i id="songVideoProjectedIcon" class="bi bi-broadcast fs-2 text-success d-block mb-1"></i>
            <div id="songVideoProjectedTitle" class="fw-semibold small mb-1">Video proyectándose en la pantalla externa</div>
            <div class="small text-muted" style="font-size: 0.78rem;">La vista previa local se detuvo para evitar doble audio. Controla la reproducción abajo.</div>
        </div>
        <div id="songVideoPlayerWrap" class="hm-video-player-wrap d-none">
            <iframe id="songVideoIframe" class="d-none" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
            <video id="songVideoEl" class="d-none" controls playsinline></video>
        </div>
        <div id="songLocalAudioWrap" class="hm-pip-audio-wrap d-none">
            <div class="d-flex align-items-center justify-content-between gap-2 small mb-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="hm-pip-audio-icon flex-shrink-0"><i class="bi bi-music-note-beamed"></i></span>
                    <span id="songLocalAudioName" class="text-truncate fw-semibold"></span>
                </div>
                <span id="songLocalAudioSize" class="hm-audio-size d-none"></span>
            </div>
            <div id="songLocalAudioPlayer" class="hm-audio-player" data-hm-audio-player>
                <audio id="songLocalAudioEl" class="hm-audio-native" preload="metadata"></audio>
                <button type="button" class="hm-audio-play-btn" tabindex="-1" aria-label="Reproducir audio" title="Reproducir">
                    <i class="bi bi-play-fill" aria-hidden="true"></i>
                </button>
                <span class="hm-audio-time hm-audio-time-current">0:00</span>
                <div class="hm-audio-track" role="slider" aria-label="Progreso del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div class="hm-audio-track-rail">
                        <div class="hm-audio-track-buffer"></div>
                        <div class="hm-audio-track-fill"></div>
                    </div>
                    <div class="hm-audio-track-thumb"></div>
                    <div class="hm-audio-track-tooltip" aria-hidden="true">0:00</div>
                </div>
                <span class="hm-audio-time hm-audio-time-duration">0:00</span>
                <div class="hm-audio-vol-wrap">
                    <button type="button" class="hm-audio-vol-btn" tabindex="-1" aria-label="Silenciar" title="Silenciar">
                        <i class="bi bi-volume-up-fill" aria-hidden="true"></i>
                    </button>
                    <div class="hm-audio-vol-popover">
                        <div class="hm-audio-vol-track" aria-label="Volumen">
                            <div class="hm-audio-vol-rail">
                                <div class="hm-audio-vol-fill"></div>
                            </div>
                            <div class="hm-audio-vol-thumb"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div id="songVideoLocalBox" class="hm-video-local-box d-none">
            <div id="songVideoLocalPathRow" class="d-none">
                <div class="small text-muted mb-2">
                    <i class="bi bi-hdd me-1 text-primary"></i>Archivo referenciado en equipo local (no se sube al hosting):
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <code id="songVideoLocalPathText" class="text-break flex-grow-1"></code>
                    <button type="button" id="btnCopyVideoPath" class="btn btn-outline-secondary btn-sm flex-shrink-0" title="Copiar ruta del archivo">
                        <i class="bi bi-clipboard me-1"></i>Copiar ruta
                    </button>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="small text-muted">Carga un video o audio desde tu equipo (se reproduce directo en el navegador, sin subirlo al servidor):</span>
                <label class="btn btn-outline-primary btn-sm mb-0" for="songVideoLocalFileInput">
                    <i class="bi bi-folder2-open me-1"></i>Elegir video o audio...
                </label>
            </div>
        </div>
        <div id="songVideoUnsupportedBox" class="alert alert-light border small mb-0 d-none">
            <i class="bi bi-link-45deg me-1 text-primary"></i>Este enlace externo no admite vista incrustada directa. Puedes abrirlo en una pestaña nueva.
        </div>
    </div>
    <div class="hm-video-pip-footer">
        <div class="d-flex flex-wrap align-items-center gap-1">
            <label id="btnPickLocalMedia" class="btn btn-outline-secondary btn-sm py-0 px-2 mb-0" for="songVideoLocalFileInput" title="Cargar video o audio desde tu equipo">
                <i class="bi bi-folder2-open me-1"></i>Archivo
            </label>
            <input type="file" id="songVideoLocalFileInput" class="d-none" accept="video/*,audio/*">
            <button type="button" id="btnBackToSavedVideo" class="btn btn-outline-secondary btn-sm py-0 px-2 d-none" title="Volver al enlace guardado de la canción">
                <i class="bi bi-arrow-return-left me-1"></i>Enlace
            </button>
            <a id="btnOpenVideoExternalLink" href="#" class="btn btn-outline-secondary btn-sm py-0 px-2 d-none" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right me-1"></i>Abrir
            </a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1">
            <button type="button" id="btnFocusVideoExternal" class="btn btn-outline-secondary btn-sm py-0 px-2 d-none" title="Traer al frente o abrir pantalla externa">
                <i class="bi bi-display me-1"></i>Pantalla
            </button>
            <button type="button" id="btnTogglePlayVideoExternal" class="btn btn-outline-primary btn-sm py-0 px-2 d-none">
                <i class="bi bi-pause-fill me-1"></i><span>Pausar</span>
            </button>
            <button type="button" id="btnStopVideoExternal" class="btn btn-outline-danger btn-sm py-0 px-2 d-none">
                <i class="bi bi-stop-circle me-1"></i>Detener
            </button>
            <button type="button" id="btnProjectVideoExternal" class="btn btn-primary btn-sm py-0 px-2 d-none">
                <i class="bi bi-display me-1"></i>Proyectar
            </button>
        </div>
    </div>
</aside>

<style>
    .hm-simple-lyrics.has-chords { white-space: normal; line-height: 1.35; }
    .hm-chord-line { display: block; margin-bottom: 0.25rem; }
    .hm-chord-line-annotated {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        row-gap: 0.25rem;
        margin-bottom: 0.45rem;
    }
    .hm-chord-pair {
        display: inline-flex;
        flex-direction: column;
        align-items: flex-start;
        white-space: pre;
    }
    .hm-chord {
        font-size: 0.74em;
        font-weight: 800;
        color: var(--bs-primary, #0d6efd);
        background: rgba(13, 110, 253, 0.12);
        border: 1px solid rgba(13, 110, 253, 0.28);
        border-radius: 5px;
        padding: 0.05em 0.36em;
        line-height: 1.15;
        margin-bottom: 0.18em;
        margin-right: 0.22em;
    }
    .hm-chord-empty {
        visibility: hidden;
        background: transparent;
        border-color: transparent;
        padding-left: 0;
        padding-right: 0;
        margin-right: 0;
    }
    .hm-chord-lyric { display: inline-block; }
</style>
<script src="<?= htmlspecialchars($baseUrl . '/assets/js/chords.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const CURRENT_USER_ID    = <?= (int) (\App\Core\Auth::id() ?? 0) ?>;
    let simpleShowChords     = true;
    let chordsSemitones      = 0;
    const STORAGE_KEY        = `himnario_projector_prefs_u${CURRENT_USER_ID}`;
    const EXT_SONG_FONT_KEY  = `himnario_external_song_font_size_u${CURRENT_USER_ID}`;
    const CHANNEL_NAME       = 'himnario_proyector_sync';
    const LIVE_STATE_KEY     = 'himnario_projector_live_state';
    const EXT_VIDEO_STATE_KEY = 'himnario_projector_video_state';
    const SLIDES_LIST_KEY    = 'himnario_projector_slides_list';
    const PROJECTOR_OPEN_KEY = 'himnario_projector_open';
    const SCROLL_CMD_KEY     = 'himnario_projector_scroll_cmd';
    let lastSavedListUid     = '';
    const PROJECTOR_URL  = <?= json_encode($baseUrl . '/proyector', $jsonFlags) ?>;
    const SLIDES_URL_BASE  = <?= json_encode($baseUrl . '/songs/slides/', $jsonFlags) ?>;
    const SONG_ID          = <?= (int) $song['id'] ?>;
    const SONG_URL         = <?= json_encode($baseUrl . '/songs/slides/' . $song['id'], $jsonFlags) ?>;
    const CAN_EDIT         = <?= $canEdit ? 'true' : 'false' ?>;
    const SAVE_TIMINGS_URL = <?= json_encode($baseUrl . '/songs/timings/' . (int) $song['id'], $jsonFlags) ?>;
    const BACK_URL       = <?= json_encode($backUrl, $jsonFlags) ?>;
    const ORIGINAL_TITLE = document.title;
    const diapositivas   = <?= $slidesJson ?>;
    const defaultConfig  = <?= $configJson ?>;
    const songMeta       = <?= $songMetaJson ?>;
    const praiseExport   = <?= $praiseExportJson ?>;

    const syncChannel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;
    let externalWindow = null;

    // Construir secuencia base del proyector: las Notas muestran solo contenido (sin portada ni FIN)
    const rawStageSlides = songMeta.es_nota
        ? diapositivas.map((s, idx) => ({ ...s, kind: 'lyric', raw_lyric_idx: idx }))
        : [
            {
                kind: 'intro',
                codigo: songMeta.codigo,
                titulo: songMeta.titulo,
                tipo: songMeta.tipo_nombre,
                tono: songMeta.tono,
                autores: songMeta.autores,
                numero: songMeta.numero,
                pagina: songMeta.pagina,
                es_mix: songMeta.es_mix,
            },
            ...diapositivas.map((s, idx) => ({ ...s, kind: 'lyric', raw_lyric_idx: idx })),
            {
                kind: 'outro',
                codigo: songMeta.codigo,
                titulo: songMeta.titulo,
            },
        ];
    let stageSlides = rawStageSlides.map(s => ({ ...s }));

    function loadPrefs() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return null;
            return JSON.parse(raw);
        } catch {
            return null;
        }
    }

    const FONT_FAMILIES = {
        system:     '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        montserrat: '"Montserrat", "Segoe UI", Arial, sans-serif',
        jakarta:    '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif',
        lato:       '"Lato", "Segoe UI", Arial, sans-serif',
        lora:       '"Lora", Georgia, serif',
        outfit:     '"Outfit", "Segoe UI", Arial, sans-serif',
        dancing:    '"Dancing Script", Georgia, cursive',
        changa:     '"Changa One", "Segoe UI", Arial, sans-serif',
    };

    function isValidHexColor(val) {
        return /^#[0-9a-f]{6}$/i.test(String(val || ''));
    }

    function defaultAccentForBg(bgHex) {
        const clean = String(bgHex || '').replace('#', '');
        if (clean.length !== 6) return '#fbbf24';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        return lum < 0.5 ? '#fbbf24' : '#4f46e5';
    }

    function hexToRgbTriplet(hex, fallback = '0, 0, 0') {
        const clean = String(hex || '').replace('#', '').trim();
        if (!/^[0-9a-f]{6}$/i.test(clean)) return fallback;
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        return `${r}, ${g}, ${b}`;
    }

    function savePrefs() {
        try {
            const existing = loadPrefs() || {};
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                ...existing,
                bg_color: currentBgColor,
                text_color: currentTextColor,
                accent_color: currentAccentColor,
                font_size: baseFontSize,
                font_family: currentFontFamily,
                text_shadow: currentTextShadow,
                text_shadow_color: currentTextShadowColor,
                text_stroke: currentTextStroke,
                text_stroke_color: currentTextStrokeColor,
                text_stroke_width: currentTextStrokeWidth,
                text_bold: currentTextBold,
                default_slide_seconds: defaultSlideSeconds,
                autoplay_loop: autoplayLoop,
                hymnal_overflow_mode: currentOverflowMode,
                hymnal_line_wrap: currentLineWrap,
            }));
        } catch {}
    }

    function normalizeStrokeWidth(val) {
        const n = Number(val);
        return (Number.isFinite(n) && n >= 1 && n <= 8) ? Math.round(n) : 2;
    }

    const savedPrefs = loadPrefs();
    let currentIndex           = 0;
    let baseFontSize           = Number(savedPrefs?.font_size) || Number(defaultConfig.font_size) || 68;
    let currentBgColor         = savedPrefs?.bg_color || defaultConfig.bg_color || '#0f172a';
    let currentTextColor       = savedPrefs?.text_color || defaultConfig.text_color || '#f8fafc';
    let currentAccentColor     = isValidHexColor(savedPrefs?.accent_color) ? savedPrefs.accent_color : (isValidHexColor(defaultConfig.accent_color) ? defaultConfig.accent_color : defaultAccentForBg(currentBgColor));
    let currentFontFamily      = (savedPrefs?.font_family && FONT_FAMILIES[savedPrefs.font_family]) ? savedPrefs.font_family : 'system';
    let currentTextShadow      = Boolean(savedPrefs?.text_shadow);
    let currentTextShadowColor = isValidHexColor(savedPrefs?.text_shadow_color) ? savedPrefs.text_shadow_color : '#000000';
    let currentTextStroke      = Boolean(savedPrefs?.text_stroke);
    let currentTextStrokeColor = isValidHexColor(savedPrefs?.text_stroke_color) ? savedPrefs.text_stroke_color : '#000000';
    let currentTextStrokeWidth = normalizeStrokeWidth(savedPrefs?.text_stroke_width);
    let currentTextBold        = savedPrefs?.text_bold !== false;
    let currentOverflowMode    = ['ajustar', 'paginar', 'scroll'].includes(savedPrefs?.hymnal_overflow_mode)
        ? savedPrefs.hymnal_overflow_mode
        : (['ajustar', 'paginar', 'scroll'].includes(defaultConfig.hymnal_overflow_mode) ? defaultConfig.hymnal_overflow_mode : 'ajustar');
    let currentLineWrap        = typeof savedPrefs?.hymnal_line_wrap === 'boolean'
        ? savedPrefs.hymnal_line_wrap
        : (defaultConfig.hymnal_line_wrap !== false);
    let defaultSlideSeconds = (Number(savedPrefs?.default_slide_seconds) >= 1 && Number(savedPrefs?.default_slide_seconds) <= 3600)
        ? Math.round(Number(savedPrefs.default_slide_seconds))
        : 8;
    let autoplayLoop        = Boolean(savedPrefs?.autoplay_loop);

    const stageContainer            = document.getElementById('stageContainer');
    const stageViewport             = document.getElementById('stageViewport');
    const stageSongMeta             = document.getElementById('stageSongMeta');
    const stageTimerBadge           = document.getElementById('stageTimerBadge');
    const stageToneBadge            = document.getElementById('stageToneBadge');
    const stageCounter              = document.getElementById('stageCounter');
    const stageLyrics               = document.getElementById('stageLyrics');
    const stageCopyrightFooter      = document.getElementById('stageCopyrightFooter');

    function buildCreditsText() {
        if (defaultConfig.show_credits === false || songMeta.es_nota) {
            return '';
        }
        const title   = String(songMeta.titulo || '').trim();
        const authors = String(songMeta.autores || '').trim();
        const parts   = [];
        if (title) parts.push(`«${title}»`);
        if (authors) parts.push(authors);

        if (songMeta.dominio_publico) {
            parts.push('Dominio público');
            return parts.join(' · ');
        }

        const copyright  = String(songMeta.copyright || '').trim();
        const ccliSong   = String(songMeta.ccli_cancion || '').trim();
        const ccliChurch = String(defaultConfig.ccli_numero || '').trim();
        if (!copyright && !ccliSong && !ccliChurch) {
            return '';
        }
        if (copyright) parts.push(copyright);
        if (ccliSong) parts.push(`CCLI #${ccliSong}`);
        if (ccliChurch) parts.push(`Utilizado con permiso · Licencia CCLI #${ccliChurch}`);
        return parts.join(' · ');
    }
    const stageAutoplayProgress     = document.getElementById('stageAutoplayProgress');
    const stageAutoplayProgressFill = document.getElementById('stageAutoplayProgressFill');
    const thumbsList                = document.getElementById('thumbsList');
    const iconFullscreen            = document.getElementById('iconFullscreen');
    const btnAutoplayToggle         = document.getElementById('btnAutoplayToggle');
    const iconAutoplay              = document.getElementById('iconAutoplay');
    const btnAutoplayLoop           = document.getElementById('btnAutoplayLoop');
    const btnRecordTimings          = document.getElementById('btnRecordTimings');
    const recordingBanner           = document.getElementById('recordingBanner');
    const recordingElapsedBadge     = document.getElementById('recordingElapsedBadge');
    const btnSaveRecording          = document.getElementById('btnSaveRecording');
    const btnCancelRecording        = document.getElementById('btnCancelRecording');
    const defaultSlideSecondsInput  = document.getElementById('defaultSlideSecondsInput');

    const bgColorPicker            = document.getElementById('bgColorPicker');
    const textColorPicker          = document.getElementById('textColorPicker');
    const accentColorPicker        = document.getElementById('accentColorPicker');
    const fontFamilySelect         = document.getElementById('fontFamilySelect');
    const fontSizeSelect           = document.getElementById('fontSizeSelect');
    const textShadowSwitch         = document.getElementById('textShadowSwitch');
    const textShadowColorPicker    = document.getElementById('textShadowColorPicker');
    const textStrokeSwitch         = document.getElementById('textStrokeSwitch');
    const textStrokeColorPicker    = document.getElementById('textStrokeColorPicker');
    const textStrokeWidthSelect    = document.getElementById('textStrokeWidthSelect');
    const textBoldSwitch           = document.getElementById('textBoldSwitch');
    const hymnalOverflowModeSelect = document.getElementById('hymnalOverflowModeSelect');
    const hymnalLineWrapSwitch     = document.getElementById('hymnalLineWrapSwitch');
    const sidebarCountEl           = document.getElementById('sidebarCount');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = String(text ?? '');
        return div.innerHTML;
    }

    function hexToRgb(hex) {
        const clean = String(hex || '').replace('#', '');
        if (clean.length !== 6) return { r: 15, g: 23, b: 42 };
        return {
            r: parseInt(clean.slice(0, 2), 16),
            g: parseInt(clean.slice(2, 4), 16),
            b: parseInt(clean.slice(4, 6), 16),
        };
    }

    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        const max = Math.max(r, g, b), min = Math.min(r, g, b);
        let h = 0, s = 0;
        const l = (max + min) / 2;
        if (max !== min) {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            switch (max) {
                case r: h = ((g - b) / d + (g < b ? 6 : 0)) * 60; break;
                case g: h = ((b - r) / d + 2) * 60; break;
                case b: h = ((r - g) / d + 4) * 60; break;
            }
        }
        return { h, s: s * 100, l: l * 100 };
    }

    function computeAccentColor(_bgHex, textHex) {
        const text    = hexToRgb(textHex);
        const textLum = (0.299 * text.r + 0.587 * text.g + 0.114 * text.b) / 255;
        const textHsl = rgbToHsl(text.r, text.g, text.b);
        const isDark  = textLum < 0.5;

        if (textHsl.s > 20) {
            const nextL = isDark
                ? Math.max(8, textHsl.l - 12)
                : Math.min(95, textHsl.l + 12);
            const nextS = Math.min(100, textHsl.s + 6);
            return `hsl(${Math.round(textHsl.h)}, ${Math.round(nextS)}%, ${Math.round(nextL)}%)`;
        }

        if (isDark) {
            if (textHsl.l <= 15) return '#1e293b';
            return `hsl(222, 20%, ${Math.round(Math.max(8, textHsl.l - 12))}%)`;
        }

        if (textHsl.l >= 94) return '#e2e8f0';
        return `hsl(210, 20%, ${Math.round(Math.min(96, textHsl.l + 12))}%)`;
    }

    function formatLyricsHtml(text) {
        const safe = escapeHtml(text);
        // Solo los slashes (/) toman el color de acento; el texto interior mantiene su color normal
        return safe.replace(/(\/+)/g, '<span class="stage-slash">$1</span>');
    }

    function isExternalProjectorOpen() {
        try {
            const ts = Number(localStorage.getItem(PROJECTOR_OPEN_KEY) || 0);
            return ts > 0 && (Date.now() - ts) < 65000;
        } catch {
            return false;
        }
    }

    function getSlideUid(idx) {
        return `song:${SONG_ID}:${idx}`;
    }

    function syncLiveHighlight(livePayload) {
        const projectorOpen = isExternalProjectorOpen();
        const liveUid = projectorOpen ? (livePayload?.slide_uid || '') : '';
        let thisSongIsLive = false;

        document.querySelectorAll('#thumbsList .hm-slide-item').forEach((el, idx) => {
            const isLive = liveUid !== '' && liveUid === getSlideUid(idx);
            el.classList.toggle('is-live', isLive);
            if (isLive) thisSongIsLive = true;
        });

        const liveStageIdx = liveUid.startsWith(`song:${SONG_ID}:`) ? Number(liveUid.split(':')[2]) : -1;
        const liveLyricIdx = (liveStageIdx >= 0 && stageSlides[liveStageIdx]?.kind === 'lyric')
            ? stageSlides[liveStageIdx].raw_lyric_idx
            : -1;
        document.querySelectorAll('#simpleViewBody .hm-simple-block[data-lyric-idx]').forEach((el) => {
            const lyricIdx = Number(el.dataset.lyricIdx);
            const isLive = liveUid !== '' && liveLyricIdx === lyricIdx;
            el.classList.toggle('is-live', isLive);
        });

        document.title = (projectorOpen && thisSongIsLive)
            ? `📽️ Proyectando · ${ORIGINAL_TITLE}`
            : ORIGINAL_TITLE;
    }

    function broadcastLiveState() {
        const item = stageSlides[currentIndex];
        if (!item) return;
        if (typeof clearProjectedVideoStateOnly === 'function') {
            clearProjectedVideoStateOnly();
        }

        const uidPrefix = `song:${SONG_ID}`;
        if (lastSavedListUid !== uidPrefix) {
            lastSavedListUid = uidPrefix;
            try {
                localStorage.setItem(SLIDES_LIST_KEY, JSON.stringify({
                    uid_prefix: uidPrefix,
                    slides_list: stageSlides,
                }));
            } catch {}
        }

        const subLabel = item.kind === 'intro'
            ? 'Portada inicial'
            : (item.kind === 'outro' ? 'Fin' : ((item.seccion || '').trim() || `Diapositiva ${currentIndex + 1}`));

        const payload = {
            type: 'SLIDE_STATE',
            timestamp: Date.now(),
            source: 'song',
            uid_prefix: uidPrefix,
            current_index: currentIndex,
            slide_uid: getSlideUid(currentIndex),
            meta: {
                title: item.titulo || songMeta.titulo,
                subtitle: subLabel,
                current: currentIndex + 1,
                total: stageSlides.length,
                can_prev: currentIndex > 0,
                can_next: currentIndex < stageSlides.length - 1,
                url: SONG_URL,
            },
            credits: buildCreditsText(),
            acordes_semitonos: chordsSemitones,
            slide: item,
            style: {
                bg_color: currentBgColor,
                text_color: currentTextColor,
                font_size: baseFontSize,
                font_family: currentFontFamily,
                accent_color: currentAccentColor,
                text_shadow: currentTextShadow,
                text_shadow_color: currentTextShadowColor,
                text_stroke: currentTextStroke,
                text_stroke_color: currentTextStrokeColor,
                text_stroke_width: currentTextStrokeWidth,
                text_bold: currentTextBold,
                overflow_mode: currentOverflowMode,
                line_wrap: currentLineWrap,
            },
        };

        try {
            localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(payload));
        } catch {}
        try { syncChannel?.postMessage(payload); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(payload);
                } else {
                    externalWindow.postMessage(payload, window.location.origin);
                }
            }
        } catch {}
        syncLiveHighlight(payload);
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: payload }));
    }

    function applyColors(shouldBroadcast = true) {
        stageContainer.style.backgroundColor = currentBgColor;
        stageContainer.style.color = currentTextColor;
        stageContainer.style.setProperty('--stage-accent', currentAccentColor);
        stageContainer.style.setProperty('--stage-text-shadow-rgb', hexToRgbTriplet(currentTextShadowColor, '0, 0, 0'));
        stageContainer.style.setProperty('--stage-text-stroke-color', currentTextStrokeColor);
        stageContainer.style.setProperty('--stage-text-stroke-width', `${currentTextStrokeWidth}px`);
        stageContainer.classList.toggle('has-text-shadow', currentTextShadow);
        stageContainer.classList.toggle('has-text-stroke', currentTextStroke);
        stageContainer.classList.toggle('is-text-normal', !currentTextBold);
        stageContainer.classList.toggle('is-no-wrap', !currentLineWrap);
        if (stageLyrics) stageLyrics.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        if (bgColorPicker) bgColorPicker.value = currentBgColor;
        if (textColorPicker) textColorPicker.value = currentTextColor;
        if (accentColorPicker) accentColorPicker.value = currentAccentColor;
        if (fontFamilySelect) fontFamilySelect.value = currentFontFamily;
        if (textShadowSwitch) textShadowSwitch.checked = currentTextShadow;
        if (textShadowColorPicker) textShadowColorPicker.value = currentTextShadowColor;
        if (textStrokeSwitch) textStrokeSwitch.checked = currentTextStroke;
        if (textStrokeColorPicker) textStrokeColorPicker.value = currentTextStrokeColor;
        if (textStrokeWidthSelect) textStrokeWidthSelect.value = String(currentTextStrokeWidth);
        if (textBoldSwitch) textBoldSwitch.checked = currentTextBold;
        if (hymnalOverflowModeSelect) hymnalOverflowModeSelect.value = currentOverflowMode;
        if (hymnalLineWrapSwitch) hymnalLineWrapSwitch.checked = currentLineWrap;
        if (shouldBroadcast) {
            broadcastLiveState();
        }
    }

    function getStageFontScale() {
        const boxWidth = stageContainer?.clientWidth || 800;
        return document.fullscreenElement
            ? Math.max(0.95, Math.min(1.8, boxWidth / 920))
            : Math.max(0.58, Math.min(1.25, boxWidth / 760));
    }

    let lyricMeasureEl = null;
    function getLyricMeasureEl() {
        if (!lyricMeasureEl) {
            lyricMeasureEl = document.createElement('div');
            lyricMeasureEl.className = 'stage-lyrics';
            lyricMeasureEl.setAttribute('aria-hidden', 'true');
            lyricMeasureEl.style.position = 'fixed';
            lyricMeasureEl.style.left = '-99999px';
            lyricMeasureEl.style.top = '0';
            lyricMeasureEl.style.visibility = 'hidden';
            lyricMeasureEl.style.pointerEvents = 'none';
            lyricMeasureEl.style.zIndex = '-1';
            lyricMeasureEl.style.margin = '0';
            document.body.appendChild(lyricMeasureEl);
        }
        return lyricMeasureEl;
    }

    function paginateLyricText(item, targetFontSize, maxW, maxH) {
        const rawText = String(item.texto || '').replace(/\r\n?/g, '\n');
        if (!rawText.trim()) return [rawText];

        const meas = getLyricMeasureEl();
        meas.style.width = `${maxW}px`;
        meas.style.maxWidth = `${maxW}px`;
        meas.style.fontSize = `${targetFontSize}px`;
        meas.style.lineHeight = '1.32';
        meas.style.fontFamily = FONT_FAMILIES[currentFontFamily] || FONT_FAMILIES.system;
        meas.style.fontWeight = currentTextBold ? '700' : '400';
        meas.style.whiteSpace = currentLineWrap ? 'pre-wrap' : 'pre';
        meas.style.wordBreak = 'normal';
        meas.style.overflowWrap = currentLineWrap ? 'break-word' : 'normal';
        meas.style.webkitTextStroke = currentTextStroke ? `${currentTextStrokeWidth}px ${currentTextStrokeColor}` : '';

        const baseSec = (item.seccion || '').trim();
        const headingSample = baseSec ? `<div class="stage-section-heading">${escapeHtml(baseSec)} (1/2)</div>` : '';

        const fitsText = (txt) => {
            meas.innerHTML = `${headingSample}<div>${formatLyricsHtml(txt)}</div>`;
            return meas.scrollHeight <= maxH;
        };

        if (fitsText(rawText)) return [rawText];

        const sourceLines = rawText.split('\n');
        const expandedLines = [];
        sourceLines.forEach((line) => {
            if (!currentLineWrap || fitsText(line)) {
                expandedLines.push(line);
                return;
            }
            const words = line.split(/(\s+)/).filter(Boolean);
            let current = '';
            for (const token of words) {
                const candidate = current + token;
                if (current && !fitsText(candidate.trimEnd())) {
                    expandedLines.push(current.trimEnd());
                    current = token.trimStart();
                } else {
                    current = candidate;
                }
            }
            if (current.trim() !== '') expandedLines.push(current.trimEnd());
        });

        const pages = [];
        let acc = [];
        for (const line of expandedLines) {
            const candidate = acc.length ? acc.concat(line).join('\n') : line;
            if (acc.length > 0 && !fitsText(candidate)) {
                pages.push(acc.join('\n'));
                acc = [line];
            } else {
                acc.push(line);
            }
        }
        if (acc.length > 0) pages.push(acc.join('\n'));
        return pages.length ? pages : [rawText];
    }

    let lastStageLayoutDim = '';
    function rebuildStageSlides(preserveLogicalPos = true) {
        const prevItem = preserveLogicalPos ? stageSlides[currentIndex] : null;
        const prevKind = prevItem?.kind || null;
        const prevRawLyricIdx = typeof prevItem?.raw_lyric_idx === 'number' ? prevItem.raw_lyric_idx : null;
        const prevSubIdx = typeof prevItem?.sub_index === 'number' ? prevItem.sub_index : 0;

        if (currentOverflowMode !== 'paginar') {
            stageSlides = rawStageSlides.map(s => ({ ...s }));
        } else {
            let maxW = 760;
            let maxH = 380;
            if (stageViewport && stageViewport.clientHeight > 40 && stageViewport.clientWidth > 40) {
                const cs   = getComputedStyle(stageViewport);
                const padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
                const padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
                maxW = Math.max(120, stageViewport.clientWidth - padX - 4);
                maxH = Math.max(80, Math.floor((stageViewport.clientHeight - padY - 4) * 0.94));
            }
            const targetSize = Math.max(18, Math.round(baseFontSize * getStageFontScale()));
            const rebuilt = [];
            rawStageSlides.forEach((item) => {
                if (item.kind !== 'lyric') {
                    rebuilt.push({ ...item });
                    return;
                }
                const chunks = paginateLyricText(item, targetSize, maxW, maxH);
                if (chunks.length <= 1) {
                    rebuilt.push({ ...item });
                } else {
                    const baseSec = (item.seccion || '').trim();
                    chunks.forEach((chunkText, subIdx) => {
                        const label = `${subIdx + 1}/${chunks.length}`;
                        rebuilt.push({
                            ...item,
                            texto: chunkText,
                            seccion: baseSec ? `${baseSec} (${label})` : `(${label})`,
                            sub_index: subIdx,
                            sub_total: chunks.length,
                            sub_page_label: label,
                        });
                    });
                }
            });
            stageSlides = rebuilt;
        }

        if (sidebarCountEl) sidebarCountEl.textContent = String(stageSlides.length);
        lastSavedListUid = '';

        if (preserveLogicalPos && prevItem) {
            if (prevKind === 'intro') {
                currentIndex = 0;
            } else if (prevKind === 'outro') {
                currentIndex = Math.max(0, stageSlides.length - 1);
            } else if (prevRawLyricIdx !== null) {
                const matches = [];
                stageSlides.forEach((s, i) => {
                    if (s.kind === 'lyric' && s.raw_lyric_idx === prevRawLyricIdx) matches.push(i);
                });
                if (matches.length > 0) {
                    currentIndex = matches[Math.min(prevSubIdx, matches.length - 1)];
                }
            }
        }
        currentIndex = Math.max(0, Math.min(currentIndex, Math.max(0, stageSlides.length - 1)));
        renderThumbs();
    }

    function fitLyricsToStage() {
        if (!stageViewport || !stageLyrics) return;
        if (stageViewport.clientHeight <= 20 || stageViewport.clientWidth <= 20) return;

        const cs        = getComputedStyle(stageViewport);
        const padX      = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
        const padY      = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
        const maxSize   = Math.round(baseFontSize * getStageFontScale());
        const minSize   = 16;
        const maxHeight = Math.max(40, stageViewport.clientHeight - padY - 4);
        const maxWidth  = Math.max(80, stageViewport.clientWidth - padX + 2);

        if (stageViewport.classList.contains('is-scrollable')) {
            stageLyrics.style.fontSize = `${Math.max(20, maxSize)}px`;
        } else {
            // Búsqueda binaria rápida (máx. ~6 mediciones en vez de bucles largos que traban el navegador)
            stageLyrics.style.fontSize = `${maxSize}px`;
            if (stageLyrics.scrollHeight > maxHeight || stageLyrics.scrollWidth > maxWidth) {
                let low = minSize;
                let high = maxSize;
                let best = minSize;
                while (low <= high) {
                    const mid = (low + high) >> 1;
                    stageLyrics.style.fontSize = `${mid}px`;
                    if (stageLyrics.scrollHeight <= maxHeight && stageLyrics.scrollWidth <= maxWidth) {
                        best = mid;
                        low = mid + 1;
                    } else {
                        high = mid - 1;
                    }
                }
                stageLyrics.style.fontSize = `${best}px`;
            }
        }

        if (fontSizeSelect) {
            const valStr = String(baseFontSize);
            if (!Array.from(fontSizeSelect.options).some(o => o.value === valStr)) {
                const opt = document.createElement('option');
                opt.value = valStr;
                opt.textContent = `${baseFontSize}px`;
                fontSizeSelect.appendChild(opt);
            }
            fontSizeSelect.value = valStr;
        }
    }

    function renderThumbs() {
        thumbsList.innerHTML = '';

        stageSlides.forEach((item, idx) => {
            const slideNum = idx + 1;
            const card = document.createElement('button');
            card.type = 'button';
            card.className = `hm-slide-item text-start w-100 ${idx === currentIndex ? 'active' : ''}`;
            card.dataset.idx = String(idx);

            if (item.kind === 'intro') {
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="fw-bold small text-primary">#${slideNum} · <i class="bi bi-play-circle me-1"></i>Inicio · Portada</span>
                        ${item.tono ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">${escapeHtml(item.tono)}</span>` : ''}
                    </div>
                    <div class="small fw-semibold text-dark text-truncate">${escapeHtml(item.titulo)}</div>
                    <div class="hm-slide-preview">${escapeHtml(item.tipo || '')}${item.autores ? ' · ' + escapeHtml(item.autores) : ''}</div>
                `;
            } else if (item.kind === 'outro') {
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-1">
                        <span class="fw-bold small text-secondary">#${slideNum} · <i class="bi bi-stop-circle me-1"></i>Final</span>
                        <span class="badge rounded-pill text-bg-light border">FIN</span>
                    </div>
                `;
            } else {
                const sectionLabel = (item.seccion || '').trim();
                const slideTone    = (item.tono || '').trim();
                const lyricIdx     = getLyricIndexFromStageIndex(idx);
                const effectiveDur = isRecording && lyricIdx !== null && recordedDurations[lyricIdx]
                    ? recordedDurations[lyricIdx]
                    : (Number(item.duracion) >= 1 ? Number(item.duracion) : null);
                const timePillHtml = effectiveDur
                    ? `<span class="badge rounded-pill ${isRecording ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-secondary-subtle text-secondary-emphasis border'} hm-slide-time-badge"><i class="bi bi-stopwatch me-1"></i>${effectiveDur}s</span>`
                    : '';
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="fw-bold small text-primary text-truncate">#${slideNum}${sectionLabel ? ' · ' + escapeHtml(sectionLabel) : ''}</span>
                        <span class="d-flex align-items-center gap-1 flex-shrink-0">
                            ${timePillHtml}
                            ${item.mix_titulo && slideTone ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">${escapeHtml(slideTone)}</span>` : ''}
                        </span>
                    </div>
                    ${item.mix_titulo ? `<div class="small fw-semibold text-dark text-truncate mb-1">${escapeHtml(item.titulo)}</div>` : ''}
                    <div class="hm-slide-preview">${escapeHtml(item.texto)}</div>
                `;
            }

            card.addEventListener('click', () => {
                currentIndex = idx;
                if (isRecording) {
                    recordingSlideStartedAt = performance.now();
                }
                updateStage();
            });
            thumbsList.appendChild(card);
        });
    }

    function updateStage(shouldBroadcast = true) {
        const item = stageSlides[currentIndex];
        if (!item) return;

        stageCounter.textContent = `${currentIndex + 1} / ${stageSlides.length}`;
        if (stageToneBadge) {
            const activeTone = (item.tono || songMeta.tono || '').trim();
            if (activeTone) {
                stageToneBadge.textContent = `Tono: ${activeTone}`;
                stageToneBadge.classList.remove('d-none');
            } else {
                stageToneBadge.textContent = '';
                stageToneBadge.classList.add('d-none');
            }
        }

        if (item.kind === 'intro') {
            stageSongMeta.textContent = item.codigo || '';

            const metaPills = [];
            if (item.tipo) metaPills.push(escapeHtml(item.tipo));
            if (item.tono) metaPills.push(`Tono: ${escapeHtml(item.tono)}`);
            if (item.numero) metaPills.push(`N° ${escapeHtml(item.numero)}`);
            if (item.pagina) metaPills.push(`Pág. ${escapeHtml(item.pagina)}`);

            stageLyrics.innerHTML = `
                <div class="stage-intro">
                    ${item.es_mix ? '<div class="stage-section-heading">MIX</div>' : ''}
                    <div class="stage-intro-title">${escapeHtml(item.titulo)}</div>
                    ${item.autores ? `<div class="stage-intro-authors">${escapeHtml(item.autores)}</div>` : ''}
                    ${metaPills.length ? `<div class="stage-intro-meta">${metaPills.map(p => `<span class="stage-meta-pill">${p}</span>`).join('')}</div>` : ''}
                </div>
            `;
        } else if (item.kind === 'outro') {
            stageSongMeta.textContent = `${item.codigo} - ${item.titulo}`;
            stageLyrics.innerHTML = `
                <div class="stage-outro">
                    <div class="stage-outro-title">FIN</div>
                    <div class="stage-outro-sub">${escapeHtml(item.titulo)}</div>
                </div>
            `;
        } else {
            stageSongMeta.textContent = `${item.codigo} - ${item.titulo}`;
            const sectionLabel = (item.seccion || '').trim();
            const headingHtml = sectionLabel
                ? `<div class="stage-section-heading">${escapeHtml(sectionLabel)}</div>`
                : '';

            stageLyrics.innerHTML = `${headingHtml}<div>${formatLyricsHtml(item.texto)}</div>`;
        }

        const isScrollableLyric = item.kind === 'lyric' && currentOverflowMode === 'scroll';
        stageViewport?.classList.toggle('is-scrollable', isScrollableLyric);
        if (stageViewport) stageViewport.scrollTop = 0;

        stageLyrics.classList.remove('hm-slide-fade');
        void stageLyrics.offsetWidth;
        stageLyrics.classList.add('hm-slide-fade');

        const btnPrev    = document.getElementById('btnPrev');
        const btnRestart = document.getElementById('btnRestart');
        const btnNext    = document.getElementById('btnNext');
        if (btnPrev) btnPrev.disabled = currentIndex === 0;
        if (btnRestart) btnRestart.disabled = currentIndex === 0;
        if (btnNext) btnNext.disabled = currentIndex === stageSlides.length - 1;

        const isDesktop = window.matchMedia && window.matchMedia('(min-width: 992px)').matches;
        document.querySelectorAll('.hm-slide-item').forEach((el, idx) => {
            const isActive = idx === currentIndex;
            el.classList.toggle('active', isActive);
            if (isActive && isDesktop && thumbsList) {
                const top    = el.offsetTop;
                const bottom = top + el.offsetHeight;
                if (top < thumbsList.scrollTop) {
                    thumbsList.scrollTo({ top: Math.max(0, top - 8), behavior: 'smooth' });
                } else if (bottom > thumbsList.scrollTop + thumbsList.clientHeight) {
                    thumbsList.scrollTo({ top: bottom - thumbsList.clientHeight + 8, behavior: 'smooth' });
                }
            }
        });

        const activeRawLyricIdx = item.kind === 'lyric' ? item.raw_lyric_idx : -1;
        document.querySelectorAll('#simpleViewBody .hm-simple-block[data-lyric-idx]').forEach((el) => {
            el.classList.toggle('is-active', Number(el.dataset.lyricIdx) === activeRawLyricIdx);
        });

        if (stageCopyrightFooter) {
            const creditsText = buildCreditsText();
            if (creditsText) {
                stageCopyrightFooter.textContent = creditsText;
                stageCopyrightFooter.classList.remove('d-none');
            } else {
                stageCopyrightFooter.textContent = '';
                stageCopyrightFooter.classList.add('d-none');
            }
        }

        if (shouldBroadcast) {
            broadcastLiveState();
        } else {
            try {
                const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                syncLiveHighlight(saved);
            } catch { syncLiveHighlight(null); }
        }
        requestAnimationFrame(fitLyricsToStage);
        if (autoplayActive) {
            scheduleAutoplayForCurrentSlide();
        } else if (autoplayPaused && currentIndex !== autoplayPausedIndex) {
            stopAutoplay();
        }
    }

    function scrollActiveSimpleBlockIntoView() {
        const activeBlock = simpleViewBody?.querySelector('.hm-simple-block.is-active');
        if (activeBlock) {
            requestAnimationFrame(() => activeBlock.scrollIntoView({ behavior: 'smooth', block: 'center' }));
        }
    }

    function nextSlide() {
        if (isRecording) {
            captureCurrentRecordingSlideDuration();
            if (currentIndex < stageSlides.length - 1) {
                currentIndex++;
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
                if (stageSlides[currentIndex]?.kind === 'outro') {
                    saveRecordedTimings();
                } else {
                    recordingSlideStartedAt = performance.now();
                }
            } else {
                saveRecordedTimings();
            }
            return;
        }
        if (currentIndex < stageSlides.length - 1) {
            currentIndex++;
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            if (currentViewMode === 'simple') scrollActiveSimpleBlockIntoView();
        }
    }

    function prevSlide() {
        if (currentIndex > 0) {
            currentIndex--;
            if (isRecording) {
                recordingSlideStartedAt = performance.now();
            }
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            if (currentViewMode === 'simple') scrollActiveSimpleBlockIntoView();
        }
    }

    function restartSlide() {
        if (currentIndex !== 0) {
            currentIndex = 0;
            if (isRecording) {
                recordingSlideStartedAt = performance.now();
            }
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            if (currentViewMode === 'simple') scrollActiveSimpleBlockIntoView();
        }
    }

    function syncExternalSongFontSize(size = baseFontSize) {
        const parsed = Math.max(24, Math.min(140, Number(size) || baseFontSize));
        try { localStorage.setItem(EXT_SONG_FONT_KEY, String(parsed)); } catch {}
        try { syncChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source: 'song', font_size: parsed, timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:external-font-size', { detail: { source: 'song', font_size: parsed } }));
    }

    function applyExternalSongFontSize(nextSize) {
        const parsed = Number(nextSize || 0);
        if (parsed < 24 || parsed > 140 || parsed === baseFontSize) return;
        baseFontSize = parsed;
        savePrefs();
        if (fontSizeSelect) fontSizeSelect.value = String(baseFontSize);
        if (currentOverflowMode === 'paginar') {
            refreshPaginationAndStage();
        } else {
            fitLyricsToStage();
        }
    }

    function changeBaseFontSize(delta) {
        baseFontSize = Math.max(24, Math.min(140, baseFontSize + delta));
        savePrefs();
        syncExternalSongFontSize(baseFontSize);
        if (currentOverflowMode === 'paginar') {
            refreshPaginationAndStage();
        } else {
            fitLyricsToStage();
        }
    }

    function isSongLiveOnExternal() {
        if (!isExternalProjectorOpen()) return false;
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
            return Boolean(saved && saved.type === 'SLIDE_STATE' && saved.slide && saved.source === 'song' && saved.uid_prefix === `song:${SONG_ID}`);
        } catch {
            return false;
        }
    }

    function sendExternalScrollStep(direction) {
        const cmd = {
            type: 'SCROLL_STEP',
            direction: direction > 0 ? 1 : -1,
            cmd_id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
            timestamp: Date.now(),
        };
        try { localStorage.setItem(SCROLL_CMD_KEY, JSON.stringify(cmd)); } catch {}
        try { syncChannel?.postMessage(cmd); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(cmd);
                } else {
                    externalWindow.postMessage(cmd, window.location.origin);
                }
            }
        } catch {}
    }

    let suppressScrollSyncUntil = 0;
    let lastLocalScrollCmdId = '';
    let localScrollTargetTop = null;
    let localScrollResetTimer = null;

    function applyLocalScrollStep(direction, cmdId = '') {
        if (cmdId && cmdId === lastLocalScrollCmdId) return;
        if (cmdId) lastLocalScrollCmdId = cmdId;
        if (!stageViewport || !stageViewport.classList.contains('is-scrollable')) return;
        const maxScroll = stageViewport.scrollHeight - stageViewport.clientHeight;
        if (maxScroll <= 0) return;
        const step = Math.max(48, Math.round(stageViewport.clientHeight * 0.28));
        const base = (typeof localScrollTargetTop === 'number') ? localScrollTargetTop : stageViewport.scrollTop;
        const target = Math.max(0, Math.min(maxScroll, base + Number(direction || 0) * step));
        localScrollTargetTop = target;
        suppressScrollSyncUntil = Date.now() + 650;
        clearTimeout(localScrollResetTimer);
        localScrollResetTimer = setTimeout(() => { localScrollTargetTop = null; }, 550);
        stageViewport.scrollTo({ top: target, behavior: 'smooth' });
    }

    function broadcastScrollPosition() {
        if (!stageViewport || !stageViewport.classList.contains('is-scrollable')) return;
        if (Date.now() < suppressScrollSyncUntil) return;
        const maxScroll = stageViewport.scrollHeight - stageViewport.clientHeight;
        const ratio = maxScroll > 0 ? (stageViewport.scrollTop / maxScroll) : 0;
        try { syncChannel?.postMessage({ type: 'SCROLL_SYNC', ratio, timestamp: Date.now() }); } catch {}
    }

    function scrollStageBy(direction) {
        if (isSongLiveOnExternal()) {
            sendExternalScrollStep(direction);
            applyLocalScrollStep(direction);
            return;
        }
        applyLocalScrollStep(direction);
    }

    function openExternalProjector() {
        if (externalWindow && !externalWindow.closed) {
            externalWindow.focus();
            broadcastLiveState();
            return;
        }
        externalWindow = window.open(
            PROJECTOR_URL,
            'himnario_proyector_externo',
            'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no'
        );
        if (!externalWindow) {
            window.hmToast?.('El navegador bloqueó la ventana del proyector externo. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.', 'warning');
            return;
        }
        setTimeout(broadcastLiveState, 350);
        setTimeout(broadcastLiveState, 900);
    }

    function handleIncomingLiveState(payload) {
        if (!payload || payload.type !== 'SLIDE_STATE') return;
        // Si el dock movió esta misma canción desde otra pestaña, sincronizamos el visor local
        if (payload.from_dock && payload.uid_prefix === `song:${SONG_ID}` && typeof payload.current_index === 'number') {
            if (payload.current_index >= 0 && payload.current_index < stageSlides.length && payload.current_index !== currentIndex) {
                currentIndex = payload.current_index;
                updateStage(false);
            }
        }
        syncLiveHighlight(payload);
    }

    if (syncChannel) {
        syncChannel.onmessage = (event) => {
            if (!event.data) return;
            if (event.data.type === 'REQUEST_STATE') {
                if (isVideoProjected) return;
                let shouldAnswer = document.visibilityState === 'visible';
                if (!shouldAnswer) {
                    try {
                        const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
                        shouldAnswer = Boolean(saved && saved.uid_prefix === `song:${SONG_ID}`);
                    } catch {}
                }
                if (shouldAnswer) broadcastLiveState();
            } else if (event.data.type === 'SLIDE_STATE') {
                handleIncomingLiveState(event.data);
            } else if (event.data.type === 'SCROLL_STEP') {
                applyLocalScrollStep(event.data.direction, event.data.cmd_id || '');
            } else if (event.data.type === 'CLEAR_SCREEN') {
                if (isVideoProjected) stopProjectedVideo(false);
                syncLiveHighlight(null);
            } else if (event.data.type === 'EXTERNAL_VIDEO_STATE' && isVideoProjected) {
                isVideoPaused = Boolean(event.data.paused);
                updateProjectedVideoUi();
            } else if (event.data.type === 'EXTERNAL_FONT_SIZE' && (!event.data.source || event.data.source === 'song')) {
                const parsed = Number(event.data.font_size || localStorage.getItem(EXT_SONG_FONT_KEY) || 0);
                applyExternalSongFontSize(parsed);
            } else if (event.data.type === 'PROJECTOR_STATUS') {
                if (event.data.open === false && isVideoProjected) {
                    stopProjectedVideo(false);
                }
                try {
                    const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                    syncLiveHighlight(saved);
                } catch { syncLiveHighlight(null); }
            }
        };
    }

    window.addEventListener('himnario:live-state', (e) => handleIncomingLiveState(e.detail));
    window.addEventListener('himnario:external-font-size', (e) => {
        if (!e.detail?.source || e.detail.source === 'song') {
            applyExternalSongFontSize(Number(e.detail?.font_size || 0));
        }
    });
    window.addEventListener('himnario:scroll-step', (e) => {
        if (e.detail && e.detail.type === 'SCROLL_STEP') {
            applyLocalScrollStep(e.detail.direction, e.detail.cmd_id || '');
        }
    });
    window.addEventListener('himnario:clear-screen', () => {
        if (isVideoProjected) stopProjectedVideo(false);
        syncLiveHighlight(null);
    });
    window.addEventListener('himnario:projector-status', () => {
        if (!isExternalProjectorOpen() && isVideoProjected) {
            stopProjectedVideo(false);
        }
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
            syncLiveHighlight(saved);
        } catch { syncLiveHighlight(null); }
    });
    window.addEventListener('storage', (event) => {
        if (event.key === SCROLL_CMD_KEY && event.newValue) {
            try {
                const cmd = JSON.parse(event.newValue);
                if (cmd && cmd.type === 'SCROLL_STEP') {
                    applyLocalScrollStep(cmd.direction, cmd.cmd_id || '');
                }
            } catch {}
            return;
        }
        if (event.key === EXT_SONG_FONT_KEY && event.newValue) {
            applyExternalSongFontSize(Number(event.newValue || 0));
            return;
        }
        if (event.key === LIVE_STATE_KEY) {
            if (!event.newValue) {
                syncLiveHighlight(null);
                return;
            }
            try { handleIncomingLiveState(JSON.parse(event.newValue)); } catch {}
        } else if (event.key === PROJECTOR_OPEN_KEY) {
            if (!event.newValue && isVideoProjected) {
                stopProjectedVideo(false);
            }
            try {
                const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || '{}');
                syncLiveHighlight(saved);
            } catch { syncLiveHighlight(null); }
        } else if (event.key === EXT_VIDEO_STATE_KEY) {
            if (!event.newValue && isVideoProjected) {
                stopProjectedVideo(false);
            }
        } else if (event.key === STORAGE_KEY) {
            const updatedPrefs = loadPrefs();
            if (updatedPrefs) {
                if (isValidHexColor(updatedPrefs.bg_color)) currentBgColor = updatedPrefs.bg_color;
                if (isValidHexColor(updatedPrefs.text_color)) currentTextColor = updatedPrefs.text_color;
                if (isValidHexColor(updatedPrefs.accent_color)) currentAccentColor = updatedPrefs.accent_color;
                if (updatedPrefs.font_family && FONT_FAMILIES[updatedPrefs.font_family]) currentFontFamily = updatedPrefs.font_family;
                currentTextShadow      = Boolean(updatedPrefs.text_shadow);
                currentTextShadowColor = isValidHexColor(updatedPrefs.text_shadow_color) ? updatedPrefs.text_shadow_color : '#000000';
                currentTextStroke      = Boolean(updatedPrefs.text_stroke);
                currentTextStrokeColor = isValidHexColor(updatedPrefs.text_stroke_color) ? updatedPrefs.text_stroke_color : '#000000';
                currentTextStrokeWidth = normalizeStrokeWidth(updatedPrefs.text_stroke_width);
                currentTextBold        = updatedPrefs.text_bold !== false;
                if (['ajustar', 'paginar', 'scroll'].includes(updatedPrefs.hymnal_overflow_mode)) {
                    currentOverflowMode = updatedPrefs.hymnal_overflow_mode;
                }
                if (typeof updatedPrefs.hymnal_line_wrap === 'boolean') {
                    currentLineWrap = updatedPrefs.hymnal_line_wrap;
                }
                applyColors(false);
                rebuildStageSlides(true);
                updateStage(false);
            }
        }
    });

    document.getElementById('btnOpenProjector')?.addEventListener('click', openExternalProjector);
    document.getElementById('btnOpenProjectorStage')?.addEventListener('click', openExternalProjector);
    document.getElementById('btnNext')?.addEventListener('click', nextSlide);
    document.getElementById('btnPrev')?.addEventListener('click', prevSlide);
    document.getElementById('btnRestart')?.addEventListener('click', restartSlide);
    document.getElementById('btnLocateCurrentSlide')?.addEventListener('click', () => {
        const activeEl = thumbsList?.querySelector('.hm-slide-item.active');
        if (!activeEl || !thumbsList) return;
        const targetTop = Math.max(0, activeEl.offsetTop - Math.round((thumbsList.clientHeight - activeEl.offsetHeight) / 2));
        thumbsList.scrollTo({ top: targetTop, behavior: 'smooth' });
    });
    stageViewport?.addEventListener('scroll', broadcastScrollPosition);

    function refreshPaginationAndStage() {
        const shouldBroadcast = currentViewMode === 'presentation' || isExternalProjectorOpen();
        rebuildStageSlides(true);
        updateStage(shouldBroadcast);
    }

    fontSizeSelect?.addEventListener('change', (e) => {
        const parsed = Number(e.target.value || 0);
        if (parsed >= 24 && parsed <= 140) {
            baseFontSize = parsed;
            savePrefs();
            syncExternalSongFontSize(baseFontSize);
            if (currentOverflowMode === 'paginar') {
                refreshPaginationAndStage();
            } else {
                fitLyricsToStage();
            }
        }
    });

    hymnalOverflowModeSelect?.addEventListener('change', (e) => {
        const next = String(e.target.value || '').trim();
        currentOverflowMode = ['ajustar', 'paginar', 'scroll'].includes(next) ? next : 'ajustar';
        savePrefs();
        applyColors(false);
        refreshPaginationAndStage();
    });

    hymnalLineWrapSwitch?.addEventListener('change', () => {
        currentLineWrap = Boolean(hymnalLineWrapSwitch.checked);
        savePrefs();
        applyColors(false);
        if (currentOverflowMode === 'paginar') {
            refreshPaginationAndStage();
        } else {
            updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    bgColorPicker?.addEventListener('input', (e) => {
        currentBgColor = e.target.value;
        applyColors();
        savePrefs();
    });

    textColorPicker?.addEventListener('input', (e) => {
        currentTextColor = e.target.value;
        applyColors();
        savePrefs();
    });

    accentColorPicker?.addEventListener('input', (e) => {
        currentAccentColor = e.target.value;
        applyColors();
        savePrefs();
    });

    fontFamilySelect?.addEventListener('change', (e) => {
        const nextFont = e.target.value;
        currentFontFamily = FONT_FAMILIES[nextFont] ? nextFont : 'system';
        savePrefs();
        if (currentOverflowMode === 'paginar') {
            applyColors(false);
            refreshPaginationAndStage();
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
            requestAnimationFrame(fitLyricsToStage);
        }
    });

    textShadowSwitch?.addEventListener('change', () => {
        currentTextShadow = Boolean(textShadowSwitch.checked);
        savePrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textShadowColorPicker?.addEventListener('input', (e) => {
        currentTextShadowColor = e.target.value;
        if (!currentTextShadow) currentTextShadow = true;
        savePrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textStrokeSwitch?.addEventListener('change', () => {
        currentTextStroke = Boolean(textStrokeSwitch.checked);
        savePrefs();
        if (currentOverflowMode === 'paginar') {
            applyColors(false);
            refreshPaginationAndStage();
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    textStrokeColorPicker?.addEventListener('input', (e) => {
        currentTextStrokeColor = e.target.value;
        if (!currentTextStroke) currentTextStroke = true;
        savePrefs();
        applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    textStrokeWidthSelect?.addEventListener('change', (e) => {
        currentTextStrokeWidth = normalizeStrokeWidth(e.target.value);
        if (!currentTextStroke) currentTextStroke = true;
        savePrefs();
        if (currentOverflowMode === 'paginar') {
            applyColors(false);
            refreshPaginationAndStage();
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    textBoldSwitch?.addEventListener('change', () => {
        currentTextBold = Boolean(textBoldSwitch.checked);
        savePrefs();
        if (currentOverflowMode === 'paginar') {
            applyColors(false);
            refreshPaginationAndStage();
        } else {
            applyColors(currentViewMode === 'presentation' || isExternalProjectorOpen());
        }
    });

    document.getElementById('btnResetStyle')?.addEventListener('click', () => {
        try {
            localStorage.removeItem(STORAGE_KEY);
            localStorage.removeItem(EXT_SONG_FONT_KEY);
        } catch {}
        currentBgColor         = defaultConfig.bg_color || '#0f172a';
        currentTextColor       = defaultConfig.text_color || '#f8fafc';
        currentAccentColor     = isValidHexColor(defaultConfig.accent_color) ? defaultConfig.accent_color : defaultAccentForBg(currentBgColor);
        currentFontFamily      = 'system';
        currentTextShadow      = false;
        currentTextShadowColor = '#000000';
        currentTextStroke      = false;
        currentTextStrokeColor = '#000000';
        currentTextStrokeWidth = 2;
        currentTextBold        = true;
        currentOverflowMode    = ['ajustar', 'paginar', 'scroll'].includes(defaultConfig.hymnal_overflow_mode) ? defaultConfig.hymnal_overflow_mode : 'ajustar';
        currentLineWrap        = defaultConfig.hymnal_line_wrap !== false;
        baseFontSize        = Number(defaultConfig.font_size) || 68;
        try { syncChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source: 'song', font_size: baseFontSize, timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:external-font-size', { detail: { source: 'song', font_size: baseFontSize } }));
        defaultSlideSeconds = 8;
        autoplayLoop        = false;
        syncAutoplayUi();
        applyColors(false);
        rebuildStageSlides(true);
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
    });

    document.getElementById('btnFullscreen')?.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            stageContainer.requestFullscreen().catch(() => {});
        } else {
            document.exitFullscreen();
        }
    });

    document.addEventListener('fullscreenchange', () => {
        const isFs = Boolean(document.fullscreenElement);
        if (iconFullscreen) {
            iconFullscreen.className = isFs ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        }
        requestAnimationFrame(() => {
            if (currentOverflowMode === 'paginar') {
                refreshPaginationAndStage();
            } else {
                fitLyricsToStage();
            }
        });
    });

    // Navegación por teclado configurable desde Controles por Teclado (sin interferir con atajos nativos de Windows/macOS)
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (document.fullscreenElement) return;
            if (document.querySelector('.modal.show, .dropdown-menu.show')) return;
            if (isRecording) {
                e.preventDefault();
                cancelRecording();
                return;
            }
            if (typeof isSongVideoPipOpen === 'function' && isSongVideoPipOpen()) {
                e.preventDefault();
                closeSongVideoPip();
                return;
            }
            e.preventDefault();
            window.location.href = BACK_URL;
            return;
        }

        if (e.ctrlKey || e.metaKey || e.altKey) return;
        const shortcuts = window.hmShortcuts;
        if (shortcuts ? shortcuts.isEditableTarget(e.target) : ['input', 'textarea', 'select'].includes(((e.target && e.target.tagName) || '').toLowerCase())) return;
        if (document.querySelector('.modal.show')) return;

        const isPresentation = currentViewMode === 'presentation';
        const externalOpen   = isExternalProjectorOpen();
        const isSpace        = e.key === ' ' || e.code === 'Space';
        const match          = (action) => shortcuts && shortcuts.matches(e, action);

        if (isRecording && isSpace && isPresentation) {
            e.preventDefault();
            nextSlide();
            return;
        }

        if (match('slides.autoplay') && isPresentation && !isRecording) {
            e.preventDefault();
            toggleAutoplay();
        } else if (match('slides.next') || ((isPresentation || externalOpen) && e.key === 'PageDown')) {
            e.preventDefault();
            nextSlide();
        } else if (match('slides.prev') || ((isPresentation || externalOpen) && e.key === 'PageUp')) {
            e.preventDefault();
            prevSlide();
        } else if (match('slides.restart')) {
            e.preventDefault();
            document.getElementById('btnRestart')?.click();
        } else if ((match('slides.scroll_down') || (!shortcuts && e.key === 'ArrowDown')) && currentOverflowMode === 'scroll' && (isPresentation || isSongLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(1);
        } else if ((match('slides.scroll_up') || (!shortcuts && e.key === 'ArrowUp')) && currentOverflowMode === 'scroll' && (isPresentation || isSongLiveOnExternal())) {
            e.preventDefault();
            scrollStageBy(-1);
        } else if (match('slides.loop') && isPresentation) {
            e.preventDefault();
            document.getElementById('btnAutoplayLoop')?.click();
        } else if (match('slides.video_toggle')) {
            e.preventDefault();
            openSongVideoPip();
        } else if (match('slides.audio_toggle')) {
            if (toggleSongMediaPlayback()) {
                e.preventDefault();
            }
        } else if (match('slides.copy')) {
            e.preventDefault();
            document.getElementById('btnCopyCurrentSlide')?.click();
        } else if (match('slides.external')) {
            e.preventDefault();
            document.getElementById('btnOpenProjectorStage')?.click();
        } else if (match('slides.fullscreen') && isPresentation) {
            e.preventDefault();
            document.getElementById('btnFullscreen')?.click();
        } else if (match('slides.toggle_mode')) {
            e.preventDefault();
            (isPresentation ? document.getElementById('btnModeSimple') : document.getElementById('btnModePresentation'))?.click();
        }
    });

    // Navegación por gestos táctiles (deslizar izquierda/derecha en el visor en móvil)
    let touchStartX = 0;
    let touchStartY = 0;
    stageContainer?.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1) return;
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });
    stageContainer?.addEventListener('touchend', (e) => {
        if (e.changedTouches.length !== 1) return;
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = e.changedTouches[0].clientY - touchStartY;
        if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy) * 1.2) {
            if (dx < 0) nextSlide();
            else prevSlide();
        }
    }, { passive: true });

    let resizePaginateTimer = null;
    function handleStageResize() {
        if (currentOverflowMode === 'paginar' && stageViewport) {
            const dim = `${stageViewport.clientWidth}x${stageViewport.clientHeight}`;
            if (dim !== lastStageLayoutDim && stageViewport.clientWidth > 40 && stageViewport.clientHeight > 40) {
                lastStageLayoutDim = dim;
                clearTimeout(resizePaginateTimer);
                resizePaginateTimer = setTimeout(() => refreshPaginationAndStage(), 80);
                return;
            }
        }
        fitLyricsToStage();
    }
    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(handleStageResize);
        ro.observe(stageContainer);
    } else {
        window.addEventListener('resize', handleStageResize);
    }
    if (document.fonts) {
        document.fonts.ready.then(() => requestAnimationFrame(() => {
            if (currentOverflowMode === 'paginar') refreshPaginationAndStage();
            else fitLyricsToStage();
        }));
        document.fonts.addEventListener?.('loadingdone', () => requestAnimationFrame(() => {
            if (currentOverflowMode === 'paginar') refreshPaginationAndStage();
            else fitLyricsToStage();
        }));
    }

    async function copyToClipboard(text) {
        const content = String(text ?? '');
        if (!content) return false;
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(content);
                return true;
            } catch {
                // Fallback si falla la API moderna
            }
        }
        const ta = document.createElement('textarea');
        ta.value = content;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch {
            ok = false;
        }
        document.body.removeChild(ta);
        return ok;
    }

    function buildFullSongText() {
        const parts = [];
        const mainHeader = songMeta.tono ? `${songMeta.titulo} (${songMeta.tono})` : songMeta.titulo;
        if (mainHeader) parts.push(mainHeader);

        let lastMixTitle = '';
        diapositivas.forEach((s) => {
            const subTitle = (s.titulo || '').trim();
            if (songMeta.es_mix && subTitle && subTitle !== lastMixTitle) {
                lastMixTitle = subTitle;
                const subHeader = s.tono ? `${subTitle} (${s.tono})` : subTitle;
                parts.push(subHeader);
            }
            const section = (s.seccion || '').trim();
            const body = (s.texto || '').trim();
            if (!body) return;
            parts.push(section ? `[${section}]\n${body}` : body);
        });

        return parts.join('\n\n');
    }

    function buildCurrentSlideText() {
        const item = stageSlides[currentIndex];
        if (!item) return '';

        if (item.kind === 'intro') {
            const lines = [];
            if (item.titulo) lines.push(item.titulo);
            if (item.autores) lines.push(item.autores);
            const meta = [];
            if (item.tipo) meta.push(item.tipo);
            if (item.tono) meta.push(`Tono: ${item.tono}`);
            if (item.numero) meta.push(`N° ${item.numero}`);
            if (item.pagina) meta.push(`Pág. ${item.pagina}`);
            if (meta.length) lines.push(meta.join(' · '));
            return lines.join('\n');
        }

        if (item.kind === 'outro') {
            return item.titulo ? `FIN\n${item.titulo}` : 'FIN';
        }

        const section = (item.seccion || '').trim();
        const body = (item.texto || '').trim();
        return section ? `[${section}]\n${body}` : body;
    }

    const btnCopyFullSong       = document.getElementById('btnCopyFullSong');
    const btnCopyFullSongMobile = document.getElementById('btnCopyFullSongMobile');
    let copyFullTimer = null;
    async function handleCopyFullSong() {
        const text = buildFullSongText();
        const copied = await copyToClipboard(text);
        if (!copied) return;
        if (copyFullTimer) clearTimeout(copyFullTimer);
        if (btnCopyFullSong) {
            btnCopyFullSong.innerHTML = '<i class="bi bi-check2"></i>';
            btnCopyFullSong.title = '¡Copiado!';
            btnCopyFullSong.classList.add('text-success');
        }
        if (btnCopyFullSongMobile) {
            btnCopyFullSongMobile.innerHTML = '<i class="bi bi-check2 me-2 text-success"></i>¡Copiado!';
        }
        copyFullTimer = setTimeout(() => {
            if (btnCopyFullSong) {
                btnCopyFullSong.innerHTML = '<i class="bi bi-clipboard"></i>';
                btnCopyFullSong.title = 'Copiar alabanza completa al portapapeles';
                btnCopyFullSong.classList.remove('text-success');
            }
            if (btnCopyFullSongMobile) {
                btnCopyFullSongMobile.innerHTML = '<i class="bi bi-clipboard me-2 text-secondary"></i>Copiar alabanza';
            }
        }, 1800);
    }
    btnCopyFullSong?.addEventListener('click', handleCopyFullSong);
    btnCopyFullSongMobile?.addEventListener('click', handleCopyFullSong);

    const btnCopyCurrentSlide = document.getElementById('btnCopyCurrentSlide');
    let copySlideTimer = null;
    btnCopyCurrentSlide?.addEventListener('click', async () => {
        const text = buildCurrentSlideText();
        const copied = await copyToClipboard(text);
        if (!copied) return;
        if (copySlideTimer) clearTimeout(copySlideTimer);
        btnCopyCurrentSlide.innerHTML = '<i class="bi bi-check2"></i>';
        if (window.hmShortcuts) {
            window.hmShortcuts.setElementLabel(btnCopyCurrentSlide, '¡Diapositiva copiada!');
        } else {
            btnCopyCurrentSlide.title = '¡Diapositiva copiada!';
        }
        copySlideTimer = setTimeout(() => {
            btnCopyCurrentSlide.innerHTML = '<i class="bi bi-clipboard"></i>';
            if (window.hmShortcuts) {
                window.hmShortcuts.setElementLabel(btnCopyCurrentSlide, 'Copiar diapositiva actual');
            } else {
                btnCopyCurrentSlide.title = 'Copiar diapositiva actual';
            }
        }, 1600);
    });

    document.getElementById('btnCopyJs')?.addEventListener('click', async () => {
        const code = 'window.data = ' + JSON.stringify(praiseExport, null, 4) + ';';
        const copied = await copyToClipboard(code);
        if (!copied) return;
        const btn = document.getElementById('btnCopyJs');
        const original = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check2 me-1"></i>¡Copiado!';
        setTimeout(() => btn.innerHTML = original, 1800);
    });

    function clearExternalScreenIfThisSongLive() {
        if (typeof stopProjectedVideo === 'function' && isVideoProjected) {
            stopProjectedVideo(false);
        }
        let isThisSongLive = false;
        try {
            const saved = JSON.parse(localStorage.getItem(LIVE_STATE_KEY) || 'null');
            isThisSongLive = Boolean(saved && saved.source === 'song' && saved.uid_prefix === `song:${SONG_ID}`);
        } catch {}
        if (!isThisSongLive) return;
        try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
        try { syncChannel?.postMessage({ type: 'CLEAR_SCREEN', timestamp: Date.now() }); } catch {}
    }

    const FAVORITE_URL           = <?= json_encode($baseUrl . '/songs/favorite/' . (int) $song['id'], $jsonFlags) ?>;
    const CSRF_TOKEN             = <?= json_encode(\App\Core\Csrf::token(), $jsonFlags) ?>;
    const btnToggleSlideFavorite       = document.getElementById('btnToggleSlideFavorite');
    const btnToggleSlideFavoriteMobile = document.getElementById('btnToggleSlideFavoriteMobile');
    let favToggleBusy = false;

    async function handleToggleSlideFavorite() {
        if (favToggleBusy) return;
        favToggleBusy = true;
        if (btnToggleSlideFavorite) btnToggleSlideFavorite.disabled = true;
        if (btnToggleSlideFavoriteMobile) btnToggleSlideFavoriteMobile.disabled = true;
        try {
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);

            const res = await fetch(FAVORITE_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) return;

            const isFav    = Boolean(data.is_favorite);
            const favLabel = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';

            if (btnToggleSlideFavorite) {
                btnToggleSlideFavorite.classList.toggle('is-favorite', isFav);
                btnToggleSlideFavorite.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                btnToggleSlideFavorite.title = favLabel;
                btnToggleSlideFavorite.setAttribute('aria-label', favLabel);
                const icon = btnToggleSlideFavorite.querySelector('i');
                if (icon) icon.className = isFav ? 'bi bi-heart-fill' : 'bi bi-heart';
            }
            if (btnToggleSlideFavoriteMobile) {
                btnToggleSlideFavoriteMobile.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                const mIcon = btnToggleSlideFavoriteMobile.querySelector('i');
                if (mIcon) mIcon.className = `bi ${isFav ? 'bi-heart-fill text-danger' : 'bi-heart text-secondary'} me-2`;
                const mLabel = btnToggleSlideFavoriteMobile.querySelector('.hm-fav-mobile-label');
                if (mLabel) mLabel.textContent = favLabel;
            }
        } catch {
            // Ignorar error transitorio de red
        } finally {
            favToggleBusy = false;
            if (btnToggleSlideFavorite) btnToggleSlideFavorite.disabled = false;
            if (btnToggleSlideFavoriteMobile) btnToggleSlideFavoriteMobile.disabled = false;
        }
    }
    btnToggleSlideFavorite?.addEventListener('click', handleToggleSlideFavorite);
    btnToggleSlideFavoriteMobile?.addEventListener('click', handleToggleSlideFavorite);

    // Alternar entre Vista Simple (por defecto en móvil) y Modo Presentación (por defecto en desktop)
    // Cambiar de modo nunca altera ni detiene lo que se está proyectando en la pantalla externa
    const SIMPLE_FONT_KEY      = `himnario_simple_font_size_u${CURRENT_USER_ID}`;
    const simpleViewSection    = document.getElementById('simpleViewSection');
    const projectorViewSection = document.getElementById('projectorViewSection');
    const simpleViewBody       = document.getElementById('simpleViewBody');
    const btnModeSimple        = document.getElementById('btnModeSimple');
    const btnModePresentation  = document.getElementById('btnModePresentation');
    const isMobileDefault      = Boolean(window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches);
    let currentViewMode        = isMobileDefault ? 'simple' : 'presentation';

    let simpleFontRem = 1.08;
    try {
        const savedSimple = Number(localStorage.getItem(SIMPLE_FONT_KEY) || 0);
        if (savedSimple >= 0.85 && savedSimple <= 1.8) simpleFontRem = savedSimple;
    } catch {}

    function applySimpleFontSize() {
        if (simpleViewBody) {
            simpleViewBody.style.setProperty('--hm-simple-font-size', `${simpleFontRem.toFixed(2)}rem`);
        }
    }

    // --- Motor de reproducción automática (Autoplay) y Grabación de tiempos en vivo ---
    let autoplayActive          = false;
    let autoplayPaused          = false;
    let autoplayTimerId         = null;
    let autoplayRafId           = null;
    let autoplaySlideStartedAt  = 0;
    let autoplaySlideDurationMs = 0;
    let autoplayRemainingMs     = 0;
    let autoplayPausedIndex     = -1;

    let isRecording             = false;
    let recordingSlideStartedAt = 0;
    let recordingTickId         = null;
    let recordedDurations       = {};

    function getLyricIndexFromStageIndex(stageIdx) {
        const item = stageSlides[stageIdx];
        if (!item || item.kind !== 'lyric') return null;
        if (typeof item.raw_lyric_idx === 'number') return item.raw_lyric_idx;
        return songMeta.es_nota ? stageIdx : (stageIdx - 1);
    }

    function getSlideDurationSeconds(stageIdx) {
        const item = stageSlides[stageIdx];
        if (!item) return null;
        if (item.kind === 'intro') return 5;
        if (item.kind === 'outro') return autoplayLoop ? 3 : null;
        const own = Number(item.duracion);
        if (Number.isFinite(own) && own >= 1 && own <= 3600) return Math.round(own);
        return defaultSlideSeconds;
    }

    function syncAutoplayUi() {
        if (defaultSlideSecondsInput) {
            defaultSlideSecondsInput.value = String(defaultSlideSeconds);
        }
        if (btnAutoplayLoop) {
            btnAutoplayLoop.classList.toggle('hm-circle-btn-active', autoplayLoop);
            btnAutoplayLoop.setAttribute('aria-pressed', autoplayLoop ? 'true' : 'false');
            const loopLabel = autoplayLoop ? 'Bucle activado (clic para desactivar)' : 'Repetir canción al finalizar';
            if (window.hmShortcuts) {
                window.hmShortcuts.setElementLabel(btnAutoplayLoop, loopLabel);
            } else {
                btnAutoplayLoop.title = loopLabel;
            }
        }
        if (btnAutoplayToggle) {
            btnAutoplayToggle.classList.toggle('hm-circle-btn-active', autoplayActive || autoplayPaused);
            btnAutoplayToggle.setAttribute('aria-pressed', autoplayActive ? 'true' : 'false');
            const playLabel = autoplayActive
                ? 'Pausar reproducción automática'
                : (autoplayPaused ? 'Reanudar reproducción automática' : 'Reproducción automática');
            if (window.hmShortcuts) {
                window.hmShortcuts.setElementLabel(btnAutoplayToggle, playLabel);
            } else {
                btnAutoplayToggle.title = playLabel;
            }
        }
        if (iconAutoplay) {
            iconAutoplay.className = autoplayActive ? 'bi bi-pause-fill' : 'bi bi-play-fill';
        }
    }

    function clearAutoplayTimers() {
        if (autoplayTimerId !== null) {
            clearTimeout(autoplayTimerId);
            autoplayTimerId = null;
        }
        if (autoplayRafId !== null) {
            cancelAnimationFrame(autoplayRafId);
            autoplayRafId = null;
        }
    }

    function stopAutoplay() {
        clearAutoplayTimers();
        autoplayActive      = false;
        autoplayPaused      = false;
        autoplayRemainingMs = 0;
        autoplayPausedIndex = -1;
        stageAutoplayProgress?.classList.add('d-none');
        if (stageAutoplayProgressFill) stageAutoplayProgressFill.style.width = '0%';
        if (!isRecording && stageTimerBadge) {
            stageTimerBadge.classList.add('d-none');
            stageTimerBadge.textContent = '';
        }
        syncAutoplayUi();
    }

    function pauseAutoplay() {
        if (!autoplayActive) return;
        const elapsed = performance.now() - autoplaySlideStartedAt;
        autoplayRemainingMs = Math.max(0, autoplaySlideDurationMs - elapsed);
        autoplayPausedIndex = currentIndex;
        autoplayActive      = false;
        autoplayPaused      = true;
        clearAutoplayTimers();

        if (autoplaySlideDurationMs > 0) {
            const pct       = Math.min(100, Math.max(0, (elapsed / autoplaySlideDurationMs) * 100));
            const remaining = Math.max(0, Math.ceil(autoplayRemainingMs / 1000));
            stageAutoplayProgress?.classList.remove('d-none');
            if (stageAutoplayProgressFill) {
                stageAutoplayProgressFill.style.width = `${pct.toFixed(1)}%`;
            }
            if (stageTimerBadge && !isRecording) {
                stageTimerBadge.className = 'badge bg-warning text-dark border border-light border-opacity-25 font-monospace';
                stageTimerBadge.textContent = `⏸ ${remaining}s`;
                stageTimerBadge.classList.remove('d-none');
            }
        }
        syncAutoplayUi();
    }

    function tickAutoplayProgress() {
        if (!autoplayActive || autoplaySlideDurationMs <= 0) return;
        const elapsed   = performance.now() - autoplaySlideStartedAt;
        const pct       = Math.min(100, Math.max(0, (elapsed / autoplaySlideDurationMs) * 100));
        const remaining = Math.max(0, Math.ceil((autoplaySlideDurationMs - elapsed) / 1000));
        if (stageAutoplayProgressFill) {
            stageAutoplayProgressFill.style.width = `${pct.toFixed(1)}%`;
        }
        if (stageTimerBadge && !isRecording) {
            stageTimerBadge.textContent = `${remaining}s`;
        }
        if (elapsed < autoplaySlideDurationMs) {
            autoplayRafId = requestAnimationFrame(tickAutoplayProgress);
        }
    }

    function scheduleAutoplayForCurrentSlide(resumeRemainingMs = null) {
        clearAutoplayTimers();
        if (!autoplayActive) return;

        const secs = getSlideDurationSeconds(currentIndex);
        if (!secs) {
            stopAutoplay();
            return;
        }

        const totalMs          = secs * 1000;
        const remainingMs      = (resumeRemainingMs !== null && resumeRemainingMs > 0 && resumeRemainingMs <= totalMs)
            ? resumeRemainingMs
            : totalMs;
        const alreadyElapsedMs = totalMs - remainingMs;

        autoplaySlideDurationMs = totalMs;
        autoplaySlideStartedAt  = performance.now() - alreadyElapsedMs;
        autoplayRemainingMs     = 0;
        autoplayPausedIndex     = -1;

        const initialPct       = Math.min(100, Math.max(0, (alreadyElapsedMs / totalMs) * 100));
        const initialRemaining = Math.max(0, Math.ceil(remainingMs / 1000));

        stageAutoplayProgress?.classList.remove('d-none');
        if (stageAutoplayProgressFill) stageAutoplayProgressFill.style.width = `${initialPct.toFixed(1)}%`;
        if (stageTimerBadge) {
            stageTimerBadge.className = 'badge bg-primary bg-opacity-75 border border-light border-opacity-25 font-monospace';
            stageTimerBadge.textContent = `${initialRemaining}s`;
            stageTimerBadge.classList.remove('d-none');
        }

        autoplayRafId = requestAnimationFrame(tickAutoplayProgress);
        autoplayTimerId = setTimeout(() => {
            if (!autoplayActive) return;
            if (currentIndex < stageSlides.length - 1) {
                currentIndex++;
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            } else if (autoplayLoop) {
                currentIndex = 0;
                updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
            } else {
                stopAutoplay();
            }
        }, remainingMs);
    }

    function startAutoplay() {
        if (isRecording) return;
        if (stageSlides.length <= 1) return;
        if (autoplayPaused && autoplayPausedIndex === currentIndex && autoplayRemainingMs > 0) {
            const remaining = autoplayRemainingMs;
            autoplayActive  = true;
            autoplayPaused  = false;
            syncAutoplayUi();
            scheduleAutoplayForCurrentSlide(remaining);
            return;
        }
        autoplayPaused      = false;
        autoplayRemainingMs = 0;
        autoplayPausedIndex = -1;
        if (currentIndex >= stageSlides.length - 1) {
            currentIndex = 0;
        }
        autoplayActive = true;
        syncAutoplayUi();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
    }

    function toggleAutoplay() {
        if (autoplayActive) {
            pauseAutoplay();
        } else {
            startAutoplay();
        }
    }

    function updateRecordingClockUi() {
        if (!isRecording) return;
        const elapsed = Math.max(0, Math.floor((performance.now() - recordingSlideStartedAt) / 1000));
        if (recordingElapsedBadge) {
            recordingElapsedBadge.textContent = `${elapsed}s`;
        }
        if (stageTimerBadge) {
            stageTimerBadge.className = 'badge bg-danger border border-light border-opacity-25 font-monospace';
            stageTimerBadge.textContent = `REC ${elapsed}s`;
            stageTimerBadge.classList.remove('d-none');
        }
    }

    function captureCurrentRecordingSlideDuration() {
        if (!isRecording) return;
        const lyricIdx = getLyricIndexFromStageIndex(currentIndex);
        if (lyricIdx === null) return;
        const secs = Math.max(1, Math.min(3600, Math.round((performance.now() - recordingSlideStartedAt) / 1000)));
        recordedDurations[lyricIdx] = secs;
        renderThumbs();
    }

    function stopRecordingUi() {
        if (recordingTickId !== null) {
            clearInterval(recordingTickId);
            recordingTickId = null;
        }
        isRecording = false;
        recordingBanner?.classList.add('d-none');
        btnRecordTimings?.classList.remove('hm-circle-btn-recording');
        btnRecordTimings?.setAttribute('aria-pressed', 'false');
        if (stageTimerBadge && !autoplayActive) {
            stageTimerBadge.classList.add('d-none');
            stageTimerBadge.textContent = '';
        }
    }

    function startRecording() {
        if (!CAN_EDIT) return;
        if (diapositivas.length === 0) {
            window.hmToast?.('Esta canción no tiene diapositivas para grabar.', 'warning');
            return;
        }
        stopAutoplay();
        recordedDurations = {};
        diapositivas.forEach((s, i) => {
            const existing = Number(s.duracion);
            recordedDurations[i] = (Number.isFinite(existing) && existing >= 1) ? Math.round(existing) : null;
        });

        isRecording = true;
        recordingBanner?.classList.remove('d-none');
        btnRecordTimings?.classList.add('hm-circle-btn-recording');
        btnRecordTimings?.setAttribute('aria-pressed', 'true');

        currentIndex = songMeta.es_nota ? 0 : 1;
        recordingSlideStartedAt = performance.now();
        updateStage(currentViewMode === 'presentation' || isExternalProjectorOpen());
        renderThumbs();
        updateRecordingClockUi();
        recordingTickId = setInterval(updateRecordingClockUi, 200);
    }

    function cancelRecording() {
        if (!isRecording) return;
        stopRecordingUi();
        recordedDurations = {};
        renderThumbs();
    }

    async function saveRecordedTimings() {
        if (!isRecording || !CAN_EDIT) return;
        if (stageSlides[currentIndex]?.kind === 'lyric' && (performance.now() - recordingSlideStartedAt) >= 500) {
            captureCurrentRecordingSlideDuration();
        }

        const timingsPayload = diapositivas.map((_, i) => {
            const v = recordedDurations[i];
            return (Number.isFinite(Number(v)) && Number(v) >= 1) ? Math.round(Number(v)) : null;
        });

        const origHtml = btnSaveRecording ? btnSaveRecording.innerHTML : '';
        if (btnSaveRecording) {
            btnSaveRecording.disabled = true;
            btnSaveRecording.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';
        }

        try {
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);
            formData.append('timings', JSON.stringify(timingsPayload));

            const res  = await fetch(SAVE_TIMINGS_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                window.hmToast?.(data.error || 'No se pudieron guardar los tiempos.', 'danger');
                return;
            }

            const savedDurations = Array.isArray(data.durations) ? data.durations : timingsPayload;
            savedDurations.forEach((dur, lyricIdx) => {
                const clean = (dur !== null && Number(dur) >= 1) ? Math.round(Number(dur)) : null;
                if (diapositivas[lyricIdx]) diapositivas[lyricIdx].duracion = clean;
                const stageIdx = songMeta.es_nota ? lyricIdx : (lyricIdx + 1);
                if (stageSlides[stageIdx] && stageSlides[stageIdx].kind === 'lyric') {
                    stageSlides[stageIdx].duracion = clean;
                }
            });

            stopRecordingUi();
            recordedDurations = {};
            renderThumbs();
            window.hmToast?.('Tiempos guardados correctamente. Ya puedes presionar Play.', 'success');
        } catch {
            window.hmToast?.('Error de conexión al guardar los tiempos.', 'danger');
        } finally {
            if (btnSaveRecording) {
                btnSaveRecording.disabled = false;
                btnSaveRecording.innerHTML = origHtml;
            }
        }
    }

    btnAutoplayToggle?.addEventListener('click', () => {
        toggleAutoplay();
    });

    btnAutoplayLoop?.addEventListener('click', () => {
        autoplayLoop = !autoplayLoop;
        savePrefs();
        syncAutoplayUi();
    });

    btnRecordTimings?.addEventListener('click', () => {
        if (isRecording) cancelRecording();
        else startRecording();
    });

    btnSaveRecording?.addEventListener('click', saveRecordedTimings);
    btnCancelRecording?.addEventListener('click', cancelRecording);

    defaultSlideSecondsInput?.addEventListener('change', () => {
        const val = parseInt(defaultSlideSecondsInput.value, 10);
        if (Number.isFinite(val) && val >= 1 && val <= 3600) {
            defaultSlideSeconds = val;
        } else {
            defaultSlideSeconds = 8;
        }
        defaultSlideSecondsInput.value = String(defaultSlideSeconds);
        savePrefs();
        if (autoplayActive) {
            scheduleAutoplayForCurrentSlide();
        }
    });

    function setViewMode(mode) {
        currentViewMode = mode === 'simple' ? 'simple' : 'presentation';
        const isSimple  = currentViewMode === 'simple';

        if (isSimple) {
            stopAutoplay();
            if (isRecording) cancelRecording();
        }

        simpleViewSection?.classList.toggle('d-none', !isSimple);
        projectorViewSection?.classList.toggle('d-none', isSimple);

        if (btnModeSimple) {
            btnModeSimple.classList.toggle('active', isSimple);
            btnModeSimple.setAttribute('aria-pressed', isSimple ? 'true' : 'false');
        }
        if (btnModePresentation) {
            btnModePresentation.classList.toggle('active', !isSimple);
            btnModePresentation.setAttribute('aria-pressed', !isSimple ? 'true' : 'false');
        }

        if (!isSimple) {
            requestAnimationFrame(() => {
                if (currentOverflowMode === 'paginar') {
                    rebuildStageSlides(true);
                    updateStage(false);
                } else {
                    fitLyricsToStage();
                }
            });
        }
    }

    simpleViewBody?.addEventListener('click', async (e) => {
        const copyBtn = e.target.closest('.hm-simple-copy-btn');
        if (copyBtn) {
            e.stopPropagation();
            const block = copyBtn.closest('.hm-simple-block[data-lyric-idx]');
            if (!block) return;
            const lyricIdx = Number(block.dataset.lyricIdx);
            const item = diapositivas[lyricIdx];
            if (!item) return;
            const section = (item.seccion || '').trim();
            const body    = (item.texto || '').trim();
            const text    = section ? `[${section}]\n${body}` : body;
            const copied  = await copyToClipboard(text);
            if (!copied) return;
            const origTitle = copyBtn.title;
            copyBtn.innerHTML = '<i class="bi bi-check2 text-success"></i>';
            copyBtn.title = '¡Copiado!';
            setTimeout(() => {
                copyBtn.innerHTML = '<i class="bi bi-clipboard"></i>';
                copyBtn.title = origTitle;
            }, 1500);
            return;
        }

        const block = e.target.closest('.hm-simple-block[data-lyric-idx]');
        if (!block) return;
        const lyricIdx = Number(block.dataset.lyricIdx);
        const targetStageIdx = stageSlides.findIndex(s => s.kind === 'lyric' && s.raw_lyric_idx === lyricIdx);
        if (targetStageIdx < 0) return;
        currentIndex = targetStageIdx;
        updateStage(isExternalProjectorOpen());
    });

    btnModeSimple?.addEventListener('click', () => setViewMode('simple'));
    btnModePresentation?.addEventListener('click', () => setViewMode('presentation'));

    document.getElementById('btnSimpleFontDown')?.addEventListener('click', () => {
        simpleFontRem = Math.max(0.85, Number((simpleFontRem - 0.1).toFixed(2)));
        try { localStorage.setItem(SIMPLE_FONT_KEY, String(simpleFontRem)); } catch {}
        applySimpleFontSize();
    });
    document.getElementById('btnSimpleFontUp')?.addEventListener('click', () => {
        simpleFontRem = Math.min(1.8, Number((simpleFontRem + 0.1).toFixed(2)));
        try { localStorage.setItem(SIMPLE_FONT_KEY, String(simpleFontRem)); } catch {}
        applySimpleFontSize();
    });

    // --- Reproducción flotante (PiP) y proyección de video/audio asociado a la canción ---
    let isVideoProjected = false;
    let isVideoPaused = false;
    let isPreviewIframePlaying = false;
    let selectedLocalVideoFile = null;
    let selectedLocalMediaType = '';
    let localVideoPreviewUrl = '';
    const songVideoPipEl = document.getElementById('songVideoPip');
    const songVideoPipHeader = document.getElementById('songVideoPipHeader');
    const btnToggleVideoPipSize = document.getElementById('btnToggleVideoPipSize');
    const btnCloseSongVideoPip = document.getElementById('btnCloseSongVideoPip');
    const songVideoProjectedPanel = document.getElementById('songVideoProjectedPanel');
    const songVideoProjectedIcon = document.getElementById('songVideoProjectedIcon');
    const songVideoProjectedTitle = document.getElementById('songVideoProjectedTitle');
    const songVideoPlayerWrap = document.getElementById('songVideoPlayerWrap');
    const songVideoIframe = document.getElementById('songVideoIframe');
    const songVideoEl = document.getElementById('songVideoEl');
    const songLocalAudioWrap = document.getElementById('songLocalAudioWrap');
    const songLocalAudioName = document.getElementById('songLocalAudioName');
    const songLocalAudioSize = document.getElementById('songLocalAudioSize');
    const songLocalAudioPlayer = document.getElementById('songLocalAudioPlayer');
    const songLocalAudioEl = document.getElementById('songLocalAudioEl');

    function formatLocalBytes(bytes) {
        const n = Number(bytes || 0);
        if (!Number.isFinite(n) || n <= 0) return '';
        if (n >= 1048576) return `${(n / 1048576).toFixed(1)} MB`;
        if (n >= 1024) return `${Math.round(n / 1024)} KB`;
        return `${n} B`;
    }
    const songVideoLocalBox = document.getElementById('songVideoLocalBox');
    const songVideoLocalPathRow = document.getElementById('songVideoLocalPathRow');
    const songVideoLocalPathText = document.getElementById('songVideoLocalPathText');
    const songVideoLocalFileInput = document.getElementById('songVideoLocalFileInput');
    const btnBackToSavedVideo = document.getElementById('btnBackToSavedVideo');
    const btnCopyVideoPath = document.getElementById('btnCopyVideoPath');
    const songVideoUnsupportedBox = document.getElementById('songVideoUnsupportedBox');
    const btnOpenVideoExternalLink = document.getElementById('btnOpenVideoExternalLink');
    const btnProjectVideoExternal = document.getElementById('btnProjectVideoExternal');
    const btnFocusVideoExternal = document.getElementById('btnFocusVideoExternal');
    const btnTogglePlayVideoExternal = document.getElementById('btnTogglePlayVideoExternal');
    const btnStopVideoExternal = document.getElementById('btnStopVideoExternal');
    const songVideoProjectedBadge = document.getElementById('songVideoProjectedBadge');
    const btnOpenSongVideo = document.getElementById('btnOpenSongVideo');
    const btnStageSongVideo = document.getElementById('btnStageSongVideo');

    function detectLocalMediaType(file) {
        if (!file) return '';
        const mime = String(file.type || '').toLowerCase();
        if (mime.startsWith('audio/')) return 'audio';
        if (mime.startsWith('video/')) return 'video';
        const name = String(file.name || '').toLowerCase();
        if (/\.(mp3|m4a|ogg|oga|wav|aac|flac|opus|wma)$/i.test(name)) return 'audio';
        return 'video';
    }

    function isSongVideoPipOpen() {
        return Boolean(songVideoPipEl && songVideoPipEl.classList.contains('is-open'));
    }

    function clampPipPosition() {
        if (!songVideoPipEl || !songVideoPipEl.classList.contains('is-dragged')) return;
        if (window.innerWidth <= 767) {
            songVideoPipEl.style.left = '';
            songVideoPipEl.style.top = '';
            songVideoPipEl.style.right = '';
            songVideoPipEl.style.bottom = '';
            songVideoPipEl.classList.remove('is-dragged');
            return;
        }
        const rect = songVideoPipEl.getBoundingClientRect();
        const margin = 8;
        const maxLeft = Math.max(margin, window.innerWidth - rect.width - margin);
        const maxTop = Math.max(margin, window.innerHeight - rect.height - margin);
        const nextLeft = Math.min(Math.max(margin, rect.left), maxLeft);
        const nextTop = Math.min(Math.max(margin, rect.top), maxTop);
        songVideoPipEl.style.left = `${Math.round(nextLeft)}px`;
        songVideoPipEl.style.top = `${Math.round(nextTop)}px`;
        songVideoPipEl.style.right = 'auto';
        songVideoPipEl.style.bottom = 'auto';
    }

    function parseVideoSource(rawUrl) {
        const raw = String(rawUrl || '').trim();
        if (!raw) return null;
        if (/^https?:\/\//i.test(raw)) {
            let ytId = '';
            try {
                const u = new URL(raw);
                const host = u.hostname.replace(/^www\./i, '').toLowerCase();
                if (host === 'youtu.be') {
                    ytId = u.pathname.replace(/^\//, '').split('/')[0];
                } else if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'music.youtube.com') {
                    if (u.pathname === '/watch') {
                        ytId = u.searchParams.get('v') || '';
                    } else if (u.pathname.startsWith('/shorts/') || u.pathname.startsWith('/embed/') || u.pathname.startsWith('/live/')) {
                        ytId = u.pathname.split('/')[2] || '';
                    }
                }
                if (ytId && /^[A-Za-z0-9_-]{6,20}$/.test(ytId)) {
                    const originParam = /^https?:\/\//i.test(window.location.origin)
                        ? `&origin=${encodeURIComponent(window.location.origin)}`
                        : '';
                    return {
                        kind: 'youtube',
                        mode: 'iframe',
                        embedUrl: `https://www.youtube.com/embed/${ytId}?rel=0&autoplay=1&enablejsapi=1${originParam}`,
                        previewEmbedUrl: `https://www.youtube.com/embed/${ytId}?rel=0&enablejsapi=1${originParam}`,
                        openUrl: raw,
                    };
                }
                if (host === 'vimeo.com' || host === 'player.vimeo.com') {
                    const m = u.pathname.match(/\/(?:video\/)?(\d+)/);
                    if (m && m[1]) {
                        return {
                            kind: 'vimeo',
                            mode: 'iframe',
                            embedUrl: `https://player.vimeo.com/video/${m[1]}?autoplay=1&api=1`,
                            previewEmbedUrl: `https://player.vimeo.com/video/${m[1]}?api=1`,
                            openUrl: raw,
                        };
                    }
                }
                if (/\.(mp3|m4a|wav|aac|flac|opus)(\?.*)?$/i.test(u.pathname + u.search)) {
                    return {
                        kind: 'direct_audio',
                        mode: 'audio',
                        src: raw,
                        openUrl: raw,
                    };
                }
                if (/\.(mp4|webm|ogg|mov|m4v)(\?.*)?$/i.test(u.pathname + u.search)) {
                    return {
                        kind: 'direct',
                        mode: 'video',
                        src: raw,
                        openUrl: raw,
                    };
                }
            } catch {}
            return {
                kind: 'external',
                mode: null,
                openUrl: raw,
            };
        }
        return {
            kind: 'local',
            mode: 'video',
            localPath: raw,
        };
    }

    const parsedSongVideo = parseVideoSource(songMeta.video_url || '');
    const hasSavedSongVideo = Boolean(parsedSongVideo);

    function updateProjectedVideoUi() {
        const pipOpen = isSongVideoPipOpen();
        const isActive = isVideoProjected || pipOpen;
        if (songVideoProjectedBadge) {
            songVideoProjectedBadge.className = isVideoPaused
                ? 'badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle flex-shrink-0' + (!isVideoProjected ? ' d-none' : '')
                : 'badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle flex-shrink-0' + (!isVideoProjected ? ' d-none' : '');
            songVideoProjectedBadge.innerHTML = isVideoPaused
                ? '<i class="bi bi-pause-circle me-1"></i>En pausa'
                : '<i class="bi bi-broadcast me-1"></i>Proyectando';
        }
        if (songVideoProjectedPanel) {
            songVideoProjectedPanel.classList.toggle('d-none', !isVideoProjected);
            if (songVideoProjectedIcon) {
                songVideoProjectedIcon.className = isVideoPaused
                    ? 'bi bi-pause-circle fs-2 text-warning d-block mb-1'
                    : 'bi bi-broadcast fs-2 text-success d-block mb-1';
            }
            if (songVideoProjectedTitle) {
                songVideoProjectedTitle.textContent = isVideoPaused
                    ? 'Video en pausa en la pantalla externa'
                    : 'Video proyectándose en la pantalla externa';
            }
        }
        if (isVideoProjected) {
            stopLocalVideoPreview();
            songVideoPlayerWrap?.classList.add('d-none');
            songLocalAudioWrap?.classList.add('d-none');
            songVideoLocalBox?.classList.add('d-none');
            songVideoUnsupportedBox?.classList.add('d-none');
        }
        btnFocusVideoExternal?.classList.toggle('d-none', !isVideoProjected);
        if (btnTogglePlayVideoExternal) {
            btnTogglePlayVideoExternal.classList.toggle('d-none', !isVideoProjected);
            btnTogglePlayVideoExternal.innerHTML = isVideoPaused
                ? '<i class="bi bi-play-fill me-1"></i><span>Reanudar</span>'
                : '<i class="bi bi-pause-fill me-1"></i><span>Pausar</span>';
        }
        btnStopVideoExternal?.classList.toggle('d-none', !isVideoProjected);
        const hasLocalVideo = Boolean(selectedLocalVideoFile && selectedLocalMediaType === 'video');
        const hasLocalAudio = Boolean(selectedLocalVideoFile && selectedLocalMediaType === 'audio');
        const canProject = !isVideoProjected && !hasLocalAudio && Boolean(
            hasLocalVideo
            || (parsedSongVideo && (
                parsedSongVideo.mode === 'iframe'
                || (parsedSongVideo.kind === 'direct' && parsedSongVideo.src)
            ))
        );
        btnProjectVideoExternal?.classList.toggle('d-none', !canProject);
        const showBackToSaved = Boolean(selectedLocalVideoFile && parsedSongVideo && parsedSongVideo.kind !== 'local');
        btnBackToSavedVideo?.classList.toggle('d-none', !showBackToSaved);
        if (btnOpenSongVideo) {
            btnOpenSongVideo.classList.toggle('btn-primary', isActive);
            btnOpenSongVideo.classList.toggle('btn-outline-primary', !isActive && hasSavedSongVideo);
            btnOpenSongVideo.classList.toggle('btn-outline-secondary', !isActive && !hasSavedSongVideo);
            btnOpenSongVideo.setAttribute('aria-expanded', pipOpen ? 'true' : 'false');
        }
        if (btnStageSongVideo) {
            btnStageSongVideo.classList.toggle('hm-circle-btn-active', isActive);
            btnStageSongVideo.setAttribute('aria-expanded', pipOpen ? 'true' : 'false');
        }
    }

    function clearProjectedVideoStateOnly() {
        if (!isVideoProjected) return;
        isVideoProjected = false;
        isVideoPaused = false;
        try { localStorage.removeItem(EXT_VIDEO_STATE_KEY); } catch {}
        updateProjectedVideoUi();
    }

    function stopProjectedVideo(notifyProjector = true) {
        isVideoProjected = false;
        isVideoPaused = false;
        try { localStorage.removeItem(EXT_VIDEO_STATE_KEY); } catch {}
        if (notifyProjector) {
            const stopMsg = { type: 'EXTERNAL_VIDEO_STOP', timestamp: Date.now() };
            try { syncChannel?.postMessage(stopMsg); } catch {}
            try {
                if (externalWindow && !externalWindow.closed) {
                    if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                        externalWindow.hmReceiveProjectorMessage(stopMsg);
                    } else {
                        externalWindow.postMessage(stopMsg, window.location.origin);
                    }
                }
            } catch {}
        }
        if (isSongVideoPipOpen()) {
            renderSongVideoPipContent();
        } else {
            updateProjectedVideoUi();
        }
    }

    function toggleProjectedVideoPlay() {
        if (!isVideoProjected) return;
        isVideoPaused = !isVideoPaused;
        const ctrlMsg = {
            type: 'EXTERNAL_VIDEO_CONTROL',
            action: isVideoPaused ? 'pause' : 'play',
            timestamp: Date.now(),
        };
        try { syncChannel?.postMessage(ctrlMsg); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(ctrlMsg);
                } else {
                    externalWindow.postMessage(ctrlMsg, window.location.origin);
                }
            }
        } catch {}
        updateProjectedVideoUi();
    }

    function stopLocalVideoPreview() {
        if (songVideoEl) {
            try { songVideoEl.pause(); } catch {}
            songVideoEl.removeAttribute('src');
            try { songVideoEl.load(); } catch {}
            songVideoEl.classList.add('d-none');
        }
        if (songLocalAudioEl) {
            try { songLocalAudioEl.pause(); } catch {}
            try { songLocalAudioEl.currentTime = 0; } catch {}
            songLocalAudioEl.removeAttribute('src');
        }
        songLocalAudioPlayer?.classList.remove('is-error', 'is-loading', 'is-playing');
        songLocalAudioWrap?.classList.add('d-none');
        songVideoPipEl?.classList.remove('is-audio-mode');
        if (songVideoIframe) {
            songVideoIframe.src = 'about:blank';
            songVideoIframe.classList.add('d-none');
        }
        isPreviewIframePlaying = false;
    }

    function toggleSongMediaPlayback() {
        // Si el reproductor flotante está abierto, controlar su contenido (video proyectado, audio, video local o YouTube/Vimeo)
        if (isSongVideoPipOpen()) {
            if (isVideoProjected) {
                toggleProjectedVideoPlay();
                return true;
            }
            if (songLocalAudioWrap && !songLocalAudioWrap.classList.contains('d-none') && songLocalAudioEl) {
                const pipPlayBtn = songLocalAudioPlayer?.querySelector('.hm-audio-play-btn');
                if (pipPlayBtn) {
                    pipPlayBtn.click();
                } else if (songLocalAudioEl.paused || songLocalAudioEl.ended) {
                    songLocalAudioEl.play().catch(() => {});
                } else {
                    songLocalAudioEl.pause();
                }
                return true;
            }
            if (songVideoEl && !songVideoEl.classList.contains('d-none')) {
                if (songVideoEl.paused || songVideoEl.ended) {
                    songVideoEl.play().catch(() => {});
                } else {
                    songVideoEl.pause();
                }
                return true;
            }
            if (songVideoIframe && !songVideoIframe.classList.contains('d-none') && songVideoIframe.contentWindow) {
                const cmd = isPreviewIframePlaying ? 'pause' : 'play';
                try {
                    if (parsedSongVideo?.kind === 'youtube') {
                        songVideoIframe.contentWindow.postMessage(JSON.stringify({
                            event: 'command',
                            func: cmd === 'play' ? 'playVideo' : 'pauseVideo',
                            args: [],
                        }), '*');
                    } else if (parsedSongVideo?.kind === 'vimeo') {
                        songVideoIframe.contentWindow.postMessage(JSON.stringify({ method: cmd }), '*');
                    }
                    isPreviewIframePlaying = !isPreviewIframePlaying;
                } catch {}
                return true;
            }
            return false;
        }

        // Si el reproductor flotante está cerrado pero sigue proyectando video en pantalla externa
        if (isVideoProjected) {
            toggleProjectedVideoPlay();
            return true;
        }

        // Si el reproductor flotante no está abierto, controlar el audio de referencia de la canción si existe
        const audioPlayBtn = document.getElementById('songAudioPlayer')?.closest('[data-hm-audio-player]')?.querySelector('.hm-audio-play-btn');
        if (audioPlayBtn) {
            audioPlayBtn.click();
            return true;
        }
        return false;
    }

    function showPipAudioPlayer(src, displayName, sizeBytes = 0, autoPlay = false) {
        if (!songLocalAudioEl || !songLocalAudioWrap) return;
        if (typeof window.hmInitAudioPlayers === 'function') {
            window.hmInitAudioPlayers(songLocalAudioWrap);
        }
        songLocalAudioPlayer?.classList.remove('is-error', 'is-loading');
        if (songLocalAudioName) songLocalAudioName.textContent = displayName || 'Audio';
        if (songLocalAudioSize) {
            const formatted = formatLocalBytes(sizeBytes);
            songLocalAudioSize.textContent = formatted;
            songLocalAudioSize.classList.toggle('d-none', !formatted);
        }
        songLocalAudioEl.src = src;
        try { songLocalAudioEl.load(); } catch {}
        songLocalAudioWrap.classList.remove('d-none');
        songVideoPipEl?.classList.add('is-audio-mode');
        if (autoPlay) songLocalAudioEl.play().catch(() => {});
    }

    function renderSongVideoPipContent(autoPlayLocal = false) {
        stopLocalVideoPreview();
        songVideoPlayerWrap?.classList.add('d-none');
        songLocalAudioWrap?.classList.add('d-none');
        songVideoLocalBox?.classList.add('d-none');
        songVideoLocalPathRow?.classList.add('d-none');
        songVideoUnsupportedBox?.classList.add('d-none');
        btnOpenVideoExternalLink?.classList.add('d-none');

        if (!selectedLocalVideoFile && parsedSongVideo?.openUrl && btnOpenVideoExternalLink) {
            btnOpenVideoExternalLink.href = parsedSongVideo.openUrl;
            btnOpenVideoExternalLink.classList.remove('d-none');
        }

        if (isVideoProjected) {
            updateProjectedVideoUi();
            return;
        }

        if (selectedLocalVideoFile && localVideoPreviewUrl) {
            if (selectedLocalMediaType === 'audio' && songLocalAudioEl) {
                showPipAudioPlayer(
                    localVideoPreviewUrl,
                    selectedLocalVideoFile.name || 'Audio local',
                    selectedLocalVideoFile.size || 0,
                    autoPlayLocal
                );
            } else if (songVideoEl) {
                songVideoEl.src = localVideoPreviewUrl;
                songVideoEl.classList.remove('d-none');
                songVideoPlayerWrap?.classList.remove('d-none');
                if (autoPlayLocal) songVideoEl.play().catch(() => {});
            }
            updateProjectedVideoUi();
            return;
        }

        if (!parsedSongVideo) {
            songVideoLocalBox?.classList.remove('d-none');
            updateProjectedVideoUi();
            return;
        }

        if (parsedSongVideo.mode === 'iframe' && songVideoIframe) {
            songVideoIframe.src = parsedSongVideo.previewEmbedUrl || parsedSongVideo.embedUrl;
            songVideoIframe.classList.remove('d-none');
            songVideoPlayerWrap?.classList.remove('d-none');
        } else if (parsedSongVideo.kind === 'direct' && songVideoEl) {
            songVideoEl.src = parsedSongVideo.src;
            songVideoEl.classList.remove('d-none');
            songVideoPlayerWrap?.classList.remove('d-none');
        } else if (parsedSongVideo.kind === 'direct_audio' && songLocalAudioEl) {
            let audioLabel = songMeta.titulo || 'Audio';
            try {
                const u = new URL(parsedSongVideo.src);
                audioLabel = decodeURIComponent(u.pathname.split('/').pop() || audioLabel);
            } catch {}
            showPipAudioPlayer(parsedSongVideo.src, audioLabel, 0, false);
        } else if (parsedSongVideo.kind === 'local') {
            if (songVideoLocalPathText) songVideoLocalPathText.textContent = parsedSongVideo.localPath;
            songVideoLocalPathRow?.classList.remove('d-none');
            songVideoLocalBox?.classList.remove('d-none');
        } else {
            songVideoUnsupportedBox?.classList.remove('d-none');
        }

        updateProjectedVideoUi();
    }

    function sendExternalVideoPayload(payload) {
        if (payload.mode === 'iframe' || (payload.mode === 'video' && payload.src)) {
            try {
                localStorage.setItem(EXT_VIDEO_STATE_KEY, JSON.stringify({
                    active: true,
                    mode: payload.mode,
                    provider: payload.provider || '',
                    embedUrl: payload.embedUrl || '',
                    src: payload.src || '',
                    title: payload.title || songMeta.titulo,
                    timestamp: payload.timestamp,
                }));
            } catch {}
        } else {
            try { localStorage.removeItem(EXT_VIDEO_STATE_KEY); } catch {}
        }
        try { syncChannel?.postMessage(payload); } catch {}
        try {
            if (externalWindow && !externalWindow.closed) {
                if (typeof externalWindow.hmReceiveProjectorMessage === 'function') {
                    externalWindow.hmReceiveProjectorMessage(payload);
                } else {
                    externalWindow.postMessage(payload, window.location.origin);
                }
            }
        } catch {}
    }

    function projectSongVideo() {
        const hasLocalVideo = Boolean(selectedLocalVideoFile && selectedLocalMediaType === 'video');
        if (!hasLocalVideo && !parsedSongVideo) return;
        try { document.getElementById('songAudioPlayer')?.pause(); } catch {}
        const payload = {
            type: 'EXTERNAL_VIDEO_PLAY',
            timestamp: Date.now(),
            title: songMeta.titulo,
            mode: hasLocalVideo ? 'video' : parsedSongVideo.mode,
            provider: hasLocalVideo ? 'local' : parsedSongVideo.kind,
        };
        if (hasLocalVideo) {
            payload.file = selectedLocalVideoFile;
        } else if (parsedSongVideo.mode === 'iframe') {
            payload.embedUrl = parsedSongVideo.embedUrl;
        } else if (parsedSongVideo.kind === 'direct') {
            payload.src = parsedSongVideo.src;
        } else {
            return;
        }

        // Detiene la vista previa local para evitar doble audio
        stopLocalVideoPreview();

        if (!externalWindow || externalWindow.closed) {
            if (!isExternalProjectorOpen()) {
                externalWindow = window.open(
                    PROJECTOR_URL,
                    'himnario_proyector_externo',
                    'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no'
                );
                if (!externalWindow) {
                    window.hmToast?.('El navegador bloqueó la ventana del proyector externo. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.', 'warning');
                    return;
                }
                setTimeout(() => sendExternalVideoPayload(payload), 450);
                setTimeout(() => sendExternalVideoPayload(payload), 1000);
            }
        }

        sendExternalVideoPayload(payload);
        isVideoProjected = true;
        isVideoPaused = false;
        updateProjectedVideoUi();
    }

    function openSongVideoPip() {
        if (!songVideoPipEl) return;
        if (isSongVideoPipOpen()) {
            closeSongVideoPip();
            return;
        }
        songVideoPipEl.classList.add('is-open');
        songVideoPipEl.setAttribute('aria-hidden', 'false');
        renderSongVideoPipContent();
        requestAnimationFrame(clampPipPosition);
    }

    function closeSongVideoPip() {
        if (!songVideoPipEl) return;
        songVideoPipEl.classList.remove('is-open');
        songVideoPipEl.setAttribute('aria-hidden', 'true');
        stopLocalVideoPreview();
        updateProjectedVideoUi();
    }

    function focusExternalVideoWindow() {
        if (externalWindow && !externalWindow.closed) {
            externalWindow.focus();
            return;
        }
        if (isExternalProjectorOpen()) {
            const win = window.open('', 'himnario_proyector_externo');
            if (win && !win.closed) {
                externalWindow = win;
                externalWindow.focus();
                return;
            }
        }
        projectSongVideo();
    }

    btnOpenSongVideo?.addEventListener('click', openSongVideoPip);
    btnStageSongVideo?.addEventListener('click', openSongVideoPip);
    btnCloseSongVideoPip?.addEventListener('click', closeSongVideoPip);
    btnProjectVideoExternal?.addEventListener('click', projectSongVideo);
    btnFocusVideoExternal?.addEventListener('click', focusExternalVideoWindow);
    btnTogglePlayVideoExternal?.addEventListener('click', toggleProjectedVideoPlay);
    btnStopVideoExternal?.addEventListener('click', () => stopProjectedVideo(true));

    btnToggleVideoPipSize?.addEventListener('click', () => {
        if (!songVideoPipEl) return;
        const expanded = songVideoPipEl.classList.toggle('is-expanded');
        btnToggleVideoPipSize.setAttribute('aria-pressed', expanded ? 'true' : 'false');
        btnToggleVideoPipSize.title = expanded ? 'Achicar reproductor' : 'Agrandar reproductor';
        btnToggleVideoPipSize.setAttribute('aria-label', btnToggleVideoPipSize.title);
        const icon = btnToggleVideoPipSize.querySelector('i');
        if (icon) {
            icon.className = expanded ? 'bi bi-arrows-angle-contract' : 'bi bi-arrows-angle-expand';
        }
        setTimeout(clampPipPosition, 200);
    });

    if (songVideoPipHeader && songVideoPipEl) {
        let dragState = null;
        songVideoPipHeader.addEventListener('pointerdown', (e) => {
            if (window.innerWidth <= 767 || e.button !== 0) return;
            if (e.target.closest('button, a')) return;
            const rect = songVideoPipEl.getBoundingClientRect();
            dragState = {
                pointerId: e.pointerId,
                offsetX: e.clientX - rect.left,
                offsetY: e.clientY - rect.top,
                width: rect.width,
                height: rect.height,
            };
            songVideoPipEl.classList.add('is-dragging', 'is-dragged');
            songVideoPipEl.style.left = `${Math.round(rect.left)}px`;
            songVideoPipEl.style.top = `${Math.round(rect.top)}px`;
            songVideoPipEl.style.right = 'auto';
            songVideoPipEl.style.bottom = 'auto';
            try { songVideoPipHeader.setPointerCapture(e.pointerId); } catch {}
        });
        songVideoPipHeader.addEventListener('pointermove', (e) => {
            if (!dragState || e.pointerId !== dragState.pointerId) return;
            const margin = 8;
            const maxLeft = Math.max(margin, window.innerWidth - dragState.width - margin);
            const maxTop = Math.max(margin, window.innerHeight - dragState.height - margin);
            const nextLeft = Math.min(Math.max(margin, e.clientX - dragState.offsetX), maxLeft);
            const nextTop = Math.min(Math.max(margin, e.clientY - dragState.offsetY), maxTop);
            songVideoPipEl.style.left = `${Math.round(nextLeft)}px`;
            songVideoPipEl.style.top = `${Math.round(nextTop)}px`;
        });
        const finishPipDrag = (e) => {
            if (!dragState || e.pointerId !== dragState.pointerId) return;
            songVideoPipEl.classList.remove('is-dragging');
            try { songVideoPipHeader.releasePointerCapture(e.pointerId); } catch {}
            dragState = null;
        };
        songVideoPipHeader.addEventListener('pointerup', finishPipDrag);
        songVideoPipHeader.addEventListener('pointercancel', finishPipDrag);
        window.addEventListener('resize', clampPipPosition);
    }

    btnCopyVideoPath?.addEventListener('click', async () => {
        if (!parsedSongVideo?.localPath) return;
        const ok = await copyToClipboard(parsedSongVideo.localPath);
        if (!ok) return;
        const orig = btnCopyVideoPath.innerHTML;
        btnCopyVideoPath.innerHTML = '<i class="bi bi-check2 me-1 text-success"></i>¡Copiada!';
        setTimeout(() => { btnCopyVideoPath.innerHTML = orig; }, 1600);
    });

    btnBackToSavedVideo?.addEventListener('click', () => {
        if (isVideoProjected) {
            stopProjectedVideo(true);
        }
        if (localVideoPreviewUrl) {
            try { URL.revokeObjectURL(localVideoPreviewUrl); } catch {}
            localVideoPreviewUrl = '';
        }
        selectedLocalVideoFile = null;
        selectedLocalMediaType = '';
        if (songVideoLocalFileInput) songVideoLocalFileInput.value = '';
        renderSongVideoPipContent(false);
    });

    songVideoLocalFileInput?.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0] ? e.target.files[0] : null;
        if (!file) return;
        if (isVideoProjected) {
            stopProjectedVideo(true);
        }
        if (localVideoPreviewUrl) {
            try { URL.revokeObjectURL(localVideoPreviewUrl); } catch {}
        }
        selectedLocalVideoFile = file;
        selectedLocalMediaType = detectLocalMediaType(file);
        localVideoPreviewUrl = URL.createObjectURL(file);
        if (songVideoPipEl && !isSongVideoPipOpen()) {
            songVideoPipEl.classList.add('is-open');
            songVideoPipEl.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(clampPipPosition);
        }
        renderSongVideoPipContent(true);
    });

    window.addEventListener('beforeunload', () => {
        stopAutoplay();
        if (!window.__hmSkipClearOnUnload) clearExternalScreenIfThisSongLive();
        if (localVideoPreviewUrl) {
            try { URL.revokeObjectURL(localVideoPreviewUrl); } catch {}
        }
    });
    window.addEventListener('pagehide', () => {
        stopAutoplay();
        if (!window.__hmSkipClearOnUnload) clearExternalScreenIfThisSongLive();
        if (localVideoPreviewUrl) {
            try { URL.revokeObjectURL(localVideoPreviewUrl); } catch {}
        }
    });

    // Navegación de lista de culto (guardada en BD o Selección rápida en sessionStorage)
    document.getElementById('setlistSongJump')?.addEventListener('change', (e) => {
        const targetUrl = String(e.target.value || '').trim();
        if (targetUrl) window.location.href = targetUrl;
    });

    (function initQuickQueueNavBar() {
        const barEl = document.getElementById('quickQueueNavBar');
        if (!barEl) return;
        const params = new URLSearchParams(window.location.search);
        if (params.get('queue') !== 'local') return;

        let queueData = null;
        try {
            const raw = sessionStorage.getItem('hm_quick_queue_v1');
            queueData = raw ? JSON.parse(raw) : null;
        } catch {}
        const items = Array.isArray(queueData?.items) ? queueData.items : [];
        if (items.length === 0) return;

        const currentIdx = items.findIndex((it) => String(it?.id || '') === String(SONG_ID));
        if (currentIdx === -1) return;

        const title = String(queueData.title || 'Selección rápida');
        const dateMatch = String(queueData.fecha_culto || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        const dateFmt = dateMatch ? `${dateMatch[3]}/${dateMatch[2]}/${dateMatch[1]}` : '';
        const prevItem = currentIdx > 0 ? items[currentIdx - 1] : null;
        const nextItem = currentIdx < items.length - 1 ? items[currentIdx + 1] : null;

        const prevHtml = prevItem
            ? `<a href="${SLIDES_URL_BASE}${encodeURIComponent(prevItem.id)}?queue=local" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" title="Anterior: ${escapeHtml(prevItem.title || '')}"><i class="bi bi-chevron-left"></i><span class="d-none d-md-inline">Anterior</span></a>`
            : `<button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" disabled><i class="bi bi-chevron-left"></i><span class="d-none d-md-inline">Anterior</span></button>`;
        const nextHtml = nextItem
            ? `<a href="${SLIDES_URL_BASE}${encodeURIComponent(nextItem.id)}?queue=local" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" title="Siguiente: ${escapeHtml(nextItem.title || '')}"><span class="d-none d-md-inline">Siguiente</span><i class="bi bi-chevron-right"></i></a>`
            : `<button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" disabled><span class="d-none d-md-inline">Siguiente</span><i class="bi bi-chevron-right"></i></button>`;
        const optionsHtml = items.map((it, idx) => {
            const label = `${idx + 1}. ${it.title || 'Canción'}${it.tone ? ` (${it.tone})` : ''}`;
            const href  = `${SLIDES_URL_BASE}${encodeURIComponent(it.id)}?queue=local`;
            return `<option value="${escapeHtml(href)}"${idx === currentIdx ? ' selected' : ''}>${escapeHtml(label)}</option>`;
        }).join('');

        barEl.innerHTML = `
            <div class="d-flex align-items-center gap-2 min-w-0">
                <i class="bi bi-music-note-list text-primary flex-shrink-0"></i>
                <div class="min-w-0">
                    <div class="small fw-semibold text-truncate">
                        ${escapeHtml(title)}${dateFmt ? `<span class="text-muted fw-normal"> · ${escapeHtml(dateFmt)}</span>` : ''}
                    </div>
                </div>
                <span class="badge hm-badge-count flex-shrink-0">${currentIdx + 1} / ${items.length}</span>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-auto">
                ${prevHtml}
                <select id="quickQueueSongJump" class="form-select form-select-sm hm-slides-setlist-select" aria-label="Ir a canción de la lista">${optionsHtml}</select>
                ${nextHtml}
                <a href="${escapeHtml(SONG_URL)}" class="hm-back-btn" title="Salir de la lista" aria-label="Salir de la lista"><i class="bi bi-x-lg"></i></a>
            </div>
        `;
        barEl.classList.remove('d-none');
        barEl.querySelector('#quickQueueSongJump')?.addEventListener('change', (e) => {
            const targetUrl = String(e.target.value || '').trim();
            if (targetUrl) window.location.href = targetUrl;
        });
    })();

    const btnSimpleToggleChords  = document.getElementById('btnSimpleToggleChords');
    const simpleTransposeGroup   = document.getElementById('simpleChordTransposeGroup');
    const btnChordTransposeDown  = document.getElementById('btnChordTransposeDown');
    const btnChordTransposeUp    = document.getElementById('btnChordTransposeUp');
    const btnChordTransposeReset = document.getElementById('btnChordTransposeReset');
    const chordTransposeLabel    = document.getElementById('chordTransposeLabel');

    function renderSimpleChords() {
        if (btnSimpleToggleChords) {
            btnSimpleToggleChords.classList.toggle('btn-primary', simpleShowChords);
            btnSimpleToggleChords.classList.toggle('btn-outline-secondary', !simpleShowChords);
        }
        if (simpleTransposeGroup) {
            simpleTransposeGroup.classList.toggle('d-none', !simpleShowChords);
        }
        if (chordTransposeLabel) {
            chordTransposeLabel.textContent = chordsSemitones > 0 ? `+${chordsSemitones}` : String(chordsSemitones);
        }
        if (btnChordTransposeReset) {
            btnChordTransposeReset.classList.toggle('d-none', chordsSemitones === 0);
        }

        document.querySelectorAll('#simpleViewBody .hm-simple-block').forEach((block) => {
            const lyricsEl = block.querySelector('.hm-simple-lyrics');
            if (!lyricsEl) return;
            const hasChords = block.dataset.hasChords === '1';
            const rawChords = block.dataset.rawChords || '';
            const cleanText = block.dataset.cleanText || '';
            if (hasChords && simpleShowChords && window.HMChords) {
                lyricsEl.classList.add('has-chords');
                lyricsEl.innerHTML = window.HMChords.renderHtml(rawChords, chordsSemitones);
            } else {
                lyricsEl.classList.remove('has-chords');
                const escaped = cleanText
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
                lyricsEl.innerHTML = escaped.replace(/(\/+)/g, '<span class="hm-simple-slash">$1</span>');
            }
        });
    }

    btnSimpleToggleChords?.addEventListener('click', () => {
        simpleShowChords = !simpleShowChords;
        renderSimpleChords();
    });
    btnChordTransposeDown?.addEventListener('click', () => {
        chordsSemitones = chordsSemitones <= -11 ? 0 : chordsSemitones - 1;
        renderSimpleChords();
        if (projectorOpen) broadcastLiveState();
    });
    btnChordTransposeUp?.addEventListener('click', () => {
        chordsSemitones = chordsSemitones >= 11 ? 0 : chordsSemitones + 1;
        renderSimpleChords();
        if (projectorOpen) broadcastLiveState();
    });
    btnChordTransposeReset?.addEventListener('click', () => {
        chordsSemitones = 0;
        renderSimpleChords();
        if (projectorOpen) broadcastLiveState();
    });

    renderSimpleChords();
    applySimpleFontSize();
    syncAutoplayUi();
    applyColors(false);
    setViewMode(currentViewMode);
    rebuildStageSlides(false);
    const remoteAutoProject = new URLSearchParams(window.location.search).get('remote_project') === '1';
    updateStage(currentViewMode === 'presentation' || remoteAutoProject);
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';
