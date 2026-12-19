// Formulir pendaftaran: pilih pasien lama/baru, cek nomor RM + tanggal lahir, dan ubah nomor WA.
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var lama = $('psLama'), baru = $('psBaru'), rm = $('no_rm'), lahir = $('tgl_lahir_lama'), hasil = $('hasilRm'), btn = $('btnCekRm'),
      wa = $('no_wa'), kartu = $('kartuTersimpan'), base = document.querySelector('form.kb-form').getAttribute('action').replace(/\/daftar$/, '');
  var data = null, urutan = 0;                 // data = hasil cek pasien lama yang cocok
  var waTerbuka = wa.value.trim() !== '', kartuLain = $('no_bpjs').value !== '';

  function tampil(el, ya) { el.classList.toggle('d-none', !ya); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function baris(k, v) { return v ? '<div><span>' + k + '</span><b>' + esc(v) + '</b></div>' : ''; }

  function atur() {
    var siap = baru.checked || (lama.checked && data);
    var punyaWa = lama.checked && data && data.wa, punyaKartu = lama.checked && data && data.kartu;
    tampil($('bagianLama'), lama.checked);
    tampil($('bagianBaru'), baru.checked);
    tampil($('fotoRm'), !data);           // sudah ketemu: petunjuk disembunyikan, muncul lagi bila nomor RM diubah
    if ($('dummyRm')) tampil($('dummyRm'), !data);
    tampil($('bagianWa'), siap);
    tampil($('bagianAkhir'), siap);
    tampil($('waTersimpan'), punyaWa && !waTerbuka);
    tampil($('waIsi'), !punyaWa || waTerbuka);
    tampil($('btnBatalWa'), punyaWa && waTerbuka);
    tampil(kartu, punyaKartu && !kartuLain);
    tampil($('isiBpjs'), !punyaKartu || kartuLain);
    if (data) { $('waTersimpan').querySelector('[data-wa]').textContent = data.wa || ''; kartu.querySelector('[data-kartu]').textContent = data.kartu || ''; }
  }
  function pilihBayar(bpjs) { var r = $(bpjs ? 'jbBpjs' : 'jbUmum'); r.checked = true; r.dispatchEvent(new Event('change')); }
  function kosongkan() { data = null; urutan++; hasil.innerHTML = ''; btn.disabled = false; atur(); }
  function galat(p) { hasil.innerHTML = '<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>' + esc(p) + '</div></div>'; }

  function cek(pulihkan) {                     // pulihkan = halaman dimuat ulang setelah galat: pilihan bayar pengguna jangan ditimpa
    if (!rm.value) { galat('Isi nomor rekam medis.'); rm.focus(); return; }
    if (!lahir.value) { galat('Isi tanggal lahir pasien.'); lahir.focus(); return; }
    kosongkan();
    var ini = urutan;
    btn.disabled = true;
    hasil.innerHTML = '<div class="kb-sub mb-3"><span class="spinner-border spinner-border-sm"></span> Memeriksa data rekam medis…</div>';
    fetch(base + '/api/pasien_lama', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ no_rm: rm.value, tgl_lahir: lahir.value }) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'Terjadi kesalahan.'); return j; }); })
      .then(function (j) {
        if (ini !== urutan) return;
        data = j; rm.value = j.no_rm;
        hasil.innerHTML = '<div class="kb-peserta mb-3"><div class="kb-peserta-h"><i class="bi bi-check-circle-fill"></i><b>Data pasien ditemukan</b></div><div class="kb-peserta-b">' +
          baris('Nama', j.nama) + baris('No. RM', j.no_rm) + baris('Jenis kelamin', j.jk) + '</div>' +
          '<div class="kb-peserta-f kb-sub">Sebagian nama disamarkan untuk menjaga kerahasiaan. Bukan data Anda? Periksa kembali nomor RM.</div></div>';
        if (!pulihkan) { wa.value = ''; waTerbuka = false; $('no_bpjs').value = ''; kartuLain = false; pilihBayar(j.bpjs); }
        atur();
      })
      .catch(function (e) { if (ini === urutan) galat(e.message || 'Tidak terhubung. Coba lagi.'); })
      .then(function () { if (ini === urutan) btn.disabled = false; });
  }

  lama.addEventListener('change', atur);
  baru.addEventListener('change', atur);
  rm.addEventListener('input', function () { rm.value = rm.value.replace(/\D/g, ''); kosongkan(); });
  lahir.addEventListener('input', kosongkan);
  btn.addEventListener('click', function () { cek(false); });
  [rm, lahir].forEach(function (el) { el.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cek(false); } }); });
  $('btnUbahWa').addEventListener('click', function () { waTerbuka = true; atur(); wa.focus(); });
  $('btnBatalWa').addEventListener('click', function () { wa.value = ''; waTerbuka = false; atur(); });
  kartu.querySelector('[data-kartu-lain]').addEventListener('click', function () { kartuLain = true; atur(); $('no_bpjs').focus(); });
  document.querySelectorAll('[data-rm]').forEach(function (b) {
    b.addEventListener('click', function () { rm.value = b.getAttribute('data-rm'); lahir.value = b.getAttribute('data-lahir'); cek(false); });
  });

  atur();
  if (lama.checked && rm.value && lahir.value) cek(true);
})();
