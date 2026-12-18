/**
 * Skrip bersama halaman peserta MagangYuk.
 * Migrasi dari public/js/user/{user.js,dateTime.js,chart.js,absen.js}.
 *
 * Aturan: tanpa inline handler — semua via addEventListener + delegasi
 * (data-action / data-*). Satu file aman untuk semua halaman karena setiap
 * inisialisasi dijaga cek elemen. Data chart dibaca dari atribut
 * data-chart='@json($var)' pada <canvas>.
 */

import './app';
import { initCharts } from './charts';

/* ---------------------------------------------------------------------------
 * 1. Jam & tanggal real-time (dateTime.js lama) — elemen #current-date/#current-time
 * ------------------------------------------------------------------------- */
function initDateTime() {
    const dateEl = document.getElementById('current-date');
    const timeEl = document.getElementById('current-time');
    if (!dateEl || !timeEl) return;

    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    const update = () => {
        const now = new Date();
        dateEl.textContent = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        timeEl.textContent = `${h}.${m}.${s} WIB`;
    };

    update();
    setInterval(update, 1000);
}

/* ---------------------------------------------------------------------------
 * 3. Filter riwayat kehadiran (riwayat.blade.php lama) — delegasi data-filter
 * ------------------------------------------------------------------------- */
function initRiwayatFilter() {
    const list = document.getElementById('attendance-list');
    if (!list) return;

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('.filter-btn[data-filter]');
        if (!btn) return;

        // The active state is styled by .filter-btn.active, so only move the class.
        document.querySelectorAll('.filter-btn[data-filter]').forEach((b) => {
            b.classList.toggle('active', b === btn);
        });

        const filter = btn.dataset.filter;
        list.querySelectorAll('.attendance-item[data-status]').forEach((item) => {
            const kelompok = item.dataset.kelompok || item.dataset.status;
            item.style.display = filter === 'all' || kelompok === filter ? 'flex' : 'none';
        });
    });
}

/* ---------------------------------------------------------------------------
 * 5. Select bulan (riwayat) — auto-submit form GET saat berubah
 * ------------------------------------------------------------------------- */
function initAutoSubmitSelect() {
    document.addEventListener('change', (event) => {
        const select = event.target.closest('select[data-action="auto-submit"]');
        if (!select) return;
        const form = select.closest('form');
        if (form) form.submit();
    });
}

/* ---------------------------------------------------------------------------
 * 7. Flash message — auto-dismiss
 * ------------------------------------------------------------------------- */
function initFlashAutoDismiss() {
    document.querySelectorAll('[data-flash-dismiss]').forEach((el) => {
        const delay = parseInt(el.dataset.flashDismiss, 10) || 5000;
        window.setTimeout(() => {
            el.classList.add('opacity-0', 'transition', 'duration-500');
            window.setTimeout(() => el.remove(), 500);
        }, delay);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initDateTime();
    initCharts();
    initRiwayatFilter();
    initAutoSubmitSelect();
    initFlashAutoDismiss();
});
