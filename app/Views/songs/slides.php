<?php
$scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl    = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isAdmin    = \App\Core\Auth::hasRole(['Administrador']);
$slidesJson = json_encode(
    $slides,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
ob_start();
?>

<!-- Encabezado y acciones -->
<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title d-flex flex-wrap align-items-center gap-2">
            <span class="hm-code-badge"><?= htmlspecialchars($song['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
            <span><?= htmlspecialchars($song['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (!empty($song['tono'])): ?>
                <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fs-6 fw-medium">
                    Tono: <?= htmlspecialchars($song['tono'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
            <?php if ($isMix): ?>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-6">MIX</span>
            <?php endif; ?>
        </h1>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($isAdmin): ?>
            <button type="button" id="btnCopyJs" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-clipboard-check me-1"></i>Copiar Array JS
            </button>
            <a href="<?= htmlspecialchars($baseUrl . '/songs/export-js/' . $song['id'], ENT_QUOTES, 'UTF-8') ?>"
               class="btn btn-success btn-sm">
                <i class="bi bi-filetype-js me-1"></i>Descargar .js
            </a>
        <?php endif; ?>
        <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>"
           class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Volver
        </a>
    </div>
</div>

<!-- Escenario / Proyector de Diapositivas -->
<div id="stageContainer" class="stage-box mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-secondary">
        <span id="stageSongMeta" class="text-truncate"></span>
        <span id="stageCounter" class="badge bg-secondary"></span>
    </div>

    <div id="stageLyrics" class="stage-lyrics"></div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top border-secondary-subtle">
        <span id="stageSection" class="badge bg-primary"></span>

        <div class="btn-group btn-group-sm">
            <button type="button" id="btnPrev" class="btn btn-outline-light" title="Anterior (Flecha Izquierda)">
                <i class="bi bi-chevron-left"></i><span class="d-none d-sm-inline ms-1">Anterior</span>
            </button>
            <button type="button" id="btnNext" class="btn btn-outline-light" title="Siguiente (Flecha Derecha)">
                <span class="d-none d-sm-inline me-1">Siguiente</span><i class="bi bi-chevron-right"></i>
            </button>
            <button type="button" id="btnFullscreen" class="btn btn-primary" title="Pantalla Completa (F)">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
        </div>
    </div>
</div>

<!-- Miniaturas de todas las diapositivas -->
<div class="row g-2 g-md-3 mb-4" id="thumbsGrid"></div>

<?php if ($isAdmin): ?>
    <!-- Previsualización del Array JS generado (solo Administrador) -->
    <div class="card">
        <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-code-slash me-2 text-success"></i>Salida Array de Objetos JS</span>
            <span class="small text-muted"><?= count($slides) ?> diapositivas generadas</span>
        </div>
        <div class="card-body p-0">
            <pre class="m-0 p-3 bg-dark text-light small" style="max-height: 280px; overflow: auto;"><code id="jsCodePreview">const diapositivas = <?= htmlspecialchars($slidesJson, ENT_QUOTES, 'UTF-8') ?>;</code></pre>
        </div>
    </div>
<?php endif; ?>

<script>
const diapositivas = <?= $slidesJson ?>;
let currentIndex = 0;

const stageContainer = document.getElementById('stageContainer');
const stageSongMeta  = document.getElementById('stageSongMeta');
const stageCounter   = document.getElementById('stageCounter');
const stageLyrics    = document.getElementById('stageLyrics');
const stageSection   = document.getElementById('stageSection');
const thumbsGrid     = document.getElementById('thumbsGrid');

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
}

function renderThumbs() {
    thumbsGrid.innerHTML = '';
    diapositivas.forEach((item, idx) => {
        const col = document.createElement('div');
        col.className = 'col-12 col-sm-6 col-md-4 col-lg-3';
        col.innerHTML = `
            <div class="card h-100 slide-thumb ${idx === currentIndex ? 'active' : ''}" data-idx="${idx}">
                <div class="card-body p-2">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span class="fw-bold">#${escapeHtml(item.slide)} · ${escapeHtml(item.seccion)}</span>
                        <span>${escapeHtml(item.tono || '')}</span>
                    </div>
                    <div class="small text-truncate fw-semibold text-primary mb-1">${escapeHtml(item.titulo)}</div>
                    <div class="small text-dark" style="white-space: pre-line; font-size: 0.78rem;">${escapeHtml(item.texto)}</div>
                </div>
            </div>
        `;
        col.querySelector('.slide-thumb').addEventListener('click', () => {
            currentIndex = idx;
            updateStage();
        });
        thumbsGrid.appendChild(col);
    });
}

function updateStage() {
    if (!diapositivas.length) {
        stageLyrics.textContent = 'Sin diapositivas para mostrar.';
        return;
    }

    const item = diapositivas[currentIndex];
    const tonoTxt = item.tono ? ` · Tono: ${item.tono}` : '';
    stageSongMeta.textContent = `${item.codigo} - ${item.titulo}${tonoTxt}`;
    stageCounter.textContent  = `${currentIndex + 1} / ${diapositivas.length}`;
    stageLyrics.textContent   = item.texto;
    stageSection.textContent  = item.seccion;

    document.querySelectorAll('.slide-thumb').forEach((el, idx) => {
        el.classList.toggle('active', idx === currentIndex);
    });
}

function nextSlide() {
    if (currentIndex < diapositivas.length - 1) {
        currentIndex++;
        updateStage();
    }
}

function prevSlide() {
    if (currentIndex > 0) {
        currentIndex--;
        updateStage();
    }
}

document.getElementById('btnNext').addEventListener('click', nextSlide);
document.getElementById('btnPrev').addEventListener('click', prevSlide);

document.getElementById('btnFullscreen').addEventListener('click', () => {
    if (!document.fullscreenElement) {
        stageContainer.requestFullscreen().catch(() => {});
    } else {
        document.exitFullscreen();
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight' || e.key === ' ') {
        e.preventDefault();
        nextSlide();
    } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        prevSlide();
    } else if (e.key.toLowerCase() === 'f') {
        document.getElementById('btnFullscreen').click();
    }
});

document.getElementById('btnCopyJs')?.addEventListener('click', async () => {
    const code = document.getElementById('jsCodePreview')?.textContent || '';
    await navigator.clipboard.writeText(code);
    const btn = document.getElementById('btnCopyJs');
    const original = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-check2 me-1"></i>¡Copiado!';
    setTimeout(() => btn.innerHTML = original, 1800);
});

renderThumbs();
updateStage();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';
