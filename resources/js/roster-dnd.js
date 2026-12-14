/**
 * Drag & drop rooster (SecuZorg).
 *
 * - Dag-tijdlijn ([data-roster="timeline"]): per halfuur verschuiven, randen slepen = korter/langer,
 *   naar andere rij = andere medewerker, naar drop zone = dag/week verder. Ook met toetsenbord.
 * - Weekraster ([data-roster="week"]): dienst naar andere dag/medewerker slepen, of naar vorige/volgende week.
 *
 * De server controleert alles opnieuw (overlap, verlof, max. 16 uur, halfuur-raster, optimistic locking).
 * Posities worden via element.style gezet (CSSOM) — dat is toegestaan onder de strikte CSP.
 */

const SLOT_MIN = 30;
const SLOT_PX = 28; // gelijk aan .tl-track in app.css
const MS_SLOT = SLOT_MIN * 60 * 1000;
const DRAG_THRESHOLD = 5;

/* ---------- Hulpfuncties ---------- */

const pad = (n) => String(n).padStart(2, '0');

function parse(value) {
    const [date, time] = value.split(' ');
    const [y, m, d] = date.split('-').map(Number);
    const [h, mi] = time.split(':').map(Number);
    return new Date(y, m - 1, d, h, mi);
}

const fmt = (dt) => `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())} ${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
const hm = (dt) => `${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
const addMinutes = (dt, n) => new Date(dt.getTime() + n * 60000);
const addDays = (dt, n) => { const x = new Date(dt); x.setDate(x.getDate() + n); return x; };
const dayLabel = (dt) => dt.toLocaleDateString('nl-NL', { weekday: 'short', day: 'numeric', month: 'short' });
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/* ---------- Melding met "ongedaan maken" ---------- */

let toastTimer;
function toast(message, { error = false, undo = null } = {}) {
    let el = document.getElementById('roster-toast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'roster-toast';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        document.body.appendChild(el);
    }
    el.className = `fixed bottom-4 right-4 z-50 flex max-w-sm items-start gap-3 rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lift ${error ? 'bg-red-700' : 'bg-ink-900'}`;
    el.replaceChildren();
    const text = document.createElement('span');
    text.className = 'flex-1';
    text.textContent = message;
    el.appendChild(text);

    if (undo) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'shrink-0 rounded-lg bg-white/15 px-2.5 py-1 font-semibold hover:bg-white/25';
        button.textContent = 'Ongedaan maken';
        button.addEventListener('click', () => { el.hidden = true; undo(); }, { once: true });
        el.appendChild(button);
    }

    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, undo ? 10000 : 6000);
}

/* ---------- Opslaan via de API ---------- */

