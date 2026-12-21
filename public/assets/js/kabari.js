/* KABARI-DOK — jam, Pantau Poli (polling), papan mini beranda, tiket realtime */
(function () {
  'use strict';
  var BASE = document.body.getAttribute('data-base') || '';
  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function p2(n) { return (n < 10 ? '0' : '') + n; }
  function api(path) { return fetch(BASE + '/api/' + path, { cache: 'no-store' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); }
  function poll(fn, ms) {
    fn();
    var t = setInterval(function () { if (!document.hidden) fn(); }, ms);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) fn(); });
    return t;
  }

  /* ---------- jam di topbar (mengikuti jam server/jam demo) ---------- */
  var clk = document.getElementById('kbClock');
  if (clk) {
    var base = Number(clk.getAttribute('data-now')), t0 = Date.now();
    setInterval(function () {
      var d = new Date(base + (Date.now() - t0) + 7 * 3600e3);
      clk.querySelector('span').textContent = HARI[d.getUTCDay()] + ', ' + d.getUTCDate() + ' ' + BLN[d.getUTCMonth()] + ' ' + d.getUTCFullYear() + ' · ' + p2(d.getUTCHours()) + ':' + p2(d.getUTCMinutes()) + ' WIB';
    }, 15000);
  }

  /* ---------- kartu sesi (dipakai Pantau Poli) ---------- */
  var ikon = { ok: 'bi-check-circle-fill', telat: 'bi-hourglass-split', batal: 'bi-x-octagon-fill', jalan: 'bi-broadcast', selesai: 'bi-flag-fill' };
  function nowBox(s) {
    if (s.status === 'BATAL') return '<div><small>Praktik dibatalkan</small><div class="big">Cek WhatsApp Anda</div></div>';
    if (s.status === 'SELESAI') return '<div><small>Praktik</small><div class="big">Sudah selesai</div></div>';
    if (s.sedang) return '<div><small>Sedang dilayani</small><div class="big" data-sedang="' + esc(s.sedang) + '">' + esc(s.sedang) + '</div></div><i class="bi bi-person-check fs-2 text-primary"></i>';
    if (s.status === 'TERLAMBAT') return '<div><small>Terlambat ±' + s.delay + ' menit</small><div class="big">Mulai ±' + esc(s.mulai_efektif) + '</div></div><i class="bi bi-hourglass-split fs-2"></i>';
    return '<div><small>Mulai praktik</small><div class="big">' + esc(s.mulai_efektif) + '</div></div><i class="bi bi-clock fs-2 text-secondary"></i>';
  }
  function kartu(s) {
    var persen = s.terdaftar ? Math.round(s.dilayani / s.terdaftar * 100) : 0;
    var aksi = s.bisa_daftar
      ? '<a class="kb-btn sm" href="' + BASE + '/daftar?sesi=' + s.id + '">Daftar <i class="bi bi-arrow-right"></i></a>'
      : s.daftar_loket ? '<span class="kb-sub">Online ditutup, daftar di loket</span>'
      : '<span class="kb-sub">' + (s.status === 'BATAL' ? 'Tidak menerima pendaftaran' : s.status === 'SELESAI' ? 'Praktik selesai' : 'Pendaftaran ditutup') + '</span>';
    return '<div class="col-12 col-md-6 col-xl-4"><article class="kb-card kb-sesi ' + s.kelas + '">' +
      '<div class="top"><div><div class="dok">' + esc(s.dokter) + '</div><div class="kb-sub"><i class="bi bi-clock"></i> ' + esc(s.jam_mulai) + '–' + esc(s.jam_selesai) + ' WIB</div></div>' +
      '<span class="pil ' + s.kelas + '"><i class="bi ' + ikon[s.kelas] + '"></i>' + esc(s.label) + '</span></div>' +
      '<div class="kb-now">' + nowBox(s) + '</div>' +
      '<div><div class="kb-bar" aria-hidden="true"><i style="width:' + persen + '%"></i></div></div>' +
      '<div class="kb-stats"><div><b>' + s.terdaftar + '</b><span>Terdaftar</span></div><div><b>' + s.dilayani + '</b><span>Dilayani</span></div><div><b>' + s.sisa + '</b><span>Antre</span></div></div>' +
      '<div class="kb-foot"><span>' + (s.perkiraan_selesai && s.status !== 'BATAL' && s.status !== 'SELESAI' ? 'Perkiraan selesai ±' + esc(s.perkiraan_selesai) : '&nbsp;') + '</span>' + aksi + '</div>' +
      '</article></div>';
  }

  /* ---------- halaman Pantau Poli ---------- */
  var board = document.getElementById('board');
  if (board) {
    var st = { tanggal: board.getAttribute('data-tanggal'), poli: 0, prev: {}, data: null };
    var chipsPoli = document.getElementById('chipsPoli'), chipsTgl = document.getElementById('chipsTgl'), live = document.getElementById('liveInfo');

    function render() {
      var d = st.data; if (!d) return;
      // chip poli (dibangun dari data)
      var polis = {}; d.sesi.forEach(function (s) { polis[s.poli_id] = s.poli; });
      var ch = '<button class="kb-chip' + (st.poli === 0 ? ' on' : '') + '" data-poli="0">Semua poli</button>';
      Object.keys(polis).forEach(function (id) { ch += '<button class="kb-chip' + (st.poli === Number(id) ? ' on' : '') + '" data-poli="' + id + '">' + esc(polis[id]) + '</button>'; });
      chipsPoli.innerHTML = ch;
      // chip tanggal
      var tg = '';
      d.hari.forEach(function (x) { tg += '<button class="kb-chip' + (x.tanggal === st.tanggal ? ' on' : '') + '" data-tgl="' + x.tanggal + '">' + esc(x.label) + '</button>'; });
      chipsTgl.innerHTML = tg;

      var list = d.sesi.filter(function (s) { return st.poli === 0 || s.poli_id === st.poli; });
      if (!list.length) { board.innerHTML = '<div class="kb-card kb-kosong"><i class="bi bi-calendar-x"></i>Tidak ada jadwal praktik pada tanggal ini.</div>'; return; }
      var html = '', cur = null;
      list.forEach(function (s) {
        if (s.poli_id !== cur) { if (cur !== null) html += '</div>'; cur = s.poli_id; html += '<div class="kb-poli-h"><span class="kode">' + esc(s.poli_kode) + '</span>Poli ' + esc(s.poli) + '</div><div class="row g-3">'; }
        html += kartu(s);
      });
      board.innerHTML = html + '</div>';
      // sorot nomor yang baru berganti
      board.querySelectorAll('[data-sedang]').forEach(function (el) {
        var id = el.closest('article') ? el.closest('article').querySelector('.dok').textContent : '';
        if (st.prev[id] && st.prev[id] !== el.getAttribute('data-sedang')) el.classList.add('ping');
      });
      st.prev = {};
      board.querySelectorAll('article').forEach(function (a) { var b = a.querySelector('[data-sedang]'); st.prev[a.querySelector('.dok').textContent] = b ? b.getAttribute('data-sedang') : ''; });
    }
    function muat() {
      api('board?tanggal=' + st.tanggal).then(function (d) {
        st.data = d; render();
        live.className = 'kb-live'; live.textContent = 'Langsung · diperbarui ' + d.jam + ' WIB';
      }).catch(function () { live.className = 'kb-live putus'; live.textContent = 'Terputus — mencoba lagi…'; });
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('.kb-chip'); if (!b) return;
      if (b.hasAttribute('data-poli')) { st.poli = Number(b.getAttribute('data-poli')); render(); }
      if (b.hasAttribute('data-tgl')) { st.tanggal = b.getAttribute('data-tgl'); st.prev = {}; muat(); }
    });
    var awal = document.getElementById('boardInit');
    if (awal) { try { st.data = JSON.parse(awal.textContent); render(); live.textContent = 'Langsung · diperbarui ' + st.data.jam + ' WIB'; } catch (e) { } }
    poll(muat, 5000);
  }

  /* ---------- papan mini di beranda ---------- */
  var mini = document.getElementById('miniBoard');
  if (mini) {
    poll(function () {
      api('board').then(function (d) {
        var aktif = d.sesi.filter(function (s) { return s.status !== 'SELESAI'; });
        if (!aktif.length && d.hari[1]) return api('board?tanggal=' + d.hari[1].tanggal).then(function (b) { b.besok = true; return b; });
        return d;
      }).then(function (d) {
        var aktif = d.sesi.filter(function (s) { return s.status !== 'SELESAI'; }).slice(0, 5);
        var tl = document.getElementById('miniLive'); if (tl) tl.textContent = d.besok ? 'Besok · ' + d.label : 'Langsung';
        if (!aktif.length) { mini.innerHTML = '<div class="kb-kosong" style="padding:24px">Belum ada praktik terjadwal.</div>'; return; }
        mini.innerHTML = aktif.map(function (s) {
          var no = s.status === 'BATAL' ? '<span class="no mati" style="font-size:1rem">Batal</span>' : s.sedang ? '<span class="no">' + esc(s.sedang) + '</span>' : '<span class="no mati">' + esc(s.mulai_efektif) + '</span>';
          return '<a class="row-s text-decoration-none" href="' + BASE + '/pantau">' + no + '<span class="nm"><b>' + esc(s.dokter) + '</b><small>Poli ' + esc(s.poli) + ' · ' + s.sisa + ' antre</small></span><span class="pil ' + s.kelas + '">' + esc(s.label) + '</span></a>';
        }).join('');
      }).catch(function () { });
    }, 6000);
  }

  /* ---------- tiket pasien ---------- */
  var tk = document.getElementById('ticket');
  if (tk) {
    var kode = tk.getAttribute('data-kode');
    var tl = document.getElementById('ticketLive');
    function tiket(t) {
      var s = t.sesi, ban = '';
      if (s.status === 'BATAL') ban = '<div class="kb-alert err mb-3"><i class="bi bi-x-octagon-fill"></i><div><b>Praktik dokter dibatalkan.</b><br>Anda akan menerima pesan WhatsApp untuk memilih jadwal pengganti.</div></div>';
      else if (s.status === 'TERLAMBAT') ban = '<div class="kb-alert warn mb-3"><i class="bi bi-hourglass-split"></i><div><b>Dokter terlambat ±' + s.delay + ' menit.</b><br>Perkiraan Anda dilayani sudah diperbarui di bawah.</div></div>';
      else if (t.status === 'SELESAI') ban = '<div class="kb-alert ok mb-3"><i class="bi bi-check-circle-fill"></i><div>Kunjungan Anda sudah selesai. Terima kasih.<br><a href="' + BASE + '/testimoni?kode=' + encodeURIComponent(kode) + '"><b>Tulis testimoni</b></a></div></div>';
      else if (t.status === 'DILAYANI') ban = '<div class="kb-alert ok mb-3"><i class="bi bi-megaphone-fill"></i><div><b>Giliran Anda!</b> Silakan menuju ruang poli.</div></div>';
      else if (t.status === 'BATAL' || t.status === 'DIJADWAL_ULANG') ban = '<div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Tiket ini sudah ' + (t.status === 'BATAL' ? 'dibatalkan' : 'dijadwalkan ulang') + '.</div></div>';
      var depan = (t.status === 'TERDAFTAR') ? (t.di_depan === 0 ? 'Anda berikutnya' : t.di_depan + ' pasien') : '—';
      // jawaban atas perubahan jadwal: tombol sama dengan di WhatsApp
      if (t.pilihan && t.pilihan.length) {
        ban += '<div class="kb-alert info mb-3"><i class="bi bi-chat-dots-fill"></i><div><b>Mohon pilih salah satu:</b><div class="d-flex flex-wrap gap-2 mt-2">' + t.pilihan.map(function (p) {
          return '<button type="button" class="kb-btn sm ' + (p.id === 'BATAL' ? 'ghost' : '') + '" data-pilih="' + esc(p.id) + '">' + esc(p.label) + '</button>';
        }).join('') + '</div></div></div>';
      } else if (t.status === 'TERDAFTAR' && t.respons === 'TETAP_DATANG') ban += '<div class="kb-alert ok mb-3"><i class="bi bi-check-circle-fill"></i><div>Anda memilih <b>tetap datang</b>. Sampai jumpa di jam yang diperkirakan.</div></div>';
      if (t.link_jadwal) ban += '<div class="kb-alert warn mb-3"><i class="bi bi-calendar2-week"></i><div><b>Pilih jadwal pengganti</b><br><a class="kb-btn sm mt-2" href="' + esc(t.link_jadwal) + '">Pilih jadwal baru</a></div></div>';
      if (t.kode_baru) ban += '<div class="kb-alert ok mb-3"><i class="bi bi-arrow-repeat"></i><div>Jadwal Anda sudah dipindah. <a href="' + BASE + '/tiket?kode=' + encodeURIComponent(t.kode_baru) + '"><b>Lihat tiket baru (' + esc(t.kode_baru) + ')</b></a></div></div>';
      tk.querySelector('[data-slot="banner"]').innerHTML = ban;
      tk.querySelector('[data-slot="isi"]').innerHTML =
        '<div class="rowi"><span>Status tiket</span><b>' + esc(t.label_status) + '</b></div>' +
        '<div class="rowi"><span>Perkiraan dilayani</span><b>' + (t.estimasi && t.status === 'TERDAFTAR' ? '±' + esc(t.estimasi) + ' WIB' : '—') + '</b></div>' +
        '<div class="rowi"><span>Sedang dilayani</span><b>' + esc(s.sedang || '—') + '</b></div>' +
        '<div class="rowi"><span>Antrean di depan Anda</span><b>' + esc(depan) + '</b></div>' +
        '<div class="rowi"><span>Dokter</span><b>' + esc(s.dokter) + '</b></div>' +
        '<div class="rowi"><span>Poli</span><b>' + esc(s.poli) + '</b></div>' +
        '<div class="rowi"><span>Jadwal praktik</span><b>' + esc(t.tanggal_label) + '<br>' + esc(s.jam_mulai) + '–' + esc(s.jam_selesai) + ' WIB</b></div>' +
        '<div class="rowi"><span>Pasien</span><b>' + esc(t.nama) + '</b></div>' +
        '<div class="rowi"><span>Jenis pasien</span><b>' + (t.jenis_bayar === 'BPJS' ? 'BPJS Kesehatan<br><small style="font-weight:400">' + esc(t.bpjs_kartu || '') + (t.bpjs_simulasi ? ' · hasil simulasi' : '') + '</small>' : 'Umum') + '</b></div>';
    }
    tk.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pilih]'); if (!b) return;
      if (b.getAttribute('data-pilih') === 'BATAL' && !confirm('Batalkan kunjungan ini?')) return;
      b.disabled = true;
      fetch(BASE + '/api/respons', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ kode: kode, pilihan: b.getAttribute('data-pilih') }) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
        .then(tiket).catch(function (er) { alert(er.message); b.disabled = false; });
    });
    var awalT = document.getElementById('ticketInit');
    if (awalT) { try { tiket(JSON.parse(awalT.textContent)); } catch (e) { } }
    poll(function () {
      api('ticket?kode=' + encodeURIComponent(kode)).then(function (t) { tiket(t); tl.className = 'kb-live'; tl.textContent = 'Langsung · diperbarui ' + t.jam + ' WIB'; })
        .catch(function () { tl.className = 'kb-live putus'; tl.textContent = 'Terputus — mencoba lagi…'; });
    }, 5000);
  }
  /* ---------- Cari Dokter Spesialis (saring di browser) ---------- */
  var cari = document.getElementById('cariDokter');
  if (cari) {
    var kartuD = [].slice.call(cari.querySelectorAll('[data-dok]'));
    var qT = document.getElementById('cariTeks'), qP = document.getElementById('cariPoli'), lebih = document.getElementById('cariLebih'), kosong = document.getElementById('cariKosong');
    var BATAS = Number(cari.getAttribute('data-limit')) || 9, buka = false;
    if (cari.getAttribute('data-poli-awal')) qP.value = cari.getAttribute('data-poli-awal');
    function saring() {
      var t = qT.value.trim().toLowerCase(), p = qP.value, aktif = !!(t || p), cocok = 0, tampil = 0;
      kartuD.forEach(function (c) {
        var ok = (!t || c.getAttribute('data-cari').indexOf(t) > -1) && (!p || c.getAttribute('data-poli') === p);
        if (ok) cocok++;
        var show = ok && (aktif || buka || cocok <= BATAS);
        if (show) tampil++;
        c.classList.toggle('d-none', !show);
      });
      kosong.classList.toggle('d-none', cocok > 0);
      var sisa = cocok - tampil;
      lebih.classList.toggle('d-none', sisa <= 0);
      lebih.textContent = 'Tampilkan semua dokter (' + cocok + ')';
    }
    qT.addEventListener('input', saring); qP.addEventListener('change', saring);
    document.getElementById('cariTombol').addEventListener('click', function () { buka = true; saring(); var l = document.getElementById('cariDaftar'); if (l) l.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
    lebih.addEventListener('click', function () { buka = true; saring(); });
    saring();
  }
})();
