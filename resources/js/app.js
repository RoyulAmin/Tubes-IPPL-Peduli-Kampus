/*
 * Perilaku antarmuka bersama Telkomplain (Vanilla JavaScript, tanpa framework).
 *
 * Seluruh perilaku diaktifkan lewat atribut data-* sehingga halaman tetap berfungsi
 * sebagai formulir HTML biasa bila JavaScript tidak dimuat:
 *
 *   button[data-password-toggle]      Tombol tampil/sembunyikan password (aria-controls = id input).
 *   form[data-confirm="Pesan"]        Konfirmasi sebelum formulir dikirim.
 *   form[data-confirm-when="f=v"]     Konfirmasi (data-confirm-when-message) hanya bila kontrol "f" bernilai "v".
 *   form[data-submit-once]            Cegah pengiriman ganda; tombol submit menampilkan data-loading-text.
 *   [data-dialog-open="id"]           Membuka <dialog id="id"> (opsional data-dialog-action, data-dialog-values).
 *   [data-dialog-close]               Menutup dialog terdekat.
 *   dialog[data-dialog-autoopen]      Dibuka otomatis (mis. setelah validasi server gagal).
 *   dialog[data-dialog-reset]         Isian dan pesan galat dibersihkan saat dibuka lewat tombol.
 *   [data-show-when="field=nilai"]    Tampil hanya bila kontrol bernama "field" pada form yang sama bernilai "nilai".
 *                                     Kontrol di dalamnya dinonaktifkan saat tersembunyi agar tidak ikut terkirim.
 *   select[data-filter-by="field"]    Opsi dengan data-parent disaring mengikuti nilai kontrol "field".
 *   [data-menu-toggle]                Tombol menu (aria-controls = id panel), tutup dengan Escape/klik di luar.
 *   [data-dialog-texts='{"k":"v"}']   Pada pemicu dialog: isi teks elemen [data-dialog-text="k"] di dalam dialog (textContent).
 *   input[type=checkbox][data-default] Pada dialog reset: status centang dikembalikan ke data-default ("1" = tercentang).
 *   [data-expand-toggle]              Tombol tampilkan/ringkas teks panjang (aria-controls = id teks yang memiliki
 *                                     data-expand-clamp="kelas"). Tombol hanya ditampilkan bila teks benar-benar terpotong.
 */

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/* ---------- Password ---------- */
function initPasswordToggles(root = document) {
    root.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input || button.dataset.ready) return;
        button.dataset.ready = '1';
        button.hidden = false;

        const show = button.querySelector('[data-icon="show"]');
        const hide = button.querySelector('[data-icon="hide"]');
        const set = (visible) => {
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', (visible ? 'Sembunyikan ' : 'Tampilkan ') + (button.dataset.label || 'password'));
            show?.classList.toggle('hidden', visible);
            hide?.classList.toggle('hidden', !visible);
        };

        button.addEventListener('click', () => set(input.type === 'password'));
        // Password selalu kembali tersembunyi saat formulir dikirim.
        input.form?.addEventListener('submit', () => set(false));
    });
}

/* ---------- Konfirmasi & pencegahan pengiriman ganda ---------- */
function lockForm(form) {
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        if (!button.dataset.originalHtml) button.dataset.originalHtml = button.innerHTML;
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
        if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
    });
}

function unlockForms() {
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (button.dataset.originalHtml) button.innerHTML = button.dataset.originalHtml;
        });
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }

    let message = form.dataset.confirm || '';
    if (form.dataset.confirmWhen) {
        const [name, expected] = form.dataset.confirmWhen.split('=');
        if (controlValue(form, name) === expected) message = form.dataset.confirmWhenMessage || message;
    }
    if (message && !window.confirm(message)) {
        // Dibatalkan: hentikan juga listener submit milik halaman (mis. penguncian tombol).
        event.preventDefault();
        event.stopPropagation();
        return;
    }

    if (form.hasAttribute('data-submit-once')) {
        form.dataset.submitting = '1';
        // Tombol dinonaktifkan setelah event selesai agar data formulir sudah terbentuk.
        setTimeout(() => lockForm(form), 0);
    }
}, true); // Fase capture: konfirmasi berjalan sebelum listener submit lain pada formulir.

