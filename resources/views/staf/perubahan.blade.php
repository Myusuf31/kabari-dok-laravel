@extends('layouts.staf', ['title' => 'Perubahan Jadwal', 'aktif' => 'perubahan'])

@section('isi')
<div class="staf-h">
  <div><h1>Perubahan Jadwal</h1><div class="kb-sub">Setiap dokter terlambat atau batal tercatat di sini: berapa pasien terdampak, berapa yang sudah membalas, dan siapa yang perlu ditelepon.</div></div>
  <span class="kb-live" id="evLive">Memuat…</span>
</div>
<div id="evList"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endsection
