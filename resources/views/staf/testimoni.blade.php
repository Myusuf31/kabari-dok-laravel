@extends('layouts.staf', ['title' => 'Testimoni', 'aktif' => 'testimoni'])

@section('isi')
<div class="staf-h"><div><h1>Testimoni Pasien</h1><div class="kb-sub">Testimoni baru menunggu ditinjau. Hanya yang berstatus <b>Tampil</b> terlihat di beranda.</div></div></div>
<form method="get" class="st-alatbar">
  <div class="st-cari"><i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" value="{{ $q }}" maxlength="80" autocomplete="off" placeholder="Cari nama pasien, poli, atau isi testimoni" aria-label="Cari testimoni"></div>
  <label class="st-pilih"><span>Status</span><select name="status" data-periode>@foreach (['' => 'Semua status', 'MENUNGGU' => 'Menunggu ditinjau', 'TAMPIL' => 'Tampil', 'DISEMBUNYIKAN' => 'Disembunyikan'] as $k => $v)<option value="{{ $k }}"@selected($status === $k)>{{ $v }}</option>@endforeach</select></label>
  @include('partials.periode', ['semua' => true])
  <button class="kb-btn">Cari</button>
</form>
<div id="tsList" data-q="{{ http_build_query(array_filter(['q' => $q, 'status' => $status])) . '&' . $periode->query() }}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endsection
