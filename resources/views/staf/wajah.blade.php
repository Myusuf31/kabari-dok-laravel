@extends('layouts.staf', ['title' => 'Login Wajah', 'aktif' => 'wajah'])

@section('isi')
<div class="staf-h"><div><h1>Login Wajah</h1><div class="kb-sub">{{ $d['nama'] }}</div></div></div>
@include('partials.flash')
<div class="row g-3">
  <div class="col-lg-6"><div class="kb-card kb-form" id="wjDaftar" data-kirim="{{ url('staf/wajah' . ($sendiri ? '' : '?dokter=' . $d['id'])) }}">
    <h3 class="mb-2">{{ $ada ? 'Ganti data wajah' : 'Daftarkan wajah' }}</h3>
    @include('partials.kamera-wajah')
    <div class="form-check my-3"><input class="form-check-input" type="checkbox" id="wjSetuju"><label class="form-check-label fw-normal" for="wjSetuju">{{ $sendiri ? 'Saya setuju' : 'Dokter yang bersangkutan hadir dan setuju' }} ciri wajah disimpan untuk masuk ke sistem ini. Bisa dihapus kapan saja.</label></div>
    <button class="kb-btn w-100" type="button" id="wjMulai"><i class="bi bi-camera"></i> Mulai daftarkan</button>
  </div></div>
  <div class="col-lg-6"><div class="kb-card">
    <div class="mb-2"><span class="pil {{ $ada ? 'ok' : 'telat' }}">{{ $ada ? 'Wajah sudah terdaftar' : 'Belum terdaftar' }}</span></div>
    <ul class="kb-sub mb-3" style="padding-left:1.1rem;display:grid;gap:6px">
      <li>Foto <b>tidak disimpan</b>. Yang disimpan hanya deretan angka ciri wajah, dalam keadaan terenkripsi.</li>
      <li>Satu wajah hanya untuk satu dokter.</li>
      <li>Nama pengguna dan kata sandi tetap bisa dipakai sebagai cadangan.</li>
      <li>Alamat masuk dokter: <b style="word-break:break-all">{{ url('masuk-dokter') }}</b></li>
    </ul>
    @if ($ada)<form method="post" action="{{ url('staf/wajah/hapus' . ($sendiri ? '' : '?dokter=' . $d['id'])) }}" onsubmit="return confirm('Hapus data wajah ini? Login wajah tidak bisa dipakai sampai didaftarkan lagi.')">@csrf<button class="kb-btn sm ghost"><i class="bi bi-trash"></i> Hapus data wajah</button></form>@endif
  </div></div>
</div>
@push('skrip')
<script src="{{ url('assets/js/wajah.js') }}?v=2"></script>
<script src="{{ url('assets/vendor/face-api/face-api.js') }}" defer></script>
@endpush
@endsection