// Kembali lewat tombol Back browser (bfcache): aktifkan ulang tombol.
window.addEventListener('pageshow', unlockForms);

/* ---------- Tampilan bersyarat & opsi bergantung ---------- */
function controlValue(form, name) {
    const controls = form.elements.namedItem(name);
    if (!controls) return '';
    if (controls instanceof RadioNodeList) return controls.value;
    if (controls.type === 'checkbox') return controls.checked ? controls.value : '';
    return controls.value;
}

function syncConditional(form) {
    form.querySelectorAll('[data-show-when]').forEach((block) => {
        const [name, expected] = block.dataset.showWhen.split('=');
        const allowed = expected.split('|');
        const visible = allowed.includes(controlValue(form, name));
        block.hidden = !visible;
        block.querySelectorAll('input, select, textarea').forEach((field) => {
            field.disabled = !visible;
        });
    });

    form.querySelectorAll('select[data-filter-by]').forEach((select) => {
        const parent = controlValue(form, select.dataset.filterBy);
        let selectedStillValid = false;
        select.querySelectorAll('option[data-parent]').forEach((option) => {
            const match = parent !== '' && option.dataset.parent === parent;
            option.hidden = !match;
            option.disabled = !match;
            if (match && option.selected) selectedStillValid = true;
        });
        if (!selectedStillValid && select.selectedOptions[0]?.dataset.parent) select.value = '';
    });
}

function initConditional(root = document) {
    root.querySelectorAll('form').forEach((form) => {
        if (!form.querySelector('[data-show-when], select[data-filter-by]')) return;
        syncConditional(form);
        if (form.dataset.conditionalReady) return;
        form.dataset.conditionalReady = '1';
        form.addEventListener('change', () => syncConditional(form));
    });
}

/* ---------- Dialog ---------- */
function clearErrors(scope) {
    scope.querySelectorAll('[id$="-error"]').forEach((node) => node.remove());
    scope.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
        field.removeAttribute('aria-invalid');
        field.classList.replace('border-danger', 'border-line');
        const ids = (field.getAttribute('aria-describedby') || '').split(' ').filter((id) => id && !id.endsWith('-error'));
        if (ids.length) field.setAttribute('aria-describedby', ids.join(' '));
        else field.removeAttribute('aria-describedby');
    });
    scope.querySelectorAll('[data-dialog-errors]').forEach((node) => node.remove());
}

function fillForm(form, values) {
    Object.entries(values).forEach(([name, value]) => {
        const field = form.elements.namedItem(name);
        if (!field) return;
        if (field instanceof RadioNodeList) {
            field.value = value ?? '';
        } else if (field.type === 'checkbox') {
            field.checked = Boolean(value);
        } else {
            field.value = value ?? '';
        }
    });
}

