/**
 * Admin Panel — shared behaviour (Magang Komdigi 2026).
 *
 * Semua interaksi memakai event delegation + atribut data-action,
 * tanpa inline handler. Konten dari data pengguna selalu ditulis
 * dengan textContent (tidak pernah innerHTML).
 *
 * data-action yang didukung:
 *  - open-modal   (data-target, opsional data-form-action / data-modal-title / data-modal-desc)
 *  - close-modal  (data-target)
 *  - switch-tab   (data-tab, data-group, opsional data-title -> #pageTitle)
 *  - filter-table (data-table, data-key: "search" atau nama atribut data-* baris)
 *  - rich-command (data-command: bold/italic/... untuk editor contenteditable)
 *  - data-bobot-peringatan (peringatan live total bobot > 100% di modal kriteria)
 */

import './app';
import { initCharts } from './charts';

/* ------------------------------------------------------------------ */
/* Jam & tanggal (menggantikan updateDateTime() di mockup)             */
/* ------------------------------------------------------------------ */

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function pad(n) {
    return String(n).padStart(2, '0');
}

function updateDateTime() {
    const dateEl = document.getElementById('current-date');
    const timeEl = document.getElementById('current-time');
    if (!dateEl && !timeEl) return;

    const now = new Date();
    if (dateEl) {
        dateEl.textContent = `${HARI[now.getDay()]}, ${now.getDate()} ${BULAN[now.getMonth()]} ${now.getFullYear()}`;
    }
    if (timeEl) {
        timeEl.textContent = `${pad(now.getHours())}.${pad(now.getMinutes())}.${pad(now.getSeconds())} WIB`;
    }
}

/* ------------------------------------------------------------------ */
/* Modal buka/tutup                                                    */
/* ------------------------------------------------------------------ */

/**
 * Salin nilai hidden input ber-`data-rich-target` ke editor contenteditable-nya.
 * Diperlukan saat modal edit mengisi `konten` lewat data-form-fields: admin
 * melihat editor, bukan hidden input, jadi keduanya harus sinkron.
 * Nilai berupa HTML yang sudah disanitasi server (Sanitizer::html).
 */
function syncRichEditor(input) {
    const selector = input.dataset?.richTarget;
    if (!selector) return;
    const editor = document.querySelector(selector);
    if (!editor) return;
    editor.innerHTML = input.value || '';
}

/**
 * Tulis satu nilai ke SEMUA field bernama sama di dalam modal.
 * Mencakup input, select, dan textarea karena modal edit memakai ketiganya
 * (mis. select institusi/pembimbing/periode, textarea deskripsi/bio/konten).
 * Checkbox/radio diset lewat properti `checked`, bukan `value`.
 */
function setFieldValues(modal, name, value) {
    const fields = modal.querySelectorAll(
        `input[name="${name}"], select[name="${name}"], textarea[name="${name}"]`
    );
    fields.forEach((field) => {
        if (field.type === 'checkbox' || field.type === 'radio') {
            field.checked = String(field.value) === String(value ?? '');
            return;
        }
        field.value = value ?? '';
        syncRichEditor(field);
    });
}

