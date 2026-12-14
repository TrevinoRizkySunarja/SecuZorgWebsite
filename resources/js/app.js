/**
 * Kleine, CSP-vriendelijke interacties (geen inline scripts, geen eval).
 * Alles werkt via data-attributen.
 */

import './roster-dnd.js';

// Menu's en panelen openen/sluiten: <button data-toggle="id"> ... <div id="id" hidden>
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle]');

    if (toggle) {
        const target = document.getElementById(toggle.dataset.toggle);
        if (target) {
            const open = target.hasAttribute('hidden');
            target.toggleAttribute('hidden', !open);
            toggle.setAttribute('aria-expanded', String(open));
            if (open) {
                target.querySelector('a, button, input, select')?.focus({ preventScroll: true });
            }
        }
        return;
    }

    // Klik buiten een open dropdown sluit hem.
    document.querySelectorAll('[data-dropdown]:not([hidden])').forEach((menu) => {
        if (!menu.contains(event.target)) {
            menu.setAttribute('hidden', '');
            document.querySelector(`[data-toggle="${menu.id}"]`)?.setAttribute('aria-expanded', 'false');
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-dropdown]:not([hidden]), [data-closable]:not([hidden])').forEach((el) => {
        el.setAttribute('hidden', '');
        const trigger = document.querySelector(`[data-toggle="${el.id}"]`);
        trigger?.setAttribute('aria-expanded', 'false');
        trigger?.focus();
    });
});

// Bevestiging vóór destructieve acties: <form data-confirm="Weet je het zeker?">
document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
        return;
    }

    // Dubbel versturen voorkomen.
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        window.setTimeout(() => button.setAttribute('disabled', ''), 0);
    });
});

// Selects die direct navigeren/filteren: <select data-autosubmit>
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) {
        event.target.form?.requestSubmit();
    }
});

// Bestandsnaam tonen bij een file-input: <input type="file" data-file-label="id">
document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.matches('input[type="file"][data-file-label]')) {
        const label = document.getElementById(input.dataset.fileLabel);
        if (label) label.textContent = input.files?.[0]?.name ?? 'Geen bestand gekozen';
    }
});

// Velden tonen/verbergen op basis van een checkbox: <input type="checkbox" data-hides="id"> (verborgen als aangevinkt)
// en <input type="checkbox" data-shows="id"> (zichtbaar als aangevinkt). Verborgen velden worden uitgeschakeld.
function syncToggles() {
    const apply = (id, hidden) => {
        const target = id && document.getElementById(id);
        if (!target) return;
        target.toggleAttribute('hidden', hidden);
        target.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = hidden; });
    };
    document.querySelectorAll('input[type="checkbox"][data-hides], input[type="checkbox"][data-shows]').forEach((box) => {
        apply(box.dataset.hides, box.checked);
        apply(box.dataset.shows, !box.checked);
    });
}
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-hides], [data-shows]')) syncToggles();
});
syncToggles();

// Hint per keuze in een select: <select data-hint-target="id"> met <option data-hint="...">
function syncHints() {
    document.querySelectorAll('select[data-hint-target]').forEach((select) => {
        const target = document.getElementById(select.dataset.hintTarget);
        if (target) target.textContent = select.selectedOptions[0]?.dataset.hint ?? '';
    });
}
document.addEventListener('change', (event) => {
    if (event.target.matches('select[data-hint-target]')) syncHints();
});
syncHints();

// Lijst filteren: <input data-filter-list="ul-id"> verbergt <li>'s die de zoektekst niet bevatten.
document.addEventListener('input', (event) => {
    const input = event.target;
    if (!input.matches('[data-filter-list]')) return;
    const term = input.value.trim().toLowerCase();
    document.getElementById(input.dataset.filterList)?.querySelectorAll('li').forEach((li) => {
        li.hidden = term !== '' && !li.textContent.toLowerCase().includes(term);
    });
});

// Ontvanger aanvinken → keuze "Specifieke personen" automatisch selecteren.
document.addEventListener('change', (event) => {
    if (event.target.matches('input[name="recipients[]"]') && event.target.checked) {
        const radio = event.target.form?.querySelector('input[name="audience"][value="selected"]');
        if (radio) radio.checked = true;
    }
});

// Flash-meldingen automatisch laten verdwijnen.
document.querySelectorAll('[data-flash]').forEach((flash) => {
    window.setTimeout(() => flash.setAttribute('hidden', ''), 7000);
});
