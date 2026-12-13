(() => {
    const cfg = window.HM_SONGS_CONFIG || {};
    const BASE_URL           = String(cfg.baseUrl || '');
    const API_LIST_URL       = String(cfg.apiListUrl || `${BASE_URL}/songs/api/list`);
    const FAVORITE_URL_BASE  = String(cfg.favoriteUrlBase || `${BASE_URL}/songs/favorite/`);
    const PREVIEW_URL_BASE   = String(cfg.previewUrlBase || `${BASE_URL}/songs/preview/`);
    const SLIDES_URL_BASE    = String(cfg.slidesUrlBase || `${BASE_URL}/songs/slides/`);
    const EDIT_URL_BASE      = String(cfg.editUrlBase || `${BASE_URL}/songs/edit/`);
    const DELETE_URL_BASE    = String(cfg.deleteUrlBase || `${BASE_URL}/songs/delete/`);
    const RESTORE_URL_BASE   = String(cfg.restoreUrlBase || `${BASE_URL}/songs/restore/`);
    const TRANSFER_URL_BASE  = String(cfg.transferUrlBase || `${BASE_URL}/songs/transfer/`);
    const TRANSFER_BULK_URL  = String(cfg.transferBulkUrl || `${BASE_URL}/songs/transfer-repertoire`);
    const TRANSFER_TARGETS   = Array.isArray(cfg.transferTargets) ? cfg.transferTargets : [];
    const CSRF_TOKEN         = String(cfg.csrfToken || '');
    const USER_ID            = Number(cfg.userId || 0);
    const SELECTED_CHURCH_ID = Number(cfg.selectedChurchId || 0);
    const MODE               = String(cfg.mode || 'active');
    const SHOW_BULK_COL      = Boolean(cfg.showBulkCol);
    const SHOW_DELETED       = Boolean(cfg.showDeleted);
    const SHOW_DRAFTS        = Boolean(cfg.showDrafts);
    const IS_ADMIN            = Boolean(cfg.isAdmin);
    const FACET_OPTIONS       = (cfg.facetOptions && typeof cfg.facetOptions === 'object') ? cfg.facetOptions : {};
    const SETLISTS_API_BASE   = String(cfg.setlistsApiBase || `${BASE_URL}/songs/api/setlists`);
    const INITIAL_SETLISTS    = Array.isArray(cfg.initialSetlists) ? cfg.initialSetlists : [];
    const CAN_MANAGE_SETLISTS = Boolean(cfg.canManageSetlists);

    const PAGE_SIZE_KEY   = `himnario_songs_page_size_u${USER_ID}`;
    const SETLIST_KEY     = `hm_setlist_v1_${SELECTED_CHURCH_ID}_${USER_ID}`;
    const QUICK_QUEUE_KEY = 'hm_quick_queue_v1';

    const searchInput          = document.getElementById('songSearch');
    const searchFieldSelect    = document.getElementById('songSearchField');
    const searchValueSelect    = document.getElementById('songSearchValueSelect');
    const searchContentStatus  = document.getElementById('searchContentStatus');
    const selectAllCheckbox    = document.getElementById('selectAllVisible');
    const btnExportSelected    = document.getElementById('btnExportSelected');
    const btnExportSelectedPdf = document.getElementById('btnExportSelectedPdf');
    const btnPrintSelected     = document.getElementById('btnPrintSelected');
    const btnTransferSelected  = document.getElementById('btnTransferSelected');
    const selectedCountSpans   = Array.from(document.querySelectorAll('.hm-selected-count'));
    const visibleSongsCount    = document.getElementById('visibleSongsCount');
    const songsTable           = document.getElementById('songsTable');
    const tbody                = songsTable ? songsTable.querySelector('tbody') : null;
    const paginationFooter     = document.getElementById('songsPaginationFooter');
    const paginationInfo       = document.getElementById('paginationInfo');
    const paginationList       = document.getElementById('songsPagination');
    const pageSizeSelect       = document.getElementById('pageSizeSelect');
    const btnFilterFavorites   = document.getElementById('btnFilterFavorites');
    const favoritesFilterCount = document.getElementById('favoritesFilterCount');
    const btnFilterNotes       = document.getElementById('btnFilterNotes');
    const letterButtons        = Array.from(document.querySelectorAll('.hm-letter-btn[data-letter]'));
    const repertoireHiddenWrap = document.getElementById('repertoireHiddenInputs');

    const initialPag = (cfg.initialPagination && typeof cfg.initialPagination === 'object')
        ? cfg.initialPagination
        : { page: 1, per_page: 20, total: 0, total_pages: 1 };

    let activeLetter   = '';
    let onlyFavorites  = false;
    let onlyNotes      = false;
    let currentPage    = Number(initialPag.page || 1);
    let pageSize       = Number(initialPag.per_page || 20);
    let totalItems     = Number(initialPag.total || 0);
    let totalPages     = Number(initialPag.total_pages || 1);
    let favoritesCount = Number(cfg.initialFavoritesCount || 0);

    let searchDebounceTimer = null;
    let activeAbortCtrl     = null;
    let skeletonTimer       = null;

    // Mapa persistente de metadatos de canciones conocidas (para Centro de exportación multi-página)
    const songMetaMap = new Map();
    let setlistIds    = [];

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const SEARCH_PLACEHOLDERS = {
        '':       'Buscar por código, título, tono, autor, tópico, tipo o idioma...',
        code:     'Buscar por código...',
        title:    'Buscar por título...',
        tone:     'Buscar por tono...',
        author:   'Buscar por autor o intérprete...',
        topic:    'Buscar por tópico...',
        type:     'Buscar por tipo de canción...',
        language: 'Buscar por idioma...',
        content:  'Buscar frase o palabra dentro de las diapositivas...',
    };

    const SELECTABLE_FIELDS = {
        tone:     'Todos los tonos',
        type:     'Todos los tipos',
        language: 'Todos los idiomas',
        author:   'Todos los autores',
        topic:    'Todos los tópicos',
    };

    // Sembrar songMetaMap desde las filas iniciales SSR
    function seedMetaFromDom() {
        if (!tbody) return;
        tbody.querySelectorAll('tr.song-row').forEach((row) => {
            const id = String(row.dataset.songId || '');
            if (!id) return;
            songMetaMap.set(id, {
                id,
                title:  (row.querySelector('.hm-song-title-link')?.textContent || '').trim(),
                code:   (row.dataset.searchCode || '').trim(),
                tone:   (row.dataset.searchTone || '').trim(),
                type:   (row.dataset.searchType || '').trim(),
                pagina: (row.dataset.songPagina || '').trim(),
                numero: (row.dataset.songNumero || '').trim(),
            });
        });
    }

    function seedMetaFromItems(items) {
        if (!Array.isArray(items)) return;
        items.forEach((s) => {
            const id = String(s.id || '');
            if (!id) return;
            songMetaMap.set(id, {
                id,
                title:  String(s.titulo || '').trim(),
                code:   String(s.codigo || '').trim(),
                tone:   String(s.tono || '').trim(),
                type:   String(s.tipo_nombre || '').trim(),
                pagina: s.pagina ? String(s.pagina) : '',
                numero: s.numero ? String(s.numero) : '',
            });
        });
    }

    function syncRepertoireHiddenInputs() {
        if (!repertoireHiddenWrap) return;
        repertoireHiddenWrap.innerHTML = '';
        setlistIds.forEach((id) => {
            const input = document.createElement('input');
            input.type  = 'hidden';
            input.name  = 'song_ids[]';
            input.value = id;
            repertoireHiddenWrap.appendChild(input);
        });
    }

    function updateSelectionUI() {
        const count = setlistIds.length;
        selectedCountSpans.forEach((span) => { span.textContent = String(count); });
        if (btnExportSelected) btnExportSelected.disabled = count === 0;
        if (btnExportSelectedPdf) btnExportSelectedPdf.disabled = count === 0;
        if (btnPrintSelected) btnPrintSelected.disabled = count === 0;
        if (btnTransferSelected) btnTransferSelected.disabled = count === 0;
        syncRepertoireHiddenInputs();
    }

    function syncPageCheckboxesFromSetlist() {
        if (!tbody) return;
        const idSet = new Set(setlistIds);
        const cbs   = Array.from(tbody.querySelectorAll('.song-checkbox'));
        cbs.forEach((cb) => {
            cb.checked = idSet.has(String(cb.value));
        });
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = cbs.length > 0 && cbs.every((cb) => cb.checked);
        }
    }

    function syncFilterButtonsUI() {
        letterButtons.forEach((b) => {
            const bLetter = b.dataset.letter || '';
            if (bLetter === '') {
                b.classList.toggle('active', activeLetter === '' && !onlyFavorites && !onlyNotes);
            } else {
                b.classList.toggle('active', bLetter === activeLetter);
            }
        });
        if (btnFilterFavorites) {
            btnFilterFavorites.classList.toggle('active', onlyFavorites);
            btnFilterFavorites.setAttribute('aria-pressed', onlyFavorites ? 'true' : 'false');
        }
        if (btnFilterNotes) {
            btnFilterNotes.classList.toggle('active', onlyNotes);
            btnFilterNotes.setAttribute('aria-pressed', onlyNotes ? 'true' : 'false');
        }
    }

    function updateFavoritesCountBadge() {
        if (!favoritesFilterCount) return;
        const safeCount = Math.max(0, favoritesCount);
        favoritesFilterCount.textContent = safeCount > 0 ? String(safeCount) : '';
        favoritesFilterCount.classList.toggle('d-none', safeCount === 0);
    }

    function setContentStatus(text, toneClass = 'text-muted') {
        if (!searchContentStatus) return;
        if (!text) {
            searchContentStatus.textContent = '';
            searchContentStatus.className   = 'small text-muted mb-0 d-none';
            return;
        }
        searchContentStatus.textContent = text;
        searchContentStatus.className   = `small ${toneClass} mb-0`;
    }

    function updateHeaderCount(total) {
        if (!visibleSongsCount) return;
        visibleSongsCount.textContent = total === 1
            ? '1 canción disponible'
            : `${total} canciones disponibles`;
    }

    function renderPaginationControls() {
        if (!paginationList || !paginationFooter) return;
        paginationFooter.classList.toggle('d-none', totalItems === 0);
        if (totalItems === 0) return;

        const startIdx = (currentPage - 1) * pageSize + 1;
        const endIdx   = Math.min(currentPage * pageSize, totalItems);
        if (paginationInfo) {
            paginationInfo.textContent = `Mostrando ${startIdx}–${endIdx} de ${totalItems}`;
        }

        paginationList.innerHTML = '';
        if (totalPages <= 1) return;

        function addPageItem(label, targetPage, disabled = false, active = false, ariaLabel = '') {
            const li = document.createElement('li');
            li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'page-link';
            btn.innerHTML = label;
            if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
            if (!disabled && !active && targetPage !== null) {
                btn.addEventListener('click', () => {
                    fetchSongs(targetPage, { scrollTop: true });
                });
            }
            li.appendChild(btn);
            paginationList.appendChild(li);
        }

        addPageItem('<i class="bi bi-chevron-left"></i>', currentPage - 1, currentPage === 1, false, 'Página anterior');

        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }

        pages.forEach((p) => {
            if (p === '...') {
                addPageItem('&hellip;', null, true, false);
            } else {
                addPageItem(String(p), p, false, p === currentPage);
            }
        });

        addPageItem('<i class="bi bi-chevron-right"></i>', currentPage + 1, currentPage === totalPages, false, 'Página siguiente');
    }

    function renderSkeletonRows() {
        if (!tbody) return;
        const cols = SHOW_BULK_COL ? 8 : 7;
        const rowCount = Math.min(pageSize, 8);
        let html = '';
        for (let i = 0; i < rowCount; i++) {
            html += `<tr class="placeholder-glow hm-skeleton-row">`;
            if (SHOW_BULK_COL) {
                html += `<td class="text-center hm-col-check"><span class="placeholder rounded" style="width:16px;height:16px;"></span></td>`;
            }
            const titleW = 45 + ((i * 13) % 35);
            html += `
                <td class="hm-col-title">
                    <span class="placeholder col-6 rounded" style="width:${titleW}%;height:1rem;"></span>
                    <div class="mt-1 d-md-none"><span class="placeholder col-4 rounded" style="height:0.75rem;"></span></div>
                </td>
                <td class="text-center d-none d-md-table-cell"><span class="placeholder col-6 rounded"></span></td>
                <td class="text-center d-none d-md-table-cell"><span class="placeholder col-6 rounded"></span></td>
                <td class="d-none d-md-table-cell"><span class="placeholder col-7 rounded-pill"></span></td>
                <td class="d-none d-md-table-cell"><span class="placeholder col-8 rounded-pill"></span></td>
                <td class="d-none d-md-table-cell"><span class="placeholder col-9 rounded"></span></td>
                <td class="text-end"><span class="placeholder col-6 rounded"></span></td>
            `;
            html += `</tr>`;
        }
        if (cols < 7) return;
        tbody.innerHTML = html;
    }

    function renderSongRowHtml(s) {
        const id       = Number(s.id || 0);
        const title    = escapeHtml(s.titulo || '');
        const code     = escapeHtml(s.codigo || '');
        const tone     = escapeHtml(s.tono || '');
        const typeName = escapeHtml(s.tipo_nombre || '');
        const authors  = escapeHtml(s.autores || '');
        const pagina   = s.pagina ? String(s.pagina) : '';
        const numero   = s.numero ? String(s.numero) : '';
        const isFav    = Boolean(s.is_favorite);
        const targetKey = escapeHtml(s.song_target_key || '');

        let badgesHtml = '';
        if (s.borrador) {
            badgesHtml += `
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-normal" style="font-size: 0.68rem;">
                    <i class="bi bi-file-earmark-text me-1"></i>Borrador
                </span>`;
            if (IS_ADMIN && s.draft_owner_label) {
                badgesHtml += `
                <span class="badge rounded-pill bg-body-tertiary text-body-secondary border fw-normal" style="font-size: 0.68rem;" title="Propietario del borrador">
                    <i class="bi bi-person me-1"></i>${escapeHtml(s.draft_owner_label)}
                </span>`;
            }
        }
        if (s.visible === false) {
            badgesHtml += `
                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border fw-normal" style="font-size: 0.68rem;" title="Solo visible para el creador y el Administrador">
                    <i class="bi bi-eye-slash me-1"></i>Oculta
                </span>`;
        }
        if (s.dominio_publico) {
            badgesHtml += `
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle fw-normal" style="font-size: 0.68rem;" title="Obra marcada como Dominio público">
                    <i class="bi bi-globe2 me-1"></i>Dominio público
                </span>`;
        }

        let mobileMetaHtml = '';
        if (tone) {
            mobileMetaHtml += `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">${tone}</span>`;
        }
        mobileMetaHtml += `<span class="badge rounded-pill text-bg-light border text-secondary">${typeName}</span>`;
        if (authors) {
            mobileMetaHtml += `<span class="text-muted text-truncate hm-song-mobile-author">${authors}</span>`;
        }

        let tagsHtml = '';
        if (Array.isArray(s.tags) && s.tags.length > 0) {
            const tagSpans = s.tags.map((t) => {
                const cls = escapeHtml(t.badge_class || 'bg-primary-subtle text-primary-emphasis border border-primary-subtle');
                return `<span class="badge rounded-pill ${cls} fw-normal" style="font-size: 0.7rem;">#${escapeHtml(t.nombre || '')}</span>`;
            }).join('');
            tagsHtml = `<div class="d-flex flex-wrap gap-1 mt-1">${tagSpans}</div>`;
        }

        const snippetText = String(s.snippet || '').trim();
        const snippetHtml = snippetText !== ''
            ? `<div class="hm-lyrics-match-snippet small text-primary-emphasis fst-italic mt-1">“…${escapeHtml(snippetText)}…”</div>`
            : `<div class="hm-lyrics-match-snippet small text-primary-emphasis fst-italic mt-1 d-none"></div>`;

        // Acciones escritorio
        let desktopActions = `
            <button type="button"
                    class="hm-back-btn btn-preview-song"
                    data-song-id="${id}"
                    data-song-title="${title}"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#songPreviewOffcanvas"
                    aria-controls="songPreviewOffcanvas"
                    title="Vista previa"
                    aria-label="Vista previa">
                <i class="bi bi-eye"></i>
            </button>`;

        if (!SHOW_DELETED && !SHOW_DRAFTS) {
            desktopActions += `
            <button type="button"
                    class="hm-back-btn hm-fav-btn ${isFav ? 'is-favorite' : ''}"
                    data-fav-song-id="${id}"
                    aria-pressed="${isFav ? 'true' : 'false'}"
                    title="${isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'}">
                <i class="bi ${isFav ? 'bi-heart-fill' : 'bi-heart'}"></i>
            </button>`;
        }

        if (SHOW_DELETED && IS_ADMIN) {
            desktopActions += `
            <button type="submit"
                    form="hmSingleActionForm"
                    formaction="${escapeHtml(RESTORE_URL_BASE + id)}"
                    class="btn btn-success btn-sm"
                    title="Restablecer canción al himnario activo"
                    data-confirm="¿Restablecer esta canción al himnario activo?"
                    data-confirm-title="Restablecer canción"
                    data-confirm-ok="Restablecer"
                    data-confirm-variant="success">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Restablecer
            </button>`;
        } else {
            if (s.row_has_transfer_target) {
                desktopActions += `
                <button type="button"
                        class="hm-back-btn btn-transfer-song"
                        data-song-id="${id}"
                        data-song-title="${title}"
                        data-song-target-key="${targetKey}"
                        data-bs-toggle="modal"
                        data-bs-target="#transferSongModal"
                        title="Copiar a otro espacio"
                        aria-label="Copiar a otro espacio">
                    <i class="bi bi-arrow-left-right"></i>
                </button>`;
            }
            if (s.can_edit) {
                desktopActions += `
                <a href="${escapeHtml(EDIT_URL_BASE + id)}"
                   class="hm-back-btn hm-back-btn-primary" title="Editar" aria-label="Editar">
                    <i class="bi bi-pencil-square"></i>
                </a>`;
            }
            if (s.can_delete) {
                desktopActions += `
                <button type="submit"
                        form="hmSingleActionForm"
                        formaction="${escapeHtml(DELETE_URL_BASE + id)}"
                        class="hm-back-btn hm-back-btn-danger"
                        title="Eliminar" aria-label="Eliminar"
                        data-confirm="¿Seguro que deseas eliminar esta canción?"
                        data-confirm-title="Eliminar canción"
                        data-confirm-ok="Eliminar"
                        data-confirm-variant="danger">
                    <i class="bi bi-trash"></i>
                </button>`;
            }
        }

        // Acciones móvil
        let mobileItems = `
            <li>
                <button type="button"
                        class="dropdown-item d-flex align-items-center gap-2 btn-preview-song"
                        data-song-id="${id}"
                        data-song-title="${title}"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#songPreviewOffcanvas"
                        aria-controls="songPreviewOffcanvas">
                    <i class="bi bi-eye text-muted"></i>
                    <span>Vista previa</span>
                </button>
            </li>`;

        if (!SHOW_DELETED && !SHOW_DRAFTS) {
            mobileItems += `
            <li>
                <button type="button"
                        class="dropdown-item d-flex align-items-center gap-2 hm-fav-btn ${isFav ? 'is-favorite' : ''}"
                        data-fav-song-id="${id}"
                        aria-pressed="${isFav ? 'true' : 'false'}">
                    <i class="bi ${isFav ? 'bi-heart-fill text-danger' : 'bi-heart text-muted'}"></i>
                    <span class="hm-fav-label">${isFav ? 'Quitar de favoritos' : 'Agregar a favoritos'}</span>
                </button>
            </li>`;
        }

        if (SHOW_DELETED && IS_ADMIN) {
            mobileItems += `
            <li><hr class="dropdown-divider my-1"></li>
            <li>
                <button type="submit"
                        form="hmSingleActionForm"
                        formaction="${escapeHtml(RESTORE_URL_BASE + id)}"
                        class="dropdown-item d-flex align-items-center gap-2 text-success"
                        data-confirm="¿Restablecer esta canción al himnario activo?"
                        data-confirm-title="Restablecer canción"
                        data-confirm-ok="Restablecer"
                        data-confirm-variant="success">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Restablecer</span>
                </button>
            </li>`;
        } else {
            if (s.row_has_transfer_target) {
                mobileItems += `
                <li>
                    <button type="button"
                            class="dropdown-item d-flex align-items-center gap-2 btn-transfer-song"
                            data-song-id="${id}"
                            data-song-title="${title}"
                            data-song-target-key="${targetKey}"
                            data-bs-toggle="modal"
                            data-bs-target="#transferSongModal">
                        <i class="bi bi-arrow-left-right text-muted"></i>
                        <span>Copiar a otro espacio</span>
                    </button>
                </li>`;
            }
            if (s.can_edit) {
                mobileItems += `
                <li>
                    <a href="${escapeHtml(EDIT_URL_BASE + id)}"
                       class="dropdown-item d-flex align-items-center gap-2 text-primary">
                        <i class="bi bi-pencil-square"></i>
                        <span>Editar</span>
                    </a>
                </li>`;
            }
            if (s.can_delete) {
                mobileItems += `
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <button type="submit"
                            form="hmSingleActionForm"
                            formaction="${escapeHtml(DELETE_URL_BASE + id)}"
                            class="dropdown-item d-flex align-items-center gap-2 text-danger"
                            data-confirm="¿Seguro que deseas eliminar esta canción?"
                            data-confirm-title="Eliminar canción"
                            data-confirm-ok="Eliminar"
                            data-confirm-variant="danger">
                        <i class="bi bi-trash"></i>
                        <span>Eliminar</span>
                    </button>
                </li>`;
            }
        }

        const bulkTd = SHOW_BULK_COL
            ? `<td class="text-center hm-col-check"><input class="form-check-input song-checkbox" type="checkbox" value="${id}"></td>`
            : '';

        const toneCell = tone
            ? `<span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">${tone}</span>`
            : `<span class="text-muted small">—</span>`;

        return `
            <tr class="song-row"
                data-song-id="${id}"
                data-song-pagina="${escapeHtml(pagina)}"
                data-song-numero="${escapeHtml(numero)}"
                data-is-favorite="${isFav ? '1' : '0'}"
                data-search-code="${code}"
                data-search-tone="${tone}"
                data-search-type="${typeName}">
                ${bulkTd}
                <td class="hm-col-title">
                    <div class="fw-semibold d-flex flex-wrap align-items-center gap-1">
                        <a href="${escapeHtml(SLIDES_URL_BASE + id)}" class="hm-song-title-link text-decoration-none" title="Abrir presentación">
                            <span>${title}</span>
                        </a>
                        ${badgesHtml}
                    </div>
                    <div class="d-md-none hm-song-mobile-meta mt-1">${mobileMetaHtml}</div>
                    ${tagsHtml}
                    ${snippetHtml}
                </td>
                <td class="text-center text-nowrap small text-muted d-none d-md-table-cell">${pagina || '—'}</td>
                <td class="text-center text-nowrap small text-muted d-none d-md-table-cell">${numero || '—'}</td>
                <td class="text-nowrap d-none d-md-table-cell">${toneCell}</td>
                <td class="text-nowrap d-none d-md-table-cell">
                    <span class="badge rounded-pill text-bg-light border text-secondary">${typeName}</span>
                </td>
                <td class="small text-muted d-none d-md-table-cell">${authors || '—'}</td>
                <td class="text-end text-nowrap">
                    <div class="d-none d-md-inline-flex align-items-center gap-1">${desktopActions}</div>
                    <div class="dropdown d-inline-block d-md-none">
                        <button type="button"
                                class="hm-back-btn"
                                data-bs-toggle="dropdown"
                                data-bs-popper-config='{"strategy":"fixed"}'
                                aria-expanded="false"
                                aria-label="Acciones de canción"
                                title="Acciones">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">${mobileItems}</ul>
                    </div>
                </td>
            </tr>`;
    }

    function renderRows(items) {
        if (!tbody) return;
        const colCount = SHOW_BULK_COL ? 8 : 7;
        if (!Array.isArray(items) || items.length === 0) {
            const hasActiveFilter = Boolean(
                activeLetter !== ''
                || onlyFavorites
                || onlyNotes
                || (searchInput && searchInput.value.trim() !== '')
                || (searchValueSelect && !searchValueSelect.classList.contains('d-none') && searchValueSelect.value !== '')
            );
            const emptyMsg = hasActiveFilter
                ? 'No hay canciones que coincidan con el filtro aplicado.'
                : (SHOW_DELETED ? 'No hay canciones eliminadas.' : (SHOW_DRAFTS ? 'No hay borradores guardados.' : 'No hay canciones registradas aún.'));
            tbody.innerHTML = `<tr><td colspan="${colCount}" class="text-center text-muted py-4">${emptyMsg}</td></tr>`;
            if (selectAllCheckbox) selectAllCheckbox.checked = false;
            return;
        }

        tbody.innerHTML = items.map(renderSongRowHtml).join('');
        syncPageCheckboxesFromSetlist();
    }

    async function fetchSongs(targetPage = 1, opts = {}) {
        const field = searchFieldSelect?.value || '';
        const q     = (searchInput && !searchInput.classList.contains('d-none')) ? searchInput.value.trim() : '';
        const val   = (searchValueSelect && !searchValueSelect.classList.contains('d-none')) ? (searchValueSelect.value || '') : '';

        if (field === 'content' && q.length === 1) {
            setContentStatus('Escribe al menos 2 caracteres para buscar dentro de las diapositivas.', 'text-warning-emphasis');
            return;
        }

        if (activeAbortCtrl) {
            activeAbortCtrl.abort();
        }
        clearTimeout(skeletonTimer);
        activeAbortCtrl = new AbortController();

        if (field === 'content' && q.length >= 2) {
            setContentStatus('Buscando dentro de las diapositivas...', 'text-muted');
        } else {
            setContentStatus('');
        }

        const params = new URLSearchParams();
        params.set('mode', MODE);
        params.set('page', String(Math.max(1, targetPage)));
        params.set('per_page', String(pageSize));
        if (SELECTED_CHURCH_ID > 0) params.set('church_id', String(SELECTED_CHURCH_ID));
        if (field !== '') params.set('field', field);
        if (q !== '') params.set('q', q);
        if (val !== '') params.set('value', val);
        if (activeLetter !== '') params.set('letter', activeLetter);
        if (onlyFavorites) params.set('fav', '1');
        if (onlyNotes) params.set('notes', '1');
        if (Array.isArray(opts.hydrateSetlistIds) && opts.hydrateSetlistIds.length > 0) {
            params.set('setlist_ids', opts.hydrateSetlistIds.join(','));
        }

        if (window.hmLoader) window.hmLoader.start(false);
        skeletonTimer = setTimeout(() => {
            renderSkeletonRows();
        }, 150);

        try {
            const res = await fetch(`${API_LIST_URL}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: activeAbortCtrl.signal,
            });
            const data = await res.json();
            clearTimeout(skeletonTimer);

            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo cargar el listado de canciones.');
            }

            const items = Array.isArray(data.items) ? data.items : [];
            const pag   = data.pagination || {};
            currentPage = Number(pag.page || 1);
            pageSize    = Number(pag.per_page || pageSize);
            totalItems  = Number(pag.total || 0);
            totalPages  = Number(pag.total_pages || 1);

            seedMetaFromItems(items);
            if (data.setlist_items && typeof data.setlist_items === 'object') {
                Object.values(data.setlist_items).forEach((m) => {
                    if (m && m.id) songMetaMap.set(String(m.id), m);
                });
                if (typeof window.__hmSetlistPruneAndRender === 'function') {
                    window.__hmSetlistPruneAndRender(data.setlist_items);
                }
            }

            renderRows(items);
            updateHeaderCount(totalItems);
            renderPaginationControls();

            if (field === 'content' && q.length >= 2) {
                setContentStatus(
                    totalItems === 1
                        ? `1 coincidencia en diapositivas para "${q}".`
                        : `${totalItems} coincidencias en diapositivas para "${q}".`,
                    'text-primary-emphasis fw-medium'
                );
            }

            if (opts.scrollTop && songsTable) {
                songsTable.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        } catch (err) {
            clearTimeout(skeletonTimer);
            if (err && err.name === 'AbortError') return;
            if (field === 'content') {
                setContentStatus('No se pudo completar la búsqueda en diapositivas.', 'text-danger');
            } else if (window.hmToast) {
                window.hmToast('No se pudo actualizar el listado. Intenta nuevamente.', 'danger');
            }
        } finally {
            if (window.hmLoader) window.hmLoader.done();
        }
    }

    function populateSearchValueSelect(field) {
        if (!searchValueSelect) return;
        if (!Object.prototype.hasOwnProperty.call(SELECTABLE_FIELDS, field)) {
            searchValueSelect.innerHTML = '';
            searchValueSelect.value = '';
            searchValueSelect.classList.add('d-none');
            searchInput?.classList.remove('d-none');
            return;
        }

        const rawList = Array.isArray(FACET_OPTIONS[field]) ? FACET_OPTIONS[field] : [];
        searchValueSelect.innerHTML = '';
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = SELECTABLE_FIELDS[field];
        searchValueSelect.appendChild(defOpt);

        rawList.forEach((label) => {
            const opt = document.createElement('option');
            opt.value = label;
            opt.textContent = field === 'topic' ? `#${label}` : label;
            searchValueSelect.appendChild(opt);
        });

        if (searchInput) {
            searchInput.value = '';
            searchInput.classList.add('d-none');
        }
        searchValueSelect.value = '';
        searchValueSelect.classList.remove('d-none');
    }

    function triggerSearch(immediate = false) {
        clearTimeout(searchDebounceTimer);
        const field = searchFieldSelect?.value || '';
        const q     = (searchInput?.value || '').trim();

        if (field === 'content' && q.length === 1) {
            setContentStatus('Escribe al menos 2 caracteres para buscar dentro de las diapositivas.', 'text-warning-emphasis');
            return;
        }
        if (immediate) {
            fetchSongs(1);
        } else {
            searchDebounceTimer = setTimeout(() => fetchSongs(1), 260);
        }
    }

    // --- Listeners de búsqueda y filtros ---
    searchFieldSelect?.addEventListener('change', () => {
        const field = searchFieldSelect.value || '';
        if (searchInput) {
            searchInput.placeholder = SEARCH_PLACEHOLDERS[field] || SEARCH_PLACEHOLDERS[''];
        }
        populateSearchValueSelect(field);
        setContentStatus('');
        triggerSearch(true);
        if (Object.prototype.hasOwnProperty.call(SELECTABLE_FIELDS, field)) {
            searchValueSelect?.focus();
        } else {
            searchInput?.focus();
        }
    });

    searchValueSelect?.addEventListener('change', () => fetchSongs(1));
    searchInput?.addEventListener('input', () => triggerSearch(false));
    searchInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            triggerSearch(true);
        }
    });

    letterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const letter  = btn.dataset.letter || '';
            onlyFavorites = false;
            onlyNotes     = false;
            activeLetter  = (letter === '' || activeLetter === letter) ? '' : letter;
            syncFilterButtonsUI();
            fetchSongs(1);
        });
    });

    btnFilterFavorites?.addEventListener('click', () => {
        onlyFavorites = !onlyFavorites;
        if (onlyFavorites) {
            activeLetter = '';
            onlyNotes    = false;
        }
        syncFilterButtonsUI();
        fetchSongs(1);
    });

    btnFilterNotes?.addEventListener('click', () => {
        onlyNotes = !onlyNotes;
        if (onlyNotes) {
            activeLetter  = '';
            onlyFavorites = false;
        }
        syncFilterButtonsUI();
        fetchSongs(1);
    });

    pageSizeSelect?.addEventListener('change', () => {
        const val = Number(pageSizeSelect.value || 20);
        if ([20, 50, 100].includes(val)) {
            pageSize = val;
            try { localStorage.setItem(PAGE_SIZE_KEY, String(pageSize)); } catch {}
            fetchSongs(1);
        }
    });

    // --- Atajos de teclado e indicador del buscador ---
    function clearSearchTextOrValue() {
        let cleared = false;
        if (searchInput && searchInput.value !== '') {
            searchInput.value = '';
            cleared = true;
        }
        if (searchValueSelect && !searchValueSelect.classList.contains('d-none') && searchValueSelect.value !== '') {
            searchValueSelect.value = '';
            cleared = true;
        }
        if (cleared) {
            setContentStatus('');
            triggerSearch(true);
            syncSearchKbdHint();
        }
        return cleared;
    }

    function resetSearchFilterToAll() {
        if (!searchFieldSelect || searchFieldSelect.value === '') return false;
        searchFieldSelect.value = '';
        if (searchInput) {
            searchInput.placeholder = SEARCH_PLACEHOLDERS[''];
        }
        populateSearchValueSelect('');
        setContentStatus('');
        triggerSearch(true);
        syncSearchKbdHint();
        return true;
    }

    const searchKbdHint = document.getElementById('songSearchKbdHint');
    const searchKbdKey  = document.getElementById('songSearchKbdKey');

    function syncSearchKbdHint() {
        if (!searchKbdHint || !searchKbdKey) return;
        const selectVisible = Boolean(searchValueSelect && !searchValueSelect.classList.contains('d-none'));
        if (selectVisible) {
            searchKbdHint.classList.add('is-faded');
            return;
        }
        const hasText   = Boolean(searchInput && searchInput.value.trim() !== '');
        const hasFilter = Boolean(searchFieldSelect && searchFieldSelect.value !== '');
        const isFocused = document.activeElement === searchInput;
        const shortcuts = window.hmShortcuts;

        if (hasText || hasFilter) {
            const clearCfg = shortcuts ? shortcuts.getAction('songs.clear_search') : null;
            if (clearCfg && clearCfg.enabled && clearCfg.key) {
                searchKbdKey.setAttribute('data-shortcut-badge', 'songs.clear_search');
                shortcuts.updateBadgeElement(searchKbdKey, 'songs.clear_search');
                searchKbdHint.dataset.mode = 'clear';
                searchKbdHint.title = 'Limpiar búsqueda o filtro';
                searchKbdHint.classList.remove('is-faded');
                return;
            }
        }

        const focusCfg = shortcuts ? shortcuts.getAction('songs.focus_search') : null;
        if (focusCfg && focusCfg.enabled && focusCfg.key && !isFocused) {
            searchKbdKey.setAttribute('data-shortcut-badge', 'songs.focus_search');
            shortcuts.updateBadgeElement(searchKbdKey, 'songs.focus_search');
            searchKbdHint.dataset.mode = 'focus';
            searchKbdHint.title = 'Enfocar buscador';
            searchKbdHint.classList.remove('is-faded');
        } else {
            searchKbdHint.classList.add('is-faded');
        }
    }

    searchKbdHint?.addEventListener('click', () => {
        if (searchKbdHint.dataset.mode === 'clear') {
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            syncSearchKbdHint();
        } else if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    });

    searchInput?.addEventListener('input', syncSearchKbdHint);
    searchInput?.addEventListener('focus', syncSearchKbdHint);
    searchInput?.addEventListener('blur', syncSearchKbdHint);
    searchFieldSelect?.addEventListener('change', syncSearchKbdHint);
    searchValueSelect?.addEventListener('change', syncSearchKbdHint);
    window.addEventListener('DOMContentLoaded', syncSearchKbdHint);

    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (document.querySelector('.modal.show')) return;

        const shortcuts         = window.hmShortcuts;
        const activeEl          = document.activeElement;
        const isInSearchInput   = activeEl === searchInput;
        const isInSearchSelect  = activeEl === searchValueSelect || activeEl === searchFieldSelect;
        const isInSearchControl = isInSearchInput || isInSearchSelect;
        const isInOtherEditable = activeEl && !isInSearchControl && (
            shortcuts ? shortcuts.isEditableTarget(activeEl) : (
                activeEl.tagName === 'INPUT'
                || activeEl.tagName === 'TEXTAREA'
                || activeEl.tagName === 'SELECT'
                || activeEl.isContentEditable
            )
        );
        if (isInOtherEditable) return;

        const clearCfg = shortcuts ? shortcuts.getAction('songs.clear_search') : { enabled: true, key: 'Delete', shift: false };
        const matchesClear = shortcuts
            ? shortcuts.matches(e, 'songs.clear_search', { allowEditable: isInSearchControl })
            : (e.key === 'Delete' && !e.shiftKey);
        const isMacBackspaceFallback = Boolean(clearCfg && clearCfg.enabled && clearCfg.key === 'Delete' && !clearCfg.shift && e.key === 'Backspace' && !e.shiftKey);

        if (matchesClear) {
            e.preventDefault();
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            return;
        }

        if (isMacBackspaceFallback) {
            if (isInSearchInput) {
                if (searchInput.value === '' && searchFieldSelect && searchFieldSelect.value !== '') {
                    e.preventDefault();
                    resetSearchFilterToAll();
                }
                return;
            }
            e.preventDefault();
            if (!clearSearchTextOrValue()) {
                resetSearchFilterToAll();
            }
            return;
        }

        if (isInSearchControl || (shortcuts && shortcuts.isEditableTarget(e.target))) return;
        if (document.querySelector('.offcanvas.show')) return;

        if (shortcuts && shortcuts.matches(e, 'songs.focus_search')) {
            e.preventDefault();
            if (searchValueSelect && !searchValueSelect.classList.contains('d-none')) {
                searchValueSelect.focus();
            } else if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        } else if (shortcuts && shortcuts.matches(e, 'songs.open_export')) {
            const exportBtn = document.getElementById('btnOpenSetlist');
            if (exportBtn) {
                e.preventDefault();
                exportBtn.click();
            }
        } else if (shortcuts && shortcuts.matches(e, 'songs.new_song')) {
            const newSongBtn = document.getElementById('btnNewSong');
            if (newSongBtn) {
                e.preventDefault();
                newSongBtn.click();
            }
        }
    });

    // --- Favoritos (delegado en tbody para filas SSR y AJAX) ---
    tbody?.addEventListener('click', async (e) => {
        const btn = e.target.closest('.hm-fav-btn[data-fav-song-id]');
        if (!btn) return;
        const songId = btn.dataset.favSongId || '';
        if (!songId || btn.disabled) return;

        btn.disabled = true;
        try {
            const formData = new FormData();
            formData.append('_token', CSRF_TOKEN);

            const res = await fetch(`${FAVORITE_URL_BASE}${encodeURIComponent(songId)}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) return;

            const isFav  = Boolean(data.is_favorite);
            const row    = btn.closest('tr.song-row');
            const wasFav = row ? row.dataset.isFavorite === '1' : !isFav;
            if (row) {
                row.dataset.isFavorite = isFav ? '1' : '0';
            }
            if (isFav && !wasFav) favoritesCount++;
            if (!isFav && wasFav) favoritesCount = Math.max(0, favoritesCount - 1);

            const targets = row
                ? row.querySelectorAll(`.hm-fav-btn[data-fav-song-id="${songId}"]`)
                : [btn];
            targets.forEach((favBtn) => {
                favBtn.classList.toggle('is-favorite', isFav);
                favBtn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                favBtn.title = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                const icon = favBtn.querySelector('i');
                if (icon) {
                    const isDropdownItem = favBtn.classList.contains('dropdown-item');
                    icon.className = isDropdownItem
                        ? (isFav ? 'bi bi-heart-fill text-danger' : 'bi bi-heart text-muted')
                        : (isFav ? 'bi bi-heart-fill' : 'bi bi-heart');
                }
                const label = favBtn.querySelector('.hm-fav-label');
                if (label) {
                    label.textContent = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
                }
            });

            updateFavoritesCountBadge();
            if (onlyFavorites && !isFav) {
                fetchSongs(currentPage);
            }
        } catch {
            // Ignorar error transitorio de red
        } finally {
            btn.disabled = false;
        }
    });

    // --- Selección masiva en tabla (delegado en tbody) ---
    selectAllCheckbox?.addEventListener('change', (e) => {
        if (!tbody) return;
        const isChecked  = e.target.checked;
        const changedIds = [];
        tbody.querySelectorAll('tr.song-row .song-checkbox').forEach((cb) => {
            cb.checked = isChecked;
            changedIds.push(String(cb.value));
        });
        if (typeof window.__hmSetlistBatchToggle === 'function') {
            window.__hmSetlistBatchToggle(changedIds, isChecked);
        }
    });

    tbody?.addEventListener('change', (e) => {
        const cb = e.target.closest('.song-checkbox');
        if (!cb) return;
        if (typeof window.__hmSetlistToggle === 'function') {
            window.__hmSetlistToggle(String(cb.value), cb.checked);
        }
        syncPageCheckboxesFromSetlist();
    });

    // --- Modal de transferencia (delegado en document) ---
    const transferForm       = document.getElementById('transferSongForm');
    const transferSummary    = document.getElementById('transferSongSummary');
    const transferSelect     = document.getElementById('transfer_target_church_id');
    const transferBulkInputs = document.getElementById('transferBulkInputs');
    const btnConfirmTransfer = document.getElementById('btnConfirmTransfer');

    function populateTransferSelect(excludeTargetKey = '') {
        if (!transferSelect) return;
        const excludeKey = String(excludeTargetKey || '');
        const options = TRANSFER_TARGETS.filter((t) => excludeKey === '' || String(t.id) !== excludeKey);

        transferSelect.innerHTML = '';
        if (options.length > 1) {
            const defOpt = document.createElement('option');
            defOpt.value = '';
            defOpt.textContent = '— Selecciona un destino —';
            transferSelect.appendChild(defOpt);
        }
        options.forEach((t, idx) => {
            const opt = document.createElement('option');
            opt.value = String(t.id);
            opt.textContent = `${t.nombre} (${t.rol_nombre})`;
            if (options.length === 1 && idx === 0) opt.selected = true;
            transferSelect.appendChild(opt);
        });
        if (btnConfirmTransfer) btnConfirmTransfer.disabled = options.length === 0;
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-transfer-song');
        if (!btn) return;
        const songId        = btn.dataset.songId || '';
        const songTitle     = btn.dataset.songTitle || 'Alabanza';
        const songTargetKey = btn.dataset.songTargetKey || '';
        if (!songId || !transferForm) return;

        transferForm.action = `${TRANSFER_URL_BASE}${encodeURIComponent(songId)}`;
        if (transferBulkInputs) transferBulkInputs.innerHTML = '';
        if (transferSummary) {
            transferSummary.textContent = '';
            const strong = document.createElement('strong');
            strong.textContent = songTitle;
            transferSummary.appendChild(document.createTextNode('Alabanza: '));
            transferSummary.appendChild(strong);
        }
        if (btnConfirmTransfer) {
            btnConfirmTransfer.innerHTML = '<i class="bi bi-copy me-1"></i>Copiar alabanza';
        }
        populateTransferSelect(songTargetKey);
    });

    btnTransferSelected?.addEventListener('click', () => {
        if (setlistIds.length === 0 || !transferForm) return;

        transferForm.action = TRANSFER_BULK_URL;
        if (transferBulkInputs) {
            transferBulkInputs.innerHTML = '';
            setlistIds.forEach((id) => {
                const input = document.createElement('input');
                input.type  = 'hidden';
                input.name  = 'song_ids[]';
                input.value = id;
                transferBulkInputs.appendChild(input);
            });
        }
        if (transferSummary) {
            transferSummary.textContent = '';
            const countText = setlistIds.length === 1 ? '1 alabanza seleccionada' : `${setlistIds.length} alabanzas seleccionadas`;
            const strong = document.createElement('strong');
            strong.textContent = countText;
            transferSummary.appendChild(document.createTextNode('Se copiará(n) '));
            transferSummary.appendChild(strong);
            transferSummary.appendChild(document.createTextNode(' al destino seleccionado.'));
        }
        if (btnConfirmTransfer) {
            btnConfirmTransfer.innerHTML = setlistIds.length === 1
                ? '<i class="bi bi-copy me-1"></i>Copiar alabanza'
                : `<i class="bi bi-copy me-1"></i>Copiar ${setlistIds.length} alabanzas`;
        }
        populateTransferSelect('');
    });

    // --- Offcanvas Vista Previa (bajo demanda con caché local) ---
    (function initSongPreviewOffcanvas() {
        const offcanvasEl = document.getElementById('songPreviewOffcanvas');
        const titleEl     = document.getElementById('songPreviewTitle');
        const openBtnEl   = document.getElementById('songPreviewOpenBtn');
        const metaEl      = document.getElementById('songPreviewMeta');
        const bodyEl      = document.getElementById('songPreviewBody');
        if (!offcanvasEl || !bodyEl) return;

        const previewCache = new Map();

        function renderPreview(data) {
            const song   = data.song || {};
            const slides = Array.isArray(data.slides) ? data.slides : [];
            const isMix  = Boolean(data.is_mix);

            if (titleEl && song.titulo) titleEl.textContent = song.titulo;
            if (openBtnEl && song.id) openBtnEl.href = `${SLIDES_URL_BASE}${song.id}`;

            const metaChips = [];
            if (song.codigo) metaChips.push(`<span class="hm-code-badge">${escapeHtml(song.codigo)}</span>`);
            if (song.tono) metaChips.push(`<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle">Tono: ${escapeHtml(song.tono)}</span>`);
            if (song.tipo_nombre) metaChips.push(`<span class="badge hm-badge-count">${escapeHtml(song.tipo_nombre)}</span>`);
            if (song.idioma_nombre) metaChips.push(`<span class="badge hm-badge-count"><i class="bi bi-translate me-1"></i>${escapeHtml(song.idioma_nombre)}</span>`);
            if (!isMix && song.autores) metaChips.push(`<span class="small text-muted"><i class="bi bi-mic me-1"></i>${escapeHtml(song.autores)}</span>`);
            if (metaEl) {
                metaEl.innerHTML = metaChips.join('');
                metaEl.classList.toggle('d-none', metaChips.length === 0);
            }

            if (slides.length === 0) {
                bodyEl.innerHTML = '<div class="text-center text-muted small py-5">Esta canción no tiene letra registrada.</div>';
                return;
            }

            const parts = [];
            slides.forEach((sl, idx) => {
                if (isMix && sl.es_inicio) {
                    const subTone = sl.tono ? `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle ms-2">${escapeHtml(sl.tono)}</span>` : '';
                    parts.push(`<div class="hm-preview-mix-header${idx > 0 ? ' mt-3' : ''}"><i class="bi bi-music-note-beamed me-1 text-primary"></i><span>${escapeHtml(sl.titulo || 'Alabanza')}</span>${subTone}</div>`);
                }
                const secHtml  = sl.seccion ? `<div class="hm-preview-stanza-label">${escapeHtml(sl.seccion)}</div>` : '';
                const textHtml = escapeHtml(sl.texto || '').replace(/\n/g, '<br>');
                parts.push(`<div class="hm-preview-stanza">${secHtml}<div class="hm-preview-stanza-text">${textHtml}</div></div>`);
            });

            bodyEl.innerHTML = parts.join('');
            bodyEl.scrollTop = 0;
        }

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-preview-song');
            if (!btn) return;

            const songId    = btn.dataset.songId || '';
            const songTitle = btn.dataset.songTitle || 'Vista previa';
            if (!songId) return;

            if (titleEl) titleEl.textContent = songTitle;
            if (openBtnEl) openBtnEl.href = `${SLIDES_URL_BASE}${songId}`;

            if (previewCache.has(songId)) {
                renderPreview(previewCache.get(songId));
                return;
            }

            if (metaEl) metaEl.classList.add('d-none');
            bodyEl.innerHTML = '<div class="d-flex align-items-center justify-content-center gap-2 text-muted small py-5"><span class="spinner-border spinner-border-sm" role="status"></span>Cargando vista previa...</div>';

            try {
                const res = await fetch(`${PREVIEW_URL_BASE}${encodeURIComponent(songId)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'No se pudo cargar la vista previa.');
                }
                previewCache.set(songId, data);
                renderPreview(data);
            } catch (err) {
                bodyEl.innerHTML = `<div class="alert alert-danger py-2 small mb-0">${escapeHtml(err.message || 'Error al cargar la vista previa.')}</div>`;
            }
        });
    })();

    // --- Lista de culto y exportación (multi-página + listas guardadas + drag & drop desktop) ---
    (function initSetlistPlanner() {
        const offcanvasEl       = document.getElementById('setlistOffcanvas');
        const itemsEl           = document.getElementById('setlistItems');
        const clearBtn          = document.getElementById('btnClearSetlist');
        const copyBtn           = document.getElementById('btnCopySetlist');
        const presentBtn        = document.getElementById('btnPresentSetlist');
        const countBadges       = Array.from(document.querySelectorAll('.hm-setlist-count'));
        const savedSelect       = document.getElementById('savedSetlistSelect');
        const toggleSaveFormBtn = document.getElementById('btnToggleSaveSetlistForm');
        const deleteSavedBtn    = document.getElementById('btnDeleteSavedSetlist');
        const savedInfoRow      = document.getElementById('savedSetlistInfoRow');
        const savedMetaEl       = document.getElementById('savedSetlistMeta');
        const dirtyBadge        = document.getElementById('setlistDirtyBadge');
        const shareBar          = document.getElementById('setlistShareBar');
        const shareStatusEl     = document.getElementById('setlistShareStatus');
        const copyShareBtn      = document.getElementById('btnCopySetlistShare');
        const openShareBtn      = document.getElementById('btnOpenSetlistShare');
        const revokeShareBtn    = document.getElementById('btnRevokeSetlistShare');
        const saveFormWrap      = document.getElementById('setlistSaveFormWrap');
        const nameInput         = document.getElementById('setlistNameInput');
        const dateInput         = document.getElementById('setlistDateInput');
        const notesInput        = document.getElementById('setlistNotesInput');
        const saveSubmitBtn     = document.getElementById('btnSaveSetlistSubmit');
        const saveAsNewBtn      = document.getElementById('btnSaveSetlistAsNew');
        const cancelSaveBtn     = document.getElementById('btnCancelSaveSetlist');
        if (!offcanvasEl || !itemsEl) return;

        const desktopDndMql = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 992px)');
        let draggedId        = null;
        let savedSetlists    = INITIAL_SETLISTS.slice();
        let activeSaved      = null; // { id, nombre, fecha_culto, notas, ... } | null
        let savedSnapshotIds = [];
        let isDirty          = false;
        let isSavingSetlist  = false;

        function arraysEqual(a, b) {
            if (a.length !== b.length) return false;
            for (let i = 0; i < a.length; i++) {
                if (String(a[i]) !== String(b[i])) return false;
            }
            return true;
        }

        function formatDateEs(ymd) {
            const m = String(ymd || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
            return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
        }

        function loadLocalQuickSelection() {
            try {
                const raw    = localStorage.getItem(SETLIST_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                if (Array.isArray(parsed)) {
                    return Array.from(new Set(parsed.map(String).filter((id) => /^\d+$/.test(id))));
                }
            } catch {}
            return [];
        }

        function saveSetlist() {
            if (!activeSaved) {
                try {
                    localStorage.setItem(SETLIST_KEY, JSON.stringify(setlistIds));
                } catch {}
                isDirty = false;
            } else {
                isDirty = !arraysEqual(setlistIds, savedSnapshotIds);
            }
            updateSavedBarUI();
        }

        function buildSavedSelectOptions() {
            if (!savedSelect) return;
            const selectedVal = activeSaved ? String(activeSaved.id) : '';
            savedSelect.innerHTML = '';

            const quickOpt = document.createElement('option');
            quickOpt.value = '';
            quickOpt.textContent = 'Selección rápida (sin guardar)';
            savedSelect.appendChild(quickOpt);

            savedSetlists.forEach((sl) => {
                const opt = document.createElement('option');
                opt.value = String(sl.id);
                const dateFmt = formatDateEs(sl.fecha_culto);
                const cnt     = Number(sl.total_canciones || 0);
                const parts   = [String(sl.nombre || 'Sin título')];
                if (dateFmt) parts.push(dateFmt);
                parts.push(`(${cnt})`);
                opt.textContent = parts.join(' · ');
                savedSelect.appendChild(opt);
            });

            savedSelect.value = selectedVal;
        }

        function updateSavedBarUI() {
            if (deleteSavedBtn) {
                deleteSavedBtn.classList.toggle('d-none', !activeSaved || !CAN_MANAGE_SETLISTS);
                deleteSavedBtn.disabled = !activeSaved || isSavingSetlist;
            }
            if (toggleSaveFormBtn) {
                toggleSaveFormBtn.title = activeSaved
                    ? 'Guardar o editar lista de culto'
                    : 'Guardar selección como lista de culto';
                toggleSaveFormBtn.setAttribute('aria-label', toggleSaveFormBtn.title);
                toggleSaveFormBtn.classList.toggle('hm-back-btn-primary', Boolean(activeSaved && isDirty));
            }

            if (savedInfoRow && savedMetaEl) {
                if (activeSaved) {
                    const metaParts = [];
                    const dateFmt   = formatDateEs(activeSaved.fecha_culto);
                    if (dateFmt) metaParts.push(dateFmt);
                    if (activeSaved.notas) metaParts.push(String(activeSaved.notas));
                    savedMetaEl.textContent = metaParts.join(' · ');
                    if (dirtyBadge) dirtyBadge.classList.toggle('d-none', !isDirty);
                    savedInfoRow.classList.toggle('d-none', metaParts.length === 0 && !isDirty);
                } else {
                    savedMetaEl.textContent = '';
                    if (dirtyBadge) dirtyBadge.classList.add('d-none');
                    savedInfoRow.classList.add('d-none');
                }
            }

            if (saveSubmitBtn) {
                saveSubmitBtn.innerHTML = activeSaved
                    ? '<i class="bi bi-check-lg me-1"></i>Actualizar'
                    : '<i class="bi bi-check-lg me-1"></i>Guardar';
            }
            if (saveAsNewBtn) {
                saveAsNewBtn.classList.toggle('d-none', !activeSaved);
            }
            if (shareBar) {
                const canShowShare = Boolean(activeSaved && (activeSaved.share_token || CAN_MANAGE_SETLISTS));
                shareBar.classList.toggle('d-none', !canShowShare);
                shareBar.classList.toggle('d-flex', canShowShare);
                if (canShowShare) {
                    const token = String(activeSaved.share_token || '').trim();
                    const publicUrl = token ? `${window.location.origin}${BASE_URL}/lista/${encodeURIComponent(token)}` : '';
                    if (shareStatusEl) {
                        shareStatusEl.textContent = token ? 'Enlace de ensayo activo' : 'Enlace de ensayo desactivado';
                    }
                    if (copyShareBtn) {
                        copyShareBtn.innerHTML = token
                            ? '<i class="bi bi-clipboard me-1"></i>Copiar enlace'
                            : '<i class="bi bi-link-45deg me-1"></i>Activar y copiar';
                    }
                    if (openShareBtn) {
                        openShareBtn.classList.toggle('d-none', !token);
                        if (token) openShareBtn.href = publicUrl;
                    }
                    if (revokeShareBtn) {
                        revokeShareBtn.classList.toggle('d-none', !token);
                    }
                }
            }
        }

        function openSaveForm() {
            if (!CAN_MANAGE_SETLISTS || !saveFormWrap) return;
            if (activeSaved) {
                if (nameInput) nameInput.value = String(activeSaved.nombre || '');
                if (dateInput) dateInput.value = String(activeSaved.fecha_culto || '');
                if (notesInput) notesInput.value = String(activeSaved.notas || '');
            } else {
                if (nameInput) nameInput.value = '';
                if (dateInput) dateInput.value = '';
                if (notesInput) notesInput.value = '';
            }
            updateSavedBarUI();
            saveFormWrap.classList.remove('d-none');
            nameInput?.focus();
        }

        function closeSaveForm() {
            saveFormWrap?.classList.add('d-none');
        }

        function persistQuickQueueForSlides() {
            const items = setlistIds.map((id) => {
                const meta = songMetaMap.get(id) || { id, title: `Canción #${id}`, tone: '' };
                return {
                    id: String(id),
                    title: String(meta.title || `Canción #${id}`),
                    tone: String(meta.tone || ''),
                };
            });
            try {
                sessionStorage.setItem(QUICK_QUEUE_KEY, JSON.stringify({
                    title: activeSaved ? String(activeSaved.nombre || 'Lista de culto') : 'Selección rápida',
                    fecha_culto: activeSaved ? String(activeSaved.fecha_culto || '') : '',
                    items,
                }));
            } catch {}
        }

        function getSlideHrefForItem(songId) {
            const base = `${SLIDES_URL_BASE}${encodeURIComponent(songId)}`;
            if (activeSaved && !isDirty) {
                return `${base}?setlist=${encodeURIComponent(activeSaved.id)}`;
            }
            return `${base}?queue=local`;
        }

        function launchPresentation(songId) {
            if (setlistIds.length === 0) return;
            const targetId = String(songId || setlistIds[0]);
            if (activeSaved && !isDirty) {
                window.location.href = `${SLIDES_URL_BASE}${encodeURIComponent(targetId)}?setlist=${encodeURIComponent(activeSaved.id)}`;
                return;
            }
            persistQuickQueueForSlides();
            window.location.href = `${SLIDES_URL_BASE}${encodeURIComponent(targetId)}?queue=local`;
        }

        function renderSetlist() {
            const total        = setlistIds.length;
            const isDesktopDnd = desktopDndMql.matches;
            countBadges.forEach((b) => { b.textContent = String(total); });
            if (clearBtn) clearBtn.disabled = total === 0;
            if (copyBtn) copyBtn.disabled = total === 0;
            if (presentBtn) presentBtn.disabled = total === 0;
            updateSelectionUI();
            updateSavedBarUI();

            if (total === 0) {
                itemsEl.innerHTML = `
                    <div class="text-center text-muted py-5 px-3">
                        <i class="bi bi-music-note-list d-block mb-2" style="font-size: 2rem; opacity: 0.45;"></i>
                        <div class="fw-semibold small mb-1">${activeSaved ? 'Esta lista no tiene canciones' : 'No hay canciones seleccionadas'}</div>
                        <div class="small">Marca canciones con la casilla izquierda en la tabla para presentar el culto, guardar una lista, copiar el orden, exportar a PDF o imprimir.</div>
                    </div>
                `;
                return;
            }

            const html = setlistIds.map((id, idx) => {
                const meta = songMetaMap.get(id) || { id, title: `Canción #${id}`, code: '', tone: '', type: '', pagina: '', numero: '' };
                const isFirst  = idx === 0;
                const isLast   = idx === total - 1;
                const toneChip = meta.tone
                    ? `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle" style="font-size: 0.68rem;">${escapeHtml(meta.tone)}</span>`
                    : '';
                const codeChip = meta.code
                    ? `<span class="hm-code-badge" style="font-size: 0.68rem;">${escapeHtml(meta.code)}</span>`
                    : '';
                const typeText = meta.type
                    ? `<span class="text-muted" style="font-size: 0.72rem;">${escapeHtml(meta.type)}</span>`
                    : '';
                const dragAttr   = isDesktopDnd ? ' draggable="true"' : '';
                const dragHandle = isDesktopDnd
                    ? `<span class="hm-setlist-drag-handle" title="Arrastrar para reordenar" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>`
                    : '';
                const moveButtons = isDesktopDnd
                    ? ''
                    : `
                            <button type="button" class="hm-back-btn btn-setlist-up" data-index="${idx}" ${isFirst ? 'disabled' : ''} title="Subir" aria-label="Subir">
                                <i class="bi bi-chevron-up"></i>
                            </button>
                            <button type="button" class="hm-back-btn btn-setlist-down" data-index="${idx}" ${isLast ? 'disabled' : ''} title="Bajar" aria-label="Bajar">
                                <i class="bi bi-chevron-down"></i>
                            </button>`;

                return `
                    <div class="hm-setlist-item" data-setlist-id="${escapeHtml(id)}"${dragAttr}>
                        ${dragHandle}
                        <span class="hm-setlist-order">${idx + 1}</span>
                        <div class="min-w-0 flex-grow-1">
                            <a href="${escapeHtml(getSlideHrefForItem(id))}"
                               data-song-id="${escapeHtml(id)}"
                               class="fw-semibold text-decoration-none d-block text-truncate hm-song-title-link js-setlist-song-link">
                                ${escapeHtml(meta.title || 'Canción')}
                            </a>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                ${codeChip}${toneChip}${typeText}
                            </div>
                        </div>
                        <div class="hm-setlist-actions flex-shrink-0">
                            ${moveButtons}
                            <button type="button" class="hm-back-btn hm-back-btn-danger btn-setlist-remove" data-id="${escapeHtml(id)}" title="Quitar del listado" aria-label="Quitar del listado">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            itemsEl.innerHTML = html;
        }

        if (typeof desktopDndMql.addEventListener === 'function') {
            desktopDndMql.addEventListener('change', renderSetlist);
        }

        function clearDragClasses() {
            itemsEl.querySelectorAll('.hm-setlist-item').forEach((el) => {
                el.classList.remove('is-dragging', 'is-drag-over-top', 'is-drag-over-bottom');
            });
        }

        itemsEl.addEventListener('dragstart', (e) => {
            if (!desktopDndMql.matches) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item) return;
            draggedId = String(item.dataset.setlistId || '');
            if (!draggedId) return;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', draggedId);
            requestAnimationFrame(() => item.classList.add('is-dragging'));
        });

        itemsEl.addEventListener('dragover', (e) => {
            if (!desktopDndMql.matches || !draggedId) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item || String(item.dataset.setlistId || '') === draggedId) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const rect = item.getBoundingClientRect();
            const insertAfter = (e.clientY - rect.top) > rect.height / 2;
            itemsEl.querySelectorAll('.hm-setlist-item').forEach((el) => {
                if (el !== item) el.classList.remove('is-drag-over-top', 'is-drag-over-bottom');
            });
            item.classList.toggle('is-drag-over-bottom', insertAfter);
            item.classList.toggle('is-drag-over-top', !insertAfter);
        });

        itemsEl.addEventListener('dragleave', (e) => {
            const item = e.target.closest('.hm-setlist-item');
            if (!item || item.contains(e.relatedTarget)) return;
            item.classList.remove('is-drag-over-top', 'is-drag-over-bottom');
        });

        itemsEl.addEventListener('drop', (e) => {
            if (!desktopDndMql.matches || !draggedId) return;
            const item = e.target.closest('.hm-setlist-item');
            if (!item) return;
            e.preventDefault();
            const targetId    = String(item.dataset.setlistId || '');
            const insertAfter = item.classList.contains('is-drag-over-bottom');
            clearDragClasses();
            if (!targetId || targetId === draggedId) {
                draggedId = null;
                return;
            }
            const fromIdx = setlistIds.indexOf(draggedId);
            if (fromIdx === -1) {
                draggedId = null;
                return;
            }
            const [moved] = setlistIds.splice(fromIdx, 1);
            let toIdx = setlistIds.indexOf(targetId);
            if (toIdx === -1) {
                setlistIds.push(moved);
            } else {
                if (insertAfter) toIdx += 1;
                setlistIds.splice(toIdx, 0, moved);
            }
            draggedId = null;
            saveSetlist();
            renderSetlist();
        });

        itemsEl.addEventListener('dragend', () => {
            draggedId = null;
            clearDragClasses();
        });

        window.__hmSetlistToggle = function (id, checked) {
            const sid = String(id);
            if (checked) {
                if (!setlistIds.includes(sid)) setlistIds.push(sid);
            } else {
                setlistIds = setlistIds.filter((item) => item !== sid);
            }
            saveSetlist();
            renderSetlist();
        };

        window.__hmSetlistBatchToggle = function (ids, checked) {
            if (checked) {
                ids.forEach((id) => {
                    const sid = String(id);
                    if (!setlistIds.includes(sid)) setlistIds.push(sid);
                });
            } else {
                const removeSet = new Set(ids.map(String));
                setlistIds = setlistIds.filter((item) => !removeSet.has(item));
            }
            saveSetlist();
            renderSetlist();
        };

        window.__hmSetlistPruneAndRender = function (validMap) {
            if (!validMap || typeof validMap !== 'object') return;
            const before = setlistIds.length;
            setlistIds = setlistIds.filter((id) => songMetaMap.has(id) || Object.prototype.hasOwnProperty.call(validMap, id));
            if (setlistIds.length !== before) {
                saveSetlist();
            }
            syncPageCheckboxesFromSetlist();
            renderSetlist();
        };

        itemsEl.addEventListener('click', (e) => {
            const songLink = e.target.closest('.js-setlist-song-link');
            if (songLink && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
                if (!activeSaved || isDirty) {
                    persistQuickQueueForSlides();
                }
                return;
            }

            const upBtn = e.target.closest('.btn-setlist-up');
            if (upBtn) {
                const idx = Number(upBtn.dataset.index);
                if (idx > 0 && idx < setlistIds.length) {
                    [setlistIds[idx - 1], setlistIds[idx]] = [setlistIds[idx], setlistIds[idx - 1]];
                    saveSetlist();
                    renderSetlist();
                }
                return;
            }

            const downBtn = e.target.closest('.btn-setlist-down');
            if (downBtn) {
                const idx = Number(downBtn.dataset.index);
                if (idx >= 0 && idx < setlistIds.length - 1) {
                    [setlistIds[idx], setlistIds[idx + 1]] = [setlistIds[idx + 1], setlistIds[idx]];
                    saveSetlist();
                    renderSetlist();
                }
                return;
            }

            const remBtn = e.target.closest('.btn-setlist-remove');
            if (remBtn) {
                const id = String(remBtn.dataset.id || '');
                setlistIds = setlistIds.filter((item) => item !== id);
                saveSetlist();
                syncPageCheckboxesFromSetlist();
                renderSetlist();
            }
        });

        clearBtn?.addEventListener('click', () => {
            setlistIds = [];
            saveSetlist();
            syncPageCheckboxesFromSetlist();
            renderSetlist();
        });

        presentBtn?.addEventListener('click', () => {
            launchPresentation(setlistIds[0]);
        });

        // Cambiar entre Selección rápida y Listas guardadas en BD
        savedSelect?.addEventListener('change', async () => {
            const val = String(savedSelect.value || '').trim();
            closeSaveForm();

            if (val === '') {
                activeSaved      = null;
                savedSnapshotIds = [];
                isDirty          = false;
                setlistIds       = loadLocalQuickSelection();
                syncPageCheckboxesFromSetlist();
                renderSetlist();

                const missing = setlistIds.filter((id) => !songMetaMap.has(id));
                if (missing.length > 0) {
                    fetchSongs(currentPage, { hydrateSetlistIds: missing });
                }
                return;
            }

            const qs = SELECTED_CHURCH_ID > 0 ? `?church_id=${encodeURIComponent(SELECTED_CHURCH_ID)}` : '';
            savedSelect.disabled = true;
            try {
                const res  = await fetch(`${SETLISTS_API_BASE}/${encodeURIComponent(val)}${qs}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok || !data.setlist) {
                    throw new Error(data.error || 'No se pudo cargar la lista de culto.');
                }

                const songs = Array.isArray(data.songs) ? data.songs : [];
                songs.forEach((m) => {
                    if (m && m.id) {
                        songMetaMap.set(String(m.id), {
                            id:     String(m.id),
                            title:  String(m.title || '').trim(),
                            code:   String(m.code || '').trim(),
                            tone:   String(m.tone || '').trim(),
                            type:   String(m.type || '').trim(),
                            pagina: m.pagina ? String(m.pagina) : '',
                            numero: m.numero ? String(m.numero) : '',
                        });
                    }
                });

                activeSaved      = data.setlist;
                setlistIds       = songs.map((m) => String(m.id));
                savedSnapshotIds = setlistIds.slice();
                isDirty          = false;
                syncPageCheckboxesFromSetlist();
                renderSetlist();
            } catch (err) {
                window.hmToast?.(err?.message || 'Error al cargar la lista de culto.', 'danger');
                savedSelect.value = activeSaved ? String(activeSaved.id) : '';
            } finally {
                savedSelect.disabled = false;
            }
        });

        toggleSaveFormBtn?.addEventListener('click', () => {
            if (!CAN_MANAGE_SETLISTS || !saveFormWrap) return;
            if (saveFormWrap.classList.contains('d-none')) {
                openSaveForm();
            } else {
                closeSaveForm();
            }
        });

        cancelSaveBtn?.addEventListener('click', closeSaveForm);

        async function submitSaveSetlist(asNew = false) {
            if (!CAN_MANAGE_SETLISTS || isSavingSetlist) return;
            const nombre = String(nameInput?.value || '').trim();
            if (!nombre) {
                window.hmToast?.('Ingresa un nombre para la lista de culto.', 'warning');
                nameInput?.focus();
                return;
            }
            if (setlistIds.length === 0) {
                window.hmToast?.('Agrega al menos una canción antes de guardar la lista.', 'warning');
                return;
            }

            isSavingSetlist = true;
            if (saveSubmitBtn) saveSubmitBtn.disabled = true;
            if (saveAsNewBtn) saveAsNewBtn.disabled = true;
            if (deleteSavedBtn) deleteSavedBtn.disabled = true;

            try {
                const fd = new FormData();
                fd.append('_token', CSRF_TOKEN);
                if (!asNew && activeSaved && activeSaved.id) {
                    fd.append('id', String(activeSaved.id));
                }
                if (SELECTED_CHURCH_ID > 0) {
                    fd.append('church_id', String(SELECTED_CHURCH_ID));
                }
                fd.append('nombre', nombre);
                fd.append('fecha_culto', String(dateInput?.value || '').trim());
                fd.append('notas', String(notesInput?.value || '').trim());
                fd.append('song_ids', JSON.stringify(setlistIds));

                const res  = await fetch(`${SETLISTS_API_BASE}/save`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.ok || !data.setlist) {
                    throw new Error(data.error || 'No se pudo guardar la lista de culto.');
                }

                if (Array.isArray(data.setlists)) {
                    savedSetlists = data.setlists;
                }
                const songs = Array.isArray(data.songs) ? data.songs : [];
                songs.forEach((m) => {
                    if (m && m.id) {
                        songMetaMap.set(String(m.id), {
                            id:     String(m.id),
                            title:  String(m.title || '').trim(),
                            code:   String(m.code || '').trim(),
                            tone:   String(m.tone || '').trim(),
                            type:   String(m.type || '').trim(),
                            pagina: m.pagina ? String(m.pagina) : '',
                            numero: m.numero ? String(m.numero) : '',
                        });
                    }
                });

                const wasUpdate  = Boolean(!asNew && activeSaved && activeSaved.id);
                activeSaved      = data.setlist;
                setlistIds       = songs.map((m) => String(m.id));
                savedSnapshotIds = setlistIds.slice();
                isDirty          = false;

                buildSavedSelectOptions();
                closeSaveForm();
                syncPageCheckboxesFromSetlist();
                renderSetlist();
                window.hmToast?.(wasUpdate ? 'Lista de culto actualizada.' : 'Lista de culto guardada.', 'success');
            } catch (err) {
                window.hmToast?.(err?.message || 'Error al guardar la lista de culto.', 'danger');
            } finally {
                isSavingSetlist = false;
                if (saveSubmitBtn) saveSubmitBtn.disabled = false;
                if (saveAsNewBtn) saveAsNewBtn.disabled = false;
                updateSavedBarUI();
            }
        }

        saveSubmitBtn?.addEventListener('click', () => submitSaveSetlist(false));
        saveAsNewBtn?.addEventListener('click', () => submitSaveSetlist(true));
        nameInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitSaveSetlist(false);
            }
        });

        deleteSavedBtn?.addEventListener('click', async () => {
            if (!CAN_MANAGE_SETLISTS || !activeSaved || isSavingSetlist) return;
            const listName = String(activeSaved.nombre || 'esta lista');
            const confirmed = typeof window.hmConfirm === 'function'
                ? await window.hmConfirm(`¿Seguro que deseas eliminar la lista "${listName}"?`, {
                    title: 'Eliminar lista de culto',
                    okText: 'Eliminar',
                    variant: 'danger',
                })
                : window.confirm(`¿Seguro que deseas eliminar la lista "${listName}"?`);
            if (!confirmed) return;

            isSavingSetlist = true;
            deleteSavedBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('_token', CSRF_TOKEN);
                if (SELECTED_CHURCH_ID > 0) {
                    fd.append('church_id', String(SELECTED_CHURCH_ID));
                }
                const res  = await fetch(`${SETLISTS_API_BASE}/delete/${encodeURIComponent(activeSaved.id)}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'No se pudo eliminar la lista de culto.');
                }

                if (Array.isArray(data.setlists)) {
                    savedSetlists = data.setlists;
                } else {
                    savedSetlists = savedSetlists.filter((s) => String(s.id) !== String(activeSaved.id));
                }
                activeSaved      = null;
                savedSnapshotIds = [];
                isDirty          = false;
                setlistIds       = loadLocalQuickSelection();
                buildSavedSelectOptions();
                closeSaveForm();
                syncPageCheckboxesFromSetlist();
                renderSetlist();
                window.hmToast?.('Lista de culto eliminada.', 'success');
            } catch (err) {
                window.hmToast?.(err?.message || 'Error al eliminar la lista de culto.', 'danger');
            } finally {
                isSavingSetlist = false;
                updateSavedBarUI();
            }
        });

        async function copyTextSafe(text) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    return true;
                } catch {}
            }
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            offcanvasEl.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, text.length);
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch {
                ok = false;
            }
            ta.remove();
            return ok;
        }

        copyBtn?.addEventListener('click', async () => {
            if (setlistIds.length === 0) return;
            const lines = setlistIds.map((id, idx) => {
                const meta = songMetaMap.get(id);
                if (!meta) return '';
                const refParts = [];
                if (meta.pagina) refParts.push(`Pág. ${meta.pagina}`);
                if (meta.numero) refParts.push(`N° ${meta.numero}`);
                const refSuffix = refParts.length > 0 ? ` (${refParts.join(' · ')})` : '';
                return `${idx + 1}. ${meta.title}${refSuffix}`;
            }).filter(Boolean);

            let header = 'Listado de canciones:';
            if (activeSaved && activeSaved.nombre) {
                const dateFmt = formatDateEs(activeSaved.fecha_culto);
                header = dateFmt ? `${activeSaved.nombre} (${dateFmt}):` : `${activeSaved.nombre}:`;
            }
            const text   = `${header}\n${lines.join('\n')}`;
            const copied = await copyTextSafe(text);
            const origHtml  = copyBtn.innerHTML;
            const origTitle = copyBtn.title;
            copyBtn.innerHTML = copied
                ? '<i class="bi bi-check-lg text-success"></i>'
                : '<i class="bi bi-exclamation-triangle text-danger"></i>';
            copyBtn.title = copied ? 'Listado copiado' : 'No se pudo copiar';
            setTimeout(() => {
                copyBtn.innerHTML = origHtml;
                copyBtn.title = origTitle;
            }, 1600);
        });

        async function callToggleShare(enable) {
            if (!activeSaved || !activeSaved.id) return null;
            const fd = new FormData();
            fd.append('_token', CSRF_TOKEN);
            fd.append('enable', enable ? '1' : '0');
            if (SELECTED_CHURCH_ID > 0) fd.append('church_id', String(SELECTED_CHURCH_ID));
            const res = await fetch(`${SETLISTS_API_BASE}/share/${encodeURIComponent(activeSaved.id)}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'No se pudo actualizar el enlace compartible.');
            }
            if (Array.isArray(data.setlists)) savedSetlists = data.setlists;
            if (data.setlist) activeSaved = data.setlist;
            updateSavedBarUI();
            return data.share_token || null;
        }

        copyShareBtn?.addEventListener('click', async () => {
            if (!activeSaved || !activeSaved.id) return;
            copyShareBtn.disabled = true;
            try {
                let token = String(activeSaved.share_token || '').trim();
                if (!token) {
                    token = await callToggleShare(true) || '';
                }
                if (!token) return;
                const publicUrl = `${window.location.origin}${BASE_URL}/lista/${encodeURIComponent(token)}`;
                const copied = await copyTextSafe(publicUrl);
                window.hmToast?.(copied ? 'Enlace de ensayo copiado al portapapeles.' : publicUrl, 'success');
            } catch (err) {
                window.hmToast?.(err?.message || 'Error al compartir la lista.', 'danger');
            } finally {
                copyShareBtn.disabled = false;
            }
        });

        revokeShareBtn?.addEventListener('click', async () => {
            if (!activeSaved || !activeSaved.id) return;
            revokeShareBtn.disabled = true;
            try {
                await callToggleShare(false);
                window.hmToast?.('Enlace público revocado.', 'info');
            } catch (err) {
                window.hmToast?.(err?.message || 'Error al revocar el enlace.', 'danger');
            } finally {
                revokeShareBtn.disabled = false;
            }
        });

        // Cargar selección rápida guardada en localStorage
        setlistIds = loadLocalQuickSelection();

        seedMetaFromDom();
        buildSavedSelectOptions();
        syncPageCheckboxesFromSetlist();
        renderSetlist();
    })();

    // --- Inicialización: restaurar tamaño de página preferido y/o hidratar setlist multi-página ---
    seedMetaFromDom();
    renderPaginationControls();

    let savedSize = 20;
    try {
        const s = Number(localStorage.getItem(PAGE_SIZE_KEY) || 20);
        if ([20, 50, 100].includes(s)) savedSize = s;
    } catch {}

    const missingSetlistIds = SHOW_BULK_COL
        ? setlistIds.filter((id) => !songMetaMap.has(id))
        : [];

    if (savedSize !== pageSize) {
        pageSize = savedSize;
        if (pageSizeSelect) pageSizeSelect.value = String(savedSize);
        fetchSongs(1, { hydrateSetlistIds: missingSetlistIds });
    } else if (missingSetlistIds.length > 0) {
        fetchSongs(currentPage, { hydrateSetlistIds: missingSetlistIds });
    }
})();
