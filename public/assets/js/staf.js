/* KABARI-DOK — area staf: papan admisi, papan perawat, dashboard dokter, lonceng, aksi */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  var ROLE = document.body.getAttribute('data-role');
  var CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function $(id) { return document.getElementById(id); }

  function api(r, qs, body) {
    var opt = { cache: 'no-store', headers: {} };
    if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.headers['X-CSRF-Token'] = CSRF; opt.body = JSON.stringify(body); }
    return fetch(BASE + '/api/staf?r=' + r + (qs ? '&' + qs : ''), opt).then(function (res) {
      if (res.status === 401) { location.href = BASE + '/staf/login'; throw new Error('401'); }
      return res.json().then(function (j) { if (!res.ok) throw new Error(j.error || res.status); return j; });
    });
  }
  var tt;
  function toast(msg, err) {
    var t = $('kbToast'); if (!t) return;
    t.textContent = msg; t.className = 'kb-toast on' + (err ? ' err' : '');
    clearTimeout(tt); tt = setTimeout(function () { t.className = 'kb-toast'; }, 3800);
  }
  // Belum dijawab bukan "beres": hijau hanya setelah dokter memastikan hadir.
  function kelas(st) { return { BATAL: 'batal', TERLAMBAT: 'telat', MENUNGGU_KONFIRMASI: 'telat', BERLANGSUNG: 'jalan', SELESAI: 'selesai', TERJADWAL: 'jadwal' }[st] || 'ok'; }
  var IKON = { BATAL: 'bi-x-octagon-fill', TERLAMBAT: 'bi-clock-history', MENUNGGU_KONFIRMASI: 'bi-hourglass-split', BERLANGSUNG: 'bi-broadcast', SELESAI: 'bi-flag-fill', TERJADWAL: 'bi-calendar-check' };
  function pil(s) {
    return '<span class="pil ' + kelas(s.status) + '"><i class="bi ' + (IKON[s.status] || 'bi-check-circle-fill') + '" aria-hidden="true"></i>' + esc(s.label_status) + (s.status === 'TERLAMBAT' ? ' ±' + s.delay + ' mnt' : '') + '</span>';
  }
  /** Ganti isi hanya bila berubah, supaya fokus keyboard & pilihan teks tidak hilang setiap kali data dimuat ulang. */
  function gagal(id, e) { var el = $(id); if (el) { el.className = 'kb-live putus'; el.textContent = 'Gagal memuat, dicoba lagi otomatis. ' + e.message; } }
  function isi(el, html) { if (el._html !== html) { el._html = html; el.innerHTML = html; } }
  function fakta(daftar) { return '<dl class="st-fakta">' + daftar.map(function (x) { return '<div' + (x[2] ? ' class="awas"' : '') + '><dt>' + x[1] + '</dt><dd>' + esc(x[0]) + '</dd></div>'; }).join('') + '</dl>'; }
  /** Satu baris sesi: jam, dokter, status, antrean, lalu aksi. Dipakai Ringkasan, Papan Poli, dan Dashboard Dokter. */
  function baris(s, aksi) {
    return '<div class="st-jam">' + esc(s.jam_mulai) + '<small>s.d. ' + esc(s.jam_selesai) + '</small></div>' +
      '<div class="st-dok"><b>' + esc(s.dokter) + '</b><span>' + esc(s.poli) + (s.tutup ? ' · pendaftaran ditutup' : !aktif(s) ? '' : s.tutup_online ? ' · online tutup, daftar di loket' : s.batas_online && s.buka_online ? ' · online dibuka manual' : '') + '</span></div>' +
      '<div class="st-stat">' + (macet(s) ? '<span class="pil batal"><i class="bi bi-telephone-fill" aria-hidden="true"></i>Belum menjawab, telepon</span>' : pil(s)) + '</div>' +
      '<div class="st-antre">' + (s.terdaftar ? '<b>' + s.sisa + ' antre</b> <span>' + s.dilayani + ' dari ' + s.terdaftar + ' dilayani</span>' + (s.sedang ? '<span>Sekarang ' + esc(s.sedang) + '</span>' : '') : '<span>Belum ada pasien</span>') + '</div>' + (aksi || '');
  }
  /** Batas jawab terlewati dan dokter memang belum menjawab (tanda eskalasi tetap tersimpan setelah dokter dikabari terlambat). */
  function macet(s) { return s.eskalasi && s.status === 'MENUNGGU_KONFIRMASI'; }
  function urutJam(a, b) { return a.jam_mulai < b.jam_mulai ? -1 : a.jam_mulai > b.jam_mulai ? 1 : 0; }
  function aktif(s) { return s.status !== 'BATAL' && s.status !== 'SELESAI'; }

  /** Jalankan setelah pengguna berhenti mengetik. */
  function tunda(fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms); }; }
  /** Navigasi halaman tabel: "11-20 dari 35" + tombol. Pemanggil menangani klik [data-hal][data-untuk]. */
  function pager(untuk, total, per, hal, benda) {
    var akhir = Math.ceil(total / per);
    function t(h, ikon, nama) { return '<button type="button" data-untuk="' + untuk + '" data-hal="' + h + '" aria-label="' + nama + '"' + (h < 1 || h > akhir ? ' disabled' : '') + '><i class="bi ' + ikon + '" aria-hidden="true"></i></button>'; }
    return '<div class="st-pager"><span>' + ((hal - 1) * per + 1) + '-' + Math.min(total, hal * per) + ' dari ' + total + ' ' + benda + '</span>' + (akhir > 1 ? '<span>' + t(hal - 1, 'bi-chevron-left', 'Halaman sebelumnya') + t(hal + 1, 'bi-chevron-right', 'Halaman berikutnya') + '</span>' : '') + '</div>';
  }
  window.KBStaf = { esc: esc, api: api, isi: isi, tunda: tunda, pager: pager };
  // pilihan bulan, tahun, kategori, dan status langsung dimuat tanpa tombol
  document.querySelectorAll('[data-periode]').forEach(function (s) {
    s.addEventListener('change', function () {
      // memilih bulan saat tahun masih "Semua tahun": pakai tahun terbaru supaya bulannya berlaku
      var th = s.form.elements.tahun;
      if (s.name === 'bulan' && s.value !== '0' && th.value === '') th.selectedIndex = 1;
      if (s.name === 'tahun' && s.value === '') s.form.elements.bulan.value = '0';
      s.form.submit();
    });
  });

  /* ---------- dashboard humas: cari tiket & testimoni ---------- */
  var hmQ = $('hmQ');
  if (hmQ) {
    var hmNo = 0, hmKotak = $('hmHasil');
    var hmCari = function () {
      var q = hmQ.value.trim(), no = ++hmNo;
      if (q.length < 2) { hmKotak.classList.add('d-none'); return; }
      api('humas_cari', 'q=' + encodeURIComponent(q)).then(function (d) {
        if (no !== hmNo) return;
        function tiket(href, atas, isiTeks, x) {
          return '<a class="hm-tiket" href="' + BASE + href + '"><span class="atas">' + atas + '</span><span class="teks">' + esc(isiTeks) + '</span><span class="kb-sub">' + esc(x.nama) + (x.poli ? ' · ' + esc(x.poli) : '') + ' · ' + esc(x.tanggal) + '</span></a>';
        }
        function tag(x) { return x.contoh ? ' <span class="tag">contoh</span>' : ''; }
        function kolom(nama, l, kosong) { return '<div><h2>' + nama + ' <span>' + l.length + '</span></h2>' + (l.join('') || '<p class="kb-sub">' + kosong + '</p>') + '</div>'; }
        var k = d.komplain.map(function (x) { return tiket('/staf/komplain?id=' + x.id, '<b>' + esc(x.kode) + '</b> ' + esc(x.kategori) + tag(x) + '<span class="pil ' + x.kelas + '">' + esc(x.sla) + '</span>', x.isi, x); });
        var t = d.testimoni.map(function (x) { return tiket('/staf/testimoni?q=' + encodeURIComponent(q), '<b>' + x.skor + ' bintang</b>' + tag(x), x.isi || 'Tanpa komentar', x); });
        hmKotak.innerHTML = k.length + t.length ? '<div class="hm-dua">' + kolom('Komplain', k, 'Tidak ada tiket yang cocok.') + kolom('Testimoni', t, 'Tidak ada testimoni yang cocok.') + '</div>'
          : '<p class="kb-sub m-0">Tidak ada yang cocok dengan "' + esc(q) + '". Coba kata lain, misalnya nama poli.</p>';
        hmKotak.classList.remove('d-none');
      }).catch(function (e) { if (no !== hmNo) return; hmKotak.innerHTML = '<p class="kb-sub m-0">Pencarian gagal. ' + esc(e.message) + '</p>'; hmKotak.classList.remove('d-none'); });
    };
    hmQ.addEventListener('input', tunda(hmCari, 300));
    hmQ.addEventListener('keydown', function (e) { if (e.key === 'Escape') { hmQ.value = ''; hmCari(); } });
    if (hmQ.value) hmCari();
  }

  /* ---------- menu atas: satu kelompok terbuka sekaligus; di HP menjadi laci dengan tirai ---------- */
  var menu = $('stMenu'), buka = $('stBuka'), tirai = null;
  var lipat = document.querySelectorAll('.st-atas details');
  function tutupLipat(kecuali) { lipat.forEach(function (d) { if (d !== kecuali) d.open = false; }); }
  lipat.forEach(function (d) { d.querySelector('summary').addEventListener('click', function () { if (!tirai) tutupLipat(d); }); });
  document.addEventListener('click', function (e) { if (!tirai && !e.target.closest('.st-atas details')) tutupLipat(); });
  function laci(ya) {
    menu.classList.toggle('buka', ya); buka.setAttribute('aria-expanded', ya); tutupLipat();
    if (ya) {
      tirai = document.createElement('div'); tirai.className = 'st-tirai'; tirai.addEventListener('click', function () { laci(false); }); menu.before(tirai);
      var k = menu.querySelector('details.kini'); if (k) k.open = true;
      (menu.querySelector('[aria-current]') || menu.querySelector('a')).focus();
    } else if (tirai) { tirai.remove(); tirai = null; buka.focus(); }
  }
  if (menu && buka) {
    buka.addEventListener('click', function () { laci(!tirai); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (tirai) { laci(false); return; }
        var d = document.querySelector('.st-atas details[open]'); if (d) { d.open = false; d.querySelector('summary').focus(); }
        return;
      }
      if (!tirai || e.key !== 'Tab') return;
      var f = Array.prototype.filter.call(menu.querySelectorAll('a, summary'), function (x) { return x.offsetParent !== null; }), a = document.activeElement;
      if (e.shiftKey && a === f[0]) { e.preventDefault(); f[f.length - 1].focus(); } else if (!e.shiftKey && a === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
    window.addEventListener('resize', function () { if (tirai && window.innerWidth > 1259) laci(false); });
  }

  /* ---------- aksi (tombol data-aksi) ---------- */
  var refresh = function () { };
  function tutupMenu(x) { x.classList.remove('open'); x.querySelector('button').setAttribute('aria-expanded', 'false'); }
  document.addEventListener('keydown', function (e) {
    var x = e.key === 'Escape' && document.querySelector('.kb-menu.open');
    if (x) { tutupMenu(x); x.querySelector('button').focus(); }
  });
  document.addEventListener('click', function (e) {
    var m = e.target.closest('.kb-menu > button');
    document.querySelectorAll('.kb-menu.open').forEach(function (x) { if (!m || x !== m.parentNode) tutupMenu(x); });
    if (m) { m.setAttribute('aria-expanded', m.parentNode.classList.toggle('open')); return; }
    var b = e.target.closest('[data-aksi]'); if (!b || b.disabled) return;
    if (b.getAttribute('data-konfirm') && !confirm(b.getAttribute('data-konfirm'))) return;
    var delay = Number(b.getAttribute('data-delay') || 0);
    if (b.hasAttribute('data-lain')) {           // terlambat "Lainnya": petugas menulis sendiri jumlah menit
      var v = prompt('Dokter terlambat berapa menit?\nTulis angka menit saja (5–240), contoh: 40.\nLebih dari 1 jam tulis total menitnya, contoh: 75.', '');
      if (v === null) return;
      v = v.trim();
      if (!/^\d{1,3}$/.test(v) || Number(v) < 5 || Number(v) > 240) { toast('Tulis angka menit antara 5 dan 240, contoh: 40.', true); return; }
      delay = Number(v);
      if (!confirm('Catat dokter terlambat ±' + delay + ' menit? Pasien terdaftar akan dikabari lewat WhatsApp.')) return;
    }
    b.disabled = true;
    api('aksi', '', { sesi: Number(b.getAttribute('data-sesi')), aksi: b.getAttribute('data-aksi'), jenis: b.getAttribute('data-jenis'), delay: delay })
      .then(function (j) { toast(j.pesan); refresh(); })
      .catch(function (er) { toast(er.message, true); })
      .then(function () { b.disabled = false; });
  });
  function btn(sesi, aksi, label, o) {
    o = o || {};
    return '<button type="button" class="kb-btn ' + (o.kelas || '') + ' ' + (o.sm === false ? '' : 'sm') + '" data-sesi="' + sesi + '" data-aksi="' + aksi + '"' +
      (o.jenis ? ' data-jenis="' + o.jenis + '"' : '') + (o.delay ? ' data-delay="' + o.delay + '"' : '') + (o.konfirm ? ' data-konfirm="' + esc(o.konfirm) + '"' : '') + '>' + (o.ikon ? '<i class="bi ' + o.ikon + '"></i> ' : '') + label + '</button>';
  }
  function menuStatus(s) {
    var i = s.id;
    function it(aksi, jenis, delay, label, ikon, bahaya, konfirm) {
      return '<button type="button" class="' + (bahaya ? 'bahaya' : '') + '" data-sesi="' + i + '" data-aksi="' + aksi + '"' + (jenis ? ' data-jenis="' + jenis + '"' : '') + (delay ? ' data-delay="' + delay + '"' : '') + (konfirm ? ' data-konfirm="' + esc(konfirm) + '"' : '') + '><i class="bi ' + ikon + '"></i>' + label + '</button>';
    }
    return '<div class="kb-menu"><button type="button" class="kb-btn sm ghost" aria-expanded="false" aria-label="Ubah status ' + esc(s.dokter) + '">Ubah status <i class="bi bi-chevron-down" aria-hidden="true"></i></button><div class="list">' +
      it('status', 'KONFIRMASI_HADIR', 0, 'Dokter hadir', 'bi-check2-circle') +
      it('status', 'TERLAMBAT', 15, 'Terlambat 15 menit', 'bi-hourglass-split') + it('status', 'TERLAMBAT', 30, 'Terlambat 30 menit', 'bi-hourglass-split') + it('status', 'TERLAMBAT', 60, 'Terlambat 60 menit', 'bi-hourglass-split') +
      '<button type="button" data-sesi="' + i + '" data-aksi="status" data-jenis="TERLAMBAT" data-lain="1"><i class="bi bi-pencil-square"></i>Terlambat lainnya (tulis menit)</button>' +
      it('konfirmasi', '', 0, 'Minta konfirmasi dokter (WA)', 'bi-whatsapp', false, 'Kirim permintaan konfirmasi kehadiran ke WhatsApp ' + s.dokter + '?') +
      '<hr>' + (s.tutup || !s.batas_online ? '' : s.buka_online
        ? it('online', 'OTOMATIS', 0, 'Tutup lagi pendaftaran online', 'bi-phone', false, 'Tutup lagi pendaftaran online sesi ini? Pasien baru diarahkan mendaftar di loket.')
        : it('online', 'BUKA', 0, 'Buka pendaftaran online', 'bi-phone', false, 'Buka lagi pendaftaran online untuk sesi ' + s.dokter + ' sampai praktik selesai? Pakai saat poli sedang sepi.')) +
      (s.tutup ? '' : it('tutup', '', 0, 'Tutup pendaftaran', 'bi-door-closed', false, 'Tutup pendaftaran untuk sesi ini?')) +
      it('status', 'BATAL', 0, 'Batalkan praktik', 'bi-x-octagon', true, 'Batalkan praktik ' + s.dokter + '? Semua pasien terdaftar (' + s.sisa + ') akan dikabari lewat WhatsApp.') + '</div></div>';
  }

  /* ---------- papan admisi (ringkasan semua poli) ---------- */
  var adm = $('admBoard');
  if (adm) {
    var tgl = adm.getAttribute('data-tanggal'), dAdm = null, pilihPoli = $('admPoli');
    function barisAdm(s) {
      return '<li class="st-baris' + (aktif(s) ? '' : ' st-lewat') + '">' + baris(s, '<div class="st-aksi"><a class="kb-btn sm ghost" href="' + BASE + '/staf/perawat?sesi=' + s.id + '" aria-label="Antrean ' + esc(s.dokter) + '">Antrean</a>' + (aktif(s) ? menuStatus(s) : '') + '</div>') + '</li>';
    }
    var WARNA = ['hijau', 'biru', 'pink'];
    function grafikAdm(sesi) {
      var G = window.KBGrafik, poli = {}, pasien = 0, dilayani = 0, b = { siap: 0, tunggu: 0, telat: 0, batal: 0 };
      sesi.forEach(function (s) {
        pasien += s.terdaftar; dilayani += s.dilayani;
        var p = poli[s.poli_id] = poli[s.poli_id] || { nama: s.poli, total: 0, n: 0 }; p.total += s.terdaftar; p.n += s.dilayani;
        b[s.status === 'BATAL' ? 'batal' : s.status === 'TERLAMBAT' ? 'telat' : s.status === 'MENUNGGU_KONFIRMASI' || s.status === 'TERJADWAL' ? 'tunggu' : 'siap']++;
      });
      var ramai = Object.keys(poli).map(function (k) { return poli[k]; }).filter(function (p) { return p.total; }).sort(function (x, y) { return y.total - x.total || x.nama.localeCompare(y.nama); }).slice(0, 3);
      ramai.forEach(function (p, i) { p.warna = WARNA[i]; });
      isi($('grPasien'), '<div class="gr-angka"><b>' + pasien + '</b><span>pasien terdaftar, ' + dilayani + ' sudah dilayani</span></div>' + (ramai.length ? G.kolom({ isi: 'sudah dilayani', butir: ramai }) + '<p class="gr-ket arsir"><i></i>Arsir = sudah dilayani' + (Object.keys(poli).length > 3 ? '. Tiga klinik teramai' : '') + '</p>' : '<p class="gr-kosong">Belum ada pasien terdaftar pada tanggal ini.</p>'));
      isi($('grDokter'), G.donat({ total: sesi.length, satuan: 'sesi praktik', bagian: [{ nama: 'Siap praktik', n: b.siap, warna: 'hijau' }, { nama: 'Belum konfirmasi', n: b.tunggu, warna: 'biru' }, { nama: 'Terlambat', n: b.telat, warna: 'kuning' }, { nama: 'Batal', n: b.batal, warna: 'pink' }] }));
    }
    var trenAkhir = '';
    function muatTren() {
      api('grafik').then(function (d) {
        var h = d.hari, kunci = JSON.stringify(h); if (kunci === trenAkhir) return; trenAkhir = kunci;
        var jml = function (k) { return h.reduce(function (a, x) { return a + x[k]; }, 0); };
        $('grTren').innerHTML = window.KBGrafik.garis({ label: h.map(function (x) { return { pendek: x.hari.slice(0, 3), penuh: x.label + (x.hari_ini ? ' (hari ini)' : '') }; }), pilih: h.findIndex(function (x) { return x.hari_ini; }),
          seri: [{ nama: 'Umum', warna: 'biru', nilai: h.map(function (x) { return x.umum; }) }, { nama: 'BPJS', warna: 'pink', nilai: h.map(function (x) { return x.bpjs; }) }] }) +
          '<div class="gr-jumlah"><div><span>Total Umum</span><b>' + jml('umum') + '</b></div><div><span>Total BPJS</span><b>' + jml('bpjs') + '</b></div></div>';
      }).catch(function (e) { if (!trenAkhir) $('grTren').innerHTML = '<p class="gr-kosong">Grafik gagal dimuat, dicoba lagi otomatis. ' + esc(e.message) + '</p>'; });
    }
    muatTren(); setInterval(function () { if (!document.hidden) muatTren(); }, 30000);
    function kelompok(judul, ket, list) { return list.length ? '<h2 class="st-kel">' + judul + ' <span>' + ket + '</span></h2><ul class="st-daftar">' + list.map(barisAdm).join('') + '</ul>' : ''; }
    function renderAdm() {
      if (!dAdm) return;
      var poli = {};
      dAdm.sesi.forEach(function (s) { poli[s.poli_id] = s.poli; });
      grafikAdm(dAdm.sesi);
      isi($('admTgl'), dAdm.hari.map(function (x) { return '<button type="button" class="kb-chip' + (x.tanggal === tgl ? ' on' : '') + '" aria-pressed="' + (x.tanggal === tgl) + '" data-tgl="' + x.tanggal + '">' + esc(x.label) + '</button>'; }).join(''));
      var dipilih = poli[pilihPoli.value] ? pilihPoli.value : '';
      isi(pilihPoli, '<option value="">Semua klinik</option>' + Object.keys(poli).sort(function (a, b) { return poli[a].localeCompare(poli[b]); }).map(function (id) { return '<option value="' + id + '">' + esc(poli[id]) + '</option>'; }).join(''));
      pilihPoli.value = dipilih;
      if (!dAdm.sesi.length) { isi(adm, '<div class="kb-card kb-kosong">Tidak ada praktik pada ' + esc(dAdm.label) + '. Pilih tanggal lain di atas.</div>'); return; }
      var list = dAdm.sesi.filter(function (s) { return !dipilih || String(s.poli_id) === dipilih; }).sort(urutJam);
      var perlu = list.filter(function (s) { return macet(s); }), jalan = list.filter(function (s) { return !macet(s) && aktif(s); }), usai = list.filter(function (s) { return !aktif(s); });
      isi(adm, kelompok('Perlu ditindak', perlu.length + ' dokter belum menjawab konfirmasi', perlu) + kelompok('Jadwal praktik', jalan.length + ' sesi, urut jam', jalan) + kelompok('Selesai atau batal', usai.length + ' sesi', usai));
    }
    pilihPoli.addEventListener('change', renderAdm);
    refresh = function () { api('sesi', 'tanggal=' + tgl).then(function (d) { dAdm = d; renderAdm(); $('admLive').className = 'kb-live'; $('admLive').textContent = 'Langsung · diperbarui ' + d.jam + ' WIB'; }).catch(function (e) { gagal('admLive', e); }); };
    document.addEventListener('click', function (e) { var c = e.target.closest('[data-tgl]'); if (c) { tgl = c.getAttribute('data-tgl'); refresh(); } });
    refresh(); setInterval(function () { if (!document.hidden && !document.querySelector('.kb-menu.open')) refresh(); }, 5000);
  }

  /* ---------- papan perawat & dashboard dokter (satu sesi) ---------- */
  var pb = $('opsBoard');
  if (pb) {
    var mode = pb.getAttribute('data-mode');            // 'perawat' | 'dokter'
    var sid = Number(pb.getAttribute('data-sesi')) || 0;
    var STT = { TERDAFTAR: 'Antre', DILAYANI: 'Dilayani', SELESAI: 'Selesai', TIDAK_HADIR: 'Tidak hadir', BATAL: 'Batal', DIJADWAL_ULANG: 'Jadwal ulang' };
    function renderOps(d) {
      var s = d.sesi, i = s.id, ak = aktif(s), sedang = d.sedang;
      var head = '<div class="staf-h"><div><h1>' + esc(s.dokter) + '</h1><div class="kb-sub">Klinik ' + esc(s.poli) + ' · ' + esc(s.jam_mulai) + '–' + esc(s.jam_selesai) + ' WIB' + (s.tutup ? ' · pendaftaran ditutup' : '') + '</div></div>' + pil(s) + '</div>';
      var ops = '';
      if (ak && mode === 'perawat') {
        ops = '<div class="kb-ops">' + btn(i, 'next', sedang ? 'Selesai &amp; panggil berikutnya' : 'Panggil berikutnya', { sm: false, kelas: 'big utama', ikon: 'bi-megaphone-fill' });
        if (sedang) ops += btn(i, 'noshow', 'Tidak hadir', { kelas: 'ghost', sm: false, konfirm: 'Tandai ' + sedang.label + ' tidak hadir dan panggil berikutnya?' });
        if (s.status !== 'BERLANGSUNG') ops += btn(i, 'mulai', 'Mulai sesi', { kelas: 'ghost', sm: false });
        ops += btn(i, 'selesai', 'Akhiri sesi', { kelas: 'ghost', sm: false, konfirm: 'Akhiri sesi ini? Pasien yang masih antre tidak akan dipanggil lagi.' }) + '</div>';
      }
      var now = '<div class="st-panggil"><div><small>Sedang dilayani</small>' + (sedang ? '<div class="no">' + esc(sedang.label) + '</div><div>' + esc(sedang.nama) + '</div>' : '<div class="no kosong">' + (s.status === 'BATAL' ? 'Praktik dibatalkan' : s.status === 'SELESAI' ? 'Sesi selesai' : 'Belum ada pasien dipanggil') + '</div>') + '</div>' + ops + '</div>';
      var stats = fakta([[s.sisa, 'masih antre'], [s.dilayani, 'sudah dilayani'], [s.terdaftar, 'terdaftar']].concat(s.perkiraan_selesai ? [[s.perkiraan_selesai, 'perkiraan selesai']] : []));
      var st = '';
      if (ak) st = '<div class="st-status"><b>Status dokter</b>' + btn(i, 'status', 'Hadir', { jenis: 'KONFIRMASI_HADIR', kelas: 'ghost' }) + [15, 30, 60].map(function (m) { return btn(i, 'status', 'Terlambat ' + m + ' mnt', { jenis: 'TERLAMBAT', delay: m, kelas: 'ghost' }); }).join('') + '<button type="button" class="kb-btn ghost sm" data-sesi="' + i + '" data-aksi="status" data-jenis="TERLAMBAT" data-lain="1">Terlambat lainnya</button>' + (s.tutup ? '' : btn(i, 'tutup', 'Tutup pendaftaran', { kelas: 'ghost', konfirm: 'Tutup pendaftaran untuk sesi ini?' })) + btn(i, 'status', 'Batalkan praktik', { jenis: 'BATAL', kelas: 'danger', konfirm: 'Batalkan praktik ' + s.dokter + '? Semua pasien terdaftar (' + s.sisa + ') akan dikabari lewat WhatsApp.' }) + '</div>';
      var rows = d.antrean.map(function (k) {
        var cls = k.status === 'DILAYANI' ? 'sedang' : (k.status === 'SELESAI' || k.status === 'TIDAK_HADIR' || k.status === 'BATAL' || k.status === 'DIJADWAL_ULANG') ? 'lewat' : '';
        return '<tr class="' + cls + '"><td data-l="No"><span class="lbl">' + esc(k.label) + '</span></td><td data-l="Nama">' + esc(k.nama) + (k.bayar === 'BPJS' ? ' <span class="tag bpjs" title="Kartu ' + esc(k.bpjs || '') + ' (simulasi)">BPJS</span>' : '') +
          (k.no_rm ? ' <span class="tag">RM ' + esc(k.no_rm) + '</span>' : k.jenis_pasien === 'BARU' ? ' <span class="tag">Pasien baru</span>' : '') + '</td>' +
          (mode === 'perawat' ? '<td data-l="WA">' + esc(k.wa) + '</td>' : '') +
          '<td data-l="Daftar via"><span class="tag ' + (k.sumber === 'LOKET' ? 'loket' : (k.sumber === 'SIMRS' ? 'simrs' : 'online')) + '">' + (k.sumber === 'LOKET' ? 'Loket' : (k.sumber === 'SIMRS' ? 'SIMRS' : 'Online')) + '</span></td>' +
          '<td data-l="Status">' + esc(STT[k.status] || k.status) + (k.respons && k.respons !== 'MENUNGGU' ? ' <span class="tag">' + esc(k.respons.replace('_', ' ').toLowerCase()) + '</span>' : '') + '</td><td data-l="Estimasi">' + (k.status === 'TERDAFTAR' || k.status === 'DILAYANI' ? '±' + esc(k.estimasi || '-') : '-') + '</td></tr>';
      }).join('');
      var tbl = '<div class="kb-card" style="padding:8px 8px"><table class="kb-tbl"><thead><tr><th>No</th><th>Nama</th>' + (mode === 'perawat' ? '<th>WA</th>' : '') + '<th>Via</th><th>Status</th><th>Estimasi</th></tr></thead><tbody>' + (rows || '<tr><td colspan="6" class="kb-sub">Belum ada pasien terdaftar. Pasien muncul di sini setelah mendaftar online atau di loket.</td></tr>') + '</tbody></table></div>';
      isi(pb, head + now + stats + st + tbl);
      $('opsLive').className = 'kb-live'; $('opsLive').textContent = 'Langsung · diperbarui ' + d.jam + ' WIB';
    }
    refresh = function () { if (!sid) return; api('detail', 'id=' + sid).then(renderOps).catch(function (e) { gagal('opsLive', e); }); };
    refresh(); setInterval(function () { if (!document.hidden) refresh(); }, 4000);
  }

  /* ---------- pilih sesi (daftar sesi hari ini untuk perawat/dokter) ---------- */
  var pick = $('pickSesi');
  if (pick) {
    var dest = pick.getAttribute('data-dest');
    api('sesi', 'tanggal=' + pick.getAttribute('data-tanggal')).then(function (d) {
      if (!d.sesi.length) { pick.innerHTML = '<div class="kb-card kb-kosong"><i class="bi bi-calendar-x"></i>Tidak ada sesi praktik pada ' + esc(d.label) + '.</div>'; return; }
      pick.innerHTML = '<ul class="st-daftar">' + d.sesi.slice().sort(urutJam).map(function (s) {
        return '<li' + (aktif(s) ? '' : ' class="st-lewat"') + '><a class="st-baris pilih" href="' + BASE + '/staf/' + dest + '?sesi=' + s.id + '">' + baris(s) + '</a></li>';
      }).join('') + '</ul>';
    }).catch(function (e) { pick.innerHTML = '<div class="kb-alert err">' + esc(e.message) + '</div>'; });
  }

  /* ---------- chat admisi ---------- */
  var cs = $('csRoot');
  if (cs) {
    var csStatus = 'OPEN', csId = 0, csAfter = 0, csMain = $('csMain');
    function csList() {
      api('chat_daftar', 'status=' + csStatus).then(function (d) {
        $('csLive').textContent = 'Langsung · ' + d.belum + ' belum dibalas';
        $('csList').innerHTML = d.threads.length ? d.threads.map(function (t) {
          return '<button class="kb-cs-it ' + (t.id === csId ? 'on' : '') + '" data-cs="' + t.id + '"><b><span>' + esc(t.nama) + '</span>' + (t.belum_staf ? '<span class="nb">' + t.belum_staf + '</span>' : '<small>' + esc(t.jam) + '</small>') + '</b><small>' + esc(t.kategori_label) + ' · ' + esc(t.terakhir_isi) + '</small></button>';
        }).join('') : '<div class="kb-sub p-3">Tidak ada percakapan.</div>';
      }).catch(function () { });
    }
    function csBuka(id) {
      csId = id; csAfter = 0; cs.classList.add('buka');
      csMain.innerHTML = '<div class="hd"><div><button class="kb-btn sm ghost d-lg-none me-2" id="csBack"><i class="bi bi-arrow-left"></i></button><b id="csNama"></b> <span class="tag" id="csKat"></span><div class="kb-sub" id="csInfo"></div></div><button class="kb-btn sm danger" id="csTutup"><i class="bi bi-x-circle"></i> Tutup percakapan</button></div>' +
        '<div class="kb-chat-msgs" id="csMsgs"></div><form class="kb-chat-send" id="csKirim"><input id="csIsi" placeholder="Tulis balasan…" maxlength="1000" autocomplete="off"><button aria-label="Kirim"><i class="bi bi-send-fill"></i></button></form>';
      $('csBack').addEventListener('click', function () { cs.classList.remove('buka'); csId = 0; csList(); });
      $('csTutup').addEventListener('click', function () { if (confirm('Tutup percakapan ini?')) api('chat_tutup', '', { id: csId }).then(function () { toast('Percakapan ditutup.'); csPoll(); csList(); }).catch(function (e) { toast(e.message, true); }); });
      $('csKirim').addEventListener('submit', function (e) {
        e.preventDefault(); var i = $('csIsi'), v = i.value.trim(); if (!v) return; i.value = '';
        api('chat_kirim', '', { id: csId, isi: v }).then(function () { csPoll(); csList(); }).catch(function (er) { i.value = v; toast(er.message, true); });
      });
      csPoll(); csList();
    }
    function csPoll() {
      if (!csId) return; var id = csId;
      api('chat_baca', 'id=' + id + '&after=' + csAfter).then(function (d) {
        if (id !== csId) return; var t = d.thread;
        $('csNama').textContent = t.nama; $('csKat').textContent = t.kategori_label;
        $('csInfo').innerHTML = 'Mulai ' + esc(t.dibuat) + (t.kontak ? ' · WA <a href="https://wa.me/' + esc(t.kontak) + '" target="_blank" rel="noopener">+' + esc(t.kontak) + '</a>' : ' · tanpa nomor WA') + (t.status === 'CLOSED' ? ' · <b>ditutup</b>' : '');
        var m = $('csMsgs'), dekat = m.scrollHeight - m.scrollTop - m.clientHeight < 80;
        d.msgs.forEach(function (x) {
          csAfter = Math.max(csAfter, x.id);
          var el = document.createElement('div'); el.className = 'cm ' + (x.dari === 'PASIEN' ? 'me' : x.dari === 'STAF' ? 'staf' : 'sis');
          el.innerHTML = '<small class="who">' + (x.dari === 'PASIEN' ? esc(x.oleh) : x.dari === 'STAF' ? esc(x.oleh || 'Admisi') : 'Sistem') + '</small><div class="b">' + esc(x.isi).replace(/\n/g, '<br>') + '</div><small class="t">' + esc(x.jam) + '</small>';
          m.appendChild(el);
        });
        if (d.msgs.length && dekat) m.scrollTop = m.scrollHeight;
      }).catch(function () { });
    }
    document.addEventListener('click', function (e) {
      var it = e.target.closest('[data-cs]'); if (it) csBuka(Number(it.getAttribute('data-cs')));
      var st = e.target.closest('[data-cs-status]');
      if (st) { csStatus = st.getAttribute('data-cs-status'); document.querySelectorAll('[data-cs-status]').forEach(function (b) { b.classList.toggle('on', b === st); }); csList(); }
    });
    csList(); setInterval(function () { if (!document.hidden) { csList(); csPoll(); } }, 3500);
  }

  /* ---------- perubahan jadwal: daftar ---------- */
  var JENIS = { BATAL: ['Praktik dibatalkan', 'batal'], TERLAMBAT: ['Dokter terlambat', 'telat'] };
  var evl = $('evList');
  if (evl) {
    function evMuat() {
      api('events').then(function (d) {
        $('evLive').className = 'kb-live'; $('evLive').textContent = 'Langsung · diperbarui ' + d.jam + ' WIB';
        if (!d.events.length) { evl.innerHTML = '<div class="kb-card kb-kosong"><i class="bi bi-calendar-check"></i>Belum ada perubahan jadwal. Bila dokter terlambat atau batal, tercatat di sini.</div>'; return; }
        evl.innerHTML = '<div class="kb-card" style="padding:8px"><table class="kb-tbl"><thead><tr><th>Waktu</th><th>Perubahan</th><th>Dokter</th><th>Pasien</th><th>Terkirim</th><th></th></tr></thead><tbody>' + d.events.map(function (e) {
          var j = JENIS[e.jenis] || [e.jenis, 'selesai'];
          return '<tr><td data-l="Waktu">' + esc(e.jam) + '<br><span class="kb-sub">' + esc(e.hari) + '</span></td><td data-l="Perubahan"><span class="pil ' + j[1] + '">' + esc(j[0]) + (e.delay ? ' ±' + e.delay + ' mnt' : '') + '</span></td>' +
            '<td data-l="Dokter"><b>' + esc(e.dokter) + '</b><br><span class="kb-sub">' + esc(e.poli) + ' · ' + esc(e.tanggal_label) + ' ' + esc(e.jam_mulai) + '</span></td>' +
            '<td data-l="Pasien"><b>' + e.terdampak + '</b> terdampak · ' + e.membalas + ' membalas' + (e.perlu_ditelepon ? ' · <b style="color:var(--kb-batal)">' + e.perlu_ditelepon + ' perlu ditelepon</b>' : '') + (e.ditelepon ? ' · ' + e.ditelepon + ' sudah ditelepon' : '') + '</td>' +
            '<td data-l="Terkirim">' + (e.detik_terakhir == null ? '-' : e.detik_terakhir + ' dtk') + '</td><td><a class="kb-btn sm" href="' + BASE + '/staf/perubahan_detail?id=' + e.id + '">Detail</a></td></tr>';
        }).join('') + '</tbody></table></div>';
      }).catch(function (e) { gagal('evLive', e); });
    }
    evMuat(); setInterval(function () { if (!document.hidden) evMuat(); }, 5000);
  }

  /* ---------- perubahan jadwal: detail + tindak lanjut telepon ---------- */
  var evd = $('evDetail');
  if (evd) {
    var NST = { ANTRE: ['Antre', 'selesai'], TERKIRIM: ['Terkirim', 'jalan'], DITERIMA: ['Diterima', 'jalan'], DIBACA: ['Dibaca', 'jalan'], DIBALAS: ['Membalas', 'ok'], PERLU_DITELEPON: ['Perlu ditelepon', 'batal'], DITELEPON: ['Sudah ditelepon', 'ok'], GAGAL: ['Gagal kirim', 'batal'] };
    var RSP = { TETAP_DATANG: 'Tetap datang', RESCHEDULE: 'Pilih jadwal lain', BATAL: 'Batalkan', TIDAK_TERHUBUNG: 'Tidak terhubung' };
    var evId = Number(evd.getAttribute('data-id')), bisa = evd.getAttribute('data-bisa') === '1', formBuka = 0;
    function evRender(d) {
      var j = JENIS[d.jenis] || [d.jenis, 'selesai'];
      var head = '<div class="staf-h"><div><h1>' + esc(d.dokter) + '</h1><div class="kb-sub">Klinik ' + esc(d.poli) + ' · ' + esc(d.tanggal_label) + ' ' + esc(d.jam_mulai) + ' WIB · tercatat ' + esc(d.jam) + ' oleh ' + esc(d.sumber.replace('_', ' ').toLowerCase()) + '</div></div><span class="pil ' + j[1] + '">' + esc(j[0]) + (d.delay ? ' ±' + d.delay + ' mnt' : '') + '</span></div>';
      var sum = '<div class="kb-card mb-3" style="font-size:1.05rem"><b>' + d.terdampak + ' terdampak</b> · ' + d.terkirim + ' terkirim · <b style="color:var(--kb-ok)">' + d.membalas + ' membalas</b> · <b style="color:var(--kb-batal)">' + d.perlu_ditelepon + ' perlu ditelepon</b> · ' + d.ditelepon + ' sudah ditelepon' + (d.gagal ? ' · ' + d.gagal + ' gagal' : '') +
        '<div class="kb-sub mt-1">Waktu terkirim rata-rata ' + (d.detik_terkirim == null ? '-' : d.detik_terkirim + ' detik') + ' · terlama ' + (d.detik_terakhir == null ? '-' : d.detik_terakhir + ' detik') + ' (target &lt; 60 detik)</div></div>';
      var rows = d.pasien.map(function (p) {
        var s = NST[p.status] || [p.status, 'selesai'];
        var aksi = '';
        if (p.status === 'PERLU_DITELEPON' && bisa) aksi = '<button class="kb-btn sm" data-tel="' + p.id + '"><i class="bi bi-telephone"></i> Sudah ditelepon</button>';
        else if (p.status === 'DITELEPON') aksi = '<span class="kb-sub">' + esc(p.oleh || '') + (p.catatan ? ': ' + esc(p.catatan) : '') + '</span>';
        var rs = p.respons ? esc(RSP[p.respons] || p.respons) : '-';
        if (p.status_kunjungan === 'DIJADWAL_ULANG') rs += ' <span class="tag">sudah pindah</span>';
        var baris = '<tr><td data-l="No"><span class="lbl">' + esc(p.label) + '</span></td><td data-l="Nama">' + esc(p.nama) + '<br><span class="kb-sub">' + esc(p.wa) + '</span></td><td data-l="Status"><span class="pil ' + s[1] + '">' + esc(s[0]) + '</span></td><td data-l="Jawaban">' + rs + '</td>' +
          '<td data-l="Kirim/Baca/Balas">' + esc(p.terkirim || '-') + ' / ' + esc(p.dibaca || '-') + ' / ' + esc(p.dibalas || '-') + '</td><td data-l="Aksi">' + aksi + '</td></tr>';
        if (formBuka === p.id) baris += '<tr><td colspan="6"><form class="d-flex gap-2 flex-wrap align-items-center" data-form="' + p.id + '"><select class="form-control" style="max-width:240px" name="hasil"><option value="TETAP_DATANG">Pasien tetap datang</option><option value="RESCHEDULE">Pasien pilih jadwal lain</option><option value="BATAL">Pasien membatalkan</option><option value="TIDAK_TERHUBUNG">Tidak terhubung</option></select><input class="form-control" style="max-width:320px" name="catatan" maxlength="300" placeholder="Catatan (opsional)"><button class="kb-btn sm" type="submit">Simpan</button><button class="kb-btn sm ghost" type="button" data-tel-batal>Batal</button></form></td></tr>';
        return baris;
      }).join('');
      evd.innerHTML = head + sum + '<div class="kb-card" style="padding:8px"><table class="kb-tbl"><thead><tr><th>No</th><th>Pasien</th><th>Status pesan</th><th>Jawaban</th><th>Kirim / baca / balas</th><th></th></tr></thead><tbody>' + (rows || '<tr><td colspan="6" class="kb-sub">Tidak ada pasien terdampak.</td></tr>') + '</tbody></table></div>';
      $('evLive').className = 'kb-live'; $('evLive').textContent = 'Langsung · diperbarui ' + d.jam_sekarang + ' WIB';
    }
    refresh = function () { if (formBuka) return; api('event_detail', 'id=' + evId).then(evRender).catch(function (e) { gagal('evLive', e); }); };
    evd.addEventListener('click', function (e) {
      var t = e.target.closest('[data-tel]'); if (t) { formBuka = Number(t.getAttribute('data-tel')); api('event_detail', 'id=' + evId).then(evRender); return; }
      if (e.target.closest('[data-tel-batal]')) { formBuka = 0; refresh(); }
    });
    evd.addEventListener('submit', function (e) {
      var f = e.target.closest('[data-form]'); if (!f) return; e.preventDefault();
      api('followup', '', { notif: Number(f.getAttribute('data-form')), hasil: f.hasil.value, catatan: f.catatan.value }).then(function (j) { toast(j.pesan); formBuka = 0; refresh(); }).catch(function (er) { toast(er.message, true); });
    });
    refresh(); setInterval(function () { if (!document.hidden) refresh(); }, 4000);
  }

  /* ---------- metrik & audit ---------- */
  var mtk = $('mtKartu');
  if (mtk) {
    var mtQ = $('mtPeriode').getAttribute('data-q'), hlmEv = 1, hlmAu = 1, dEv = [];
    function kartuM(judul, nilai, target, ok, ket) {
      return '<div class="col-6 col-lg-3"><div class="kb-card h-100"><div class="kb-sub" style="font-size:13px">' + judul + '</div><div style="font:800 2rem/1.1 var(--heading-font);color:' + (nilai == null ? '#566176' : ok ? 'var(--kb-ok)' : 'var(--kb-telat)') + '">' + (nilai == null ? '-' : nilai + '%') + '</div><div class="kb-sub mt-1" style="font-size:12.5px">Target ' + target + '</div>' + (ket ? '<div class="kb-sub" style="font-size:12.5px">' + ket + '</div>' : '') + '</div></div>';
    }
    function mtMuat() {
      api('metrik', mtQ).then(function (m) {
        $('mtLive').className = 'kb-live'; $('mtLive').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID') + ' · ' + m.jumlah_perubahan + ' perubahan, ' + m.pasien_terdampak + ' pasien terdampak · komposisi pasien: ' + m.pasien_bpjs + ' BPJS (' + (m.persen_bpjs == null ? 0 : m.persen_bpjs) + '%), ' + m.pasien_umum + ' Umum';
        isi(mtk, kartuM('Notifikasi terkirim &lt; 60 detik', m.persen_notif_bawah_60_detik, '100%', m.persen_notif_bawah_60_detik >= 100) +
          kartuM('Pasien merespons mandiri', m.persen_respons_mandiri, '≥ 80%', m.persen_respons_mandiri >= 80) +
          kartuM('Penurunan kontak manual', m.penurunan_kontak_manual, '≥ 70%', m.penurunan_kontak_manual >= 70, m.rata_kontak_manual == null ? '' : 'Rata-rata ' + m.rata_kontak_manual + ' telepon / perubahan') +
          kartuM('Pendaftar dengan WA &amp; persetujuan', m.persen_pendaftar_wa_consent, '100%', m.persen_pendaftar_wa_consent >= 100));
        dEv = m.events; renderEv();
      }).catch(function (e) { gagal('mtLive', e); });
      auMuat();
    }
    function renderEv() {
      var per = 5; hlmEv = Math.max(1, Math.min(hlmEv, Math.ceil(dEv.length / per)));
      isi($('mtEvents'), dEv.length ? '<table class="kb-tbl"><thead><tr><th>Waktu</th><th>Perubahan</th><th>Dokter</th><th>Terdampak</th><th>Membalas</th><th>Ditelepon</th><th>Terkirim</th></tr></thead><tbody>' + dEv.slice((hlmEv - 1) * per, hlmEv * per).map(function (e) {
        var j = JENIS[e.jenis] || [e.jenis, 'selesai'];
        return '<tr><td data-l="Waktu">' + esc(e.hari_label) + ', ' + esc(e.jam) + '</td><td data-l="Perubahan"><span class="pil ' + j[1] + '">' + esc(j[0]) + '</span></td><td data-l="Dokter">' + esc(e.dokter) + '</td><td data-l="Terdampak">' + e.terdampak + '</td><td data-l="Membalas">' + e.membalas + '</td><td data-l="Ditelepon">' + (e.perlu_ditelepon + e.ditelepon) + '</td><td data-l="Terkirim">' + (e.detik_terakhir == null ? '-' : e.detik_terakhir + ' dtk') + '</td></tr>';
      }).join('') + '</tbody></table>' + pager('ev', dEv.length, per, hlmEv, 'perubahan') : '<p class="gr-kosong">Belum ada perubahan jadwal pada periode ini.</p>');
    }
    var noAu = 0;
    function auMuat() {
      var no = ++noAu, q = $('auQ').value.trim();
      api('audit', mtQ + '&q=' + encodeURIComponent(q) + '&halaman=' + hlmAu).then(function (a) {
        if (no !== noAu) return;   // jawaban lama, pencarian sudah berganti
        hlmAu = a.halaman;
        isi($('mtAudit'), a.items.length ? '<table class="kb-tbl"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Objek</th></tr></thead><tbody>' + a.items.map(function (x) {
          var aksi = String(x.aksi || '').replace(/_/g, ' ').toLowerCase();
          return '<tr><td data-l="Waktu">' + esc(x.tanggal) + ', ' + esc(x.jam) + '</td><td data-l="Pelaku">' + esc(x.aktor) + '</td><td data-l="Aksi"><b>' + esc(aksi.charAt(0).toUpperCase() + aksi.slice(1)) + '</b></td><td data-l="Objek">' + (esc(x.entitas || '') + (x.entitas_id ? ' #' + x.entitas_id : '') || '-') + '</td></tr>';
        }).join('') + '</tbody></table>' + pager('au', a.total, a.per, a.halaman, 'catatan') : '<p class="gr-kosong">' + (q ? 'Tidak ada catatan yang cocok dengan "' + esc(q) + '" pada periode ini.' : 'Belum ada catatan pada periode ini.') + '</p>');
      }).catch(function (e) { if (no === noAu) isi($('mtAudit'), '<p class="gr-kosong">Jejak audit gagal dimuat, dicoba lagi otomatis. ' + esc(e.message) + '</p>'); });
    }
    $('auQ').addEventListener('input', tunda(function () { hlmAu = 1; auMuat(); }, 300));
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-hal]'); if (!b) return;
      var h = Number(b.getAttribute('data-hal')), u = b.getAttribute('data-untuk');
      if (u === 'ev') { hlmEv = h; renderEv(); } else if (u === 'au') { hlmAu = h; auMuat(); }
    });
    mtMuat(); setInterval(function () { if (!document.hidden) mtMuat(); }, 8000);
  }

  /* ---------- moderasi testimoni ---------- */
  var ts = $('tsList');
  if (ts) {
    var LBL = { MENUNGGU: ['Menunggu ditinjau', 'telat'], TAMPIL: ['Tampil di beranda', 'ok'], DISEMBUNYIKAN: ['Disembunyikan', 'selesai'] };
    function tsMuat() {
      api('testimoni_daftar', ts.getAttribute('data-q')).then(function (d) {
        ts.innerHTML = d.items.length ? '<div class="row g-3">' + d.items.map(function (t) {
          var l = LBL[t.status] || [t.status, 'selesai'];
          return '<div class="col-md-6"><div class="kb-card kb-testi"><div class="d-flex justify-content-between gap-2 flex-wrap"><span class="kb-stars">' + '<i class="bi bi-star-fill"></i>'.repeat(t.skor) + '<i class="bi bi-star"></i>'.repeat(5 - t.skor) + '</span><span class="pil ' + l[1] + '">' + esc(l[0]) + (t.contoh == 1 ? ' · contoh' : '') + '</span></div>' +
            '<p>“' + esc(t.komentar) + '”</p><div class="kb-sub">' + esc(t.nama) + (t.poli ? ' · Poli ' + esc(t.poli) : '') + ' · ' + esc(t.tanggal) + '</div>' +
            '<div class="d-flex gap-2">' + (t.status !== 'TAMPIL' ? '<button class="kb-btn sm" data-ts="' + t.id + '" data-st="TAMPIL"><i class="bi bi-eye"></i> Tampilkan</button>' : '') + (t.status !== 'DISEMBUNYIKAN' ? '<button class="kb-btn sm ghost" data-ts="' + t.id + '" data-st="DISEMBUNYIKAN"><i class="bi bi-eye-slash"></i> Sembunyikan</button>' : '') + '</div></div></div>';
        }).join('') + '</div>' : '<div class="kb-card kb-kosong"><i class="bi bi-star"></i>' + (/[?&](q|status|tahun)=[^&]/.test(location.search) ? 'Tidak ada testimoni yang cocok. Ubah kata kunci atau filter.' : 'Belum ada testimoni.') + '</div>';
      }).catch(function (e) { ts.innerHTML = '<div class="kb-alert err">' + esc(e.message) + '</div>'; });
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ts]'); if (!b) return;
      api('testimoni_set', '', { id: Number(b.getAttribute('data-ts')), status: b.getAttribute('data-st') }).then(function () { toast('Tersimpan.'); tsMuat(); }).catch(function (er) { toast(er.message, true); });
    });
    tsMuat();
  }

  /* ---------- lonceng pemberitahuan ---------- */
  var bell = $('kbBell');
  if (bell) {
    var panel = $('bellPanel'), n = $('bellN'), list = $('bellList');
    function muatBel() {
      api('alerts').then(function (d) {
        n.textContent = d.unread > 99 ? '99+' : d.unread; n.classList.toggle('d-none', !d.unread);
        var cn = $('navChatN'); if (cn) { cn.textContent = d.chat_unread; cn.classList.toggle('d-none', !d.chat_unread); }
        function tuju(a) {
          var r = String(a.ref || '');
          if (/^\d+$/.test(r)) return BASE + '/staf/perubahan_detail?id=' + r;
          if (r.indexOf('chat:') === 0) return BASE + '/staf/chat';
          if (r.indexOf('sesi:') === 0) return BASE + '/staf/perawat?sesi=' + r.slice(5);
          if (a.jenis === 'TESTIMONI') return BASE + '/staf/testimoni';
          if (r.indexOf('komplain:') === 0) return BASE + '/staf/komplain?id=' + r.slice(9);
          return '';
        }
        list.innerHTML = d.items.length ? d.items.map(function (a) { var h = tuju(a); return '<' + (h ? 'a href="' + h + '"' : 'div') + ' class="it ' + (a.dibaca ? '' : 'baru') + '" style="display:block;text-decoration:none;color:inherit">' + esc(a.pesan) + '<br><small>' + esc(a.jam) + ' WIB' + (h ? ' · buka' : '') + '</small></' + (h ? 'a' : 'div') + '>'; }).join('') : '<div class="kb-sub p-3">Belum ada pemberitahuan.</div>';
      }).catch(function () { });
    }
    $('bellBtn').addEventListener('click', function (e) { e.stopPropagation(); bukaBel(panel.classList.contains('d-none')); });
    function bukaBel(ya) { panel.classList.toggle('d-none', !ya); $('bellBtn').setAttribute('aria-expanded', ya); }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.classList.contains('d-none')) { bukaBel(false); $('bellBtn').focus(); } });
    document.addEventListener('click', function (e) { if (!bell.contains(e.target)) bukaBel(false); });
    $('bellRead').addEventListener('click', function (e) { e.preventDefault(); api('alerts_read', '', {}).then(muatBel); });
    muatBel(); setInterval(function () { if (!document.hidden) muatBel(); }, 6000);
  }
  /* ---------- lencana pesan antar-unit (semua peran) ---------- */
  var pn = $('navPesanN');
  if (pn && !$('piList')) {
    function muatPesan() { api('pesan_belum').then(function (d) { pn.textContent = d.belum > 99 ? '99+' : d.belum; pn.classList.toggle('d-none', !d.belum); }).catch(function () { }); }
    muatPesan(); setInterval(function () { if (!document.hidden) muatPesan(); }, 15000);
  }
})();
