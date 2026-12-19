@extends('layouts.publik', ['title' => 'Cek Tiket', 'aktif' => 'tiket'])

@section('isi')
@include('partials.judul', ['judul' => 'Cek Tiket', 'sub' => 'Masukkan kode booking dan nomor WhatsApp yang Anda daftarkan.', 'crumbs' => []])
<section class="kb-sec"><div class="container" style="max-width:520px">
  <form class="kb-card kb-form" method="post" action="{{ url('tiket') }}">
    @csrf
    @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
    <div class="mb-3"><label for="kode">Kode booking</label>
      <input class="form-control text-uppercase" id="kode" name="kode" maxlength="8" autocomplete="off" placeholder="mis. K7Q2MX" required style="letter-spacing:.15em"></div>
    <div class="mb-4"><label for="no_wa">Nomor WhatsApp</label>
      <input class="form-control" id="no_wa" name="no_wa" inputmode="tel" placeholder="08xxxxxxxxxx" required></div>
    <button class="kb-btn w-100" type="submit"><i class="bi bi-search"></i> Lihat tiket</button>
  </form>
</div></section>
@endsection
