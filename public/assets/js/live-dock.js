(() => {
    const cfg = window.HM_LIVE_DOCK_CONFIG || null;
    if (!cfg) return;

    const IS_BIBLE_PAGE = Boolean(cfg.isBiblePage);
    if (!window.name || window.name === 'himnario_canciones_tab' || window.name === 'himnario_biblia_tab') {
        window.name = IS_BIBLE_PAGE ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
    }

    const CURRENT_USER_ID     = Number(cfg.userId || 0);
    const CHANNEL_NAME        = 'himnario_proyector_sync';
    const LIVE_STATE_KEY      = 'himnario_projector_live_state';
    const SLIDES_LIST_KEY     = 'himnario_projector_slides_list';
    const PROJECTOR_OPEN_KEY  = 'himnario_projector_open';
    const PREFS_STORAGE_KEY   = `himnario_projector_prefs_u${CURRENT_USER_ID}`;
    const EXT_SONG_FONT_KEY   = `himnario_external_song_font_size_u${CURRENT_USER_ID}`;
    const EXT_BIBLE_FONT_KEY  = `himnario_external_bible_font_size_u${CURRENT_USER_ID}`;
    const EXT_BG_MEDIA_KEY    = `himnario_external_bg_media_u${CURRENT_USER_ID}`;
    const EXT_SCREENSAVER_KEY = `himnario_external_screensaver_u${CURRENT_USER_ID}`;
    const SCROLL_CMD_KEY      = 'himnario_projector_scroll_cmd';
    const CLOSE_CMD_KEY       = 'himnario_projector_close_cmd';
    const STAGE_ALERT_KEY     = 'himnario_stage_alert';
    const MEDIA_CSRF_TOKEN    = String(cfg.csrfToken || '');
    const IS_CHURCH_CONTEXT   = Boolean(cfg.isChurchContext);
    const CAN_MANAGE_MEDIA    = Boolean(cfg.canManageMedia);
    const DEFAULT_SCREENSAVER = cfg.defaultScreensaver || null;
    const MEDIA_ENDPOINTS     = cfg.mediaEndpoints || {};
    const DEFAULT_EXT_FONT     = Number(cfg.defaultExtFont || 68);
    const DEFAULT_BG_COLOR     = String(cfg.defaultBgColor || '#0f172a');
    const DEFAULT_TEXT_COLOR   = String(cfg.defaultTextColor || '#f8fafc');
    const DEFAULT_ACCENT_COLOR = String(cfg.defaultAccentColor || '#fbbf24');
    const PROJECTOR_URL        = String(cfg.projectorUrl || '/proyector');
    const STAGE_URL            = String(cfg.stageUrl || '/retorno');

    const dock               = document.getElementById('hmLiveDock');
    const badgeEl            = document.getElementById('hmDockSourceBadge');
    const titleEl            = document.getElementById('hmDockTitle');
    const subtitleEl         = document.getElementById('hmDockSubtitle');
    const counterEl          = document.getElementById('hmDockCounter');
    const btnPrev            = document.getElementById('hmDockPrev');
    const btnNext            = document.getElementById('hmDockNext');
    const scrollGroup        = document.getElementById('hmDockScrollGroup');
    const divScroll          = document.getElementById('hmDockDivScroll');
    const btnScrollUp        = document.getElementById('hmDockScrollUp');
    const btnScrollDown      = document.getElementById('hmDockScrollDown');
    const fontGroup          = document.getElementById('hmDockFontGroup');
    const divFont            = document.getElementById('hmDockDivFont');
    const btnFontDown        = document.getElementById('hmDockFontDown');
    const btnFontUp          = document.getElementById('hmDockFontUp');
    const fontLabelEl        = document.getElementById('hmDockFontLabel');
    const btnNavOpenExternal = document.getElementById('hmNavOpenProjector');
    const btnNavOpenStage    = document.getElementById('hmNavOpenStage');
    const btnStageAlert      = document.getElementById('hmDockStageAlert');
    const btnClear           = document.getElementById('hmDockClear');
    const linkSource         = document.getElementById('hmDockGoSource');
    const btnOpenStage       = document.getElementById('hmDockOpenStage');
    const btnExternal        = document.getElementById('hmDockOpenExternal');
    const btnCloseExternal   = document.getElementById('hmDockCloseExternal');
    const customSlideModalEl = document.getElementById('hmCustomSlideModal');
    const customSlideForm    = document.getElementById('hmCustomSlideForm');
    const customSlideHeading = document.getElementById('hmCustomSlideHeading');
    const customSlideBody    = document.getElementById('hmCustomSlideBody');
    const stageAlertModalEl  = document.getElementById('hmStageAlertModal');
    const stageAlertForm     = document.getElementById('hmStageAlertForm');
    const stageAlertInput    = document.getElementById('hmStageAlertInput');
    const stageAlertClearBtn = document.getElementById('hmStageAlertClearBtn');
    const stageAlertActiveBx = document.getElementById('hmStageAlertActiveBox');
    const stageAlertActiveTx = document.getElementById('hmStageAlertActiveText');

    if (!dock) return;

    const dockChannel = (typeof BroadcastChannel !== 'undefined')
        ? new BroadcastChannel(CHANNEL_NAME)
        : null;

    let currentLivePayload = null;
    let projectorIsOpen    = false;

    function checkProjectorStorage() {
        try {
            const ts = Number(localStorage.getItem(PROJECTOR_OPEN_KEY) || 0);
            return ts > 0 && (Date.now() - ts) < 18000;
        } catch {
            return false;
        }
    }

    function syncNavProjectorBtn() {
        if (!btnNavOpenExternal) return;
        btnNavOpenExternal.classList.toggle('is-projector-open', projectorIsOpen);
        btnNavOpenExternal.title = projectorIsOpen
            ? 'Pantalla externa abierta · Clic para ir a ella'
            : 'Abrir pantalla externa (Salvapantallas)';
        btnNavOpenExternal.setAttribute('aria-label', projectorIsOpen ? 'Ir a pantalla externa' : 'Abrir pantalla externa');
    }

    function hideDock() {
        dock.classList.add('d-none');
        document.body.classList.remove('has-live-dock');
        syncNavProjectorBtn();
    }

    function renderDock(payload) {
        if (payload !== undefined) {
            currentLivePayload = payload;
        }
        syncNavProjectorBtn();
        if (!projectorIsOpen) {
            hideDock();
            return;
        }

        if (!currentLivePayload || currentLivePayload.type !== 'SLIDE_STATE' || !currentLivePayload.slide) {
            badgeEl.textContent    = 'SALVAPANTALLAS';
            badgeEl.className      = 'badge rounded-pill text-bg-secondary';
            titleEl.textContent    = 'Pantalla en espera';
            subtitleEl.textContent = 'Mostrando imagen de salvapantallas';
            counterEl.textContent  = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
            if (scrollGroup) {
                scrollGroup.classList.add('d-none');
                scrollGroup.classList.remove('d-flex');
            }
            if (divScroll) divScroll.classList.add('d-none');
            if (fontGroup) fontGroup.classList.add('d-none');
            if (divFont) divFont.classList.add('d-none');
            if (btnClear) btnClear.classList.add('d-none');
            if (linkSource) {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
            dock.classList.remove('d-none');
            document.body.classList.add('has-live-dock');
            return;
        }

        const source   = currentLivePayload.source || (currentLivePayload.slide.kind === 'verse' ? 'bible' : 'song');
        const meta     = currentLivePayload.meta || {};
        const slide    = currentLivePayload.slide;
        const isBible  = source === 'bible';
        const isCustom = source === 'custom';

        badgeEl.textContent = isBible ? 'BIBLIA EN VIVO' : (isCustom ? 'TEXTO EN VIVO' : 'CANCIÓN EN VIVO');
        badgeEl.className   = 'badge rounded-pill text-bg-success';

        const displayTitle = meta.title
            || slide.referencia
            || slide.titulo
            || 'Proyectando';
        const displaySub = meta.subtitle
            || (slide.seccion ? slide.seccion : (slide.subtitulo || ''));

        titleEl.textContent    = displayTitle;
        subtitleEl.textContent = displaySub;

        if (!isCustom && meta.current && meta.total) {
            counterEl.textContent = `${meta.current} / ${meta.total}`;
            btnPrev.disabled = !meta.can_prev;
            btnNext.disabled = !meta.can_next;
        } else {
            counterEl.textContent = '';
            btnPrev.disabled = true;
            btnNext.disabled = true;
        }

        if (scrollGroup) {
            scrollGroup.classList.toggle('d-none', !isBible);
            scrollGroup.classList.toggle('d-flex', isBible);
        }
        if (divScroll) divScroll.classList.toggle('d-none', !isBible);
        if (fontGroup) fontGroup.classList.remove('d-none');
        if (divFont) divFont.classList.remove('d-none');
        if (fontLabelEl) {
            fontLabelEl.textContent = `${getExternalFontSize(isBible ? 'bible' : 'song')}px`;
        }
        if (btnClear) btnClear.classList.remove('d-none');
        if (linkSource) {
            let isAlreadyOnSource = false;
            if (meta.url) {
                try {
                    const targetPath  = new URL(meta.url, window.location.origin).pathname.replace(/\/+$/, '');
                    const currentPath = window.location.pathname.replace(/\/+$/, '');
                    isAlreadyOnSource = targetPath === currentPath;
                } catch {}
            }
            if (meta.url && !isAlreadyOnSource) {
                linkSource.href = meta.url;
                const targetTab = isBible ? 'himnario_biblia_tab' : 'himnario_canciones_tab';
                if (window.name === targetTab) {
                    linkSource.removeAttribute('target');
                } else {
                    linkSource.target = targetTab;
                }
                linkSource.classList.remove('d-none');
                linkSource.classList.add('d-md-inline-flex');
            } else {
                linkSource.classList.add('d-none');
                linkSource.classList.remove('d-md-inline-flex');
            }
        }

        dock.classList.remove('d-none');
        document.body.classList.add('has-live-dock');
    }

    function clearToScreensaver() {
        currentLivePayload = null;
        try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
        try { dockChannel?.postMessage({ type: 'CLEAR_SCREEN', timestamp: Date.now() }); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        renderDock(null);
    }

    function stepLiveSlide(delta) {
        let payload = currentLivePayload;
        try {
            const raw = localStorage.getItem(LIVE_STATE_KEY);
            if (raw) payload = JSON.parse(raw);
        } catch {}

        if (!payload || typeof payload.current_index !== 'number') {
            return;
        }

        let slidesList = Array.isArray(payload.slides_list) ? payload.slides_list : null;
        if (!slidesList) {
            try {
                const storedList = JSON.parse(localStorage.getItem(SLIDES_LIST_KEY) || 'null');
                if (storedList && storedList.uid_prefix === payload.uid_prefix && Array.isArray(storedList.slides_list)) {
                    slidesList = storedList.slides_list;
                }
            } catch {}
        }
        if (!slidesList) return;

        const total   = slidesList.length;
        const nextIdx = payload.current_index + delta;
        if (nextIdx < 0 || nextIdx >= total) return;

        const nextSlide = slidesList[nextIdx];
        const isBible   = payload.source === 'bible';
        const nextUid   = isBible
            ? `${payload.uid_prefix || 'bible'}:${nextIdx}`
            : `${payload.uid_prefix || 'song'}:${nextIdx}`;

        let nextTitle = payload.meta?.title || '';
        let nextSub   = '';

        if (isBible) {
            nextTitle = nextSlide.referencia || nextTitle;
            nextSub   = `${nextSlide.version || ''}${nextSlide.subtitulo ? ' · ' + nextSlide.subtitulo : ''}`;
        } else {
            nextTitle = nextSlide.titulo || nextTitle;
            nextSub   = nextSlide.kind === 'intro'
                ? 'Portada inicial'
                : (nextSlide.kind === 'outro' ? 'Fin' : ((nextSlide.seccion || '').trim() || `Diapositiva ${nextIdx + 1}`));
        }

        const updated = {
            ...payload,
            timestamp: Date.now(),
            from_dock: true,
            current_index: nextIdx,
            slide_uid: nextUid,
            slide: nextSlide,
            meta: {
                ...(payload.meta || {}),
                title: nextTitle,
                subtitle: nextSub,
                current: nextIdx + 1,
                total: total,
                can_prev: nextIdx > 0,
                can_next: nextIdx < total - 1,
            },
        };

        currentLivePayload = updated;
        try { localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(updated)); } catch {}
        try { dockChannel?.postMessage(updated); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: updated }));
        renderDock(updated);
    }

    function getExternalFontSize(source) {
        const isBible = source === 'bible';
        const key = isBible ? EXT_BIBLE_FONT_KEY : EXT_SONG_FONT_KEY;
        const fallback = DEFAULT_EXT_FONT || 68;
        const min = isBible ? 20 : 24;
        try {
            const parsed = Number(localStorage.getItem(key) || 0);
            if (parsed >= min && parsed <= 140) return parsed;
        } catch {}
        return fallback;
    }

    function changeExternalFontSize(delta) {
        if (!currentLivePayload || !currentLivePayload.slide) return;
        const source  = (currentLivePayload.source === 'bible' || currentLivePayload.slide.kind === 'verse') ? 'bible' : 'song';
        const isBible = source === 'bible';
        const key     = isBible ? EXT_BIBLE_FONT_KEY : EXT_SONG_FONT_KEY;
        const min     = isBible ? 20 : 24;
        const next    = Math.max(min, Math.min(140, getExternalFontSize(source) + delta));
        try { localStorage.setItem(key, String(next)); } catch {}
        if (fontLabelEl) fontLabelEl.textContent = `${next}px`;
        try { dockChannel?.postMessage({ type: 'EXTERNAL_FONT_SIZE', source, font_size: next, timestamp: Date.now() }); } catch {}
    }

    function scrollExternalProjector(direction) {
        if (!currentLivePayload || !currentLivePayload.slide) return;
        const source = (currentLivePayload.source === 'bible' || currentLivePayload.slide.kind === 'verse') ? 'bible' : 'song';
        if (source !== 'bible') return;
        const cmd = {
            type: 'SCROLL_STEP',
            direction: direction > 0 ? 1 : -1,
            cmd_id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
            timestamp: Date.now(),
        };
        try { localStorage.setItem(SCROLL_CMD_KEY, JSON.stringify(cmd)); } catch {}
        try { dockChannel?.postMessage(cmd); } catch {}
    }

    btnPrev?.addEventListener('click', () => stepLiveSlide(-1));
    btnNext?.addEventListener('click', () => stepLiveSlide(1));
    btnScrollUp?.addEventListener('click', () => scrollExternalProjector(-1));
    btnScrollDown?.addEventListener('click', () => scrollExternalProjector(1));
    btnFontDown?.addEventListener('click', () => changeExternalFontSize(-4));
    btnFontUp?.addEventListener('click', () => changeExternalFontSize(4));

    function computeDockAccent(textHex) {
        const clean = String(textHex || '').replace('#', '');
        if (clean.length !== 6) return '#e2e8f0';
        const r = parseInt(clean.slice(0, 2), 16);
        const g = parseInt(clean.slice(2, 4), 16);
        const b = parseInt(clean.slice(4, 6), 16);
        const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
        const rn = r / 255, gn = g / 255, bn = b / 255;
        const max = Math.max(rn, gn, bn), min = Math.min(rn, gn, bn);
        let h = 0, s = 0;
        const l = ((max + min) / 2) * 100;
        if (max !== min) {
            const d = max - min;
            s = (l > 50 ? d / (2 - max - min) : d / (max + min)) * 100;
            if (max === rn) h = ((gn - bn) / d + (gn < bn ? 6 : 0)) * 60;
            else if (max === gn) h = ((bn - rn) / d + 2) * 60;
            else h = ((rn - gn) / d + 4) * 60;
        }
        const isDark = lum < 0.5;
        if (s > 20) {
            const nextL = isDark ? Math.max(8, l - 12) : Math.min(95, l + 12);
            return `hsl(${Math.round(h)}, ${Math.round(Math.min(100, s + 6))}%, ${Math.round(nextL)}%)`;
        }
        if (isDark) {
            return l <= 15 ? '#1e293b' : `hsl(222, 20%, ${Math.round(Math.max(8, l - 12))}%)`;
        }
        return l >= 94 ? '#e2e8f0' : `hsl(210, 20%, ${Math.round(Math.min(96, l + 12))}%)`;
    }

    function publishCustomSlide(heading, body) {
        let prefs = null;
        try { prefs = JSON.parse(localStorage.getItem(PREFS_STORAGE_KEY) || 'null'); } catch {}
        const bgColor     = prefs?.bg_color || DEFAULT_BG_COLOR || '#0f172a';
        const textColor   = prefs?.text_color || DEFAULT_TEXT_COLOR || '#f8fafc';
        const accentColor = /^#[0-9a-f]{6}$/i.test(prefs?.accent_color || '')
            ? prefs.accent_color
            : (/^#[0-9a-f]{6}$/i.test(DEFAULT_ACCENT_COLOR || '') ? DEFAULT_ACCENT_COLOR : computeDockAccent(textColor));
        const fontFamily      = prefs?.font_family || 'system';
        const textShadow      = Boolean(prefs?.text_shadow);
        const textShadowColor = /^#[0-9a-f]{6}$/i.test(prefs?.text_shadow_color || '') ? prefs.text_shadow_color : '#000000';
        const textStroke      = Boolean(prefs?.text_stroke);
        const textStrokeColor = /^#[0-9a-f]{6}$/i.test(prefs?.text_stroke_color || '') ? prefs.text_stroke_color : '#000000';
        const rawStrokeW      = Number(prefs?.text_stroke_width);
        const textStrokeWidth = (Number.isFinite(rawStrokeW) && rawStrokeW >= 1 && rawStrokeW <= 8) ? Math.round(rawStrokeW) : 2;
        const textBold        = prefs?.text_bold !== false;
        const firstLine   = body.split(/\r?\n/).map(l => l.trim()).find(Boolean) || '';
        const uid         = `custom:${Date.now()}`;

        const payload = {
            type: 'SLIDE_STATE',
            timestamp: Date.now(),
            source: 'custom',
            uid_prefix: 'custom',
            current_index: 0,
            slide_uid: uid,
            meta: {
                title: heading || 'Texto personalizado',
                subtitle: firstLine,
                current: 1,
                total: 1,
                can_prev: false,
                can_next: false,
                url: '',
            },
            slide: {
                kind: 'lyric',
                seccion: heading,
                texto: body,
                titulo: heading || 'Texto personalizado',
            },
            style: {
                bg_color: bgColor,
                text_color: textColor,
                font_size: getExternalFontSize('song'),
                font_family: fontFamily,
                accent_color: accentColor,
                text_shadow: textShadow,
                text_shadow_color: textShadowColor,
                text_stroke: textStroke,
                text_stroke_color: textStrokeColor,
                text_stroke_width: textStrokeWidth,
                text_bold: textBold,
            },
        };

        currentLivePayload = payload;
        try { localStorage.setItem(LIVE_STATE_KEY, JSON.stringify(payload)); } catch {}
        try { dockChannel?.postMessage(payload); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:live-state', { detail: payload }));
        renderDock(payload);
    }

    customSlideModalEl?.addEventListener('shown.bs.modal', () => {
        customSlideBody?.focus();
    });

    customSlideForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const heading = (customSlideHeading?.value || '').trim();
        const body    = (customSlideBody?.value || '').trim();
        if (!body) return;
        publishCustomSlide(heading, body);
        if (typeof bootstrap !== 'undefined' && customSlideModalEl) {
            bootstrap.Modal.getInstance(customSlideModalEl)?.hide();
        }
    });

    let navExternalWin = null;
    function openOrFocusExternalProjector(clearIfOpening = false) {
        const alreadyOpen = checkProjectorStorage();
        if (navExternalWin && !navExternalWin.closed) {
            navExternalWin.focus();
            return;
        }
        if (alreadyOpen) {
            const existing = window.open('', 'himnario_proyector_externo');
            if (existing) {
                navExternalWin = existing;
                try {
                    if (!existing.location.href || existing.location.href === 'about:blank') {
                        existing.location.href = PROJECTOR_URL;
                    }
                } catch {}
                existing.focus();
                return;
            }
        }
        if (clearIfOpening && !alreadyOpen) {
            currentLivePayload = null;
            try { localStorage.removeItem(LIVE_STATE_KEY); } catch {}
            window.dispatchEvent(new CustomEvent('himnario:clear-screen'));
        }
        const win = window.open(PROJECTOR_URL, 'himnario_proyector_externo', 'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no');
        if (!win) {
            window.hmToast?.('El navegador bloqueó la ventana del proyector externo. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.', 'warning');
            return;
        }
        navExternalWin = win;
        win.focus();
        projectorIsOpen = true;
        renderDock(alreadyOpen ? currentLivePayload : null);
    }

    const bgOverlayRange  = document.getElementById('hmBgOverlayRange');
    const bgOverlayColor  = document.getElementById('hmBgOverlayColor');
    const bgOverlayLabel  = document.getElementById('hmBgOverlayLabel');
    const bgBlurRange     = document.getElementById('hmBgBlurRange');
    const bgBlurLabel     = document.getElementById('hmBgBlurLabel');
    const bgMediaList     = document.getElementById('hmBgMediaList');
    const bgUploadForm    = document.getElementById('hmBgUploadForm');
    const bgUploadInput   = document.getElementById('hmBgUploadInput');
    const bgUploadBtn     = document.getElementById('hmBgUploadBtn');
    const bgUploadError   = document.getElementById('hmBgUploadError');
    const screensaverList = document.getElementById('hmScreensaverList');
    const ssUploadForm    = document.getElementById('hmSsUploadForm');
    const ssUploadInput   = document.getElementById('hmSsUploadInput');
    const ssUploadBtn     = document.getElementById('hmSsUploadBtn');
    const ssUploadError   = document.getElementById('hmSsUploadError');

    function escMediaHtml(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }

    function loadExternalBgMedia() {
        try {
            const raw = localStorage.getItem(EXT_BG_MEDIA_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function loadExternalScreensaver() {
        try {
            const raw = localStorage.getItem(EXT_SCREENSAVER_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            if (parsed && parsed.value && parsed.url) return parsed;
        } catch {}
        return DEFAULT_SCREENSAVER || null;
    }

    function syncBgMediaModalUI() {
        const current         = loadExternalBgMedia();
        const activeVal       = current?.value || current?.file || '';
        const overlayVal      = typeof current?.overlay === 'number' ? current.overlay : 35;
        const overlayColorVal = /^#[0-9a-f]{6}$/i.test(current?.overlay_color || '') ? current.overlay_color : '#020617';
        const blurVal         = typeof current?.blur === 'number' ? current.blur : 0;
        if (bgOverlayRange) bgOverlayRange.value = String(overlayVal);
        if (bgOverlayColor) bgOverlayColor.value = overlayColorVal;
        if (bgOverlayLabel) bgOverlayLabel.textContent = `${overlayVal}%`;
        if (bgBlurRange) bgBlurRange.value = String(blurVal);
        if (bgBlurLabel) bgBlurLabel.textContent = `${blurVal}px`;
        bgMediaList?.querySelectorAll('.hm-bg-media-option').forEach(el => {
            const optVal = el.dataset.bgValue || el.dataset.bgFile || '';
            const isSelected = optVal === activeVal;
            el.classList.toggle('active', isSelected);
            el.querySelector('.hm-bg-media-check')?.classList.toggle('d-none', !isSelected);
        });

        const activeSs    = loadExternalScreensaver();
        const activeSsVal = activeSs?.value || '';
        screensaverList?.querySelectorAll('.hm-ss-option').forEach(el => {
            const isSelected = (el.dataset.ssValue || '') === activeSsVal;
            el.classList.toggle('active', isSelected);
            el.querySelector('.hm-ss-check')?.classList.toggle('d-none', !isSelected);
        });
    }

    function saveAndBroadcastBgMedia(media) {
        try {
            if (media && media.url) {
                localStorage.setItem(EXT_BG_MEDIA_KEY, JSON.stringify(media));
            } else {
                localStorage.removeItem(EXT_BG_MEDIA_KEY);
            }
        } catch {}
        try { dockChannel?.postMessage({ type: 'EXTERNAL_BG_MEDIA', media: media || null, timestamp: Date.now() }); } catch {}
        syncBgMediaModalUI();
    }

    function saveAndBroadcastScreensaver(asset) {
        try {
            if (asset && asset.url) {
                localStorage.setItem(EXT_SCREENSAVER_KEY, JSON.stringify(asset));
            } else {
                localStorage.removeItem(EXT_SCREENSAVER_KEY);
            }
        } catch {}
        try { dockChannel?.postMessage({ type: 'EXTERNAL_SCREENSAVER', asset: asset || null, timestamp: Date.now() }); } catch {}
        syncBgMediaModalUI();
    }

    function buildMediaOptionNode(item, kind) {
        const isBg = kind === 'bg';
        const row  = document.createElement('div');
        row.className = `hm-media-card ${isBg ? 'hm-bg-media-option' : 'hm-ss-option'}`;
        row.setAttribute('role', 'button');
        row.setAttribute('tabindex', '0');
        if (isBg) {
            row.dataset.bgFile  = item.file;
            row.dataset.bgValue = item.value;
            row.dataset.bgType  = item.type;
            row.dataset.bgUrl   = item.url;
        } else {
            row.dataset.ssFile  = item.file;
            row.dataset.ssValue = item.value;
            row.dataset.ssType  = item.type;
            row.dataset.ssUrl   = item.url;
        }
        const isVideo   = item.type === 'video';
        const thumbBody = isVideo
            ? '<i class="bi bi-play-circle-fill"></i><span style="font-size: 0.68rem; opacity: 0.85;">Video animado</span>'
            : `<img src="${escMediaHtml(item.url)}" alt="${escMediaHtml(item.file)}" loading="lazy">`;
        row.innerHTML = `
            <div class="hm-media-thumb ${isVideo ? 'hm-media-thumb-video' : ''}">
                ${thumbBody}
                <span class="hm-media-badges">
                    <span class="hm-media-badge">${escMediaHtml(item.ext)}</span>
                    <span class="hm-media-badge hm-media-badge-custom">Propio</span>
                </span>
                <span class="hm-media-check-badge ${isBg ? 'hm-bg-media-check' : 'hm-ss-check'} d-none"><i class="bi bi-check-lg"></i></span>
            </div>
            <div class="hm-media-card-footer">
                <span class="hm-media-card-title" title="${escMediaHtml(item.file)}">${escMediaHtml(item.file)}</span>
                <button type="button" class="btn btn-outline-danger btn-sm hm-media-delete-btn ${isBg ? 'hm-bg-delete-btn' : 'hm-ss-delete-btn'}"
                        data-delete-file="${escMediaHtml(item.file)}" title="Eliminar archivo subido" aria-label="Eliminar">
                    <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                </button>
            </div>
        `;
        return row;
    }

    bgMediaList?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.hm-bg-delete-btn');
        if (delBtn) {
            e.stopPropagation();
            const file = delBtn.dataset.deleteFile || '';
            if (!file) return;
            const row = delBtn.closest('.hm-bg-media-option');
            delBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('file', file);
                const res  = await fetch(MEDIA_ENDPOINTS.bgDelete, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.error || 'No se pudo eliminar.');
                const cur = loadExternalBgMedia();
                if (cur && (cur.file === file || cur.value === row?.dataset.bgValue)) {
                    saveAndBroadcastBgMedia(null);
                }
                row?.remove();
                window.hmToast?.('Fondo eliminado.', 'success');
            } catch (err) {
                delBtn.disabled = false;
                window.hmToast?.(err.message || 'No se pudo eliminar el fondo.', 'danger');
            }
            return;
        }

        const opt = e.target.closest('.hm-bg-media-option');
        if (!opt) return;
        const file  = opt.dataset.bgFile || '';
        const value = opt.dataset.bgValue || file;
        const type  = opt.dataset.bgType || '';
        const url   = opt.dataset.bgUrl || '';
        if (!file || !url) {
            saveAndBroadcastBgMedia(null);
            return;
        }
        const overlay       = Number(bgOverlayRange?.value ?? 35);
        const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor?.value || '') ? bgOverlayColor.value : '#020617';
        const blur          = Number(bgBlurRange?.value ?? 0);
        saveAndBroadcastBgMedia({ file, value, type, url, overlay, overlay_color, blur });
    });

    bgUploadForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = bgUploadInput?.files?.[0];
        if (!file) return;
        bgUploadError?.classList.add('d-none');
        if (bgUploadBtn) bgUploadBtn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_token', MEDIA_CSRF_TOKEN);
            fd.append('media_file', file);
            const res  = await fetch(MEDIA_ENDPOINTS.bgUpload, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.item) throw new Error(data.error || 'No se pudo subir el archivo.');
            const node = buildMediaOptionNode(data.item, 'bg');
            const firstStatic = bgMediaList?.querySelector('.hm-bg-media-option');
            if (firstStatic && firstStatic.nextSibling) {
                bgMediaList.insertBefore(node, firstStatic.nextSibling);
            } else {
                bgMediaList?.appendChild(node);
            }
            bgUploadForm.reset();
            const overlay       = Number(bgOverlayRange?.value ?? 35);
            const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor?.value || '') ? bgOverlayColor.value : '#020617';
            const blur          = Number(bgBlurRange?.value ?? 0);
            saveAndBroadcastBgMedia({ file: data.item.file, value: data.item.value, type: data.item.type, url: data.item.url, overlay, overlay_color, blur });
            window.hmToast?.('Fondo subido y aplicado.', 'success');
        } catch (err) {
            if (bgUploadError) {
                bgUploadError.textContent = err.message || 'No se pudo subir el archivo.';
                bgUploadError.classList.remove('d-none');
            }
        } finally {
            if (bgUploadBtn) bgUploadBtn.disabled = false;
        }
    });

    screensaverList?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.hm-ss-delete-btn');
        if (delBtn) {
            e.stopPropagation();
            const file = delBtn.dataset.deleteFile || '';
            if (!file) return;
            const row = delBtn.closest('.hm-ss-option');
            delBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('file', file);
                const res  = await fetch(MEDIA_ENDPOINTS.ssDelete, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.error || 'No se pudo eliminar.');
                const cur = loadExternalScreensaver();
                if (cur && cur.value === (row?.dataset.ssValue || '')) {
                    saveAndBroadcastScreensaver(data.fallback_asset || DEFAULT_SCREENSAVER);
                }
                row?.remove();
                window.hmToast?.('Salvapantallas eliminado.', 'success');
            } catch (err) {
                delBtn.disabled = false;
                window.hmToast?.(err.message || 'No se pudo eliminar el salvapantallas.', 'danger');
            }
            return;
        }

        const opt = e.target.closest('.hm-ss-option');
        if (!opt) return;
        const value = opt.dataset.ssValue || '';
        const type  = opt.dataset.ssType || 'image';
        const url   = opt.dataset.ssUrl || '';
        if (!value || !url) return;
        saveAndBroadcastScreensaver({ value, type, url });
        if (CAN_MANAGE_MEDIA && IS_CHURCH_CONTEXT) {
            try {
                const fd = new FormData();
                fd.append('_token', MEDIA_CSRF_TOKEN);
                fd.append('value', value);
                await fetch(MEDIA_ENDPOINTS.ssSelect, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            } catch {}
        }
        window.hmToast?.('Salvapantallas actualizado.', 'success');
    });

    ssUploadForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = ssUploadInput?.files?.[0];
        if (!file) return;
        ssUploadError?.classList.add('d-none');
        if (ssUploadBtn) ssUploadBtn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('_token', MEDIA_CSRF_TOKEN);
            fd.append('media_file', file);
            const res  = await fetch(MEDIA_ENDPOINTS.ssUpload, { method: 'POST', headers: { 'X-CSRF-Token': MEDIA_CSRF_TOKEN }, body: fd });
            const data = await res.json();
            if (!res.ok || !data.ok || !data.item) throw new Error(data.error || 'No se pudo subir el salvapantallas.');
            const node = buildMediaOptionNode(data.item, 'ss');
            screensaverList?.prepend(node);
            ssUploadForm.reset();
            saveAndBroadcastScreensaver({ value: data.item.value, type: data.item.type, url: data.item.url });
            window.hmToast?.('Salvapantallas subido y activado.', 'success');
        } catch (err) {
            if (ssUploadError) {
                ssUploadError.textContent = err.message || 'No se pudo subir el salvapantallas.';
                ssUploadError.classList.remove('d-none');
            }
        } finally {
            if (ssUploadBtn) ssUploadBtn.disabled = false;
        }
    });

    bgOverlayRange?.addEventListener('input', () => {
        const overlay = Number(bgOverlayRange.value || 0);
        if (bgOverlayLabel) bgOverlayLabel.textContent = `${overlay}%`;
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, overlay });
        }
    });

    bgOverlayColor?.addEventListener('input', () => {
        const overlay_color = /^#[0-9a-f]{6}$/i.test(bgOverlayColor.value || '') ? bgOverlayColor.value : '#020617';
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, overlay_color });
        }
    });

    bgBlurRange?.addEventListener('input', () => {
        const blur = Number(bgBlurRange.value || 0);
        if (bgBlurLabel) bgBlurLabel.textContent = `${blur}px`;
        const current = loadExternalBgMedia();
        if (current && current.url) {
            saveAndBroadcastBgMedia({ ...current, blur });
        }
    });

    document.getElementById('hmBgMediaModal')?.addEventListener('show.bs.modal', syncBgMediaModalUI);
    syncBgMediaModalUI();

    function closeExternalProjector() {
        const stamp = Date.now();
        try { dockChannel?.postMessage({ type: 'CLOSE_PROJECTOR', timestamp: stamp }); } catch {}
        try { localStorage.setItem(CLOSE_CMD_KEY, String(stamp)); } catch {}
        if (navExternalWin && !navExternalWin.closed) {
            try { navExternalWin.close(); } catch {}
        }
        navExternalWin = null;
        markClosedLocally();
    }

    let navStageWin = null;
    function openOrFocusStageMonitor() {
        if (navStageWin && !navStageWin.closed) {
            navStageWin.focus();
            return;
        }
        const win = window.open(STAGE_URL, 'himnario_pantalla_retorno', 'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no');
        if (!win) {
            window.hmToast?.('El navegador bloqueó la ventana de Pantalla de Retorno. Permite las ventanas emergentes para este sitio e inténtalo de nuevo.', 'warning');
            return;
        }
        navStageWin = win;
        win.focus();
    }

    function readStageAlert() {
        try {
            const raw = localStorage.getItem(STAGE_ALERT_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return (parsed && typeof parsed.text === 'string' && parsed.text.trim() !== '') ? parsed : null;
        } catch {
            return null;
        }
    }

    function syncStageAlertUI() {
        const active = readStageAlert();
        const hasAlert = Boolean(active);
        if (btnStageAlert) {
            btnStageAlert.classList.toggle('text-warning', hasAlert);
            btnStageAlert.title = hasAlert
                ? `Aviso activo en escenario: ${active.text}`
                : 'Enviar aviso privado al escenario (solo Pantalla de Retorno)';
        }
        if (stageAlertActiveBx && stageAlertActiveTx) {
            stageAlertActiveBx.classList.toggle('d-none', !hasAlert);
            stageAlertActiveTx.textContent = hasAlert ? active.text : '';
        }
        if (stageAlertClearBtn) {
            stageAlertClearBtn.classList.toggle('d-none', !hasAlert);
        }
    }

    function publishStageAlert(text) {
        const clean = String(text || '').trim();
        if (!clean) {
            clearStageAlert();
            return;
        }
        const payload = { type: 'STAGE_ALERT', text: clean, timestamp: Date.now() };
        try { localStorage.setItem(STAGE_ALERT_KEY, JSON.stringify(payload)); } catch {}
        try { dockChannel?.postMessage(payload); } catch {}
        syncStageAlertUI();
        window.hmToast?.('Aviso enviado a la Pantalla de Retorno.', 'success');
    }

    function clearStageAlert() {
        const payload = { type: 'STAGE_ALERT', text: '', timestamp: Date.now() };
        try { localStorage.removeItem(STAGE_ALERT_KEY); } catch {}
        try { dockChannel?.postMessage(payload); } catch {}
        syncStageAlertUI();
        window.hmToast?.('Aviso de escenario retirado.', 'info');
    }

    stageAlertModalEl?.addEventListener('show.bs.modal', () => {
        syncStageAlertUI();
        const active = readStageAlert();
        if (stageAlertInput) {
            stageAlertInput.value = active ? active.text : '';
        }
    });

    stageAlertModalEl?.addEventListener('shown.bs.modal', () => {
        stageAlertInput?.focus();
    });

    stageAlertModalEl?.querySelectorAll('.hm-stage-preset-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const preset = btn.dataset.preset || '';
            if (stageAlertInput && preset) {
                stageAlertInput.value = preset;
                stageAlertInput.focus();
            }
        });
    });

    stageAlertForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = (stageAlertInput?.value || '').trim();
        if (!text) return;
        publishStageAlert(text);
        if (typeof bootstrap !== 'undefined' && stageAlertModalEl) {
            bootstrap.Modal.getInstance(stageAlertModalEl)?.hide();
        }
    });

    stageAlertClearBtn?.addEventListener('click', () => {
        clearStageAlert();
        if (stageAlertInput) stageAlertInput.value = '';
        if (typeof bootstrap !== 'undefined' && stageAlertModalEl) {
            bootstrap.Modal.getInstance(stageAlertModalEl)?.hide();
        }
    });

    btnNavOpenExternal?.addEventListener('click', () => openOrFocusExternalProjector(true));
    btnNavOpenStage?.addEventListener('click', openOrFocusStageMonitor);
    btnOpenStage?.addEventListener('click', openOrFocusStageMonitor);
    btnClear?.addEventListener('click', clearToScreensaver);
    btnExternal?.addEventListener('click', () => openOrFocusExternalProjector(false));
    btnCloseExternal?.addEventListener('click', closeExternalProjector);
    syncStageAlertUI();

    let pingTimeoutId = null;

    function markClosedLocally() {
        if (pingTimeoutId) {
            clearTimeout(pingTimeoutId);
            pingTimeoutId = null;
        }
        projectorIsOpen = false;
        try { localStorage.removeItem(PROJECTOR_OPEN_KEY); } catch {}
        window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: false } }));
        renderDock(currentLivePayload);
    }

    function verifyProjectorAlive(forcePing = false) {
        if (navExternalWin && navExternalWin.closed) {
            navExternalWin = null;
            markClosedLocally();
            return;
        }
        if (!projectorIsOpen) return;
        if (!checkProjectorStorage()) {
            markClosedLocally();
            return;
        }
        if (forcePing && dockChannel) {
            if (pingTimeoutId) clearTimeout(pingTimeoutId);
            try { dockChannel.postMessage({ type: 'PING_PROJECTOR' }); } catch {}
            pingTimeoutId = setTimeout(() => {
                pingTimeoutId = null;
                if (projectorIsOpen) markClosedLocally();
            }, 1200);
        }
    }

    if (dockChannel) {
        dockChannel.onmessage = (event) => {
            if (!event.data) return;
            if (event.data.type === 'PROJECTOR_STATUS') {
                if (pingTimeoutId) {
                    clearTimeout(pingTimeoutId);
                    pingTimeoutId = null;
                }
                projectorIsOpen = Boolean(event.data.open);
                if (!projectorIsOpen) {
                    navExternalWin = null;
                }
                window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
                renderDock(currentLivePayload);
            } else if (event.data.type === 'SLIDE_STATE') {
                projectorIsOpen = projectorIsOpen || checkProjectorStorage();
                renderDock(event.data);
            } else if (event.data.type === 'CLEAR_SCREEN') {
                renderDock(null);
            } else if (event.data.type === 'EXTERNAL_FONT_SIZE') {
                renderDock(currentLivePayload);
            } else if (event.data.type === 'STAGE_ALERT') {
                syncStageAlertUI();
            }
        };
    }

    window.addEventListener('storage', (event) => {
        if (event.key === STAGE_ALERT_KEY) {
            syncStageAlertUI();
        } else if (event.key === PROJECTOR_OPEN_KEY) {
            projectorIsOpen = checkProjectorStorage();
            if (!projectorIsOpen && pingTimeoutId) {
                clearTimeout(pingTimeoutId);
                pingTimeoutId = null;
            }
            window.dispatchEvent(new CustomEvent('himnario:projector-status', { detail: { open: projectorIsOpen } }));
            renderDock(currentLivePayload);
        } else if (event.key === EXT_SONG_FONT_KEY || event.key === EXT_BIBLE_FONT_KEY) {
            renderDock(currentLivePayload);
        } else if (event.key === LIVE_STATE_KEY) {
            projectorIsOpen = checkProjectorStorage();
            if (!event.newValue) {
                renderDock(null);
                return;
            }
            try {
                renderDock(JSON.parse(event.newValue));
            } catch {
                renderDock(null);
            }
        }
    });

    window.addEventListener('himnario:live-state', (event) => {
        if (event.detail) {
            projectorIsOpen = projectorIsOpen || checkProjectorStorage();
            renderDock(event.detail);
        }
    });

    window.addEventListener('himnario:clear-screen', () => {
        renderDock(null);
    });

    window.addEventListener('focus', () => verifyProjectorAlive(true));
    window.addEventListener('pageshow', () => verifyProjectorAlive(true));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            verifyProjectorAlive(true);
        }
    });
    setInterval(() => {
        if (projectorIsOpen) verifyProjectorAlive(false);
    }, 4000);

    projectorIsOpen = checkProjectorStorage();
    try {
        const saved = localStorage.getItem(LIVE_STATE_KEY);
        if (saved) currentLivePayload = JSON.parse(saved);
    } catch {}
    renderDock(currentLivePayload);

    if (projectorIsOpen) {
        verifyProjectorAlive(true);
    } else {
        try { dockChannel?.postMessage({ type: 'PING_PROJECTOR' }); } catch {}
    }

    // --- Control remoto móvil (/control) — opt-in, cero tráfico cuando está apagado ---
    const REMOTE_ENABLED_KEY = `himnario_remote_enabled_u${CURRENT_USER_ID}`;
    const remoteSyncUrl      = String(cfg.remoteSyncUrl || '');
    const remotePathUrl      = String(cfg.remoteUrl || '/control');
    const remoteBtn          = document.getElementById('hmDockRemoteBtn');
    const remoteToggle       = document.getElementById('hmRemoteToggleSwitch');
    const remoteStatusText   = document.getElementById('hmRemoteStatusText');
    const remoteUrlInput     = document.getElementById('hmRemoteUrlInput');
    const remoteCopyBtn      = document.getElementById('hmRemoteCopyUrlBtn');

    let remoteEnabled  = false;
    let remoteTimerId  = null;
    let remoteInFlight = false;
    let pendingAckIds  = [];

    try {
        remoteEnabled = localStorage.getItem(REMOTE_ENABLED_KEY) === '1';
    } catch {}

    if (remoteUrlInput) {
        remoteUrlInput.value = `${window.location.origin}${remotePathUrl}`;
    }

    function updateRemoteUI() {
        if (remoteToggle) remoteToggle.checked = remoteEnabled;
        if (remoteBtn) {
            remoteBtn.classList.toggle('hm-dock-btn-live', remoteEnabled);
            remoteBtn.title = remoteEnabled ? 'Control remoto móvil: ACTIVO' : 'Control remoto móvil (/control)';
        }
        if (remoteStatusText) {
            remoteStatusText.textContent = remoteEnabled
                ? 'Activo · escuchando comandos del teléfono'
                : 'Apagado · sin consumo en segundo plano';
        }
    }

    const REMOTE_LAST_SONG_KEY = `himnario_remote_last_song_url_u${CURRENT_USER_ID}`;

    function buildRemoteHostState() {
        const p = currentLivePayload;
        const active = Boolean(p && p.type === 'SLIDE_STATE' && p.slide);
        const meta = (p && p.meta) || {};
        if (active && p.source === 'song' && meta.url) {
            try { localStorage.setItem(REMOTE_LAST_SONG_KEY, String(meta.url)); } catch {}
        }
        return {
            active,
            source: active ? String(p.source || 'song') : 'idle',
            current_page: IS_BIBLE_PAGE ? 'bible' : 'songs',
            title: active ? String(meta.title || p.slide?.titulo || '') : '',
            subtitle: active ? String(meta.subtitle || '') : '',
            current: active ? Number(meta.current || 0) : 0,
            total: active ? Number(meta.total || 0) : 0,
            can_prev: active ? Boolean(meta.can_prev) : false,
            can_next: active ? Boolean(meta.can_next) : false,
            font_size: active ? Number(p.style?.font_size || 0) : 0,
        };
    }

    function executeRemoteCommand(cmd) {
        const action = String(cmd?.action || '');
        const payload = String(cmd?.payload || '').trim();
        if (action === 'prev') {
            document.getElementById('hmDockPrev')?.click();
        } else if (action === 'next') {
            document.getElementById('hmDockNext')?.click();
        } else if (action === 'clear') {
            document.getElementById('hmDockClear')?.click();
        } else if (action === 'font_up') {
            document.getElementById('hmDockFontUp')?.click();
        } else if (action === 'font_down') {
            document.getElementById('hmDockFontDown')?.click();
        } else if (action === 'scroll_up') {
            document.getElementById('hmDockScrollUp')?.click();
        } else if (action === 'scroll_down') {
            document.getElementById('hmDockScrollDown')?.click();
        } else if (action === 'open_song') {
            const songId = parseInt(payload, 10);
            const slidesBase = String(cfg.slidesUrlBase || '/songs/slides/');
            if (songId > 0) {
                window.location.href = `${slidesBase}${encodeURIComponent(String(songId))}?remote_project=1`;
            }
        } else if (action === 'switch_view') {
            if (payload === 'bible') {
                const bibleUrl = String(cfg.bibleUrl || '/biblia');
                if (!IS_BIBLE_PAGE) {
                    window.location.href = bibleUrl;
                }
            } else if (payload === 'songs') {
                const songsUrl = String(cfg.songsUrl || '/songs');
                let targetUrl = songsUrl;
                try {
                    const savedSongUrl = localStorage.getItem(REMOTE_LAST_SONG_KEY);
                    if (savedSongUrl && savedSongUrl.includes('/songs/slides/')) {
                        targetUrl = savedSongUrl;
                    }
                } catch {}
                if (IS_BIBLE_PAGE) {
                    window.location.href = targetUrl;
                }
            }
        } else if (action === 'stage_alert') {
            const ts = Date.now();
            try {
                if (payload) {
                    localStorage.setItem(STAGE_ALERT_KEY, JSON.stringify({ text: payload, timestamp: ts }));
                } else {
                    localStorage.removeItem(STAGE_ALERT_KEY);
                }
            } catch {}
            try {
                dockChannel?.postMessage({ type: 'STAGE_ALERT', text: payload, timestamp: ts });
            } catch {}
            syncStageAlertUI();
        }
    }

    async function syncRemoteHost() {
        if (!remoteEnabled || !remoteSyncUrl || remoteInFlight || document.visibilityState === 'hidden') return;
        remoteInFlight = true;
        const ackBatch = pendingAckIds.slice();
        try {
            const res = await fetch(remoteSyncUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': String(cfg.csrfToken || ''),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    state: buildRemoteHostState(),
                    ack_ids: ackBatch,
                }),
            });
            if (!res.ok) return;
            const data = await res.json();
            if (ackBatch.length) {
                const ackSet = new Set(ackBatch);
                pendingAckIds = pendingAckIds.filter((id) => !ackSet.has(id));
            }
            const cmds = Array.isArray(data.commands) ? data.commands : [];
            for (const cmd of cmds) {
                const cid = String(cmd.id || '');
                if (!cid || pendingAckIds.includes(cid)) continue;
                pendingAckIds.push(cid);
                executeRemoteCommand(cmd);
            }
        } catch {
        } finally {
            remoteInFlight = false;
        }
    }

    function setRemoteEnabled(nextVal) {
        remoteEnabled = Boolean(nextVal);
        try { localStorage.setItem(REMOTE_ENABLED_KEY, remoteEnabled ? '1' : '0'); } catch {}
        updateRemoteUI();
        if (remoteTimerId) {
            clearInterval(remoteTimerId);
            remoteTimerId = null;
        }
        if (remoteEnabled) {
            syncRemoteHost();
            remoteTimerId = setInterval(syncRemoteHost, 1800);
        }
    }

    remoteToggle?.addEventListener('change', () => setRemoteEnabled(remoteToggle.checked));
    remoteCopyBtn?.addEventListener('click', async () => {
        const val = remoteUrlInput?.value || `${window.location.origin}${remotePathUrl}`;
        try {
            await navigator.clipboard.writeText(val);
            window.hmToast?.('Enlace de control remoto copiado.', 'success');
        } catch {
            remoteUrlInput?.select();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && remoteEnabled) {
            syncRemoteHost();
        }
    });

    updateRemoteUI();
    if (remoteEnabled) {
        syncRemoteHost();
        remoteTimerId = setInterval(syncRemoteHost, 1800);
    }
})();
