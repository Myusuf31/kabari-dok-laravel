/* KABARI-DOK: grafik area staf (donat, kolom bertumpuk, garis). SVG polos tanpa pustaka.
   Pakai dari JS: KBGrafik.donat({...}) mengembalikan HTML. Pakai dari Blade: <div data-grafik='{"jenis":"garis",...}'>.
   Semua angka berasal dari pemanggil; tidak ada nilai contoh di berkas ini. */
(function () {
  'use strict';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function angka(v) { return String(v).replace('.', ','); }
  function persen(n, t) { return t ? Math.round(n / t * 100) : 0; }

  /** o: {total, satuan, bagian: [{nama, n, warna}]} Donat berujung bulat + baris rincian. */
  function donat(o) {
    var R = 76, K = 2 * Math.PI * R, TEBAL = 15, ada = o.bagian.filter(function (b) { return b.n > 0; });
    var celah = ada.length > 1 ? TEBAL + 5 : 0, mulai = 0, busur = '';
    // bagian sangat kecil tetap terlihat sebagai titik; sisanya dibagi sesuai porsi
    var bebas = K - celah * ada.length;
    ada.forEach(function (b) {
      var p = Math.max(.5, b.n / o.total * bebas);
      busur += '<circle class="gr-busur" r="' + R + '" cx="100" cy="100" stroke="var(--gr-' + b.warna + ')" stroke-width="' + TEBAL + '" stroke-linecap="' + (celah ? 'round' : 'butt') + '" stroke-dasharray="' + p.toFixed(2) + ' ' + (K - p).toFixed(2) + '" stroke-dashoffset="' + (-(mulai + celah / 2)).toFixed(2) + '"><title>' + esc(b.nama) + ': ' + b.n + ' (' + persen(b.n, o.total) + '%)</title></circle>';
      mulai += p + celah;
    });
    return '<div class="gr-donat"><svg viewBox="0 0 200 200" role="img" aria-label="' + esc(o.bagian.map(function (b) { return b.nama + ' ' + b.n; }).join(', ')) + '"><g transform="rotate(-90 100 100)" fill="none"><circle r="' + R + '" cx="100" cy="100" stroke="var(--gr-dasar)" stroke-width="' + (ada.length ? 0 : TEBAL) + '"/>' + busur + '</g></svg>' +
      '<div class="gr-tengah"><b>' + o.total + '</b><span>' + esc(o.satuan) + '</span></div></div>' +
      '<ul class="gr-rinci">' + o.bagian.map(function (b) {
        return '<li><span>' + esc(b.nama) + '</span><span class="n"><b>' + b.n + '</b>/' + o.total + '</span><span class="gr-jalur"><i style="width:' + (o.total ? b.n / o.total * 100 : 0).toFixed(1) + '%;background:var(--gr-' + b.warna + ')"></i></span></li>';
      }).join('') + '</ul>';
  }

  /** o: {isi: 'sudah dilayani', butir: [{nama, total, n, warna}]} Tinggi kolom = total, bagian berarsir = n. */
  function kolom(o) {
    var maks = Math.max.apply(null, o.butir.map(function (b) { return b.total; }).concat(1));
    return '<div class="gr-kolom">' + o.butir.map(function (b) {
      return '<div class="gr-k" title="' + esc(b.nama + ': ' + b.total + ' pasien, ' + b.n + ' ' + o.isi) + '"><div class="gr-balok" style="height:' + Math.max(16, b.total / maks * 100).toFixed(1) + '%;background:var(--gr-' + b.warna + ')"><span>' + b.total + '</span>' + (b.n ? '<i style="height:' + (b.n / b.total * 100).toFixed(1) + '%"></i>' : '') + '</div></div>';
    }).join('') + '</div><ul class="gr-legenda">' + o.butir.map(function (b) {
      return '<li><i style="background:var(--gr-' + b.warna + ')"></i><span>' + esc(b.nama) + '</span><b>' + b.n + '/' + b.total + '</b></li>';
    }).join('') + '</ul>';
  }

  /** Kurva halus yang tidak melampaui nilai data (monoton). p: [[x,y], ...] */
  function kurva(p) {
    if (p.length < 2) return '';
    var m = [], d = [], i, n = p.length;
    for (i = 0; i < n - 1; i++) d.push((p[i + 1][1] - p[i][1]) / (p[i + 1][0] - p[i][0]));
    for (i = 0; i < n; i++) m.push(i === 0 ? d[0] : i === n - 1 ? d[n - 2] : d[i - 1] * d[i] <= 0 ? 0 : 2 * d[i - 1] * d[i] / (d[i - 1] + d[i]));
    var s = 'M' + p[0][0].toFixed(2) + ' ' + p[0][1].toFixed(2);
    for (i = 0; i < n - 1; i++) { var h = (p[i + 1][0] - p[i][0]) / 3; s += 'C' + (p[i][0] + h).toFixed(2) + ' ' + (p[i][1] + m[i] * h).toFixed(2) + ' ' + (p[i + 1][0] - h).toFixed(2) + ' ' + (p[i + 1][1] - m[i + 1] * h).toFixed(2) + ' ' + p[i + 1][0].toFixed(2) + ' ' + p[i + 1][1].toFixed(2); }
    return s;
  }
  function batas(v) { var k = Math.pow(10, Math.floor(Math.log(Math.max(v, 1)) / Math.LN10)), x = [1, 2, 5, 10].filter(function (a) { return a * k >= v; })[0] * k; return Math.max(x, 4); }

  /** o: {label: [{pendek, penuh}], seri: [{nama, warna, nilai: [angka|null]}], satuan, maks, target, pilih} */
  function garis(o) {
    var n = o.label.length, semua = [];
    o.seri.forEach(function (s) { s.nilai.forEach(function (v) { if (v != null) semua.push(v); }); });
    var maks = o.maks || batas(Math.max.apply(null, semua.concat(0)));
    var x = function (i) { return (i + .5) / n * 100; }, y = function (v) { return 100 - v / maks * 100; };
    var pilih = Math.min(n - 1, o.pilih == null ? n - 1 : o.pilih);
    var jalur = o.seri.map(function (s) {
      var grup = [[]]; s.nilai.forEach(function (v, i) { if (v == null) grup.push([]); else grup[grup.length - 1].push([x(i), y(v)]); });
      return grup.map(function (g) { return g.length === 1 ? '' : '<path d="' + kurva(g) + '" stroke="var(--gr-' + s.warna + ')"/>'; }).join('');
    }).join('');
    var kotak = '', hari = '';
    for (var i = 0; i < n; i++) {
      kotak += '<span class="gr-titik-k' + (i === pilih ? ' on' : '') + '" data-i="' + i + '" style="left:' + x(i).toFixed(2) + '%">' + o.seri.map(function (s) { return s.nilai[i] == null ? '' : '<i style="top:' + y(s.nilai[i]).toFixed(2) + '%;background:var(--gr-' + s.warna + ')"></i>'; }).join('') + '</span>';
      hari += '<button type="button" data-i="' + i + '" class="' + (i === pilih ? 'on' : '') + '" aria-pressed="' + (i === pilih) + '" aria-label="' + esc(o.label[i].penuh + ': ' + nilaiTeks(o, i)) + '">' + (n > 8 && (n - 1 - i) % 2 ? '<s></s>' : esc(o.label[i].pendek)) + '</button>';
    }
    return '<div class="gr-garis" data-o="' + esc(JSON.stringify(o)) + '"><div class="gr-baca" aria-live="polite">' + baca(o, pilih) + '</div>' +
      '<div class="gr-bidang"><span class="gr-y" style="top:0">' + maks + (o.satuan || '') + '</span><span class="gr-y" style="top:100%">0</span><div class="gr-plot">' +
      '<svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path class="kisi" d="M0 0H100M0 50H100M0 100H100"/>' + (o.target ? '<path class="target" d="M0 ' + y(o.target) + 'H100"/>' : '') + jalur + '</svg>' + kotak + '</div></div>' +
      '<div class="gr-hari" style="grid-template-columns:repeat(' + n + ',minmax(0,1fr))">' + hari + '</div>' + (o.target ? '<div class="gr-ket"><i></i>Target ' + o.target + (o.satuan || '') + '</div>' : '') + '</div>';
  }
  function nilaiTeks(o, i) { return o.seri.map(function (s) { return s.nama + ' ' + (s.nilai[i] == null ? 'belum cukup data' : angka(s.nilai[i]) + (o.satuan || '')); }).join(', '); }
  function baca(o, i) {
    return '<span class="tgl">' + esc(o.label[i].penuh) + '</span>' + o.seri.map(function (s) { return '<span class="s"><i style="background:var(--gr-' + s.warna + ')"></i>' + esc(s.nama) + ' <b>' + (s.nilai[i] == null ? 'belum cukup data' : angka(s.nilai[i]) + (o.satuan || '')) + '</b></span>'; }).join('');
  }
  function pilihHari(el, i) {
    if (el._i === i) return; el._i = i;
    var o = JSON.parse(el.getAttribute('data-o'));
    el.querySelector('.gr-baca').innerHTML = baca(o, i);
    el.querySelectorAll('[data-i]').forEach(function (b) { var y = Number(b.getAttribute('data-i')) === i; b.classList.toggle('on', y); if (b.tagName === 'BUTTON') b.setAttribute('aria-pressed', y); });
  }
  // Arahkan kursor, sentuh, atau fokus keyboard pada hari untuk membaca nilainya.
  document.addEventListener('pointermove', function (e) {
    var p = e.target.closest && e.target.closest('.gr-plot'); if (!p) return;
    var el = p.closest('.gr-garis'), r = p.getBoundingClientRect(), n = el.querySelectorAll('.gr-hari button').length;
    pilihHari(el, Math.max(0, Math.min(n - 1, Math.floor((e.clientX - r.left) / r.width * n))));
  });
  ['click', 'focusin'].forEach(function (j) { document.addEventListener(j, function (e) { var b = e.target.closest('.gr-hari button'); if (b) pilihHari(b.closest('.gr-garis'), Number(b.getAttribute('data-i'))); }); });

  window.KBGrafik = { donat: donat, kolom: kolom, garis: garis };
  document.querySelectorAll('[data-grafik]').forEach(function (el) { var o = JSON.parse(el.getAttribute('data-grafik')); el.innerHTML = window.KBGrafik[o.jenis](o); });
})();