function openDialog(dialog, trigger) {
    if (typeof dialog.showModal !== 'function') return;
    const form = dialog.querySelector('form');

    if (trigger && form) {
        if (dialog.hasAttribute('data-dialog-reset')) {
            clearErrors(dialog);
            form.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), textarea, select').forEach((field) => {
                field.value = field.dataset.default ?? '';
            });
            form.querySelectorAll('input[type="checkbox"][data-default]').forEach((field) => {
                field.checked = field.dataset.default === '1';
            });
        }
        if (trigger.dataset.dialogAction) form.action = trigger.dataset.dialogAction;
        if (trigger.dataset.dialogValues) {
            try {
                fillForm(form, JSON.parse(trigger.dataset.dialogValues));
            } catch (error) {
                // Nilai awal tidak valid: biarkan isian apa adanya.
            }
        }
        if (trigger.dataset.dialogTexts) {
            try {
                Object.entries(JSON.parse(trigger.dataset.dialogTexts)).forEach(([key, value]) => {
                    dialog.querySelectorAll('[data-dialog-text="' + key + '"]').forEach((node) => {
                        node.textContent = String(value ?? '');
                    });
                });
            } catch (error) {
                // Teks tidak valid: biarkan teks bawaan dialog.
            }
        }
        if (trigger.dataset.dialogTitle) {
            const title = dialog.querySelector('[data-dialog-title]');
            if (title) title.textContent = trigger.dataset.dialogTitle;
        }
    }

    if (form) {
        syncConditional(form);
        form.querySelectorAll('[data-counter-for]').forEach((counter) => {
            const field = document.getElementById(counter.dataset.counterFor);
            if (field) counter.textContent = field.value.length + '/' + field.getAttribute('maxlength');
        });
    }
    dialog.showModal();

    const firstInvalid = dialog.querySelector('[aria-invalid="true"]');
    const target = firstInvalid || dialog.querySelector('[autofocus]') || dialog.querySelector('form ' + FOCUSABLE);
    target?.focus();
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.dialogOpen);
        if (dialog) {
            event.preventDefault();
            openDialog(dialog, opener);
        }
        return;
    }

    const closer = event.target.closest('[data-dialog-close]');
    if (closer) {
        closer.closest('dialog')?.close();
        return;
    }

    // Klik pada latar (di luar panel) menutup dialog.
    if (event.target instanceof HTMLDialogElement && event.target.open) {
        const rect = event.target.getBoundingClientRect();
        const inside = event.clientX >= rect.left && event.clientX <= rect.right
            && event.clientY >= rect.top && event.clientY <= rect.bottom;
        if (!inside) event.target.close();
    }
});

/* ---------- Menu navigasi (Lainnya) ---------- */
function initMenus(root = document) {
    root.querySelectorAll('[data-menu-toggle]').forEach((button) => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel || button.dataset.ready) return;
        button.dataset.ready = '1';

        const isOpen = () => button.getAttribute('aria-expanded') === 'true';
        const close = (restoreFocus) => {
            if (!isOpen()) return;
            button.setAttribute('aria-expanded', 'false');
            panel.hidden = true;
            if (restoreFocus) button.focus();
        };
        const open = () => {
            button.setAttribute('aria-expanded', 'true');
            panel.hidden = false;
            panel.querySelector(FOCUSABLE)?.focus();
        };

        button.addEventListener('click', () => (isOpen() ? close(false) : open()));
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close(true);
            }
        });
        button.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close(true);
        });
        document.addEventListener('click', (event) => {
            if (!panel.contains(event.target) && !button.contains(event.target)) close(false);
        });
        panel.addEventListener('focusout', (event) => {
            if (event.relatedTarget && !panel.contains(event.relatedTarget) && event.relatedTarget !== button) close(false);
        });
    });
}

/* ---------- Teks panjang: tampilkan/ringkas ---------- */
function initExpandToggles(root = document) {
    root.querySelectorAll('[data-expand-toggle]').forEach((button) => {
        const target = document.getElementById(button.getAttribute('aria-controls'));
        if (!target || button.dataset.ready) return;
        button.dataset.ready = '1';

        const clampClasses = (target.dataset.expandClamp || 'line-clamp-3').split(' ').filter(Boolean);
        const label = button.querySelector('[data-expand-label]') || button;
        const collapsedText = button.dataset.collapsedText || label.textContent.trim();
        const expandedText = button.dataset.expandedText || 'Ringkas';

        // Tampilkan tombol hanya bila teks melebihi batas ringkasan.
        if (target.scrollHeight <= target.clientHeight + 1) {
            target.classList.remove(...clampClasses);
            return;
        }
        button.hidden = false;

        button.addEventListener('click', () => {
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            clampClasses.forEach((name) => target.classList.toggle(name, expanded));
            label.textContent = expanded ? collapsedText : expandedText;
        });
    });
}

initPasswordToggles();
initConditional();
initMenus();
initExpandToggles();
// Galat validasi hanya relevan bagi dialog yang gagal dikirim; dialog lain dibersihkan.
document.querySelectorAll('dialog[data-dialog-reset]:not([data-dialog-autoopen])').forEach((dialog) => clearErrors(dialog));
document.querySelectorAll('dialog[data-dialog-autoopen]').forEach((dialog) => openDialog(dialog, null));
