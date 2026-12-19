@extends('layouts.staf', ['title' => 'Detail Perubahan', 'aktif' => 'perubahan'])

@section('isi')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <a class="kb-sub" href="{{ url('staf/perubahan') }}"><i class="bi bi-arrow-left"></i> Semua perubahan</a>
  <span class="kb-live" id="evLive">Memuat…</span>
</div>
<div id="evDetail" data-id="{!! $id !!}" data-bisa="{!! in_array($u['role'], ['ADMISI', 'ADMIN'], true) ? 1 : 0 !!}"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat…</div></div>
@endsection
