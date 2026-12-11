/**
 * Reproductor de audio personalizado (.hm-audio-player)
 * - Barra de tiempo amplia con arrastre por puntero (mouse y táctil) y vista previa de tiempo.
 * - No captura el foco ni la tecla Espacio, dejándola siempre libre para el control de diapositivas/tiempos.
 * - Sincronizado estrictamente con los eventos nativos de <audio> y pausa automática entre instancias.
 */
(function () {
    'use strict';

    function formatTime(seconds) {
        if (!Number.isFinite(seconds) || seconds < 0) {
            return '0:00';
        }
        var total = Math.floor(seconds);
        var mins = Math.floor(total / 60);
        var secs = total % 60;
        return mins + ':' + (secs < 10 ? '0' + secs : String(secs));
    }

    function clamp(val, min, max) {
        return Math.min(max, Math.max(min, val));
    }

    function pauseOtherPlayers(currentAudio) {
        var all = document.querySelectorAll('[data-hm-audio-player] audio');
        for (var i = 0; i < all.length; i++) {
            var other = all[i];
            if (other !== currentAudio && !other.paused) {
                try {
                    other.pause();
                } catch (e) {
                    // Ignorar errores de pausa
                }
            }
        }
    }

    function initPlayer(root) {
        if (!root || root.dataset.hmAudioReady === '1') {
            return;
        }
        var audio = root.querySelector('audio');
        if (!audio) {
            return;
        }
        root.dataset.hmAudioReady = '1';

        var playBtn = root.querySelector('.hm-audio-play-btn');
        var playIcon = playBtn ? playBtn.querySelector('i') : null;
        var currentEl = root.querySelector('.hm-audio-time-current');
        var durationEl = root.querySelector('.hm-audio-time-duration');
        var track = root.querySelector('.hm-audio-track');
        var bufferEl = root.querySelector('.hm-audio-track-buffer');
        var fillEl = root.querySelector('.hm-audio-track-fill');
        var thumbEl = root.querySelector('.hm-audio-track-thumb');
        var tooltipEl = root.querySelector('.hm-audio-track-tooltip');
        var volWrap = root.querySelector('.hm-audio-vol-wrap');
        var volBtn = root.querySelector('.hm-audio-vol-btn');
        var volIcon = volBtn ? volBtn.querySelector('i') : null;
        var volTrack = root.querySelector('.hm-audio-vol-track');
        var volFill = root.querySelector('.hm-audio-vol-fill');
        var volThumb = root.querySelector('.hm-audio-vol-thumb');

        var isScrubbing = false;
        var scrubRatio = 0;
        var pendingSeekRatio = null;
        var lastVolume = 1;
        var isVolDragging = false;

        // Evitar que los botones retengan foco y capturen la tecla Espacio
        root.addEventListener('pointerdown', function (e) {
            if (e.target && e.target.closest('button')) {
                e.preventDefault();
            }
        });

        root.addEventListener('keydown', function (e) {
            if (e.key === ' ' || e.code === 'Space') {
                e.preventDefault();
                if (document.activeElement && root.contains(document.activeElement)) {
                    try { document.activeElement.blur(); } catch (err) {}
                }
            }
        });

        function hasValidDuration() {
            return Number.isFinite(audio.duration) && audio.duration > 0;
        }

        function setVisualProgress(ratio) {
            var r = clamp(ratio, 0, 1);
            var pct = (r * 100).toFixed(3) + '%';
            if (fillEl) fillEl.style.width = pct;
            if (thumbEl) thumbEl.style.left = pct;
            if (track) {
                track.setAttribute('aria-valuenow', String(Math.round(r * 100)));
            }
        }

        function updateBuffered() {
            if (!bufferEl || !hasValidDuration() || !audio.buffered || audio.buffered.length === 0) {
                if (bufferEl) bufferEl.style.width = '0%';
                return;
            }
            try {
                var end = audio.buffered.end(audio.buffered.length - 1);
                var pct = clamp(end / audio.duration, 0, 1) * 100;
                bufferEl.style.width = pct.toFixed(2) + '%';
            } catch (e) {
                // Ignorar rangos inválidos
            }
        }

        function updateTimeDisplay() {
            if (hasValidDuration()) {
                if (durationEl) durationEl.textContent = formatTime(audio.duration);
                if (!isScrubbing) {
                    var ratio = clamp(audio.currentTime / audio.duration, 0, 1);
                    setVisualProgress(ratio);
                    if (currentEl) currentEl.textContent = formatTime(audio.currentTime);
                }
            } else {
                if (durationEl) {
                    durationEl.textContent = audio.preload === 'none' && audio.readyState === 0 ? '--:--' : '0:00';
                }
                if (!isScrubbing) {
                    setVisualProgress(0);
                    if (currentEl) currentEl.textContent = '0:00';
                }
            }
        }

        function updatePlayState() {
            var playing = !audio.paused && !audio.ended;
            root.classList.toggle('is-playing', playing);
            if (playBtn) {
                var label = playing ? 'Pausar audio' : 'Reproducir audio';
                playBtn.setAttribute('aria-label', label);
                if (playBtn.hasAttribute('data-shortcut-action') && window.hmShortcuts && typeof window.hmShortcuts.setElementLabel === 'function') {
                    window.hmShortcuts.setElementLabel(playBtn, label);
                } else {
                    playBtn.setAttribute('title', playing ? 'Pausar' : 'Reproducir');
                }
            }
            if (playIcon) {
                playIcon.className = playing ? 'bi bi-pause-fill' : 'bi bi-play-fill';
            }
        }

        function updateVolumeUI() {
            var vol = audio.muted ? 0 : clamp(audio.volume, 0, 1);
            if (volIcon) {
                if (vol === 0) {
                    volIcon.className = 'bi bi-volume-mute-fill';
                } else if (vol < 0.5) {
                    volIcon.className = 'bi bi-volume-down-fill';
                } else {
                    volIcon.className = 'bi bi-volume-up-fill';
                }
            }
            if (volBtn) {
                volBtn.setAttribute('aria-label', vol === 0 ? 'Activar sonido' : 'Silenciar');
                volBtn.setAttribute('title', vol === 0 ? 'Activar sonido' : 'Silenciar');
            }
            var pct = (vol * 100).toFixed(1) + '%';
            if (volFill) volFill.style.width = pct;
            if (volThumb) volThumb.style.left = pct;
        }

        function getTrackRatio(clientX) {
            if (!track) return 0;
            var rect = track.getBoundingClientRect();
            if (rect.width <= 0) return 0;
            return clamp((clientX - rect.left) / rect.width, 0, 1);
        }

        function showTooltip(ratio) {
            if (!tooltipEl || !hasValidDuration()) return;
            tooltipEl.textContent = formatTime(ratio * audio.duration);
            tooltipEl.style.left = (clamp(ratio, 0, 1) * 100).toFixed(2) + '%';
            root.classList.add('is-hovering-track');
        }

        function hideTooltip() {
            if (!isScrubbing) {
                root.classList.remove('is-hovering-track');
            }
        }

        function applySeek(ratio) {
            var r = clamp(ratio, 0, 1);
            if (hasValidDuration()) {
                try {
                    audio.currentTime = r * audio.duration;
                } catch (e) {
                    // Ignorar si aún no es seekable
                }
                setVisualProgress(r);
                if (currentEl) currentEl.textContent = formatTime(r * audio.duration);
            } else {
                pendingSeekRatio = r;
                try {
                    audio.load();
                } catch (e) {}
            }
        }

        // Botón Play / Pause
        if (playBtn) {
            playBtn.addEventListener('click', function () {
                root.classList.remove('is-error');
                if (audio.paused || audio.ended) {
                    pauseOtherPlayers(audio);
                    var playPromise = audio.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function () {
                            updatePlayState();
                        });
                    }
                } else {
                    audio.pause();
                }
                try { playBtn.blur(); } catch (e) {}
            });
        }

        // Barra de tiempo (arrastre con mouse y táctil)
        if (track) {
            track.addEventListener('pointerdown', function (e) {
                if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') {
                    return;
                }
                e.preventDefault();
                isScrubbing = true;
                root.classList.add('is-scrubbing');
                try { track.setPointerCapture(e.pointerId); } catch (err) {}

                scrubRatio = getTrackRatio(e.clientX);
                setVisualProgress(scrubRatio);
                if (hasValidDuration() && currentEl) {
                    currentEl.textContent = formatTime(scrubRatio * audio.duration);
                }
                showTooltip(scrubRatio);
            });

            track.addEventListener('pointermove', function (e) {
                var ratio = getTrackRatio(e.clientX);
                if (isScrubbing) {
                    scrubRatio = ratio;
                    setVisualProgress(scrubRatio);
                    if (hasValidDuration() && currentEl) {
                        currentEl.textContent = formatTime(scrubRatio * audio.duration);
                    }
                    showTooltip(scrubRatio);
                } else if (e.pointerType === 'mouse') {
                    showTooltip(ratio);
                }
            });

            track.addEventListener('pointerup', function (e) {
                if (!isScrubbing) return;
                scrubRatio = getTrackRatio(e.clientX);
                isScrubbing = false;
                root.classList.remove('is-scrubbing');
                try { track.releasePointerCapture(e.pointerId); } catch (err) {}
                applySeek(scrubRatio);
                hideTooltip();
            });

            track.addEventListener('pointercancel', function () {
                if (!isScrubbing) return;
                isScrubbing = false;
                root.classList.remove('is-scrubbing');
                updateTimeDisplay();
                hideTooltip();
            });

            track.addEventListener('pointerleave', function () {
                hideTooltip();
            });
        }

        // Volumen y silencio
        if (volBtn) {
            volBtn.addEventListener('click', function () {
                if (audio.muted || audio.volume === 0) {
                    audio.muted = false;
                    audio.volume = lastVolume > 0 ? lastVolume : 1;
                } else {
                    lastVolume = audio.volume;
                    audio.muted = true;
                }
                updateVolumeUI();
                try { volBtn.blur(); } catch (e) {}
            });
        }

        if (volTrack) {
            function setVolumeFromClientX(clientX) {
                var rect = volTrack.getBoundingClientRect();
                if (rect.width <= 0) return;
                var ratio = clamp((clientX - rect.left) / rect.width, 0, 1);
                audio.muted = ratio === 0;
                audio.volume = ratio;
                if (ratio > 0) lastVolume = ratio;
                updateVolumeUI();
            }

            volTrack.addEventListener('pointerdown', function (e) {
                e.preventDefault();
                isVolDragging = true;
                if (volWrap) volWrap.classList.add('is-open');
                try { volTrack.setPointerCapture(e.pointerId); } catch (err) {}
                setVolumeFromClientX(e.clientX);
            });

            volTrack.addEventListener('pointermove', function (e) {
                if (!isVolDragging) return;
                setVolumeFromClientX(e.clientX);
            });

            volTrack.addEventListener('pointerup', function (e) {
                if (!isVolDragging) return;
                isVolDragging = false;
                if (volWrap) volWrap.classList.remove('is-open');
                try { volTrack.releasePointerCapture(e.pointerId); } catch (err) {}
            });

            volTrack.addEventListener('pointercancel', function () {
                isVolDragging = false;
                if (volWrap) volWrap.classList.remove('is-open');
            });
        }

        // Eventos nativos del <audio>
        audio.addEventListener('play', function () {
            pauseOtherPlayers(audio);
            root.classList.remove('is-loading');
            updatePlayState();
        });

        audio.addEventListener('pause', function () {
            root.classList.remove('is-loading');
            updatePlayState();
        });

        audio.addEventListener('ended', function () {
            root.classList.remove('is-loading');
            updatePlayState();
            updateTimeDisplay();
        });

        audio.addEventListener('waiting', function () {
            if (!audio.paused) {
                root.classList.add('is-loading');
            }
        });

        audio.addEventListener('canplay', function () {
            root.classList.remove('is-loading');
            updateTimeDisplay();
            updateBuffered();
        });

        audio.addEventListener('loadedmetadata', function () {
            root.classList.remove('is-error');
            if (pendingSeekRatio !== null && hasValidDuration()) {
                var r = pendingSeekRatio;
                pendingSeekRatio = null;
                applySeek(r);
            }
            updateTimeDisplay();
            updateBuffered();
        });

        audio.addEventListener('durationchange', updateTimeDisplay);
        audio.addEventListener('timeupdate', updateTimeDisplay);
        audio.addEventListener('progress', updateBuffered);
        audio.addEventListener('volumechange', updateVolumeUI);

        audio.addEventListener('error', function () {
            root.classList.remove('is-loading');
            root.classList.add('is-error');
            updatePlayState();
            if (playBtn) {
                playBtn.setAttribute('title', 'No se pudo cargar el audio');
            }
        });

        // Estado inicial
        updatePlayState();
        updateTimeDisplay();
        updateBuffered();
        updateVolumeUI();
    }

    function initAllAudioPlayers(scope) {
        var container = scope || document;
        var nodes = container.querySelectorAll('[data-hm-audio-player]');
        for (var i = 0; i < nodes.length; i++) {
            initPlayer(nodes[i]);
        }
    }

    window.hmInitAudioPlayers = initAllAudioPlayers;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAllAudioPlayers(document);
        });
    } else {
        initAllAudioPlayers(document);
    }
})();
