/* KABARI-DOK — panel Konfirmasi Dokter (admisi) */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  var CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var tt;
  function toast(m, err) { var t = $('kbToast'); t.textContent = m; t.className = 'kb-toast on' + (err ? ' err' : ''); clearTimeout(tt); tt = setTimeout(function () { t.className = 'kb-toast'; }, 4200); }
  function api(r, body, q) {
    var o = { cache: 'no-store', headers: {} };
    if (body) { o.method = 'POST'; o.headers['Content-Type'] = 'application/json'; o.headers['X-CSRF-Token'] = CSRF; o.body = JSON.stringify(body); }
    return fetch(BASE + '/api/staf?r=' + r + (q || ''), o).then(function (res) { return res.json().then(function (j) { if (!res.ok) throw new Error(j.error || res.status); return j; }); });
  }

  var tgl = '', data = null, buka = null, poliPilih = '';
  var URUT = { MACET: 0, MENUNGGU: 1, BELUM: 2, TERLAMBAT: 3, BATAL: 4, HADIR: 5 };
  function selesaiKat(k) { return k === 'HADIR' || k === 'TERLAMBAT' || k === 'BATAL'; }
  /** Kelompokkan sesi per poli; poli yang paling mendesak tampil lebih dulu. */
  function kelompokPoli(list) {
    var map = {}, out = [];
    list.forEach(function (s) {
      var g = map[s.poli_id];
      if (!g) { g = map[s.poli_id] = { id: String(s.poli_id), kode: s.poli_kode, nama: s.poli, sesi: [], sudah: 0, macet: 0, tunggu: 0, belum: 0, urut: 9 }; out.push(g); }
      g.sesi.push(s);
      if (selesaiKat(s.kategori)) g.sudah++; else if (s.kategori === 'MACET') g.macet++; else if (s.kategori === 'MENUNGGU') g.tunggu++; else g.belum++;
      g.urut = Math.min(g.urut, URUT[s.kategori]);
    });
    out.sort(function (a, b) { return a.urut - b.urut || a.nama.localeCompare(b.nama); });
    return out;
  }
  function statusPoli(g) {
    if (g.macet) return { kelas: 'batal', ikon: 'bi-telephone-fill', teks: g.macet + ' perlu ditelepon' };
    if (g.tunggu) return { kelas: 'telat', ikon: 'bi-hourglass-split', teks: g.tunggu + ' menunggu' };
    if (g.belum) return { kelas: 'selesai', ikon: 'bi-dash-circle', teks: g.belum + ' belum dikirimi' };
    return { kelas: 'ok', ikon: 'bi-check2-all', teks: 'Semua beres' };
  }   // buka = id sesi yang formulir teleponnya sedang terbuka (jangan dirender ulang)
  var KAT = {
    MACET: { kelas: 'batal', ikon: 'bi-telephone-fill', label: 'Belum menjawab — telepon' },
    MENUNGGU: { kelas: 'telat', ikon: 'bi-hourglass-split', label: 'Menunggu jawaban' },
    BELUM: { kelas: 'selesai', ikon: 'bi-dash-circle', label: 'Belum dikirimi WA' },
    HADIR: { kelas: 'ok', ikon: 'bi-check-circle-fill', label: 'Hadir' },
    TERLAMBAT: { kelas: 'telat', ikon: 'bi-clock-history', label: 'Terlambat' },
    BATAL: { kelas: 'batal', ikon: 'bi-x-octagon-fill', label: 'Batal praktik' }
  };

  function ketSesi(s) {
    if (s.kategori === 'MENUNGGU') return 'WA dikirim ' + esc(s.wa_dikirim || '—') + ' · batas jawab ' + esc(s.batas || '—') + (s.sisa_menit != null ? ' (sisa ' + s.sisa_menit + ' menit)' : '');
    if (s.kategori === 'MACET') return 'Batas jawab ' + esc(s.batas || '—') + ' terlewati. Hubungi dokter langsung' + (s.telepon ? ' · sudah ditelepon ' + s.telepon + '×' : '') + '.';
    if (s.kategori === 'BELUM') return 'Konfirmasi otomatis akan dikirim sesuai jadwal, atau kirim sekarang.';
    return esc(s.keterangan || '');
  }
  function kartu(s) {
    var k = KAT[s.kategori], urgent = s.kategori === 'MACET';
    var lbl = k.label + (s.kategori === 'TERLAMBAT' && s.delay ? ' ±' + s.delay + ' mnt' : '');
    var aksi = '';
    if (s.bisa_kirim) {
      aksi += '<button class="kb-btn sm ghost" data-kirim="' + s.id + '"><i class="bi bi-whatsapp"></i> ' + (s.wa_dikirim ? 'Kirim ulang WA' : 'Kirim WA') + '</button>';
      if (s.tel) aksi += '<a class="kb-btn sm' + (urgent ? '' : ' ghost') + '" href="tel:' + esc(s.tel) + '"><i class="bi bi-telephone"></i> Telepon ' + esc(s.wa_mask || '') + '</a>';
      aksi += '<button class="kb-btn sm ghost" data-catat="' + s.id + '"><i class="bi bi-pencil-square"></i> Catat hasil telepon</button>';
    }
    var riw = s.riwayat.length ? '<ul class="kd-riw">' + s.riwayat.map(function (r) { return '<li><b>' + esc(r.jam) + '</b> ' + esc(r.teks) + '</li>'; }).join('') + '</ul>' : '';
    return '<div class="kb-card kd-item kd-' + s.kategori.toLowerCase() + '" id="kd' + s.id + '">' +
      '<div class="kd-top"><div class="kd-jam">' + esc(s.jam_mulai) + '<small>' + esc(s.jam_selesai) + '</small></div>' +
      '<div class="kd-info"><b>' + esc(s.dokter) + '</b><span>' + esc(s.poli) + ' · ' + s.pasien + ' pasien terdaftar</span></div>' +
      '<span class="pil ' + k.kelas + '"><i class="bi ' + k.ikon + '"></i>' + esc(lbl) + '</span></div>' +
      '<div class="kd-ket">' + ketSesi(s) + '</div>' + riw +
      (aksi ? '<div class="kd-aksi">' + aksi + '</div>' : '') +
      (buka === s.id ? formTelepon(s) : '') + '</div>';
  }
  function formTelepon(s) {
    return '<form class="kd-form" data-sesi="' + s.id + '"><div class="kd-form-h">Hasil telepon ke ' + esc(s.dokter.replace(/,.*$/, '')) + '</div>' +
      '<div class="kd-hasil">' +
      '<label><input type="radio" name="hasil" value="HADIR" required> <i class="bi bi-check-circle"></i> Hadir</label>' +
      '<label><input type="radio" name="hasil" value="TERLAMBAT"> <i class="bi bi-clock-history"></i> Terlambat <select name="delay"><option>15</option><option selected>30</option><option>45</option><option>60</option><option>90</option></select> mnt</label>' +
      '<label><input type="radio" name="hasil" value="BATAL"> <i class="bi bi-x-octagon"></i> Batal praktik</label>' +
      '<label><input type="radio" name="hasil" value="TIDAK_TERHUBUNG"> <i class="bi bi-telephone-x"></i> Tidak terhubung</label></div>' +
      '<input class="form-control mt-2" name="catatan" maxlength="200" placeholder="Catatan (opsional), mis. &quot;sedang operasi, mulai 09.30&quot;">' +
      '<div class="kb-sub mt-1" style="font-size:12.5px">Hadir/Terlambat/Batal berlaku seperti dokter menjawab sendiri: bila terlambat atau batal, ' + s.pasien + ' pasien otomatis dikabari lewat WA.</div>' +
      '<div class="d-flex gap-2 mt-2"><button class="kb-btn sm" type="submit">Simpan hasil</button><button class="kb-btn sm ghost" type="button" data-tutup="1">Batal</button></div></form>';
  }
  function render() {
    if (!data) return;
    var r = data.ringkas, pct = r.total ? Math.round(r.sudah / r.total * 100) : 0;
    $('kdTgl').innerHTML = data.hari.map(function (h) { return '<button class="kb-chip' + (h.tanggal === data.tanggal ? ' on' : '') + '" data-tgl="' + h.tanggal + '">' + esc(h.label) + '</button>'; }).join('');
    $('kdProgres').innerHTML = '<div class="d-flex justify-content-between flex-wrap gap-2 align-items-baseline"><div><b class="kd-besar">' + r.sudah + ' dari ' + r.total + '</b> dokter sudah konfirmasi <span class="kb-sub">· ' + esc(data.label) + '</span></div>' +
      '<div class="kd-hitung">' + (r.macet ? '<span class="pil batal"><i class="bi bi-telephone-fill"></i>' + r.macet + ' perlu ditelepon</span>' : '') +
      (r.menunggu ? '<span class="pil telat"><i class="bi bi-hourglass-split"></i>' + r.menunggu + ' menunggu</span>' : '') +
      (r.belum ? '<span class="pil selesai"><i class="bi bi-dash-circle"></i>' + r.belum + ' belum dikirimi</span>' : '') +
      (!r.macet && !r.menunggu && !r.belum && r.total ? '<span class="pil ok"><i class="bi bi-check2-all"></i>Semua beres</span>' : '') + '</div></div>' +
      '<div class="kd-bar"><span style="width:' + pct + '%"></span></div>';
    $('kdKirimSemua').disabled = !r.belum;
    var grup = kelompokPoli(data.sesi);
    if (poliPilih && !grup.some(function (g) { return g.id === poliPilih; })) poliPilih = '';
    var perlu = r.macet + r.menunggu + r.belum;
    $('kdPoli').innerHTML = '<button class="kd-poli' + (poliPilih ? '' : ' on') + '" data-poli=""><b>Semua poli</b><small>' + (perlu ? perlu + ' belum konfirmasi' : 'Semua beres') + '</small></button>' +
      grup.map(function (g) {
        var st = statusPoli(g);
        return '<button class="kd-poli kd-poli-' + st.kelas + (poliPilih === g.id ? ' on' : '') + '" data-poli="' + g.id + '"><span class="kode">' + esc(g.kode) + '</span><b>' + esc(g.nama) + '</b>' +
          '<small><i class="bi ' + st.ikon + '"></i> ' + esc(st.teks) + ' · ' + g.sudah + '/' + g.sesi.length + '</small></button>';
      }).join('');
    var tampil = grup.filter(function (g) { return !poliPilih || g.id === poliPilih; });
    $('kdList').innerHTML = tampil.length ? tampil.map(function (g) {
      var st = statusPoli(g);
      return '<div class="kb-poli-h kd-poli-h"><span class="kode">' + esc(g.kode) + '</span>' + esc(g.nama) +
        '<span class="kd-poli-n">' + g.sudah + ' dari ' + g.sesi.length + ' sudah konfirmasi</span><span class="pil ' + st.kelas + '"><i class="bi ' + st.ikon + '"></i>' + esc(st.teks) + '</span></div>' +
        g.sesi.map(kartu).join('');
    }).join('') : '<div class="kb-card kb-kosong"><i class="bi bi-calendar-x"></i>Tidak ada jadwal praktik pada tanggal ini.</div>';
  }
  function muat() {
    if (buka) return;   // jangan ganggu admisi yang sedang mengisi hasil telepon
    api('konfirmasi', null, tgl ? '&tanggal=' + tgl : '').then(function (j) {
      data = j; tgl = j.tanggal; render();
      $('kdLive').className = 'kb-live'; $('kdLive').textContent = 'Langsung · ' + j.jam.slice(0, 5) + ' WIB';
    }).catch(function (e) { $('kdLive').className = 'kb-live putus'; $('kdLive').textContent = e.message; });
  }
  function selesai(p) { return p.then(function (j) { toast(j.pesan || 'Tersimpan.'); buka = null; muat(); }).catch(function (e) { toast(e.message, true); }); }

  document.addEventListener('click', function (e) {
    var b;
    if ((b = e.target.closest('[data-tgl]'))) { tgl = b.getAttribute('data-tgl'); buka = null; muat(); }
    else if ((b = e.target.closest('[data-poli]'))) { poliPilih = b.getAttribute('data-poli'); buka = null; render(); if (poliPilih && window.innerWidth < 768) $('kdList').scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    else if ((b = e.target.closest('[data-kirim]'))) { b.disabled = true; selesai(api('konfirmasi_kirim', { tanggal: tgl, sesi: Number(b.getAttribute('data-kirim')) })); }
    else if ((b = e.target.closest('[data-catat]'))) { buka = Number(b.getAttribute('data-catat')); render(); var f = document.querySelector('.kd-form'); if (f) f.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    else if (e.target.closest('[data-tutup]')) { buka = null; render(); muat(); }
  });
  $('kdKirimSemua').addEventListener('click', function () {
    if (!confirm('Kirim WA konfirmasi ke semua dokter yang belum dikirimi untuk ' + (data ? data.label : 'tanggal ini') + '?')) return;
    selesai(api('konfirmasi_kirim', { tanggal: tgl }));
  });
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('.kd-form'); if (!f) return;
    e.preventDefault();
    var hasil = (f.querySelector('input[name="hasil"]:checked') || {}).value;
    if (!hasil) { toast('Pilih hasil telepon.', true); return; }
    if (hasil === 'BATAL' && !confirm('Catat dokter BATAL praktik? Semua pasien terdaftar akan langsung dikabari lewat WA.')) return;
    f.querySelector('button[type="submit"]').disabled = true;
    selesai(api('konfirmasi_telepon', { sesi: Number(f.getAttribute('data-sesi')), hasil: hasil, delay: Number(f.delay.value), catatan: f.catatan.value }));
  });
  muat();
  setInterval(muat, 10000);
})();
