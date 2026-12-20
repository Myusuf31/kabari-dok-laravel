/* KABARI-DOK: kinerja praktik dokter & poli (halaman Metrik, ADMIN/HUMAS). Memakai bantuan dari staf.js. */
(function () {
  'use strict';
  function $(id) { return document.getElementById(id); }
  if (!$('mutu')) return;
  var S = window.KBStaf, esc = S.esc, G = window.KBGrafik;
  var q = $('mtPeriode').getAttribute('data-q'), data = null, mode = 'dokter', hal = 1, PER = 10;
  var ST = { baik: ['ok', 'bi-check-circle-fill', 'Sesuai target'], perhatian: ['telat', 'bi-exclamation-circle-fill', 'Sedikit di bawah target'], buruk: ['batal', 'bi-x-octagon-fill', 'Di bawah target'] };
  function pct(v) { return v == null ? '-' : String(v).replace('.', ',') + '%'; }
  function nol(v, g) { return v == null ? g : v; }
  function pil(st, teks) { var s = ST[st]; return s ? '<span class="pil ' + s[0] + '"><i class="bi ' + s[1] + '" aria-hidden="true"></i>' + esc(teks || s[2]) + '</span>' : '-'; }
  /** Bar satu warna + penanda target. */
  function bar(v, target, st) {
    if (v == null) return '<span class="kb-sub">-</span>';
    return '<div class="mu-bar" title="' + esc(pct(v)) + ' (target ' + target + '%)"><div class="mu-track"><span class="mu-fill mu-' + (st || 'baik') + '" style="width:' + Math.max(2, v) + '%"></span><i class="mu-target" style="left:' + target + '%"></i></div><b>' + pct(v) + '</b></div>';
  }
  function kpi(judul, nilai, ket, st) {
    return '<div class="col-6 col-lg-3"><div class="kb-card h-100 hm-angka"><span>' + judul + '</span><b>' + nilai + '</b><span>' + ket + '</span>' + (st ? '<div class="mt-2">' + pil(st) + '</div>' : '') + '</div></div>';
  }

  function render() {
    var d = data, t = d.total, T = d.target, tren = d.tren;
    S.isi($('muContoh'), d.contoh ? '<p class="st-catatan"><i class="bi bi-info-circle" aria-hidden="true"></i><span><b>Data contoh untuk demo</b> digabung dengan data dari sistem. Nama dokter disamarkan karena angka ini <b>bukan kinerja dokter sebenarnya</b>.</span></p>' : '');
    S.isi($('muKpi'),
      kpi('Mulai tepat waktu', pct(t.persen_tepat), t.tepat + ' dari ' + t.berjalan + ' sesi, target ' + T.tepat + '%', t.st_tepat) +
      kpi('Konfirmasi dijawab dokter', pct(t.persen_konfirmasi), t.dijawab_sendiri + ' dari ' + t.dikirimi + ', ' + t.lupa + ' perlu ditelepon', t.st_konfirmasi) +
      kpi('Rata-rata keterlambatan', t.rata_telat == null ? '-' : t.rata_telat + '<small>menit</small>', t.terlambat + ' sesi terlambat, median jawab ' + (t.median_respons == null ? '-' : t.median_respons + ' menit')) +
      kpi('Praktik dibatalkan', t.batal + '<small>sesi</small>', t.batal_mendadak + ' mendadak, sekitar ' + t.pasien_terdampak + ' kunjungan terdampak'));
    S.isi($('muHasil'), '<h3>Hasil sesi praktik</h3>' + (t.sesi ? G.donat({ total: t.sesi, satuan: 'sesi', bagian: [{ nama: 'Tepat waktu', n: t.tepat, warna: 'hijau' }, { nama: 'Terlambat', n: t.terlambat, warna: 'kuning' }, { nama: 'Batal', n: t.batal, warna: 'pink' }] }) : '<p class="gr-kosong">Belum ada sesi praktik pada periode ini.</p>'));
    var cukup = function (w, k) { return w.sesi < 5 ? null : w[k]; };   // titik dengan kurang dari 5 sesi tidak digambar
    var ada = tren.some(function (w) { return w.sesi >= 5; });
    S.isi($('muTren'), '<h3>Tren per ' + (/bulan=0(&|$)/.test(q) ? 'bulan' : 'minggu') + '</h3>' + (ada ? G.garis({ satuan: '%', maks: 100, target: T.tepat,
      label: tren.map(function (w) { return { pendek: w.pendek, penuh: w.penuh + (w.berjalan_kini ? ' (masih berjalan)' : '') }; }),
      seri: [{ nama: 'Tepat waktu', warna: 'biru', nilai: tren.map(function (w) { return cukup(w, 'persen_tepat'); }) }, { nama: 'Konfirmasi dijawab', warna: 'pink', nilai: tren.map(function (w) { return cukup(w, 'persen_konfirmasi'); }) }] }) : '<p class="gr-kosong">Belum cukup sesi praktik untuk menggambar tren pada periode ini.</p>'));
    var s = $('muPoli'), v = s.value;
    S.isi(s, '<option value="">Semua poli</option>' + d.poli.map(function (p) { return p.nama; }).sort().map(function (n) { return '<option>' + esc(n) + '</option>'; }).join(''));
    s.value = v; if (s.selectedIndex < 0) s.value = '';
    tabel();
  }

  function perhatian(x) { return !!(x.perlu_perhatian != null ? x.perlu_perhatian : x.st_tepat === 'buruk' || x.st_konfirmasi === 'buruk'); }
  var URUT = {
    rendah: function (a, b) { return perhatian(b) - perhatian(a) || nol(a.persen_tepat, 101) - nol(b.persen_tepat, 101) || nol(a.persen_konfirmasi, 101) - nol(b.persen_konfirmasi, 101); },
    tinggi: function (a, b) { return nol(b.persen_tepat, -1) - nol(a.persen_tepat, -1) || nol(b.persen_konfirmasi, -1) - nol(a.persen_konfirmasi, -1); },
    telat: function (a, b) { return b.terlambat - a.terlambat; },
    nama: function (a, b) { return a.nama.localeCompare(b.nama, 'id'); }
  };
  /** Satu tabel untuk dokter maupun poli, kolomnya sama supaya mudah dibandingkan. */
  function tabel() {
    if (!data) return;
    var T = data.target, dok = mode === 'dokter', cari = $('muQ').value.trim().toLowerCase(), poli = dok ? $('muPoli').value : '', kon = $('muKondisi').value;
    var l = data[mode].filter(function (x) {
      return (!cari || (x.nama + ' ' + (x.poli || '')).toLowerCase().indexOf(cari) >= 0) && (!poli || x.poli === poli) && (!kon || perhatian(x) === (kon === 'perhatian'));
    }).sort(URUT[$('muUrut').value]);
    hal = Math.max(1, Math.min(hal, Math.ceil(l.length / PER)));
    var judul = dok ? 'Dokter' : 'Poli';
    S.isi($('muTabel'), l.length ? '<table class="kb-tbl mu-tbl"><thead><tr><th>' + judul + '</th><th>Sesi</th><th>Tepat waktu</th><th>Konfirmasi dijawab</th><th>Terlambat</th><th>Ditelepon</th><th>Batal</th><th>Kondisi</th></tr></thead><tbody>' + l.slice((hal - 1) * PER, hal * PER).map(function (x) {
      return '<tr><td data-l="' + judul + '"><span><b>' + esc(x.nama) + '</b><small>' + (dok ? esc(x.poli) : x.dokter + ' dokter') + '</small></span></td><td data-l="Sesi">' + x.berjalan + '</td>' +
        '<td data-l="Tepat waktu">' + bar(x.persen_tepat, T.tepat, x.st_tepat) + '</td><td data-l="Konfirmasi dijawab">' + bar(x.persen_konfirmasi, T.konfirmasi, x.st_konfirmasi) + '</td>' +
        '<td data-l="Terlambat"><span>' + (x.terlambat ? x.terlambat + ' kali<small>rata-rata ' + x.rata_telat + ' mnt</small>' : '0') + '</span></td><td data-l="Ditelepon">' + x.lupa + '</td>' +
        '<td data-l="Batal"><span>' + x.batal + (x.batal_mendadak ? '<small>' + x.batal_mendadak + ' mendadak</small>' : '') + '</span></td><td data-l="Kondisi">' + (perhatian(x) ? pil('buruk', 'Perlu perhatian') : pil('baik', 'Baik')) + '</td></tr>';
    }).join('') + '</tbody></table>' + S.pager('mu', l.length, PER, hal, mode) : '<p class="gr-kosong">' + (data[mode].length ? 'Tidak ada ' + mode + ' yang cocok dengan filter ini.' : 'Belum ada sesi praktik pada periode ini.') + '</p>');
  }

  function muat() {
    S.api('mutu', q).then(function (j) { data = j; render(); })
      .catch(function (e) { if (!data) S.isi($('muKpi'), '<div class="col-12"><div class="kb-alert err">Metrik gagal dimuat, dicoba lagi otomatis. ' + esc(e.message) + '</div></div>'); });
  }
  function ulang() { hal = 1; tabel(); }
  $('muQ').addEventListener('input', S.tunda(ulang, 150));
  ['muPoli', 'muKondisi', 'muUrut'].forEach(function (id) { $(id).addEventListener('change', ulang); });
  document.addEventListener('click', function (e) {
    var p = e.target.closest('[data-hal][data-untuk="mu"]'), b = e.target.closest('[data-mu-mode]');
    if (p) { hal = Number(p.getAttribute('data-hal')); tabel(); return; }
    if (!b) return;
    mode = b.getAttribute('data-mu-mode');
    document.querySelectorAll('[data-mu-mode]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
    $('muJudul').textContent = mode; $('muPoliL').classList.toggle('d-none', mode === 'poli');
    ulang();
  });
  muat();
  setInterval(function () { if (!document.hidden) muat(); }, 60000);
})();
