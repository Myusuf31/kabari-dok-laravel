@extends('layouts.staf', ['title' => 'Kontak RS', 'aktif' => 'kelola_kontak'])

@section('isi')
<div class="staf-h"><div><h1>Kontak RS &amp; Gambar Utama</h1><div class="kb-sub">Tampil di bagian "Hubungi Kami" beranda. Kolom yang dikosongkan disembunyikan dari situs saat produksi.</div></div>
  <a class="kb-btn ghost" href="{{ url('#kontak') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Lihat di situs</a></div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
<form method="post" enctype="multipart/form-data" action="{{ url('staf/kelola_kontak') }}" class="kb-form">
  @csrf
  <div class="row g-3">
    <div class="col-lg-7"><div class="kb-card">
      <h3 class="mb-3">Kontak</h3>
      <div class="mb-3"><label for="ALAMAT">Alamat</label><textarea class="form-control" id="ALAMAT" name="ALAMAT" rows="2" maxlength="300">{{ $nilai['ALAMAT'] }}</textarea></div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6"><label for="TELEPON">Telepon</label><input class="form-control" id="TELEPON" name="TELEPON" value="{{ $nilai['TELEPON'] }}" inputmode="tel"></div>
        <div class="col-sm-6"><label for="WA">WhatsApp admisi</label><input class="form-control" id="WA" name="WA" value="{{ $nilai['WA'] }}" inputmode="tel" placeholder="kosong = tombol WA tidak tampil"></div>
        <div class="col-sm-6"><label for="EMAIL">Email</label><input class="form-control" id="EMAIL" name="EMAIL" value="{{ $nilai['EMAIL'] }}" type="email"></div>
        <div class="col-sm-6"><label for="IGD">Telepon IGD 24 jam</label><input class="form-control" id="IGD" name="IGD" value="{{ $nilai['IGD'] }}" inputmode="tel"></div>
      </div>
      <div class="mb-3"><label for="JAM">Jam layanan admisi &amp; chat</label><input class="form-control" id="JAM" name="JAM" value="{{ $nilai['JAM'] }}" maxlength="120" placeholder="Senin–Sabtu, 07.00–17.00 WIB"></div>
      <div class="mb-3"><label for="PETA_EMBED">Tautan embed peta (Google Maps → Bagikan → Sematkan peta → salin nilai src)</label><input class="form-control" id="PETA_EMBED" name="PETA_EMBED" value="{{ $nilai['PETA_EMBED'] }}" placeholder="https://www.google.com/maps/embed?..."></div>
      <div><label for="PETA_LINK">Tautan "Petunjuk arah"</label><input class="form-control" id="PETA_LINK" name="PETA_LINK" value="{{ $nilai['PETA_LINK'] }}" placeholder="https://maps.app.goo.gl/..."></div>
    </div></div>
    <div class="col-lg-5"><div class="kb-card">
      <h3 class="mb-3">Gambar utama beranda</h3>
      <div class="mb-3" style="border-radius:14px;overflow:hidden;background:#dfe9fb;aspect-ratio:4/3"><img src="{{ $heroAda ?: url('assets/img/health/staff-10.webp') }}" alt="Gambar utama saat ini" style="width:100%;height:100%;object-fit:cover"></div>
      <div class="kb-sub mb-2">{!! $heroAda ? 'Gambar unggahan Anda.' : 'Masih gambar bawaan template. Unggah foto RS Anda (JPG/PNG/WEBP, maks 3 MB, rasio 4:3 paling pas).' !!}</div>
      <input class="form-control" type="file" name="hero" accept="image/jpeg,image/png,image/webp">
      @if ($heroAda)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="hh" name="hapus_hero" value="1"><label class="form-check-label fw-normal" for="hh">Kembali ke gambar bawaan</label></div>@endif
    </div></div>
  </div>
  <div class="mt-3"><button class="kb-btn" type="submit"><i class="bi bi-check2"></i> Simpan</button></div>
</form>
@endsection
