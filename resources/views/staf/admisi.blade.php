@extends('layouts.staf', ['title' => 'Ringkasan Admisi', 'aktif' => 'admisi'])

@section('isi')
{{-- pengingat singkat: dokter hari ini yang belum konfirmasi (detail & tindakan ada di panel Konfirmasi Dokter) --}}
@if ((int) $kd['belum'] > 0)
<a class="kb-alert {!! (int) $kd['macet'] ? 'err' : 'warn' !!} mb-3 text-decoration-none" href="{{ url('staf/konfirmasi') }}">
  <i class="bi {!! (int) $kd['macet'] ? 'bi-telephone-fill' : 'bi-hourglass-split' !!}"></i>
  <div><b>{{ (int) $kd['belum'] }} dokter hari ini belum konfirmasi</b>{!! (int) $kd['macet'] ? ', ' . (int) $kd['macet'] . ' di antaranya perlu ditelepon' : '' !!}. Buka panel Konfirmasi Dokter <i class="bi bi-arrow-right"></i></div>
</a>
@endif
<div class="staf-h">
  <div><h1>Ringkasan Praktik</h1><div class="kb-sub">Semua klinik · ubah status dokter, pantau antrean, daftarkan pasien loket.</div></div>
  <a class="kb-btn" href="{{ url('staf/walkin') }}"><i class="bi bi-person-plus"></i> Pendaftaran Walk-in</a>
</div>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
  <div class="kb-chips" id="admTgl"></div>
  <span class="kb-live" id="admLive">Memuat…</span>
</div>
<div class="kb-sum" id="admSum"></div>
<div id="admBoard" data-tanggal="{{ $tgl }}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endsection
