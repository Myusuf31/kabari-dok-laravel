@extends('layouts.publik', ['title' => 'Cek Tiket', 'aktif' => 'tiket'])

@section('isi')
@include('partials.judul', ['judul' => 'Tiket Antrean', 'sub' => '', 'crumbs' => []])
<section class="kb-sec"><div class="container">
  @if ($baru)<div class="kb-alert ok mb-3 mx-auto" style="max-width:520px"><i class="bi bi-check-circle-fill"></i><div><b>Pendaftaran berhasil.</b> Simpan halaman ini atau catat kode booking Anda. Detail juga dikirim lewat WhatsApp.</div></div>@endif
  @if ($lewatJam)<div class="kb-alert warn mb-3 mx-auto" style="max-width:520px"><i class="bi bi-exclamation-triangle-fill"></i><div>Estimasi dilayani melewati jam praktik dokter. Pertimbangkan sesi lain bila perlu.</div></div>@endif
  <article class="kb-card kb-ticket" id="ticket" data-kode="{{ $t['kode'] }}">
    <div class="tophead">
      <small>Nomor antrean</small>
      <div class="label">{{ $t['label'] }}</div>
      <span class="kodebox">{{ $t['kode'] }}</span>
    </div>
    <div class="perf"></div>
    <div class="body">
      <div data-slot="banner"></div>
      <div data-slot="isi"></div>
      <div class="mt-3 d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <span class="kb-live" id="ticketLive">Langsung</span>
        <a class="kb-btn ghost sm" href="{{ url('pantau') }}"><i class="bi bi-broadcast"></i> Pantau Poli</a>
      </div>
    </div>
  </article>
</div></section>
<script type="application/json" id="ticketInit">{!! json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
