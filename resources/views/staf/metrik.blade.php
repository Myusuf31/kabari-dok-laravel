@extends('layouts.staf', ['title' => 'Metrik', 'aktif' => 'metrik'])
@use('App\Support\Kueri')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h">
  <div><h1>Metrik</h1><div class="kb-sub">Kedisiplinan praktik dan kabar perubahan jadwal, {{ $periode->label }}.</div></div>
  <form method="get" class="st-periode">@include('partials.periode')</form>
</div>
<div id="mtPeriode" data-q="{{ $periode->query() }}"></div>
@if (in_array($u['role'], ['ADMIN', 'HUMAS'], true))
<section id="mutu">
  <div id="muContoh"></div>
  <div class="row g-3 mb-3" id="muKpi"><div class="col-12"><div class="kb-card kb-kosong">Memuat metrik…</div></div></div>
  <div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="kb-card gr-kartu h-100" id="muHasil"></div></div>
    <div class="col-lg-8"><div class="kb-card gr-kartu h-100" id="muTren"></div></div>
  </div>
  <div class="kb-card gr-kartu mb-3">
    <div class="hm-kepala"><h2>Kinerja per <span id="muJudul">dokter</span></h2>
      <div class="st-seg" role="group" aria-label="Tampilkan menurut"><button type="button" data-mu-mode="dokter" aria-pressed="true">Dokter</button><button type="button" data-mu-mode="poli" aria-pressed="false">Poli</button></div></div>
    <div class="st-alatbar">
      <div class="st-cari"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="muQ" maxlength="80" autocomplete="off" placeholder="Cari nama dokter atau poli" aria-label="Cari nama dokter atau poli"></div>
      <label class="st-pilih" id="muPoliL"><span>Poli</span><select id="muPoli"><option value="">Semua poli</option></select></label>
      <label class="st-pilih"><span>Kondisi</span><select id="muKondisi"><option value="">Semua</option><option value="perhatian">Perlu perhatian</option><option value="baik">Baik</option></select></label>
      <label class="st-pilih"><span>Urutkan</span><select id="muUrut"><option value="rendah">Perlu perhatian dulu</option><option value="tinggi">Paling tepat waktu</option><option value="telat">Paling sering terlambat</option><option value="nama">Nama A-Z</option></select></label>
    </div>
    <div class="kb-tbl-wrap" id="muTabel"></div>
  </div>
</section>
@endif
<h2 class="st-bagian">Kabar perubahan jadwal ke pasien</h2>
<p class="kb-live mb-3" id="mtLive">Memuat…</p>
<div id="mtKartu" class="row g-3 mb-3"></div>
<section class="kb-card gr-kartu mb-3"><div class="hm-kepala"><h2>Daftar perubahan jadwal</h2></div><div id="mtEvents"></div></section>
<section class="kb-card gr-kartu mb-3"><div class="hm-kepala"><h2>Jejak audit</h2>
  <div class="st-cari"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="auQ" maxlength="80" autocomplete="off" placeholder="Cari pelaku, aksi, atau objek" aria-label="Cari jejak audit"></div></div>
  <div id="mtAudit"></div></section>
@if ($u['role'] === 'ADMIN')
<h2 class="st-bagian">Ekspor FHIR R4 <span>(bukti kesiapan SATUSEHAT, belum dikirim)</span></h2>
<div class="kb-card mb-4"><div class="d-flex gap-2 flex-wrap">
  @php
    $hari = Waktu::tanggal(Waktu::sekarang());
@endphp
@foreach ([['Practitioner/1', 'Practitioner'], ['Schedule?date=' . $hari, 'Schedule'], ['Slot?date=' . $hari, 'Slot'], ['Appointment/' . (string) Kueri::nilai('SELECT kode FROM kunjungan ORDER BY id LIMIT 1'), 'Appointment'], ['Patient/1', 'Patient'], ['Coverage/' . (string) Kueri::nilai("SELECT kode FROM kunjungan WHERE jenis_bayar = 'BPJS' ORDER BY id LIMIT 1"), 'Coverage (BPJS)']] as [$p, $l])
    <a class="kb-btn sm ghost" target="_blank" rel="noopener" href="{{ url('api/fhir?r=' . $p) }}"><i class="bi bi-braces"></i> {{ $l }}</a>
  @endforeach</div></div>
@endif
@push('skrip')
@if (in_array($u['role'], ['ADMIN', 'HUMAS'], true))
<script src="{{ url('assets/js/mutu.js') }}?v=5"></script>
@endif
@endpush
@endsection
