@extends('layouts.staf', ['title' => 'Akun Saya', 'aktif' => 'akun'])
@use('App\Services\Akses')

@section('isi')
<div class="staf-h"><div><h1>Akun Saya</h1><div class="kb-sub">{{ $u['nama'] }} · {{ Akses::NAMA_PERAN[$u['role']] ?? $u['role'] }} · {{ $u['username'] }}</div></div></div>
@include('partials.flash')
<form method="post" action="{{ url('staf/akun') }}" class="kb-card kb-form" style="max-width:480px">
  @csrf
  <h3 class="mb-3">Ganti kata sandi</h3>
  @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
  <div class="mb-3"><label for="lama">Kata sandi saat ini</label><input class="form-control" id="lama" name="lama" type="password" autocomplete="current-password" required></div>
  <div class="mb-3"><label for="baru">Kata sandi baru (min. 8 karakter)</label><input class="form-control" id="baru" name="baru" type="password" autocomplete="new-password" minlength="8" required></div>
  <div class="mb-4"><label for="ulang">Ulangi kata sandi baru</label><input class="form-control" id="ulang" name="ulang" type="password" autocomplete="new-password" required></div>
  <button class="kb-btn w-100" type="submit"><i class="bi bi-shield-lock"></i> Simpan kata sandi</button>
</form>
@endsection
