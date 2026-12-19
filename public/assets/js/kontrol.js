/* KABARI-DOK — kontrol demo (lompat waktu, proses terjadwal, skenario, reset) */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  var CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var tt;
  function toast(m, err) { var t = $('kbToast'); t.textContent = m; t.className = 'kb-toast on' + (err ? ' err' : ''); clearTimeout(tt); tt = setTimeout(function () { t.className = 'kb-toast'; }, 4200); }
  function api(r, body) {
    var o = { cache: 'no-store', headers: {} };
    if (body) { o.method = 'POST'; o.headers['Content-Type'] = 'application/json'; o.headers['X-CSRF-Token'] = CSRF; o.body = JSON.stringify(body); }
    return fetch(BASE + '/api/demo?r=' + r, o).then(function (res) { return res.json().then(function (j) { if (!res.ok) throw new Error(j.error || res.status); return j; }); });
  }
  function tampil(s) {
    $('kcJam').textContent = s.jam + ' WIB';
    $('kcInfo').innerHTML = esc(s.label) + (s.offset_menit ? ' · <b style="color:var(--kb-telat)">jam demo</b> (waktu nyata ' + esc(s.nyata) + ')' : ' · waktu nyata');
    var clk = $('kbClock'); if (clk) { clk.querySelector('span').textContent = s.label + ' · ' + s.jam + ' WIB'; clk.classList.toggle('geser', !!s.offset_menit); }
    if (s.skenario !== undefined) {
      var k = s.skenario;
      $('kcSkenario').innerHTML = k ? 'Sesi <b>' + esc(k.nama.replace(/,.*$/, '')) + '</b> · ' + esc(k.tanggal) + ' ' + esc(k.jam_mulai) + ' · <b>' + k.pasien + ' pasien</b> terdaftar.' : 'Belum ada sesi dokter demo yang berpasien. Klik Reset data demo.';
    }
  }
  function infoKonf(s) {
    var a = [];
    if (s.konfirmasi) a.push('konfirmasi H-24 jam ke ' + s.konfirmasi + ' dokter');
    if (s.cuti) a.push('pengingat cuti ke ' + s.cuti + ' dokter');
    if (s.pengingat) a.push('pengingat 1 jam ke ' + s.pengingat + ' dokter');
    return a.length ? '. Terkirim: ' + a.join(', ') + '.' : '. Tidak ada pesan dokter yang jatuh pada jam ini.';
  }
  function muat() { api('state').then(tampil).catch(function (e) { toast(e.message, true); }); }
  function jalan(p, pesan) { return p.then(function (s) { if (s && s.jam) { tampil(s); } toast(pesan ? pesan(s) : 'Selesai.'); muat(); }).catch(function (e) { toast(e.message, true); }); }

  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  function infoHari() {
    var v = $('kcForm').tanggal.value, p = v.split('-');
    $('kcHariPilih').textContent = p.length === 3 ? 'Hari dipilih: ' + HARI[new Date(Date.UTC(+p[0], p[1] - 1, +p[2])).getUTCDay()] : '';
  }
  $('kcForm').tanggal.addEventListener('input', infoHari); infoHari();
  $('kcForm').addEventListener('submit', function (e) { e.preventDefault(); jalan(api('clock', { tanggal: e.target.tanggal.value, jam: e.target.jam.value }), function (s) { return 'Waktu sistem: ' + s.label + ', ' + s.jam + ' WIB' + infoKonf(s); }); });
  document.addEventListener('click', function (e) {
    var b;
    if ((b = e.target.closest('[data-geser]'))) jalan(api('clock', { geser: Number(b.getAttribute('data-geser')) }), function (s) { return 'Jam sistem: ' + s.jam + ' WIB' + infoKonf(s); });
    else if (e.target.closest('[data-nyata]')) jalan(api('clock', { real: true }), function () { return 'Kembali ke waktu nyata.'; });
    else if ((b = e.target.closest('[data-job]'))) jalan(api('job', { job: b.getAttribute('data-job') }), function (r) { return 'Selesai: ' + JSON.stringify(r); });
  });
  $('kcSiap').addEventListener('click', function () {
    jalan(api('siap', {}), function (s) { return 'Siap: jam ' + s.jam + ', konfirmasi dikirim ke ' + s.dokter.replace(/,.*$/, '') + '. Buka Simulator → HP Dokter.'; });
  });
  document.querySelectorAll('[data-wa-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      api('wa_mode', { mode: b.getAttribute('data-wa-mode') }).then(function (r) {
        var p = $('kcWaPil'), g = r.mode === 'gateway';
        p.textContent = g ? 'WA asli + simulator' : 'Simulator saja'; p.className = 'pil ' + (g ? 'ok' : 'telat');
        toast(g ? 'WA asli aktif (hanya ke nomor uji); salinan tetap di simulator.' : 'Simulator saja.');
      }).catch(function (e) { toast(e.message, true); });
    });
  });
  $('kcReset').addEventListener('click', function () {
    if (!confirm('Reset data demo? Semua pendaftaran, pesan WA, chat, testimoni, DAN perubahan dokter/jadwal/akun dari halaman Kelola akan dikembalikan ke data awal.')) return;
    jalan(api('reset', {}), function (s) { return 'Data demo dimuat ulang (' + s.pasien + ' pasien contoh).'; });
  });
  muat();
})();
