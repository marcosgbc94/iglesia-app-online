(function () {
    'use strict';

    const payload = (window.HM_SHORTCUTS && window.HM_SHORTCUTS.actions) ? window.HM_SHORTCUTS.actions : {};
    const scopesMeta = (window.HM_SHORTCUTS && Array.isArray(window.HM_SHORTCUTS.scopes)) ? window.HM_SHORTCUTS.scopes : [];
    const isMac = typeof navigator !== 'undefined'
        && (/Mac|iPod|iPhone|iPad/i.test(navigator.platform || '') || /Macintosh/i.test(navigator.userAgent || ''));

    const ALLOWED_KEYS = new Set([
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M',
        'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',
        '0', '1', '2', '3', '4', '5', '6', '7', '8', '9',
        'ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown',
        'PageDown', 'PageUp', 'Space', 'Home', 'End', 'Delete', 'Backspace',
        '/', '.', ','
    ]);

    const RESERVED_KEYS = new Set([
        'Escape', 'Esc', 'Tab', 'Enter', 'CapsLock', 'ContextMenu',
        'F1', 'F2', 'F3', 'F4', 'F5', 'F6', 'F7', 'F8', 'F9', 'F10', 'F11', 'F12'
    ]);

    const MODIFIER_ONLY_KEYS = new Set([
        'Shift', 'Control', 'Alt', 'Meta', 'OS', 'AltGraph'
    ]);

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeEventKey(event) {
        if (!event) return '';
        const code = String(event.code || '');
        const key = String(event.key || '');

        if (code.startsWith('Key') && code.length === 4) {
            return code.slice(3).toUpperCase();
        }
        if (code.startsWith('Digit') && code.length === 6) {
            return code.slice(5);
        }
        if (code === 'Space' || key === ' ' || key === 'Spacebar') {
            return 'Space';
        }
        if (code === 'Slash' || key === '/') return '/';
        if (code === 'Period' || key === '.') return '.';
        if (code === 'Comma' || key === ',') return ',';

        if (ALLOWED_KEYS.has(key)) {
            return key;
        }
        if (key.length === 1 && /^[a-z]$/i.test(key)) {
            return key.toUpperCase();
        }
        return key;
    }

    function isEditableElement(el) {
        if (!el || el.nodeType !== 1) return false;
        const tag = String(el.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select') {
            return true;
        }
        if (el.isContentEditable) {
            return true;
        }
        if (typeof el.closest === 'function' && el.closest('[contenteditable="true"]')) {
            return true;
        }
        return false;
    }

    function isEditableTarget(target) {
        if (isEditableElement(target)) return true;
        if (typeof document !== 'undefined' && document.activeElement && isEditableElement(document.activeElement)) {
            return true;
        }
        return false;
    }

    function hasOpenModal() {
        return Boolean(document.querySelector('.modal.show'));
    }

    function formatKey(key) {
        const labels = {
            ArrowRight: '→',
            ArrowLeft: '←',
            ArrowUp: '↑',
            ArrowDown: '↓',
            PageDown: 'AvPág',
            PageUp: 'RePág',
            Space: 'Espacio',
            Home: isMac ? 'Inicio' : 'Inicio',
            End: 'Fin',
            Delete: isMac ? '⌦ Supr' : 'Supr',
            Backspace: isMac ? '⌫' : 'Retroceso'
        };
        return labels[key] || key;
    }

    function formatCombo(key, shift) {
        if (!key) return '';
        const keyText = formatKey(key);
        if (shift) {
            return (isMac ? '⇧ + ' : 'Shift + ') + keyText;
        }
        return keyText;
    }

    function getAction(actionName) {
        if (!actionName || !Object.prototype.hasOwnProperty.call(payload, actionName)) {
            return null;
        }
        return payload[actionName];
    }

    function matches(event, actionName, options) {
        const opts = options || {};
        const cfg = getAction(actionName);
        if (!cfg || !cfg.enabled) {
            return false;
        }

        // Never intercept native Windows/macOS shortcuts using Ctrl, Cmd (Meta), or Alt/Option
        if (event.ctrlKey || event.metaKey || event.altKey) {
            return false;
        }

        if (!opts.allowInModal && hasOpenModal()) {
            return false;
        }

        if (!opts.allowEditable && isEditableTarget(event.target)) {
            return false;
        }

        const wantShift = Boolean(cfg.shift);
        if (Boolean(event.shiftKey) !== wantShift) {
            return false;
        }

        const pressed = normalizeEventKey(event);
        return pressed === cfg.key;
    }

    /**
     * Validate a KeyboardEvent during Super Admin shortcut recording.
     * Returns { ok: true, key, shift } or { ok: false, ignored?: true, reason: string }.
     */
    function validateKeyEvent(event) {
        if (!event) {
            return { ok: false, reason: 'Evento de teclado no válido.' };
        }

        const rawKey = String(event.key || '');
        if (MODIFIER_ONLY_KEYS.has(rawKey)) {
            return { ok: false, ignored: true, reason: '' };
        }

        if (event.ctrlKey || event.metaKey || event.altKey) {
            const mod = event.metaKey ? 'Cmd (⌘)' : (event.ctrlKey ? 'Ctrl' : (isMac ? 'Option (⌥)' : 'Alt'));
            return {
                ok: false,
                reason: `No se permite ${mod} para evitar conflictos con atajos nativos de Windows y macOS. Usa una tecla sola o con Shift.`
            };
        }

        if (RESERVED_KEYS.has(rawKey)) {
            return {
                ok: false,
                reason: `La tecla "${rawKey}" está reservada por el navegador o el sistema.`
            };
        }

        const normalized = normalizeEventKey(event);
        if (!ALLOWED_KEYS.has(normalized)) {
            return {
                ok: false,
                reason: 'Tecla no compatible. Usa letras (A–Z), números (0–9), flechas, Espacio, Inicio, Fin, Supr, Retroceso, /, . o , (opcionalmente con Shift).'
            };
        }

        return {
            ok: true,
            key: normalized,
            shift: Boolean(event.shiftKey)
        };
    }

    function buildTooltipHtml(label, actionName) {
        const safeLabel = escapeHtml(label || '');
        const cfg = getAction(actionName);
        if (!cfg || !cfg.enabled || !cfg.key) {
            return safeLabel;
        }
        const combo = escapeHtml(formatCombo(cfg.key, cfg.shift));
        if (!safeLabel) {
            return `<kbd class="hm-kbd-tip">${combo}</kbd>`;
        }
        return `<span class="hm-tip-wrap"><span>${safeLabel}</span><kbd class="hm-kbd-tip">${combo}</kbd></span>`;
    }

    function buildPlainTitle(label, actionName) {
        const cfg = getAction(actionName);
        if (!cfg || !cfg.enabled || !cfg.key) {
            return label || '';
        }
        const combo = formatCombo(cfg.key, cfg.shift);
        return label ? `${label} (${combo})` : combo;
    }

    function applyTooltipToElement(el) {
        if (!el || el.nodeType !== 1) return;
        const actionName = el.getAttribute('data-shortcut-action') || '';
        const cfg = getAction(actionName);

        let baseLabel = el.getAttribute('data-shortcut-label');
        if (baseLabel === null) {
            const existingTitle = el.getAttribute('title') || el.getAttribute('data-bs-original-title') || '';
            baseLabel = existingTitle || (cfg ? cfg.label : '');
            if (baseLabel) {
                el.setAttribute('data-shortcut-label', baseLabel);
            }
        }

        const hasBootstrapTooltip = typeof window.bootstrap !== 'undefined' && typeof window.bootstrap.Tooltip === 'function';
        if (hasBootstrapTooltip) {
            const htmlContent = buildTooltipHtml(baseLabel, actionName);
            const placement = el.getAttribute('data-shortcut-placement') || el.getAttribute('data-bs-placement') || 'auto';

            // Clear native title so browser never shows a duplicate tooltip
            el.removeAttribute('title');
            if (!el.hasAttribute('data-bs-toggle')) {
                el.setAttribute('data-bs-toggle', 'tooltip');
            }
            el.setAttribute('data-bs-html', 'true');
            el.setAttribute('data-bs-placement', placement);
            el.setAttribute('data-bs-custom-class', 'hm-shortcut-tooltip');
            el.setAttribute('data-bs-title', htmlContent);

            const existing = window.bootstrap.Tooltip.getInstance(el);
            if (existing) {
                if (typeof existing.setContent === 'function') {
                    existing.setContent({ '.tooltip-inner': htmlContent });
                } else {
                    existing.dispose();
                    new window.bootstrap.Tooltip(el, {
                        html: true,
                        trigger: 'hover focus',
                        placement: placement,
                        customClass: 'hm-shortcut-tooltip',
                        title: htmlContent
                    });
                }
            } else {
                new window.bootstrap.Tooltip(el, {
                    html: true,
                    trigger: 'hover focus',
                    placement: placement,
                    customClass: 'hm-shortcut-tooltip',
                    title: htmlContent
                });
            }
        } else {
            // Standalone fallback (e.g. if Bootstrap JS is not loaded)
            el.setAttribute('title', buildPlainTitle(baseLabel, actionName));
        }

        // Update any visible shortcut badge inside this element
        const kbdTargets = el.querySelectorAll('[data-shortcut-badge]');
        kbdTargets.forEach((badge) => {
            const explicitAction = badge.getAttribute('data-shortcut-badge');
            updateBadgeElement(badge, explicitAction || actionName);
        });
    }

    function updateBadgeElement(badge, actionName) {
        if (!badge) return;
        const cfg = getAction(actionName);
        if (cfg && cfg.enabled && cfg.key) {
            badge.textContent = formatCombo(cfg.key, cfg.shift);
            badge.classList.remove('hm-kbd-hidden');
        } else {
            badge.textContent = '';
            badge.classList.add('hm-kbd-hidden');
        }
    }

    function applyBadges(root) {
        const container = root || document;
        const badges = container.querySelectorAll('[data-shortcut-badge]');
        badges.forEach((badge) => {
            const explicitAction = badge.getAttribute('data-shortcut-badge');
            if (explicitAction) {
                updateBadgeElement(badge, explicitAction);
            } else {
                const parentAction = badge.closest('[data-shortcut-action]')?.getAttribute('data-shortcut-action') || '';
                if (parentAction) {
                    updateBadgeElement(badge, parentAction);
                }
            }
        });
    }

    function applyTooltips(root) {
        const container = root || document;
        const elements = container.querySelectorAll('[data-shortcut-action]');
        elements.forEach(applyTooltipToElement);
        applyBadges(container);

        // Enhance keyboard guide button tooltip if present
        const guideBtn = document.getElementById('btnOpenShortcutsGuide');
        if (guideBtn && typeof window.bootstrap !== 'undefined' && typeof window.bootstrap.Tooltip === 'function' && !window.bootstrap.Tooltip.getInstance(guideBtn)) {
            guideBtn.removeAttribute('title');
            new window.bootstrap.Tooltip(guideBtn, {
                html: true,
                trigger: 'hover focus',
                placement: 'bottom',
                customClass: 'hm-shortcut-tooltip',
                title: '<span class="hm-tip-wrap"><span>Atajos de teclado</span><kbd class="hm-kbd-tip">?</kbd></span>'
            });
        }
    }

    function setElementLabel(el, newLabel) {
        if (!el) return;
        el.setAttribute('data-shortcut-label', String(newLabel || ''));
        applyTooltipToElement(el);
    }

    function detectCurrentScope() {
        if (document.getElementById('btnModePresentation') || document.getElementById('btnAutoplayToggle')) {
            return 'slides';
        }
        if (document.getElementById('btnBibleModePresentation') || document.getElementById('btnOpenBibleSearch')) {
            return 'bible';
        }
        if (document.getElementById('externalStage')) {
            return 'projector';
        }
        if (document.getElementById('songSearch')) {
            return 'songs';
        }
        return null;
    }

    function buildGuideGroupHtml(scopeInfo, items, isCurrent) {
        if (!items.length) return '';
        const rows = items.map((item) => {
            const combo = escapeHtml(formatCombo(item.key, item.shift));
            const desc = item.description ? `<div class="hm-guide-desc">${escapeHtml(item.description)}</div>` : '';
            return `<div class="hm-guide-item">
                <div class="hm-guide-item-text">
                    <div class="hm-guide-label">${escapeHtml(item.label)}</div>
                    ${desc}
                </div>
                <kbd class="hm-kbd-keycap">${combo}</kbd>
            </div>`;
        }).join('');

        const badge = isCurrent ? '<span class="hm-guide-current-pill">Pantalla actual</span>' : '';
        return `<div class="hm-guide-section${isCurrent ? ' is-current' : ''}">
            <div class="hm-guide-section-head">
                <span class="hm-guide-section-title">
                    <i class="bi ${escapeHtml(scopeInfo.icon || 'bi-keyboard')} me-1"></i>${escapeHtml(scopeInfo.label || scopeInfo.scope)}
                </span>
                ${badge}
            </div>
            <div class="hm-guide-grid">${rows}</div>
        </div>`;
    }

    function renderGuideModal() {
        const body = document.getElementById('hmShortcutsGuideBody');
        if (!body) return;

        const currentScope = detectCurrentScope();
        const grouped = {};
        Object.keys(payload).forEach((actionKey) => {
            const item = payload[actionKey];
            if (!item || !item.enabled || !item.key) return;
            const sc = item.scope || 'other';
            if (!grouped[sc]) grouped[sc] = [];
            grouped[sc].push(item);
        });

        const scopeList = scopesMeta.length
            ? scopesMeta.slice()
            : Object.keys(grouped).map((sc) => ({ scope: sc, label: sc, icon: 'bi-keyboard' }));

        const currentParts = [];
        const otherParts = [];

        scopeList.forEach((scInfo) => {
            const items = grouped[scInfo.scope] || [];
            if (!items.length) return;
            if (currentScope && scInfo.scope === currentScope) {
                currentParts.push(buildGuideGroupHtml(scInfo, items, true));
            } else {
                otherParts.push(buildGuideGroupHtml(scInfo, items, false));
            }
        });

        let html = '';
        if (currentParts.length) {
            html += currentParts.join('');
            if (otherParts.length) {
                html += `<details class="hm-guide-more mt-3">
                    <summary class="hm-guide-more-summary">
                        <span>Ver atajos de otras pantallas</span>
                        <i class="bi bi-chevron-down hm-guide-more-chevron"></i>
                    </summary>
                    <div class="pt-3 d-flex flex-column gap-3">${otherParts.join('')}</div>
                </details>`;
            }
        } else if (otherParts.length) {
            html += `<div class="d-flex flex-column gap-3">${otherParts.join('')}</div>`;
        } else {
            html += '<div class="text-center text-muted py-4 small">Todos los atajos de teclado están desactivados actualmente.</div>';
        }

        html += `<div class="hm-guide-footer-note mt-3">
            <i class="bi bi-shield-check"></i>
            <span>Los atajos no interfieren con comandos nativos de ${isMac ? 'macOS (Cmd ⌘, Option ⌥)' : 'Windows (Ctrl, Alt)'} y no se activan mientras escribes. Presiona <kbd class="hm-kbd-keycap hm-kbd-keycap-sm">?</kbd> en cualquier momento para abrir esta guía.</span>
        </div>`;

        body.innerHTML = html;
    }

    function openGuideModal() {
        const modalEl = document.getElementById('hmShortcutsGuideModal');
        if (!modalEl || typeof window.bootstrap === 'undefined') return;
        renderGuideModal();
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function initGuideInteractions() {
        const modalEl = document.getElementById('hmShortcutsGuideModal');
        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', renderGuideModal);
        }

        document.addEventListener('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.key !== '?') return;
            if (isEditableTarget(e.target)) return;
            const guideModal = document.getElementById('hmShortcutsGuideModal');
            if (!guideModal || typeof window.bootstrap === 'undefined') return;
            if (guideModal.classList.contains('show')) {
                e.preventDefault();
                window.bootstrap.Modal.getOrCreateInstance(guideModal).hide();
                return;
            }
            if (hasOpenModal()) return;
            e.preventDefault();
            openGuideModal();
        });
    }

    window.hmShortcuts = {
        isMac: isMac,
        actions: payload,
        scopes: scopesMeta,
        getAction: getAction,
        matches: matches,
        isEditableTarget: isEditableTarget,
        hasOpenModal: hasOpenModal,
        formatKey: formatKey,
        formatCombo: formatCombo,
        validateKeyEvent: validateKeyEvent,
        applyTooltips: applyTooltips,
        applyBadges: applyBadges,
        updateBadgeElement: updateBadgeElement,
        setElementLabel: setElementLabel,
        detectCurrentScope: detectCurrentScope,
        openGuideModal: openGuideModal
    };

    function findPrimarySearchInput() {
        const candidates = document.querySelectorAll(
            'input[data-shortcut-search], #songSearch, #authorCatalogSearch, #typeCatalogSearch, #tagTableSearch, main input[type="search"]'
        );
        for (let i = 0; i < candidates.length; i++) {
            const el = candidates[i];
            if (!el || el.disabled) continue;
            if (el.closest('.modal:not(.show), .offcanvas:not(.show), .d-none')) continue;
            if (el.offsetParent === null) continue;
            return el;
        }
        return null;
    }

    function initGlobalSearchFocus() {
        // Auto-sync .hm-search-kbd-hint inside catalog search boxes (.hm-pill-search)
        document.querySelectorAll('.hm-pill-search.has-kbd-hint').forEach((wrap) => {
            const input = wrap.querySelector('input[type="search"], input[type="text"]');
            const hint  = wrap.querySelector('.hm-search-kbd-hint');
            if (!input || !hint) return;
            const sync = () => {
                const cfg = getAction('songs.focus_search');
                const active = Boolean(cfg && cfg.enabled && cfg.key);
                const hasText = input.value.trim() !== '';
                const isFocused = document.activeElement === input;
                hint.classList.toggle('is-faded', !active || hasText || isFocused);
            };
            hint.addEventListener('click', () => {
                input.focus();
                input.select();
            });
            input.addEventListener('focus', sync);
            input.addEventListener('blur', sync);
            input.addEventListener('input', sync);
            sync();
        });

        document.addEventListener('keydown', function (e) {
            if (e.defaultPrevented) return;
            if (document.querySelector('.offcanvas.show')) return;
            if (!matches(e, 'songs.focus_search')) return;
            // Bible page handles its own bible.search modal
            if (document.getElementById('btnOpenBibleSearch')) return;
            const input = findPrimarySearchInput();
            if (!input) return;
            e.preventDefault();
            input.focus();
            if (typeof input.select === 'function') {
                input.select();
            }
        });
    }

    function boot() {
        applyTooltips(document);
        initGuideInteractions();
        initGlobalSearchFocus();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
