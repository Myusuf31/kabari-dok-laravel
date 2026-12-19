@extends('layouts.staf', ['title' => 'Konfirmasi Dokter', 'aktif' => 'konfirmasi'])

@section('isi')
<div class="staf-h">
  <div><h1>Konfirmasi Dokter</h1><div class="kb-sub">Sistem mengirim WA konfirmasi otomatis (24 jam sebelum praktik dan pagi pukul 06.00). Admisi cukup menangani dokter yang belum menjawab.</div></div>
  <button class="kb-btn" id="kdKirimSemua" type="button"><i class="bi bi-whatsapp"></i> Kirim ke yang belum dikirimi</button>
</div>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
  <div class="kb-chips" id="kdTgl"></div>
  <span class="kb-live" id="kdLive">Memuat…</span>
</div>
<div class="kd-progres kb-card mb-3" id="kdProgres"></div>
<div class="mb-1"><b style="color:var(--heading-color)">Per poli</b> <span class="kb-sub" style="font-size:13px">· klik untuk menampilkan satu poli saja</span></div>
<div class="kd-polis mb-3" id="kdPoli"></div>
<div id="kdList"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@push('skrip')
<script src="{{ url('assets/js/konfirmasi.js') }}?v=3"></script>
@endpush
@endsection
