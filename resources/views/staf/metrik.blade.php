@extends('layouts.staf', ['title' => 'Metrik', 'aktif' => 'metrik'])
@use('App\Support\Kueri')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h">
  <div><h1>Metrik &amp; Indikator Keberhasilan</h1><div class="kb-sub">Dihitung dari semua perubahan jadwal yang tercatat di sistem.</div></div>
  <span class="kb-live" id="mtLive">Memuat…</span>
</div>
@if (in_array($u['role'], ['ADMIN', 'HUMAS'], true))
<section class="mutu mb-4" id="mutu">
  <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-2">
    <div><h2 class="kb-sec-title mb-0" style="font-size:1.25rem">Indikator Mutu Dokter &amp; Poli</h2>
      <div class="kb-sub" style="font-size:13px">Ketepatan waktu mulai praktik, kepatuhan konfirmasi, dan pembatalan · <span id="muPeriode">-</span></div></div>
    <div class="kb-chips" id="muHari"><button class="kb-chip" data-mu-hari="7">7 hari</button><button class="kb-chip on" data-mu-hari="30">30 hari</button><button class="kb-chip" data-mu-hari="60">60 hari</button></div>
  </div>
  <div id="muContoh"></div>
  <div class="row g-3 mb-3" id="muKpi"></div>
  <div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="kb-card gr-kartu h-100" id="muHasil"></div></div>
    <div class="col-lg-8"><div class="kb-card gr-kartu h-100" id="muTren"></div></div>
    <div class="col-12"><div class="kb-card" id="muAnalisa"></div></div>
  </div>
  <div class="kb-card mb-3" style="padding:12px 8px 8px">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-2 mb-1">
      <b style="color:var(--heading-color)">Per dokter <span class="kb-sub" style="font-weight:400;font-size:13px">· diurutkan dari yang paling perlu perhatian</span></b>
      <label class="kb-sub" style="font-size:13px;cursor:pointer"><input type="checkbox" id="muPerhatian"> Hanya yang perlu perhatian</label>
    </div>
    <div class="kb-tbl-wrap" id="muDokter"></div>
  </div>
  <div class="kb-card mb-3" style="padding:12px 8px 8px">
    <div class="px-2 mb-1"><b style="color:var(--heading-color)">Per poli <span class="kb-sub" style="font-weight:400;font-size:13px">· peringkat dari yang paling tepat waktu</span></b></div>
    <div class="kb-tbl-wrap" id="muPoli"></div>
  </div>
</section>
<h2 class="kb-sec-title mt-4 mb-2" style="font-size:1.2rem">Kabar perubahan jadwal ke pasien</h2>
@endif
<div id="mtKartu" class="row g-3 mb-3"></div>
<h2 class="kb-sec-title mt-4 mb-2" style="font-size:1.2rem">Per perubahan jadwal</h2>
<div id="mtEvents" class="mb-4"></div>
@if ($u['role'] === 'ADMIN')
<h2 class="kb-sec-title mt-4 mb-2" style="font-size:1.2rem">Ekspor FHIR R4 <span class="kb-sub" style="font-size:.8rem">(bukti kesiapan SATUSEHAT, belum dikirim)</span></h2>
<div class="kb-card mb-4"><div class="d-flex gap-2 flex-wrap">
  @php
    $hari = Waktu::tanggal(Waktu::sekarang());
@endphp
@foreach ([['Practitioner/1', 'Practitioner'], ['Schedule?date=' . $hari, 'Schedule'], ['Slot?date=' . $hari, 'Slot'], ['Appointment/' . (string) Kueri::nilai('SELECT kode FROM kunjungan ORDER BY id LIMIT 1'), 'Appointment'], ['Patient/1', 'Patient'], ['Coverage/' . (string) Kueri::nilai("SELECT kode FROM kunjungan WHERE jenis_bayar = 'BPJS' ORDER BY id LIMIT 1"), 'Coverage (BPJS)']] as [$p, $l])
    <a class="kb-btn sm ghost" target="_blank" rel="noopener" href="{{ url('api/fhir?r=' . $p) }}"><i class="bi bi-braces"></i> {{ $l }}</a>
  @endforeach</div></div>
@endif
<h2 class="kb-sec-title mt-4 mb-2" style="font-size:1.2rem">Jejak audit terbaru</h2>
<div id="mtAudit"></div>
@push('skrip')
@if (in_array($u['role'], ['ADMIN', 'HUMAS'], true))
<script src="{{ url('assets/js/mutu.js') }}?v=4"></script>
@endif
@endpush
@endsection
