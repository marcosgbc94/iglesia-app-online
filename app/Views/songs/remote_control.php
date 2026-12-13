<?php

declare(strict_types=1);

use App\Core\Csrf;

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$csrfToken = Csrf::token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Control Remoto · Proyección</title>
    <style>
        :root {
            --bg: #090d16;
            --surface: #111827;
            --surface-2: #1e293b;
            --border: rgba(148, 163, 184, 0.2);
            --text: #f8fafc;
            --muted: #94a3b8;
            --primary: #3b82f6;
            --primary-glow: rgba(59, 130, 246, 0.25);
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }
        .wrap {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            padding: 14px 14px 28px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: rgba(148, 163, 184, 0.14);
            color: var(--muted);
        }
        .status-pill.is-online {
            background: rgba(34, 197, 94, 0.16);
            color: #86efac;
        }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }
        .back-link {
            color: var(--muted);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 999px;
            border: 1px solid var(--border);
        }
        .now-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px;
        }
        .now-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
            font-weight: 700;
        }
        .now-counter {
            background: var(--surface-2);
            color: var(--text);
            padding: 2px 9px;
            border-radius: 999px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .now-title {
            font-size: 1.15rem;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 4px;
            word-break: break-word;
        }
        .now-sub {
            font-size: 0.88rem;
            color: var(--muted);
        }
        .nav-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .big-btn {
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            border-radius: 18px;
            padding: 28px 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.08s ease, background 0.15s ease;
        }
        .big-btn:active {
            transform: scale(0.97);
        }
        .big-btn-primary {
            background: linear-gradient(180deg, #2563eb, #1d4ed8);
            border-color: rgba(96, 165, 250, 0.5);
            box-shadow: 0 8px 20px var(--primary-glow);
        }
        .big-btn .arrow {
            font-size: 1.8rem;
            line-height: 1;
        }
        .big-btn:disabled {
            opacity: 0.42;
            cursor: not-allowed;
        }
        .sec-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .sec-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
        }
        .btn-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .btn-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .ctrl-btn {
            border: 1px solid var(--border);
            background: var(--surface-2);
            color: var(--text);
            border-radius: 12px;
            padding: 12px 10px;
            font-size: 0.86rem;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
        }
        .ctrl-btn:active { transform: scale(0.97); }
        .ctrl-btn-warn {
            background: rgba(245, 158, 11, 0.16);
            border-color: rgba(245, 158, 11, 0.4);
            color: #fcd34d;
        }
        .alert-form {
            display: flex;
            gap: 8px;
        }
        .alert-input {
            flex: 1;
            min-width: 0;
            border: 1px solid var(--border);
            background: #0b1120;
            color: var(--text);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 0.9rem;
        }
        .preset-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .chip {
            border: 1px solid var(--border);
            background: transparent;
            color: var(--muted);
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
        }
        .toast {
            position: fixed;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            border: 1px solid rgba(56, 189, 248, 0.45);
            color: #e0f2fe;
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 700;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease;
        }
        .toast.is-show { opacity: 1; }
        .d-none { display: none !important; }
        .mode-switch {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 6px;
        }
        .mode-btn {
            border: 1px solid transparent;
            background: transparent;
            color: var(--muted);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .mode-btn.is-active {
            background: var(--surface-2);
            border-color: rgba(96, 165, 250, 0.45);
            color: var(--text);
        }
        .search-row {
            display: flex;
            gap: 8px;
        }
        .song-results {
            display: flex;
            flex-direction: column;
            gap: 6px;
            max-height: 240px;
            overflow-y: auto;
        }
        .song-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            text-align: left;
            border: 1px solid var(--border);
            background: #0b1120;
            color: var(--text);
            border-radius: 11px;
            padding: 10px 12px;
            cursor: pointer;
        }
        .song-item:active { transform: scale(0.985); }
        .song-item-title {
            font-size: 0.9rem;
            font-weight: 700;
            line-height: 1.25;
        }
        .song-item-meta {
            font-size: 0.75rem;
            color: var(--muted);
            margin-top: 2px;
        }
        .song-item-go {
            flex-shrink: 0;
            font-size: 0.74rem;
            font-weight: 700;
            color: #93c5fd;
            background: rgba(59, 130, 246, 0.16);
            border: 1px solid rgba(59, 130, 246, 0.35);
            padding: 4px 9px;
            border-radius: 999px;
        }
        .search-empty {
            font-size: 0.82rem;
            color: var(--muted);
            text-align: center;
            padding: 10px 6px;
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <div id="remoteStatusPill" class="status-pill">
            <span class="status-dot"></span>
            <span id="remoteStatusText">Conectando...</span>
        </div>
        <a href="<?= htmlspecialchars($baseUrl . '/songs', ENT_QUOTES, 'UTF-8') ?>" class="back-link">← Himnario</a>
    </div>

    <div class="now-card">
        <div class="now-meta">
            <span id="nowSource">En espera</span>
            <span id="nowCounter" class="now-counter d-none">0 / 0</span>
        </div>
        <div id="nowTitle" class="now-title">Sin proyección activa</div>
        <div id="nowSubtitle" class="now-sub">Activa "Control remoto móvil" en la barra inferior del PC.</div>
    </div>

    <div class="mode-switch" role="group" aria-label="Cambiar sección en el PC">
        <button type="button" id="btnModeSongs" class="mode-btn is-active" data-switch-view="songs">🎵 Himnario</button>
        <button type="button" id="btnModeBible" class="mode-btn" data-switch-view="bible">📖 Biblia</button>
    </div>

    <div class="nav-grid">
        <button type="button" id="btnPrev" class="big-btn" data-action="prev">
            <span class="arrow">◀</span>
            <span>Anterior</span>
        </button>
        <button type="button" id="btnNext" class="big-btn big-btn-primary" data-action="next">
            <span class="arrow">▶</span>
            <span>Siguiente</span>
        </button>
    </div>

    <div class="sec-card">
        <div class="sec-label">Pantalla externa</div>
        <div class="btn-row">
            <button type="button" class="ctrl-btn" data-action="font_down">A −</button>
            <button type="button" class="ctrl-btn" data-action="font_up">A +</button>
            <button type="button" id="btnScreenToggle" class="ctrl-btn ctrl-btn-warn" data-action="clear">Salvapantallas</button>
        </div>
        <div id="bibleScrollRow" class="btn-row-2 d-none">
            <button type="button" class="ctrl-btn" data-action="scroll_up">▲ Subir texto</button>
            <button type="button" class="ctrl-btn" data-action="scroll_down">▼ Bajar texto</button>
        </div>
    </div>

    <div class="sec-card">
        <div class="sec-label">Buscar y proyectar canción</div>
        <div class="search-row">
            <input type="search" id="remoteSongSearch" class="alert-input" placeholder="Título, número o letra..." autocomplete="off">
            <button type="button" id="btnClearSongSearch" class="ctrl-btn d-none" style="padding: 10px 12px;">✕</button>
        </div>
        <div id="remoteSongResults" class="song-results d-none"></div>
    </div>

    <div class="sec-card">
        <div class="sec-label">Aviso privado al escenario (Retorno)</div>
        <div class="preset-chips">
            <button type="button" class="chip" data-alert-preset="Repetir coro">Repetir coro</button>
            <button type="button" class="chip" data-alert-preset="Bajar intensidad">Bajar intensidad</button>
            <button type="button" class="chip" data-alert-preset="Fin en 2 minutos">Fin en 2 min</button>
            <button type="button" class="chip" data-alert-preset="Pasar a oración">Pasar a oración</button>
            <button type="button" class="chip" data-alert-preset="">Quitar aviso</button>
        </div>
        <form id="remoteAlertForm" class="alert-form">
            <input type="text" id="remoteAlertInput" class="alert-input" maxlength="160" placeholder="Mensaje al escenario...">
            <button type="submit" class="ctrl-btn" style="padding: 10px 14px;">Enviar</button>
        </form>
    </div>
</div>

<div id="remoteToast" class="toast"></div>

<script>
(() => {
    const BASE_URL   = <?= json_encode($baseUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const CSRF_TOKEN = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const statusPill   = document.getElementById('remoteStatusPill');
    const statusText   = document.getElementById('remoteStatusText');
    const nowSource    = document.getElementById('nowSource');
    const nowCounter   = document.getElementById('nowCounter');
    const nowTitle     = document.getElementById('nowTitle');
    const nowSubtitle  = document.getElementById('nowSubtitle');
    const btnPrev      = document.getElementById('btnPrev');
    const btnNext      = document.getElementById('btnNext');
    const btnScreenTgl = document.getElementById('btnScreenToggle');
    const bibleRow     = document.getElementById('bibleScrollRow');
    const btnModeSongs = document.getElementById('btnModeSongs');
    const btnModeBible = document.getElementById('btnModeBible');
    const songSearchIn = document.getElementById('remoteSongSearch');
    const btnClearSrch = document.getElementById('btnClearSongSearch');
    const songResults  = document.getElementById('remoteSongResults');
    const alertForm    = document.getElementById('remoteAlertForm');
    const alertInput   = document.getElementById('remoteAlertInput');
    const toastEl      = document.getElementById('remoteToast');

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-show'), 1400);
    }

    async function sendCommand(action, payload = '') {
        try {
            const res = await fetch(`${BASE_URL}/control/api/command`, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ action, payload }),
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                if (navigator.vibrate) navigator.vibrate(18);
                showToast(action === 'stage_alert' ? (payload ? 'Aviso enviado' : 'Aviso quitado') : 'Comando enviado');
                setTimeout(fetchState, 500);
                setTimeout(fetchState, 1250);
            } else {
                showToast(data.error || 'Error al enviar');
            }
        } catch {
            showToast('Sin conexión');
        }
    }

    function renderState(data) {
        const connected = Boolean(data && data.host_connected);
        const st = (data && data.state) || {};

        statusPill.classList.toggle('is-online', connected);
        statusText.textContent = connected ? 'PC conectado' : 'PC en espera';

        if (!connected) {
            nowSource.textContent = 'Desconectado';
            nowCounter.classList.add('d-none');
            nowTitle.textContent = 'Esperando PC de proyección';
            nowSubtitle.textContent = 'Activa el botón de Control Remoto (📱) en la barra inferior del PC.';
            bibleRow.classList.add('d-none');
            return;
        }

        const isActive = Boolean(st.active);
        const src = String(st.source || 'idle');
        nowSource.textContent = !isActive ? 'Salvapantallas' : (src === 'bible' ? 'Biblia en vivo' : (src === 'custom' ? 'Aviso' : 'Canción en vivo'));

        if (isActive && st.current > 0 && st.total > 0) {
            nowCounter.textContent = `${st.current} / ${st.total}`;
            nowCounter.classList.remove('d-none');
        } else {
            nowCounter.classList.add('d-none');
        }

        nowTitle.textContent = isActive ? (st.title || 'Proyectando') : 'Pantalla en salvapantallas';
        nowSubtitle.textContent = isActive ? (st.subtitle || '') : (st.can_resume ? 'Toca "Reanudar" para volver a la diapositiva anterior.' : 'Busca una canción abajo o elige Himnario / Biblia.');
        btnPrev.disabled = !isActive || !st.can_prev;
        btnNext.disabled = !isActive || !st.can_next;
        if (btnScreenTgl) {
            if (!isActive && st.can_resume) {
                btnScreenTgl.dataset.action = 'resume';
                btnScreenTgl.textContent = '▶ Reanudar';
            } else {
                btnScreenTgl.dataset.action = 'clear';
                btnScreenTgl.textContent = 'Salvapantallas';
            }
        }
        const isBibleMode = (isActive && src === 'bible') || (!isActive && st.current_page === 'bible');
        btnModeSongs?.classList.toggle('is-active', !isBibleMode);
        btnModeBible?.classList.toggle('is-active', isBibleMode);
        bibleRow.classList.toggle('d-none', !isBibleMode);
    }

    async function fetchState() {
        if (document.visibilityState === 'hidden') return;
        try {
            const res = await fetch(`${BASE_URL}/control/api/state?_=${Date.now()}`, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            renderState(data);
        } catch {}
    }

    document.querySelectorAll('[data-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.action || '';
            if (action) sendCommand(action);
        });
    });

    document.querySelectorAll('[data-alert-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const text = btn.dataset.alertPreset || '';
            sendCommand('stage_alert', text);
        });
    });

    alertForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = (alertInput?.value || '').trim();
        sendCommand('stage_alert', text);
        if (alertInput) alertInput.value = '';
    });

    document.querySelectorAll('[data-switch-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.switchView || '';
            if (!target) return;
            btnModeSongs?.classList.toggle('is-active', target === 'songs');
            btnModeBible?.classList.toggle('is-active', target === 'bible');
            sendCommand('switch_view', target);
        });
    });

    function escHtml(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    let searchTimer = null;
    let searchReqSeq = 0;
    async function runSongSearch(query) {
        const q = String(query || '').trim();
        btnClearSrch?.classList.toggle('d-none', !q);
        if (!songResults) return;
        if (q.length < 1) {
            songResults.classList.add('d-none');
            songResults.innerHTML = '';
            return;
        }
        const seq = ++searchReqSeq;
        songResults.classList.remove('d-none');
        songResults.innerHTML = '<div class="search-empty">Buscando...</div>';
        try {
            const res = await fetch(`${BASE_URL}/control/api/songs?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (seq !== searchReqSeq) return;
            const data = await res.json();
            const songs = (res.ok && data.ok && Array.isArray(data.songs)) ? data.songs : [];
            if (!songs.length) {
                songResults.innerHTML = '<div class="search-empty">Sin resultados</div>';
                return;
            }
            songResults.innerHTML = songs.map((s) => {
                const parts = [
                    s.numero ? `N° ${s.numero}` : '',
                    s.tono ? `Tono: ${s.tono}` : '',
                    s.tipo || '',
                ].filter(Boolean);
                return `<button type="button" class="song-item" data-open-song-id="${Number(s.id)}">
                    <div style="min-width: 0;">
                        <div class="song-item-title">${escHtml(s.titulo)}</div>
                        ${parts.length ? `<div class="song-item-meta">${escHtml(parts.join(' · '))}</div>` : ''}
                    </div>
                    <span class="song-item-go">Proyectar</span>
                </button>`;
            }).join('');
            songResults.querySelectorAll('[data-open-song-id]').forEach((itemBtn) => {
                itemBtn.addEventListener('click', () => {
                    const sid = itemBtn.dataset.openSongId || '';
                    if (!sid) return;
                    sendCommand('open_song', sid);
                    showToast('Abriendo canción en el PC...');
                });
            });
        } catch {
            if (seq === searchReqSeq) {
                songResults.innerHTML = '<div class="search-empty">Error al buscar</div>';
            }
        }
    }

    songSearchIn?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => runSongSearch(songSearchIn.value), 250);
    });
    btnClearSrch?.addEventListener('click', () => {
        if (songSearchIn) songSearchIn.value = '';
        runSongSearch('');
        songSearchIn?.focus();
    });

    fetchState();
    setInterval(fetchState, 1500);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') fetchState();
    });
})();
</script>
</body>
</html>