async function save(el, target) {
    const body = {
        starts_at: fmt(target.start),
        ends_at: fmt(target.end),
        user_id: target.userId === '' || target.userId == null ? null : Number(target.userId),
        version: el.dataset.version,
    };
    if (target.breakMinutes != null) body.break_minutes = Number(target.breakMinutes);

    el.classList.add('is-saving');
    try {
        const res = await fetch(el.dataset.moveUrl, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        let data = {};
        try { data = await res.json(); } catch { /* geen JSON */ }
        if (res.status === 419 || res.status === 401) data.message = 'Je sessie is verlopen. Vernieuw de pagina en log opnieuw in.';
        if (res.status === 429) data.message = 'Te veel wijzigingen achter elkaar. Wacht even.';
        return { ok: res.ok, status: res.status, data };
    } catch {
        return { ok: false, status: 0, data: { message: 'Geen verbinding met de server. Probeer het opnieuw.' } };
    } finally {
        el.classList.remove('is-saving');
    }
}

function applySaved(el, shift) {
    el.dataset.start = shift.starts_at;
    el.dataset.end = shift.ends_at;
    el.dataset.userId = shift.user_id ?? '';
    el.dataset.version = shift.version;
    if (shift.break_minutes != null) el.dataset.break = shift.break_minutes;
    const time = el.querySelector('[data-time]');
    if (time) time.textContent = shift.time;
}

/**
 * Slaat een wijziging op. `place(el)` zet het element op de juiste plek op basis van de opgeslagen data.
 */
async function commit(el, target, place) {
    const { ok, status, data } = await save(el, target);

    if (ok) {
        applySaved(el, data.shift);
        place(el);
        const undo = data.undo;
        toast(data.message ?? 'Opgeslagen.', {
            undo: () => commit(el, {
                start: parse(undo.starts_at),
                end: parse(undo.ends_at),
                userId: undo.user_id,
                breakMinutes: undo.break_minutes,
            }, place),
        });
        return true;
    }

    if (status === 409 && data.shift) applySaved(el, data.shift);
    place(el); // terug naar de laatst opgeslagen positie
    toast(data.message ?? 'Opslaan is niet gelukt.', { error: true });
    return false;
}

/* ---------- Drop zones (dag/week verder) ---------- */

function zoneAt(x, y) {
    return document.elementFromPoint(x, y)?.closest('[data-drop-days]') ?? null;
}

function highlightZone(zone) {
    document.querySelectorAll('[data-drop-days].is-over').forEach((z) => z !== zone && z.classList.remove('is-over'));
    zone?.classList.add('is-over');
}

let ghost;
function showGhost(text, x, y) {
    if (!ghost) {
        ghost = document.createElement('div');
        ghost.className = 'roster-ghost';
        ghost.setAttribute('aria-hidden', 'true');
        document.body.appendChild(ghost);
    }
    ghost.textContent = text;
    ghost.style.left = `${x + 14}px`;
    ghost.style.top = `${y + 14}px`;
    ghost.hidden = false;
}

function endDragUi() {
    document.body.classList.remove('roster-dragging');
    highlightZone(null);
    if (ghost) ghost.hidden = true;
}

// Na een sleepactie geen "klik" (die zou de dienst openen).
let suppressClickUntil = 0;
document.addEventListener('click', (event) => {
    if (Date.now() < suppressClickUntil && event.target.closest('[data-shift]')) {
        event.preventDefault();
        event.stopPropagation();
    }
}, true);

/* ====================================================================
 * Dag-tijdlijn
 * ==================================================================== */

function initTimeline(root) {
    const windowStart = parse(root.dataset.windowStart);
    const slots = Number(root.dataset.slots);
    const windowEnd = addMinutes(windowStart, slots * SLOT_MIN);

    root.querySelectorAll('[data-track]').forEach((track) => { track.style.width = `${slots * SLOT_PX}px`; });

    const position = (el, start, end) => {
        const startSlot = (start - windowStart) / MS_SLOT;
        const endSlot = (end - windowStart) / MS_SLOT;
        const left = Math.max(0, startSlot) * SLOT_PX;
        const right = Math.min(slots, endSlot) * SLOT_PX;
        el.hidden = endSlot <= 0 || startSlot >= slots;
        el.style.left = `${left}px`;
        el.style.width = `${Math.max(right - left, 10)}px`;
        el.classList.toggle('rounded-l-none', startSlot < 0);
        el.classList.toggle('rounded-r-none', endSlot > slots);
        const time = el.querySelector('[data-time]');
        if (time) time.textContent = `${hm(start)} – ${hm(end)}`;
    };

    const rowFor = (userId) => root.querySelector(`[data-row-user="${userId ?? ''}"]`);

    // Zet een balk in de juiste rij en op de juiste tijd (op basis van opgeslagen data).
    const place = (bar) => {
        bar.style.transform = '';
        const start = parse(bar.dataset.start);
        const end = parse(bar.dataset.end);
        const row = rowFor(bar.dataset.userId);
        if (!row || end <= windowStart || start >= windowEnd) {
            bar.remove(); // valt buiten deze dag (bijv. naar andere dag/week verplaatst)
            return;
        }
        const track = row.querySelector('[data-track]');
        if (bar.parentElement !== track) track.appendChild(bar);
        position(bar, start, end);
    };

    root.querySelectorAll('.tl-bar').forEach((bar) => position(bar, parse(bar.dataset.start), parse(bar.dataset.end)));
    root.querySelectorAll('.tl-leave').forEach((leave) => position(leave, parse(leave.dataset.start), parse(leave.dataset.end)));

    // "Nu"-lijn en beginscroll (06:00, of 2 uur voor nu).
    const scroller = root.querySelector('[data-timeline-scroll]');
    let focusSlot = 12;
    if (root.dataset.now) {
        const nowSlot = (parse(root.dataset.now) - windowStart) / MS_SLOT;
        root.querySelectorAll('[data-track]').forEach((track) => {
            const line = document.createElement('div');
            line.className = 'tl-now';
            line.style.left = `${nowSlot * SLOT_PX}px`;
            track.appendChild(line);
        });
        focusSlot = Math.max(0, nowSlot - 4);
    }
    if (scroller) scroller.scrollLeft = focusSlot * SLOT_PX;

    /* --- Muis / touch --- */
    let drag = null;

    root.addEventListener('pointerdown', (event) => {
        const bar = event.target.closest('.tl-bar');
        if (!bar || event.button !== 0) return;
        drag = {
            bar,
            mode: event.target.closest('[data-handle]')?.dataset.handle ?? 'move',
            x: event.clientX,
            y: event.clientY,
            start: parse(bar.dataset.start),
            end: parse(bar.dataset.end),
            row: bar.closest('[data-row-user]'),
            targetRow: null,
            zone: null,
            started: false,
        };
    });

    window.addEventListener('pointermove', (event) => {
        if (!drag) return;
        const dx = event.clientX - drag.x;
        const dy = event.clientY - drag.y;
        if (!drag.started) {
            if (Math.hypot(dx, dy) < DRAG_THRESHOLD) return;
            drag.started = true;
            drag.bar.classList.add('is-dragging');
            document.body.classList.add('roster-dragging');
        }
        event.preventDefault();

        const delta = Math.round(dx / SLOT_PX) * SLOT_MIN;
        let start = drag.start;
        let end = drag.end;
        if (drag.mode === 'move') {
            start = addMinutes(drag.start, delta);
            end = addMinutes(drag.end, delta);
        } else if (drag.mode === 'start') {
            start = addMinutes(drag.start, delta);
            if (end - start < MS_SLOT) start = addMinutes(end, -SLOT_MIN);
        } else {
            end = addMinutes(drag.end, delta);
            if (end - start < MS_SLOT) end = addMinutes(start, SLOT_MIN);
        }
        drag.newStart = start;
        drag.newEnd = end;
        position(drag.bar, start, end);

        drag.zone = drag.mode === 'move' ? zoneAt(event.clientX, event.clientY) : null;
        highlightZone(drag.zone);

        // Andere medewerker: balk visueel naar de rij onder de cursor schuiven.
        root.querySelectorAll('.tl-row.is-drop-target').forEach((r) => r.classList.remove('is-drop-target'));
        drag.targetRow = null;
        if (drag.mode === 'move' && !drag.zone) {
            const row = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-row-user]');
            if (row && root.contains(row)) {
                drag.targetRow = row;
                row.classList.add('is-drop-target');
                drag.bar.style.transform = `translateY(${row.getBoundingClientRect().top - drag.row.getBoundingClientRect().top}px)`;
            }
        }

        const hours = ((end - start) / 3600000).toString().replace('.', ',');
        showGhost(drag.zone ? `${drag.zone.textContent.trim()}` : `${hm(start)} – ${hm(end)} · ${hours} u`, event.clientX, event.clientY);
    }, { passive: false });

    window.addEventListener('pointerup', () => {
        if (!drag) return;
        const d = drag;
        drag = null;
        d.bar.classList.remove('is-dragging');
        root.querySelectorAll('.tl-row.is-drop-target').forEach((r) => r.classList.remove('is-drop-target'));
        endDragUi();
        if (!d.started) return; // gewone klik → dienst openen

        suppressClickUntil = Date.now() + 300;
        let target;
        if (d.zone) {
            const days = Number(d.zone.dataset.dropDays);
            target = { start: addDays(d.start, days), end: addDays(d.end, days), userId: d.bar.dataset.userId };
        } else {
            target = {
                start: d.newStart ?? d.start,
                end: d.newEnd ?? d.end,
                userId: d.targetRow ? d.targetRow.dataset.rowUser : d.bar.dataset.userId,
            };
        }

        const unchanged = fmt(target.start) === d.bar.dataset.start && fmt(target.end) === d.bar.dataset.end && String(target.userId ?? '') === d.bar.dataset.userId;
        if (unchanged) { place(d.bar); return; }

        commit(d.bar, target, place);
    });

    window.addEventListener('pointercancel', () => {
        if (!drag) return;
        drag.bar.classList.remove('is-dragging');
        place(drag.bar);
        drag = null;
        endDragUi();
    });

    // Klik = dienst openen.
    root.addEventListener('click', (event) => {
        const bar = event.target.closest('.tl-bar');
        if (bar && Date.now() >= suppressClickUntil) window.location.assign(bar.dataset.editUrl);
    });

    /* --- Toetsenbord (toegankelijkheid) --- */
    const pending = new WeakMap();

    root.addEventListener('keydown', (event) => {
        const bar = event.target.closest('.tl-bar');
        if (!bar || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();

        const state = pending.get(bar)?.state ?? { start: parse(bar.dataset.start), end: parse(bar.dataset.end), userId: bar.dataset.userId };
        const step = event.key === 'ArrowLeft' ? -SLOT_MIN : event.key === 'ArrowRight' ? SLOT_MIN : 0;

        if (step && event.shiftKey) {
            const end = addMinutes(state.end, step);
            if (end - state.start >= MS_SLOT) state.end = end;
        } else if (step) {
            state.start = addMinutes(state.start, step);
            state.end = addMinutes(state.end, step);
        } else {
            const rows = [...root.querySelectorAll('[data-row-user]')];
            const index = rows.indexOf(bar.closest('[data-row-user]')) + (event.key === 'ArrowUp' ? -1 : 1);
            if (index >= 0 && index < rows.length) {
                state.userId = rows[index].dataset.rowUser;
                rows[index].querySelector('[data-track]').appendChild(bar);
                bar.focus();
            }
        }
        position(bar, state.start, state.end);

        clearTimeout(pending.get(bar)?.timer);
        const timer = setTimeout(() => {
            pending.delete(bar);
            commit(bar, state, place).then(() => bar.isConnected && bar.focus());
        }, 600);
        pending.set(bar, { state, timer });
    });
}

/* ====================================================================
 * Weekraster
 * ==================================================================== */

function initWeek(root) {
    const recalcHours = () => {
        root.querySelectorAll('tr').forEach((tr) => {
            const label = tr.querySelector('[data-row-hours]');
            if (!label) return;
            const minutes = [...tr.querySelectorAll('[data-shift]')].reduce((sum, chip) =>
                sum + (parse(chip.dataset.end) - parse(chip.dataset.start)) / 60000 - Number(chip.dataset.break || 0), 0);
            const hours = Math.round(minutes / 6) / 10;
            const contract = Number(label.dataset.contract || 0);
            label.textContent = `${String(hours).replace('.', ',')}${contract ? ` / ${contract}` : ''} uur`;
            label.classList.toggle('text-amber-700', contract > 0 && hours > contract);
            label.classList.toggle('font-semibold', contract > 0 && hours > contract);
            label.classList.toggle('text-ink-500', !(contract > 0 && hours > contract));
        });
    };

    const place = (chip) => {
        const date = chip.dataset.start.slice(0, 10);
        const cell = root.querySelector(`td[data-drop-date="${date}"][data-drop-user="${chip.dataset.userId}"]`);
        if (!cell) {
            chip.remove(); // naar een andere week (of een medewerker die hier niet zichtbaar is)
        } else {
            const addLink = cell.querySelector('[data-add-link]');
            if (chip.parentElement !== cell || chip.nextElementSibling !== addLink) cell.insertBefore(chip, addLink);
        }
        chip.classList.remove('opacity-40');
        recalcHours();
    };

    let drag = null;

    root.addEventListener('pointerdown', (event) => {
        const chip = event.target.closest('.roster-chip');
        if (!chip || event.button !== 0) return;
        drag = { chip, x: event.clientX, y: event.clientY, started: false, cell: null, zone: null };
    });

    window.addEventListener('pointermove', (event) => {
        if (!drag) return;
        if (!drag.started) {
            if (Math.hypot(event.clientX - drag.x, event.clientY - drag.y) < DRAG_THRESHOLD) return;
            drag.started = true;
            drag.chip.classList.add('opacity-40');
            document.body.classList.add('roster-dragging');
        }
        event.preventDefault();

        const under = document.elementFromPoint(event.clientX, event.clientY);
        drag.zone = under?.closest('[data-drop-days]') ?? null;
        const cell = drag.zone ? null : under?.closest('td[data-drop-date]');
        drag.cell = cell && root.contains(cell) ? cell : null;

        root.querySelectorAll('td.is-drop-target').forEach((td) => td !== drag.cell && td.classList.remove('is-drop-target'));
        drag.cell?.classList.add('is-drop-target');
        highlightZone(drag.zone);

        const start = parse(drag.chip.dataset.start);
        const label = drag.zone
            ? drag.zone.textContent.trim()
            : drag.cell ? `${dayLabel(parse(`${drag.cell.dataset.dropDate} 00:00`))} · ${hm(start)}` : 'Sleep naar een dag';
        showGhost(label, event.clientX, event.clientY);
    }, { passive: false });

    window.addEventListener('pointerup', () => {
        if (!drag) return;
        const d = drag;
        drag = null;
        root.querySelectorAll('td.is-drop-target').forEach((td) => td.classList.remove('is-drop-target'));
        endDragUi();
        d.chip.classList.remove('opacity-40');
        if (!d.started) return;

        suppressClickUntil = Date.now() + 300;
        const start = parse(d.chip.dataset.start);
        const end = parse(d.chip.dataset.end);
        let target = null;

        if (d.zone) {
            const days = Number(d.zone.dataset.dropDays);
            target = { start: addDays(start, days), end: addDays(end, days), userId: d.chip.dataset.userId };
        } else if (d.cell) {
            const newStart = parse(`${d.cell.dataset.dropDate} ${hm(start)}`);
            target = { start: newStart, end: new Date(newStart.getTime() + (end - start)), userId: d.cell.dataset.dropUser };
        }

        if (!target) return;
        const unchanged = fmt(target.start) === d.chip.dataset.start && String(target.userId ?? '') === d.chip.dataset.userId;
        if (unchanged) return;

        // Direct tonen, daarna bevestigen of terugzetten.
        if (d.cell) d.cell.insertBefore(d.chip, d.cell.querySelector('[data-add-link]'));
        commit(d.chip, target, place);
    });

    window.addEventListener('pointercancel', () => {
        if (!drag) return;
        drag.chip.classList.remove('opacity-40');
        drag = null;
        endDragUi();
    });
}

/* ---------- Start ---------- */

document.querySelectorAll('[data-roster="timeline"]').forEach(initTimeline);
document.querySelectorAll('[data-roster="week"]').forEach(initWeek);
