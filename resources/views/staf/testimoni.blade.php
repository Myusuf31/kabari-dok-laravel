@extends('layouts.staf', ['title' => 'Testimoni', 'aktif' => 'testimoni'])

@section('isi')
<div class="staf-h"><div><h1>Testimoni Pasien</h1><div class="kb-sub">Testimoni baru menunggu ditinjau. Hanya yang berstatus <b>Tampil</b> terlihat di beranda.</div></div></div>
<div id="tsList"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endsection
