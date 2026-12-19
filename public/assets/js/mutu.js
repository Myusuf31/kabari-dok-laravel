/* KABARI-DOK — Indikator Mutu Dokter & Poli (halaman Metrik, ADMIN/HUMAS) */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  if (!$('mutu')) return;
  var hari = 30, data = null;
  var ST = { baik: ['ok', 'bi-check-circle-fill', 'Sesuai target'], perhatian: ['telat', 'bi-exclamation-circle-fill', 'Perlu perhatian'], buruk: ['batal', 'bi-x-octagon-fill', 'Di bawah target'] };
  function pct(v) { return v == null ? '—' : String(v).replace('.', ',') + '%'; }
  function pil(st, teks) { if (!st) return '<span class="kb-sub">—</span>'; var s = ST[st]; return '<span class="pil ' + s[0] + '"><i class="bi ' + s[1] + '"></i>' + esc(teks || s[2]) + '</span>'; }
  /** Bar horizontal satu warna + penanda target (magnitudo persen). */
  function bar(v, target, st) {
    if (v == null) return '<span class="kb-sub">—</span>';
    return '<div class="mu-bar" title="' + esc(pct(v)) + ' (target ' + target + '%)"><div class="mu-track"><span class="mu-fill mu-' + (st || 'baik') + '" style="width:' + Math.max(2, v) + '%"></span><i class="mu-target" style="left:' + target + '%"></i></div><b>' + pct(v) + '</b></div>';
  }
  function kpi(judul, nilai, ket, st) {
    return '<div class="col-6 col-lg-3"><div class="kb-card h-100 mu-kpi"><div class="kb-sub" style="font-size:13px">' + judul + '</div><div class="mu-big">' + nilai + '</div>' +
      '<div class="kb-sub" style="font-size:12.5px">' + ket + '</div>' + (st ? '<div class="mt-2">' + pil(st) + '</div>' : '') + '</div></div>';
  }
  function render() {
    var d = data, t = d.total, T = d.target;
    $('muPeriode').textContent = d.label;
    $('muContoh').innerHTML = d.contoh ? '<div class="kb-alert warn mb-3"><i class="bi bi-info-circle-fill"></i><div><b>Data contoh untuk demo.</b> Riwayat 8 minggu ke belakang dibuat otomatis untuk memperagakan indikator ini, digabung dengan data nyata dari sistem. ' +
      '<b>Nama dokter disamarkan</b> (Dokter 01, 02, …) karena angka ini <b>bukan kinerja dokter sebenarnya</b>. Saat produksi (DEMO_MODE=false) hanya data nyata yang dipakai dan nama tampil apa adanya.</div></div>' : '';
    $('muKpi').innerHTML =
      kpi('Ketepatan waktu mulai praktik', pct(t.persen_tepat), t.tepat + ' dari ' + t.berjalan + ' sesi tepat waktu · target ' + T.tepat + '%', t.st_tepat) +
      kpi('Kepatuhan konfirmasi dokter', pct(t.persen_konfirmasi), t.dijawab_sendiri + ' dari ' + t.dikirimi + ' dijawab sendiri · ' + t.lupa + '× perlu ditelepon', t.st_konfirmasi) +
      kpi('Rata-rata keterlambatan', t.rata_telat == null ? '—' : t.rata_telat + ' <small>mnt</small>', t.terlambat + ' sesi terlambat · median respons konfirmasi ' + (t.median_respons == null ? '—' : t.median_respons + ' mnt'), null) +
      kpi('Pembatalan praktik', t.batal + ' <small>sesi</small>', t.batal_mendadak + ' mendadak (&lt; 2 jam) · ±' + t.pasien_terdampak + ' kunjungan pasien terdampak', null);
    $('muAnalisa').innerHTML = '<div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-clipboard2-pulse text-primary" style="font-size:1.3rem"></i><b style="color:var(--heading-color);font-size:1.05rem">Analisa data</b><span class="tag">otomatis dari data</span></div>' +
      '<div class="mu-h">Temuan</div><ul class="mu-list">' + d.analisa.temuan.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' +
      '<div class="mu-h">Rekomendasi tindak lanjut</div><ol class="mu-list rek">' + d.analisa.rekomendasi.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ol>';
    var tren = d.tren;
    function trenBlok(judul, key, target) {
      return '<div class="mu-h">' + judul + '</div>' + (tren.length ? tren.map(function (w) {
        var v = w[key], st = v == null ? null : (v >= target ? 'baik' : (v >= target - 15 ? 'perhatian' : 'buruk'));
        var isi = w.sesi < 5 ? '<span class="kb-sub" style="font-size:12px">data belum cukup (' + w.sesi + ' sesi)</span>' : bar(v, target, st);
        return '<div class="mu-tren"><span>' + esc(w.label) + (w.berjalan_minggu ? '<small> (berjalan)</small>' : '') + '</span>' + isi + '</div>';
      }).join('') : '<div class="kb-sub">Belum ada data.</div>');
    }
    $('muTren').innerHTML = '<div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-graph-up text-primary" style="font-size:1.3rem"></i><b style="color:var(--heading-color);font-size:1.05rem">Tren per minggu</b></div>' +
      trenBlok('Ketepatan waktu', 'persen_tepat', T.tepat) + '<div class="mt-3"></div>' + trenBlok('Kepatuhan konfirmasi', 'persen_konfirmasi', T.konfirmasi) +
      '<div class="kb-sub mt-2" style="font-size:12px">Garis tipis = target ' + T.tepat + '%. Arahkan kursor ke batang untuk nilai.</div>';
    var hanya = $('muPerhatian').checked;
    var dok = d.dokter.filter(function (x) { return !hanya || x.perlu_perhatian; });
    $('muDokter').innerHTML = dok.length ? '<table class="kb-tbl mu-tbl"><thead><tr><th>Dokter</th><th>Sesi</th><th>Tepat waktu</th><th>Terlambat</th><th>Konfirmasi</th><th>Lupa</th><th>Respons</th><th>Batal</th><th>Status</th></tr></thead><tbody>' +
      dok.map(function (x) {
        return '<tr' + (x.perlu_perhatian ? ' class="mu-warn"' : '') + '><td data-l="Dokter"><b>' + esc(x.nama) + '</b><br><span class="kb-sub" style="font-size:12.5px">' + esc(x.poli) + '</span></td>' +
          '<td data-l="Sesi">' + x.berjalan + (x.batal ? '<span class="kb-sub"> +' + x.batal + ' batal</span>' : '') + '</td>' +
          '<td data-l="Tepat waktu">' + bar(x.persen_tepat, T.tepat, x.st_tepat) + '</td>' +
          '<td data-l="Terlambat">' + (x.terlambat ? x.terlambat + '× <span class="kb-sub">±' + x.rata_telat + ' mnt</span>' : '<span class="kb-sub">0</span>') + '</td>' +
          '<td data-l="Konfirmasi">' + bar(x.persen_konfirmasi, T.konfirmasi, x.st_konfirmasi) + '</td>' +
          '<td data-l="Lupa">' + (x.lupa ? '<b style="color:var(--kb-batal)">' + x.lupa + '×</b>' : '<span class="kb-sub">0</span>') + '</td>' +
          '<td data-l="Respons">' + (x.median_respons == null ? '—' : x.median_respons + ' mnt') + '</td>' +
          '<td data-l="Batal">' + (x.batal ? x.batal + (x.batal_mendadak ? ' <span class="kb-sub">(' + x.batal_mendadak + ' mendadak)</span>' : '') : '<span class="kb-sub">0</span>') + '</td>' +
          '<td data-l="Status">' + (x.perlu_perhatian ? pil('buruk', 'Perlu perhatian') : pil('baik', 'Baik')) + '</td></tr>';
      }).join('') + '</tbody></table>' : '<div class="kb-kosong kb-sub p-3">Tidak ada dokter yang perlu perhatian pada periode ini.</div>';
    $('muPoli').innerHTML = d.poli.length ? '<table class="kb-tbl mu-tbl"><thead><tr><th>#</th><th>Poli</th><th>Dokter</th><th>Sesi</th><th>Tepat waktu</th><th>Konfirmasi</th><th>Rata telat</th><th>Batal</th></tr></thead><tbody>' +
      d.poli.map(function (p, i) {
        return '<tr><td data-l="Peringkat"><b>' + (i + 1) + '</b></td><td data-l="Poli"><span class="mu-kode">' + esc(p.kode) + '</span> <b>' + esc(p.nama) + '</b></td><td data-l="Dokter">' + p.dokter + '</td><td data-l="Sesi">' + p.berjalan + '</td>' +
          '<td data-l="Tepat waktu">' + bar(p.persen_tepat, T.tepat, p.st_tepat) + '</td><td data-l="Konfirmasi">' + bar(p.persen_konfirmasi, T.konfirmasi, p.st_konfirmasi) + '</td>' +
          '<td data-l="Rata telat">' + (p.rata_telat == null ? '—' : p.rata_telat + ' mnt') + '</td><td data-l="Batal">' + p.batal + '</td></tr>';
      }).join('') + '</tbody></table>' : '<div class="kb-sub p-3">Belum ada data.</div>';
  }
  function muat() {
    fetch(BASE + '/api/staf?r=mutu&hari=' + hari, { cache: 'no-store' }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
      .then(function (j) { data = j; render(); })
      .catch(function (e) { $('muAnalisa').innerHTML = '<span style="color:var(--kb-batal)">Gagal memuat indikator mutu: ' + esc(e.message) + '</span>'; });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-mu-hari]'); if (!b) return;
    hari = Number(b.getAttribute('data-mu-hari'));
    document.querySelectorAll('[data-mu-hari]').forEach(function (x) { x.classList.toggle('on', x === b); });
    muat();
  });
  $('muPerhatian').addEventListener('change', function () { if (data) render(); });
  muat();
  setInterval(function () { if (!document.hidden) muat(); }, 60000);
})();
