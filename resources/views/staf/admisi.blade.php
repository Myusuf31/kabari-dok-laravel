@extends('layouts.staf', ['title' => 'Ringkasan Admisi', 'aktif' => 'admisi'])

@section('isi')
{{-- pengingat singkat: dokter hari ini yang belum konfirmasi (detail & tindakan ada di panel Konfirmasi Dokter) --}}
@if ((int) $kd['belum'] > 0)
<a class="kb-alert {!! (int) $kd['macet'] ? 'err' : 'warn' !!} mb-3 text-decoration-none" href="{{ url('staf/konfirmasi') }}">
  <i class="bi {!! (int) $kd['macet'] ? 'bi-telephone-fill' : 'bi-hourglass-split' !!}"></i>
  <div><b>{{ (int) $kd['belum'] }} dokter hari ini belum konfirmasi</b>{!! (int) $kd['macet'] ? ', ' . (int) $kd['macet'] . ' di antaranya perlu ditelepon' : '' !!}. <u>Buka Konfirmasi Dokter</u></div>
</a>
@endif
<div class="staf-h">
  <div><h1>Ringkasan Praktik</h1><div class="kb-sub">Ubah status dokter, pantau antrean, dan daftarkan pasien loket.</div></div>
  <a class="kb-btn" href="{{ url('staf/walkin') }}">Daftarkan pasien walk-in</a>
</div>
<div class="st-alat">
  <div class="kb-chips" id="admTgl" role="group" aria-label="Pilih tanggal"></div>
  <label class="st-saring" for="admPoli">Klinik <select id="admPoli"><option value="">Semua klinik</option></select></label>
</div>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div id="admSum"></div>
  <span class="kb-live" id="admLive">Memuat jadwal…</span>
</div>
<div id="admBoard" data-tanggal="{{ $tgl }}"><div class="kb-card kb-kosong mt-3">Memuat jadwal praktik…</div></div>
@endsection
