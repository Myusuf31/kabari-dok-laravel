@extends('layouts.staf', ['title' => 'Papan Poli', 'aktif' => 'perawat'])
@use('App\Support\Waktu')

@section('isi')
@if ($s)
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <a class="kb-sub" href="{{ url('staf/perawat') }}"><i class="bi bi-arrow-left"></i> Semua sesi hari ini</a>
  <span class="kb-live" id="opsLive">Memuat…</span>
</div>
<div id="opsBoard" data-mode="perawat" data-sesi="{!! $sid !!}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@else
<div class="staf-h"><div><h1>Papan Poli</h1><div class="kb-sub">Pilih sesi praktik hari ini untuk memanggil antrean.</div></div></div>
<div id="pickSesi" data-dest="perawat" data-tanggal="{{ Waktu::tanggal(Waktu::sekarang()) }}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endif
@endsection
