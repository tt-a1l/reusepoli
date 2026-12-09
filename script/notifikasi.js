/* ReUsePoli — Flyout Notification: buka/tutup panel, muat daftar, tandai dibaca */
(function () {
    'use strict';

    var root = document.getElementById('notif');
    if (!root) return;

    var btn = document.getElementById('notif-btn');
    var panel = document.getElementById('notif-panel');
    var content = document.getElementById('notif-content');
    var badge = document.getElementById('notif-badge');
    var countEl = document.getElementById('notif-count');
    var readAll = document.getElementById('notif-readall');
    var endpoint = root.getAttribute('data-endpoint') || 'notifikasi.php';
    var POLL_MS = 60000;

    function setBadge(n) {
        n = parseInt(n, 10) || 0;
        badge.hidden = n <= 0;
        badge.textContent = n > 9 ? '9+' : String(n);
        btn.setAttribute('aria-label', n > 0 ? 'Notifikasi, ' + n + ' belum dibaca' : 'Notifikasi');
        countEl.textContent = n > 0 ? n + ' baru' : 'Semua sudah dibaca';
        countEl.classList.toggle('is-zero', n <= 0);
        readAll.disabled = n <= 0;
    }

    function ambil(aksi) {
        return fetch(endpoint + '?aksi=' + aksi, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (r) {
            if (!r.ok) throw new Error('http ' + r.status);
            return r.json();
        });
    }

    function muatDaftar() {
        ambil('daftar').then(function (d) {
            content.innerHTML = d.html;
            setBadge(d.unread);
        }).catch(function () {
            content.innerHTML =
                '<div class="notif-empty"><strong>Gagal memuat notifikasi</strong>' +
                '<p>Periksa koneksi lalu coba lagi.</p>' +
                '<button type="button" class="notif-retry" id="notif-retry">Coba lagi</button></div>';
            var retry = document.getElementById('notif-retry');
            if (retry) retry.addEventListener('click', muatDaftar);
        });
    }

    function buka() {
        root.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
        panel.setAttribute('aria-hidden', 'false');
        muatDaftar();
    }

    function tutup(kembaliFokus) {
        if (!root.classList.contains('open')) return;
        root.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
        panel.setAttribute('aria-hidden', 'true');
        if (kembaliFokus) btn.focus();
    }

    btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        if (root.classList.contains('open')) tutup(false); else buka();
    });

    // klik di luar panel menutup
    document.addEventListener('click', function (ev) {
        if (!root.contains(ev.target)) tutup(false);
    });

    // Esc menutup dan mengembalikan fokus ke lonceng
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') tutup(true);
    });

    // tombol "Tandai semua dibaca"
    readAll.addEventListener('click', function () {
        readAll.disabled = true;
        fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'fetch',
                'Accept': 'application/json'
            },
            body: 'aksi=baca_semua'
        }).then(function (r) {
            if (!r.ok) throw new Error('http ' + r.status);
            return r.json();
        }).then(function (d) {
            if (!d.ok) throw new Error('gagal');
            content.querySelectorAll('.is-unread').forEach(function (el) { el.classList.remove('is-unread'); });
            content.querySelectorAll('.notif-dot').forEach(function (el) { el.remove(); });
            setBadge(d.unread);
        }).catch(function () {
            readAll.disabled = false;
        });
    });

    // perbarui angka badge secara berkala (hanya saat tab terlihat dan panel tertutup)
    setInterval(function () {
        if (document.hidden || root.classList.contains('open')) return;
        ambil('hitung').then(function (d) { setBadge(d.unread); }).catch(function () { });
    }, POLL_MS);

    // sinkron saat kembali ke tab
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && !root.classList.contains('open')) {
            ambil('hitung').then(function (d) { setBadge(d.unread); }).catch(function () { });
        }
    });
})();
