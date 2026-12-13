(() => {
    const uiCfg = window.HM_UI_CONFIG || {};
    const userId = Number(uiCfg.userId || 0);
    const baseUrl = String(uiCfg.baseUrl || '');

    // --- Tema Claro / Oscuro / Sistema ---
    const THEME_KEY  = `himnario_theme_u${userId}`;
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const iconEl     = document.getElementById('hmThemeIcon');
    const labelEl    = document.getElementById('hmThemeLabel');
    const options    = document.querySelectorAll('.hm-theme-option');

    const THEME_META = {
        light:  { icon: 'bi-sun-fill',        label: 'Tema: Claro' },
        dark:   { icon: 'bi-moon-stars-fill', label: 'Tema: Oscuro' },
        system: { icon: 'bi-circle-half',     label: 'Tema: Sistema' },
    };

    function getSavedMode() {
        try {
            const val = localStorage.getItem(THEME_KEY);
            if (val === 'light' || val === 'dark' || val === 'system') return val;
        } catch {}
        return 'system';
    }

    function applyTheme(mode, persist = false) {
        const safeMode = (mode === 'light' || mode === 'dark' || mode === 'system') ? mode : 'system';
        if (persist) {
            try { localStorage.setItem(THEME_KEY, safeMode); } catch {}
        }

        const resolved = safeMode === 'system'
            ? (mediaQuery && mediaQuery.matches ? 'dark' : 'light')
            : safeMode;

        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.dataset.themeMode = safeMode;

        const info = THEME_META[safeMode] || THEME_META.system;
        if (iconEl) iconEl.className = `bi ${info.icon}`;
        if (labelEl) labelEl.textContent = info.label;

        options.forEach(btn => {
            const isActive = btn.dataset.themeValue === safeMode;
            btn.classList.toggle('active', isActive);
            btn.querySelector('.hm-theme-check')?.classList.toggle('d-none', !isActive);
        });
    }

    options.forEach(btn => {
        btn.addEventListener('click', () => {
            applyTheme(btn.dataset.themeValue || 'system', true);
        });
    });

    if (mediaQuery && mediaQuery.addEventListener) {
        mediaQuery.addEventListener('change', () => {
            if (getSavedMode() === 'system') {
                applyTheme('system', false);
            }
        });
    }

    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY) {
            applyTheme(getSavedMode(), false);
        }
    });

    applyTheme(getSavedMode(), false);

    document.getElementById('hmFooterScrollTop')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // --- Bootstrap Tooltips ---
    if (typeof bootstrap !== 'undefined' && typeof bootstrap.Tooltip === 'function') {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
    }

    // --- Notificaciones Toast ---
    const toastContainer = document.getElementById('hmToastContainer');
    const TOAST_META = {
        success: { icon: 'bi-check-circle-fill',        cls: 'hm-toast-success', title: 'Listo' },
        danger:  { icon: 'bi-exclamation-triangle-fill', cls: 'hm-toast-danger',  title: 'Error' },
        error:   { icon: 'bi-exclamation-triangle-fill', cls: 'hm-toast-danger',  title: 'Error' },
        warning: { icon: 'bi-exclamation-circle-fill',  cls: 'hm-toast-warning', title: 'Atención' },
        info:    { icon: 'bi-info-circle-fill',         cls: 'hm-toast-info',    title: 'Información' },
    };

    window.hmToast = function (message, type = 'success', options = {}) {
        if (!toastContainer || !message) return null;
        const meta  = TOAST_META[type] || TOAST_META.info;
        const delay = typeof options.delay === 'number' ? options.delay : (type === 'danger' || type === 'error' ? 5500 : 4000);

        const toastEl = document.createElement('div');
        toastEl.className = `toast hm-toast ${meta.cls} border-0`;
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        toastEl.setAttribute('aria-atomic', 'true');

        const bodyWrap = document.createElement('div');
        bodyWrap.className = 'd-flex align-items-center gap-2 p-3';

        const iconElNode = document.createElement('i');
        iconElNode.className = `bi ${meta.icon} hm-toast-icon flex-shrink-0`;

        const textEl = document.createElement('div');
        textEl.className = 'small fw-medium flex-grow-1 min-w-0';
        textEl.textContent = String(message);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close ms-2 flex-shrink-0';
        closeBtn.setAttribute('data-bs-dismiss', 'toast');
        closeBtn.setAttribute('aria-label', 'Cerrar');

        bodyWrap.appendChild(iconElNode);
        bodyWrap.appendChild(textEl);
        bodyWrap.appendChild(closeBtn);
        toastEl.appendChild(bodyWrap);
        toastContainer.appendChild(toastEl);

        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());

        if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            const inst = new bootstrap.Toast(toastEl, { autohide: true, delay });
            inst.show();
            return inst;
        }
        toastEl.classList.add('show');
        setTimeout(() => toastEl.remove(), delay);
        return null;
    };

    document.querySelectorAll('main > .alert.alert-success, main > .alert.alert-danger').forEach(alertEl => {
        if (alertEl.classList.contains('d-none')) return;
        const msg = (alertEl.textContent || '').trim();
        if (!msg) return;
        const isError = alertEl.classList.contains('alert-danger');
        alertEl.classList.add('d-none');
        window.hmToast(msg, isError ? 'danger' : 'success');
    });

    // --- Modal global de confirmación ---
    const confirmModalEl = document.getElementById('hmConfirmModal');
    const confirmTitleEl = document.getElementById('hmConfirmTitle');
    const confirmMsgEl   = document.getElementById('hmConfirmMessage');
    const confirmIconEl  = document.getElementById('hmConfirmIcon');
    const confirmWrapEl  = document.getElementById('hmConfirmIconWrap');
    const confirmOkBtn   = document.getElementById('hmConfirmOkBtn');
    const confirmCancel  = document.getElementById('hmConfirmCancelBtn');

    const CONFIRM_META = {
        danger:  { btn: 'btn-danger',  icon: 'bi-trash3',                  wrap: 'hm-confirm-icon-danger',  ok: 'Eliminar',    title: 'Confirmar eliminación' },
        warning: { btn: 'btn-warning', icon: 'bi-exclamation-triangle',    wrap: 'hm-confirm-icon-warning', ok: 'Continuar',   title: 'Confirmar acción' },
        success: { btn: 'btn-success', icon: 'bi-arrow-counterclockwise',  wrap: 'hm-confirm-icon-success', ok: 'Restablecer', title: 'Confirmar acción' },
        primary: { btn: 'btn-primary', icon: 'bi-check2-circle',           wrap: 'hm-confirm-icon-primary', ok: 'Guardar',     title: 'Confirmar guardado' },
    };

    window.hmConfirm = function (opts = {}) {
        const config  = typeof opts === 'string' ? { message: opts } : (opts || {});
        const variant = CONFIRM_META[config.variant] ? config.variant : 'primary';
        const meta    = CONFIRM_META[variant];

        if (!confirmModalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            return Promise.resolve(window.confirm(config.message || '¿Confirmas esta acción?'));
        }

        confirmTitleEl.textContent = config.title || meta.title;
        confirmMsgEl.textContent   = config.message || '¿Deseas continuar con esta acción?';
        confirmOkBtn.textContent   = config.confirmText || meta.ok;
        confirmCancel.textContent  = config.cancelText || 'Cancelar';
        confirmOkBtn.className     = `btn ${meta.btn} btn-sm px-4`;
        confirmWrapEl.className    = `hm-confirm-icon ${meta.wrap} mx-auto mb-3`;
        confirmIconEl.className    = `bi ${config.icon || meta.icon}`;

        return new Promise((resolve) => {
            let resolved = false;
            const modal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);

            const cleanup = () => {
                confirmOkBtn.removeEventListener('click', onConfirm);
                confirmModalEl.removeEventListener('hidden.bs.modal', onHidden);
                confirmModalEl.removeEventListener('shown.bs.modal', onShown);
            };
            const onShown = () => {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 1) {
                    backdrops[backdrops.length - 1].style.zIndex = '1080';
                }
                confirmOkBtn.focus();
            };
            const onConfirm = () => {
                resolved = true;
                cleanup();
                modal.hide();
                resolve(true);
            };
            const onHidden = () => {
                if (!resolved) {
                    cleanup();
                    resolve(false);
                }
            };

            confirmOkBtn.addEventListener('click', onConfirm);
            confirmModalEl.addEventListener('hidden.bs.modal', onHidden);
            confirmModalEl.addEventListener('shown.bs.modal', onShown);
            modal.show();
        });
    };

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-confirm], input[type="submit"][data-confirm]');
        if (!btn) return;
        if (btn.dataset.hmConfirmed === '1') {
            delete btn.dataset.hmConfirmed;
            return;
        }
        const form = btn.form || btn.closest('form');
        if (!form) return;

        e.preventDefault();
        e.stopPropagation();

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        window.hmConfirm({
            title: btn.dataset.confirmTitle || '',
            message: btn.dataset.confirm || '',
            confirmText: btn.dataset.confirmOk || '',
            variant: btn.dataset.confirmVariant || 'danger',
        }).then((confirmed) => {
            if (!confirmed) return;
            btn.dataset.hmConfirmed = '1';
            form.dataset.hmConfirmed = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(btn);
            } else {
                form.submit();
            }
        });
    }, true);

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.hmConfirmed === '1') {
            delete form.dataset.hmConfirmed;
            return;
        }
        if (!form.dataset.confirm) return;
        if (e.submitter && e.submitter.dataset && e.submitter.dataset.confirm) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        const submitter = e.submitter || null;
        window.hmConfirm({
            title: form.dataset.confirmTitle || '',
            message: form.dataset.confirm || '',
            confirmText: form.dataset.confirmOk || '',
            variant: form.dataset.confirmVariant || 'primary',
        }).then((confirmed) => {
            if (!confirmed) return;
            form.dataset.hmConfirmed = '1';
            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        });
    }, true);

    // --- Barra superior de progreso y Skeleton de navegación ---
    const topProgressBar = document.getElementById('hmTopProgressBar');
    const pageSkeleton   = document.getElementById('hmPageSkeleton');
    let loaderActive     = false;
    let loaderProgress   = 0;
    let progressTimer    = null;
    let skeletonTimer    = null;

    function clearLoaderTimers() {
        if (progressTimer) {
            clearInterval(progressTimer);
            progressTimer = null;
        }
        if (skeletonTimer) {
            clearTimeout(skeletonTimer);
            skeletonTimer = null;
        }
    }

    function startLoader(showSkeleton = true) {
        clearLoaderTimers();
        loaderActive = true;
        loaderProgress = 18;
        if (topProgressBar) {
            topProgressBar.classList.add('is-active');
            topProgressBar.style.width = `${loaderProgress}%`;
        }
        progressTimer = setInterval(() => {
            if (!loaderActive) return;
            const step = loaderProgress < 55 ? 9 : (loaderProgress < 80 ? 4 : 1.5);
            loaderProgress = Math.min(90, loaderProgress + step);
            if (topProgressBar) {
                topProgressBar.style.width = `${loaderProgress}%`;
            }
        }, 260);

        if (showSkeleton && pageSkeleton) {
            skeletonTimer = setTimeout(() => {
                if (loaderActive) {
                    pageSkeleton.classList.remove('d-none');
                }
            }, 220);
        }
    }

    function doneLoader() {
        clearLoaderTimers();
        loaderActive = false;
        if (pageSkeleton) {
            pageSkeleton.classList.add('d-none');
        }
        if (topProgressBar) {
            topProgressBar.style.width = '100%';
            setTimeout(() => {
                if (!loaderActive) {
                    topProgressBar.classList.remove('is-active');
                    topProgressBar.style.width = '0%';
                }
            }, 220);
        }
    }

    function isDownloadPath(urlStr) {
        return /\/(reporte-ccli|backup\/download|export)\b/i.test(String(urlStr || ''));
    }

    window.hmLoader = { start: startLoader, done: doneLoader };

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (link.dataset.noLoader === '1' || link.hasAttribute('download')) return;
        const target = (link.getAttribute('target') || '').trim();
        if (target !== '' && target !== '_self') return;
        const href = (link.getAttribute('href') || '').trim();
        if (!href || href.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        if (isDownloadPath(href)) return;

        try {
            const dest = new URL(link.href, window.location.href);
            if (dest.origin !== window.location.origin) return;
            if (dest.pathname === window.location.pathname && dest.search === window.location.search && dest.hash) return;
        } catch {
            return;
        }
        startLoader(true);
    }, false);

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.noLoader === '1') return;
        const target = (form.getAttribute('target') || '').trim();
        if (target !== '' && target !== '_self') return;
        if (isDownloadPath(form.getAttribute('action') || '')) return;
        startLoader(true);
    }, false);

    window.addEventListener('pageshow', () => {
        clearLoaderTimers();
        loaderActive = false;
        if (pageSkeleton) pageSkeleton.classList.add('d-none');
        if (topProgressBar) {
            topProgressBar.classList.remove('is-active');
            topProgressBar.style.width = '0%';
        }
    });

    // --- Registro de Service Worker (PWA + caché de estáticos y Biblia) ---
    if ('serviceWorker' in navigator && (window.location.protocol === 'https:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1')) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(`${baseUrl}/sw.js`).catch(() => {});
        });
    }
})();
