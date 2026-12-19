@extends('layouts.publik', ['title' => 'Pantau Poli', 'aktif' => 'pantau', 'bodyKelas' => $tv ? 'tv' : ''])

@section('isi')
@include('partials.judul', ['judul' => 'Pantau Poli', 'sub' => 'Nomor yang sedang dilayani, sisa antrean, dan status dokter — diperbarui otomatis.', 'crumbs' => []])
<section class="kb-sec pt-2">
  <div class="container">
    <div class="kb-tools">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <span class="kb-live" id="liveInfo">Memuat…</span>
        @if (!$tv)<a class="kb-sub" href="{{ url('pantau?tv=1') }}"><i class="bi bi-display"></i> Mode layar lobi</a>@endif
      </div>
      <div class="kb-chips mb-2" id="chipsTgl" aria-label="Pilih tanggal"></div>
      <div class="kb-chips" id="chipsPoli" aria-label="Pilih poli"></div>
    </div>
    <div id="board" data-tanggal="{{ $data['tanggal'] }}" aria-live="polite"><div class="kb-card kb-kosong"><i class="bi bi-hourglass"></i>Memuat jadwal…</div></div>
  </div>
</section>
<script type="application/json" id="boardInit">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