function openModal(id, trigger) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (trigger) {
        // Modal konfirmasi hapus: arahkan form ke URL aksi yang benar.
        const formAction = trigger.dataset.formAction;
        if (formAction) {
            const form = modal.querySelector('form[data-modal-form]');
            if (form) form.setAttribute('action', formAction);
        }

        const formField = trigger.dataset.formField;
        const formFields = trigger.dataset.formFields;

        // Tombol "Tambah …" tidak membawa data baris: kosongkan form agar sisa
        // isian dari edit sebelumnya tidak ikut terkirim.
        if (!formField && !formFields) {
            modal.querySelectorAll('form').forEach((form) => form.reset());
            // reset() tidak menyentuh contenteditable; kosongkan manual.
            modal.querySelectorAll('input[data-rich-target]').forEach(syncRichEditor);
        }

        // Salin nilai konteks baris ke SEMUA field bernama sama di dalam modal
        // (mendukung form utama + form inline, mis. unassign).
        if (formField) {
            setFieldValues(modal, formField, trigger.dataset.formValue || '');
        }
        // Beberapa field sekaligus via JSON (mis. modal hapus bersama CMS:
        // data-form-fields='{"jenis":"anggota","id":"AGT-1"}').
        if (formFields) {
            try {
                Object.entries(JSON.parse(formFields)).forEach(([name, value]) => {
                    setFieldValues(modal, name, value);
                });
            } catch (e) {
                // JSON tidak valid: abaikan tanpa memutus interaksi lain.
            }
        }
        // Judul/deskripsi dinamis (textContent, aman dari XSS).
        const title = trigger.dataset.modalTitle;
        if (title) {
            const titleEl = modal.querySelector('[data-modal-title-slot]');
            if (titleEl) titleEl.textContent = title;
        }
        const desc = trigger.dataset.modalDesc;
        if (desc) {
            const descEl = modal.querySelector('[data-modal-desc-slot]');
            if (descEl) descEl.textContent = desc;
        }

        // Form kriteria terisi: evaluasi ulang peringatan total bobot.
        const bobotInput = modal.querySelector('[data-bobot-peringatan]');
        if (bobotInput) perbaruiPeringatanBobot(bobotInput);
    }

    // Nilai diisi lewat properti (tanpa event input): minta form guard
    // menghitung ulang status tombol simpan.
    modal.dispatchEvent(new CustomEvent('form:guard-refresh', { bubbles: true }));
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

/* ------------------------------------------------------------------ */
/* Tab / seksi (kelola penilaian, CMS, fitur pendukung)                */
/* ------------------------------------------------------------------ */

function switchTab(group, tab, trigger) {
    document.querySelectorAll(`[data-action="switch-tab"][data-group="${group}"]`).forEach((btn) => {
        const isActive = btn.dataset.tab === tab;
        btn.classList.toggle('active', isActive);
        // Hanya tombol bergaya .tab-btn yang memakai warna teks untuk state non-aktif
        // (kelola penilaian & CMS). nav-tab/set-tab diatur lewat CSS (.active).
        if (btn.classList.contains('tab-btn')) {
            btn.classList.toggle('text-slate-400', !isActive);
        }
    });

    document.querySelectorAll(`[data-panel][data-group="${group}"]`).forEach((panel) => {
        const isActive = panel.dataset.panel === tab;
        if (panel.classList.contains('tab-panel')) {
            // Fitur pendukung: display diatur oleh class .active.
            panel.classList.toggle('active', isActive);
        } else {
            panel.classList.toggle('hidden', !isActive);
        }
    });

    if (trigger && trigger.dataset.title) {
        const pageTitle = document.getElementById('pageTitle');
        if (pageTitle) pageTitle.textContent = trigger.dataset.title;
    }
}

/* ------------------------------------------------------------------ */
/* Filter tabel generik                                                */
/* ------------------------------------------------------------------ */

function getFilterControls(tableId) {
    return Array.from(document.querySelectorAll(`[data-action="filter-table"][data-table="${tableId}"]`));
}

function applyTableFilters(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const rows = table.querySelectorAll('tbody tr[data-row]');
    const controls = getFilterControls(tableId);

    rows.forEach((row) => {
        let visible = true;
        controls.forEach((control) => {
            const value = (control.value || '').toLowerCase();
            if (!value) return;
            const key = control.dataset.key;
            if (key === 'search') {
                if (!row.textContent.toLowerCase().includes(value)) visible = false;
            } else if ((row.dataset[key] || '').toLowerCase() !== value) {
                visible = false;
            }
        });
        row.style.display = visible ? '' : 'none';
    });

    // Perbarui info jumlah baris terlihat bila disediakan.
    const counter = document.querySelector(`[data-visible-count="${tableId}"]`);
    if (counter) {
        const shown = Array.from(rows).filter((r) => r.style.display !== 'none').length;
        counter.textContent = String(shown);
    }
}

