@extends('layouts.staf', ['title' => 'Dashboard Dokter', 'aktif' => 'dokter'])
@use('App\Support\Kueri')
@use('App\Support\Waktu')

@section('isi')
@include('partials.cuti-dokter')
@if ($s)
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <a class="kb-sub" href="{{ url('staf/dokter?sesi=0') }}"><i class="bi bi-arrow-left"></i> Sesi lain</a>
  <span class="kb-live" id="opsLive">Memuat…</span>
</div>
<div id="opsBoard" data-mode="dokter" data-sesi="{!! $sid !!}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@else
@php
    $hariIni = Waktu::tanggal(Waktu::sekarang());
    $u = auth()->user();
    // dokter tanpa praktik hari ini melihat hari praktik terdekat (mis. membuka tautan dari WA konfirmasi H-1)
    $tgl = $u->role === 'DOKTER' ? (Kueri::nilai('SELECT MIN(tanggal) FROM sesi WHERE dokter_id = ? AND tanggal >= ?', [$u->dokter_id, $hariIni]) ?? $hariIni) : $hariIni;
@endphp
<div class="staf-h"><div><h1>Dashboard Dokter</h1><div class="kb-sub">{{ $tgl === $hariIni ? 'Pilih sesi praktik hari ini.' : 'Tidak ada praktik hari ini. Menampilkan jadwal terdekat: ' . Waktu::indo($tgl) . '.' }}</div></div></div>
<div id="pickSesi" data-dest="dokter" data-tanggal="{{ $tgl }}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endif
@endsection
