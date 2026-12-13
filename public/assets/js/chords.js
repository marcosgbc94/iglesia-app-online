(() => {
    const CHORD_INNER_RE = /^(?:(?:Do|Re|Mi|Fa|Sol|La|Si|[A-G])(?:#|b)?(?:(?:maj|min|dim|aug|sus|add|m|M)?(?:\d{1,2})?(?:sus[24]|add\d{1,2}|dim|aug|maj\d?|m\d?|\+|-|°)?){0,3})(?:\/(?:Do|Re|Mi|Fa|Sol|La|Si|[A-G])(?:#|b)?)?$/;
    const ENGLISH_SHARP  = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    const SPANISH_SHARP  = ['Do', 'Do#', 'Re', 'Re#', 'Mi', 'Fa', 'Fa#', 'Sol', 'Sol#', 'La', 'La#', 'Si'];

    const ROOT_MAP = {
        C: { idx: 0, es: false }, 'C#': { idx: 1, es: false }, Db: { idx: 1, es: false },
        D: { idx: 2, es: false }, 'D#': { idx: 3, es: false }, Eb: { idx: 3, es: false },
        E: { idx: 4, es: false }, Fb: { idx: 4, es: false }, 'E#': { idx: 5, es: false },
        F: { idx: 5, es: false }, 'F#': { idx: 6, es: false }, Gb: { idx: 6, es: false },
        G: { idx: 7, es: false }, 'G#': { idx: 8, es: false }, Ab: { idx: 8, es: false },
        A: { idx: 9, es: false }, 'A#': { idx: 10, es: false }, Bb: { idx: 10, es: false },
        B: { idx: 11, es: false }, Cb: { idx: 11, es: false }, 'B#': { idx: 0, es: false },
        Do: { idx: 0, es: true }, 'Do#': { idx: 1, es: true }, Reb: { idx: 1, es: true },
        Re: { idx: 2, es: true }, 'Re#': { idx: 3, es: true }, Mib: { idx: 3, es: true },
        Mi: { idx: 4, es: true },
        Fa: { idx: 5, es: true }, 'Fa#': { idx: 6, es: true }, Solb: { idx: 6, es: true },
        Sol: { idx: 7, es: true }, 'Sol#': { idx: 8, es: true }, Lab: { idx: 8, es: true },
        La: { idx: 9, es: true }, 'La#': { idx: 10, es: true }, Sib: { idx: 10, es: true },
        Si: { idx: 11, es: true },
    };

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function isChordToken(inner) {
        const clean = String(inner || '').trim();
        return clean.length > 0 && clean.length <= 16 && CHORD_INNER_RE.test(clean);
    }

    function hasChords(text) {
        const raw = String(text || '');
        if (!raw.includes('[')) return false;
        const re = /\[([^\[\]\r\n]{1,16})\]/g;
        let m;
        while ((m = re.exec(raw)) !== null) {
            if (isChordToken(m[1])) return true;
        }
        return false;
    }

    function stripChords(text) {
        const raw = String(text || '');
        if (!raw.includes('[')) return raw;
        return raw.replace(/\[([^\[\]\r\n]{1,16})\]/g, (full, inner) => (isChordToken(inner) ? '' : full));
    }

    function transposeRootPart(part, semitones) {
        const m = String(part || '').match(/^(Do|Re|Mi|Fa|Sol|La|Si|[A-G])(#|b)?(.*)$/);
        if (!m) return part;
        const key  = m[1] + (m[2] || '');
        const info = ROOT_MAP[key];
        if (!info) return part;
        const nextIdx = ((info.idx + semitones) % 12 + 12) % 12;
        const table   = info.es ? SPANISH_SHARP : ENGLISH_SHARP;
        return table[nextIdx] + (m[3] || '');
    }

    function transposeChord(chord, semitones) {
        const clean = String(chord || '').trim();
        const steps = Number(semitones || 0);
        if (!steps || !isChordToken(clean)) return clean;
        const parts = clean.split('/');
        const main  = transposeRootPart(parts[0], steps);
        if (parts.length > 1 && parts[1]) {
            return `${main}/${transposeRootPart(parts[1], steps)}`;
        }
        return main;
    }

    function renderHtml(text, semitones = 0) {
        const lines = String(text || '').replace(/\r\n?/g, '\n').split('\n');
        return lines.map((line) => {
            if (!hasChords(line)) {
                return `<div class="hm-chord-line">${escHtml(line)}</div>`;
            }
            const tokens = line.split(/(\[[^\[\]\r\n]{1,16}\])/);
            let out = '';
            let pending = null;

            for (const tok of tokens) {
                if (!tok) continue;
                const m = tok.match(/^\[([^\[\]\r\n]{1,16})\]$/);
                if (m && isChordToken(m[1])) {
                    if (pending !== null) {
                        out += `<span class="hm-chord-pair"><span class="hm-chord">${escHtml(pending)}</span><span class="hm-chord-lyric">&nbsp;</span></span>`;
                    }
                    pending = transposeChord(m[1], semitones);
                    continue;
                }
                const safe = escHtml(tok);
                if (pending !== null) {
                    out += `<span class="hm-chord-pair"><span class="hm-chord">${escHtml(pending)}</span><span class="hm-chord-lyric">${safe}</span></span>`;
                    pending = null;
                } else {
                    out += `<span class="hm-chord-pair"><span class="hm-chord hm-chord-empty">&nbsp;</span><span class="hm-chord-lyric">${safe}</span></span>`;
                }
            }

            if (pending !== null) {
                out += `<span class="hm-chord-pair"><span class="hm-chord">${escHtml(pending)}</span><span class="hm-chord-lyric">&nbsp;</span></span>`;
            }

            return `<div class="hm-chord-line hm-chord-line-annotated">${out}</div>`;
        }).join('');
    }

    window.HMChords = {
        isChordToken,
        hasChords,
        stripChords,
        transposeChord,
        renderHtml,
    };
})();
