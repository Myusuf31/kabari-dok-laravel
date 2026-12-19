{{-- Kotak kamera untuk wajah.js. Butuh tombol #wjMulai di halaman pemakai. --}}
<div class="kb-wajah" id="wjKotak" data-model="{{ url('assets/vendor/face-api/model') }}">
  <video id="wjVideo" autoplay muted playsinline></video>
  <div class="bingkai" aria-hidden="true"></div>
  <div class="kosong"><i class="bi bi-person-bounding-box"></i></div>
</div>
<div class="kb-wajah-pesan" id="wjPesan" role="status" aria-live="polite">Pastikan wajah terlihat jelas dan cahaya cukup.</div>