/* ------------------------------------------------------------------ */
/* Delegasi event global                                               */
/* ------------------------------------------------------------------ */

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-action]');
    if (!trigger) return;

    const action = trigger.dataset.action;

    if (action === 'open-modal') {
        event.preventDefault();
        openModal(trigger.dataset.target, trigger);
        return;
    }

    if (action === 'close-modal') {
        event.preventDefault();
        closeModal(trigger.dataset.target);
        return;
    }

    if (action === 'switch-tab') {
        event.preventDefault();
        switchTab(trigger.dataset.group, trigger.dataset.tab, trigger);
        // Simpan tab aktif di URL agar tetap terbuka setelah pindah halaman
        // (mis. dari pagination tabel).
        const url = new URL(window.location.href);
        url.searchParams.set('tab', `${trigger.dataset.group}:${trigger.dataset.tab}`);
        history.replaceState(null, '', url);
        return;
    }

    if (action === 'rich-command') {
        event.preventDefault();
        const editor = document.querySelector(trigger.dataset.editor || '.rich-editor');
        if (editor) {
            editor.focus();
            if (trigger.dataset.command === 'createLink') {
                const url = window.prompt('Masukkan URL tautan:', 'https://');
                if (url) document.execCommand('createLink', false, url);
            } else {
                document.execCommand(trigger.dataset.command, false, trigger.dataset.value || null);
            }
        }
        return;
    }
});

/* ------------------------------------------------------------------ */
/* Override penilaian: slider kriteria (0–100) → tampil ekuivalen 0–5  */
/* ------------------------------------------------------------------ */

document.addEventListener('input', (event) => {
    const slider = event.target.closest('input[type="range"][data-kriteria-slider]');
    if (!slider) return;

    const output = document.getElementById(slider.dataset.sliderOutput);
    if (output) output.textContent = (slider.value / 20).toFixed(1) + '/5';
});

/* ------------------------------------------------------------------ */
/* Peringatan total bobot > 100% pada modal kriteria                   */
/* ------------------------------------------------------------------ */

function perbaruiPeringatanBobot(input) {
    const pesan = document.getElementById(input.dataset.bobotPeringatan);
    if (!pesan) return;
    let peta = {};
    try {
        peta = JSON.parse(input.dataset.bobotPeta || '{}');
    } catch (e) { /* biarkan tanpa peringatan */ }

    const form = input.closest('form');
    const idAktif = form ? (form.querySelector('[name="id"]')?.value || '') : '';
    const nilai = parseInt(input.value, 10);
    let total = Number.isNaN(nilai) ? 0 : nilai;
    Object.entries(peta).forEach(([kode, bobot]) => {
        if (kode !== idAktif) total += parseInt(bobot, 10) || 0;
    });

    if (total > 100) {
        pesan.textContent = 'Total bobot menjadi ' + total + '% (maks 100%). Bobot akan disesuaikan otomatis saat disimpan.';
        pesan.classList.remove('hidden');
    } else {
        pesan.classList.add('hidden');
    }
}

document.addEventListener('input', (event) => {
    const bobotInput = event.target.closest('[data-bobot-peringatan]');
    if (bobotInput) perbaruiPeringatanBobot(bobotInput);
});

document.addEventListener('input', (event) => {
    const trigger = event.target.closest('[data-action="filter-table"]');
    if (trigger) applyTableFilters(trigger.dataset.table);
});

document.addEventListener('change', (event) => {
    const filter = event.target.closest('[data-action="filter-table"]');
    if (filter) applyTableFilters(filter.dataset.table);
});

// Tutup modal dengan tombol Escape.
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.fixed.inset-0:not(.hidden)').forEach((modal) => {
        if (modal.id) closeModal(modal.id);
    });
});

// Sinkronkan konten rich editor ke hidden input sebelum form dikirim.
document.addEventListener('submit', (event) => {
    const form = event.target;
    form.querySelectorAll('input[data-rich-target]').forEach((input) => {
        const editor = document.querySelector(input.dataset.richTarget);
        if (editor) input.value = editor.innerHTML;
    });
});

/* ------------------------------------------------------------------ */
/* Init                                                                */
/* ------------------------------------------------------------------ */

function init() {
    updateDateTime();
    if (document.getElementById('current-date') || document.getElementById('current-time')) {
        setInterval(updateDateTime, 1000);
    }
    initCharts();
    restoreActiveTab();
}

/** Buka kembali tab aktif dari query string ?tab=grup:tab (mis. setelah pagination). */
function restoreActiveTab() {
    const tabParam = new URLSearchParams(window.location.search).get('tab');
    if (!tabParam) return;

    const [group, tab] = tabParam.split(':');
    if (!group || !tab) return;

    const trigger = document.querySelector(`[data-action="switch-tab"][data-group="${group}"][data-tab="${tab}"]`);
    if (trigger) switchTab(group, tab, trigger);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
