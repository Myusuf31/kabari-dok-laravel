/* KABARI-DOK — login & pendaftaran wajah dokter. Wajah diolah di browser; yang dikirim hanya 3 x 128 angka ciri, bukan foto. */
(function () {
  'use strict';
  function $(id) { return document.getElementById(id); }
  var kotak = $('wjKotak'), video = $('wjVideo'), pesan = $('wjPesan'), tombol = $('wjMulai');
  if (!kotak || !tombol) return;
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  var daftar = $('wjDaftar'), masuk = $('wjMasuk'), aliran = null, siap = null;
  var BATAS_DETIK = 25;

  function kabar(t, jenis) { if (pesan.textContent !== t) pesan.textContent = t; pesan.className = 'kb-wajah-pesan' + (jenis ? ' ' + jenis : ''); }
  function tunda(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function galat(t) { var e = new Error(t); e.ramah = true; return e; }

  function muatModel() {
    if (!window.faceapi) return Promise.reject(galat('Pengenal wajah belum termuat. Tunggu sebentar, lalu coba lagi.'));
    var m = kotak.getAttribute('data-model'), n = window.faceapi.nets;
    siap = siap || Promise.all([n.tinyFaceDetector.loadFromUri(m), n.faceLandmark68Net.loadFromUri(m), n.faceRecognitionNet.loadFromUri(m)]).then(async function () {
      /* pemanasan: hitungan pertama di perangkat lambat bisa puluhan detik, jadi dikerjakan sejak halaman dibuka */
      var c = document.createElement('canvas'); c.width = c.height = 160; c.getContext('2d').fillRect(0, 0, 160, 160);
      await window.faceapi.detectAllFaces(c, new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320 }));
      await n.faceLandmark68Net.detectLandmarks(c);
      await n.faceRecognitionNet.computeFaceDescriptor(c);
    })
      .catch(function (e) { siap = null; throw e; });
    return siap;
  }
  function bukaKamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return Promise.reject(galat('Kamera hanya bisa dipakai lewat https:// atau localhost. Gunakan nama pengguna dan kata sandi.'));
    return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false }).then(function (s) {
      aliran = s; video.srcObject = s; kotak.classList.add('nyala');
      return video.play();
    }, function (e) {
      throw galat(e.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera di browser, lalu coba lagi.' : e.name === 'NotFoundError' ? 'Kamera tidak ditemukan di perangkat ini.' : 'Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera.');
    });
  }
  function tutupKamera() { if (aliran) aliran.getTracks().forEach(function (t) { t.stop(); }); aliran = null; video.srcObject = null; kotak.classList.remove('nyala'); }

  function deteksi(denganCiri) {
    var t = window.faceapi.detectAllFaces(video, new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 })).withFaceLandmarks();
    return denganCiri ? t.withFaceDescriptors() : t;
  }
  /* 0,5 = menghadap depan; lebih besar = menoleh ke kiri orangnya; lebih kecil = ke kanan */
  function arah(h) { var p = h.landmarks.positions; return (p[30].x - p[0].x) / ((p[16].x - p[0].x) || 1); }
  function depan(h) { var a = arah(h); return a > 0.38 && a < 0.62; }

  /* Ambil potongan gambar sampai cek(hasil) bernilai benar; berhenti bila waktu habis */
  async function tunggu(denganCiri, petunjuk, cek) {
    var akhir = Date.now() + BATAS_DETIK * 1000;
    kabar(petunjuk);
    while (Date.now() < akhir) {
      if (!aliran) throw galat('Dihentikan.');
      var h = await deteksi(denganCiri);
      if (!h.length) kabar('Wajah belum terlihat. Dekatkan wajah ke dalam bingkai.');
      else if (h.length > 1) kabar('Terlihat lebih dari satu wajah. Pastikan hanya Anda di depan kamera.');
      else if (h[0].detection.box.width < video.videoWidth * 0.18) kabar('Dekatkan wajah sedikit lagi.');
      else { kabar(petunjuk); if (cek(h[0])) return; }
      await tunda(60);
    }
    throw galat('Waktu habis. Pastikan cahaya cukup, lalu coba lagi.');
  }

  async function potret() {
    kabar('Menyiapkan pengenal wajah… Pertama kali bisa sampai 30 detik.');
    await muatModel();
    kabar('Membuka kamera…');
    await bukaKamera();
    var ciri = [];
    await tunggu(true, 'Lihat lurus ke kamera…', function (h) { if (depan(h)) ciri.push(Array.from(h.descriptor)); return ciri.length >= 2; });
    var kiri = Math.random() < 0.5;          // gerakan acak: foto diam tidak lolos
    await tunggu(false, 'Bagus. Sekarang tengok ke ' + (kiri ? 'KIRI' : 'KANAN') + ' Anda perlahan.', function (h) { var a = arah(h); return kiri ? a > 0.66 : a < 0.34; });
    await tunggu(true, 'Terakhir, lihat lurus lagi ke kamera.', function (h) {
      if (!depan(h)) return false;
      var c = Array.from(h.descriptor);
      if (window.faceapi.euclideanDistance(c, ciri[0]) > 0.5) throw galat('Wajah berubah di tengah pemeriksaan. Ulangi dari awal.');
      ciri.push(c); return true;
    });
    return ciri;
  }
  function kirim(url, isi) {
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(isi) }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (r.status === 419) throw galat('Halaman terlalu lama terbuka. Muat ulang halaman ini.');
        if (!r.ok) throw galat(j.error || 'Server tidak menjawab. Coba lagi.');
        return j;
      });
    });
  }

  tombol.addEventListener('click', async function () {
    if (daftar && !$('wjSetuju').checked) { kabar('Centang persetujuan terlebih dahulu.', 'err'); return; }
    tombol.disabled = true;
    try {
      var ciri = await potret();
      tutupKamera();
      kabar(daftar ? 'Menyimpan…' : 'Mencocokkan wajah…');
      var j = await kirim((daftar || masuk).getAttribute('data-kirim'), daftar ? { ciri: ciri, setuju: true } : { ciri: ciri });
      kabar(daftar ? 'Wajah tersimpan.' : 'Selamat datang, ' + j.nama + '.', 'ok');
      setTimeout(function () { if (daftar) location.reload(); else location.href = j.tujuan; }, 900);
    } catch (e) {
      tutupKamera(); tombol.disabled = false;
      if (!e.ramah && window.console) console.error(e);
      kabar(e.ramah ? e.message : 'Pengenal wajah gagal dijalankan. Coba lagi atau gunakan kata sandi.', 'err');
    }
  });
  window.addEventListener('load', function () { setTimeout(function () { muatModel().catch(function () { /* dicoba lagi saat tombol ditekan */ }); }, 300); });
  window.addEventListener('pagehide', tutupKamera);
})();
