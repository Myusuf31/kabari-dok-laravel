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
  <span class="kb-live" id="admLive">Memuat jadwal…</span>
</div>
<div class="gr-baris">
  <section class="kb-card gr-kartu"><h2>Pasien per klinik</h2><div id="grPasien"><p class="gr-kosong">Memuat data pasien…</p></div></section>
  <section class="kb-card gr-kartu"><h2>Kesiapan dokter</h2><div id="grDokter"><p class="gr-kosong">Memuat status dokter…</p></div></section>
  <section class="kb-card gr-kartu"><h2>Pasien per hari</h2><div id="grTren"><p class="gr-kosong">Memuat grafik…</p></div></section>
</div>
<div class="st-saring-b"><label class="st-saring" for="admPoli">Klinik <select id="admPoli"><option value="">Semua klinik</option></select></label></div>
<div id="admBoard" data-tanggal="{{ $tgl }}"><div class="kb-card kb-kosong mt-3">Memuat jadwal praktik…</div></div>
@endsection
