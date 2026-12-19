@extends('layouts.publik', ['title' => 'Pilih Jadwal Pengganti', 'aktif' => 'tiket'])
@use('App\Services\Antrean')
@use('App\Support\Waktu')

@section('isi')
@include('partials.judul', ['judul' => 'Pilih Jadwal Pengganti', 'sub' => 'Pilih sesi praktik baru. Nomor antrean dan perkiraan jam dilayani langsung Anda terima.', 'crumbs' => []])
<section class="kb-sec"><div class="container" style="max-width:760px">
@if (!empty($fatal))
  <div class="kb-card kb-kosong"><i class="bi bi-link-45deg"></i>{{ $fatal }}<br><a class="kb-btn mt-3" href="{{ url('tiket') }}">Cek tiket</a></div>
@elseif ($hasil)
@php
    $kb = $hasil['kunjungan'];
    $sb = $hasil['sesi'];
@endphp
  <div class="kb-alert ok mb-3"><i class="bi bi-check-circle-fill"></i><div><b>Jadwal baru tercatat.</b> Rincian juga dikirim ke WhatsApp Anda.</div></div>
  <article class="kb-card kb-ticket"><div class="tophead"><small>Nomor antrean baru</small><div class="label">{{ $kb['label'] }}</div><span class="kodebox">{{ $kb['kode'] }}</span></div>
    <div class="body">
      <div class="rowi"><span>Dokter</span><b>{{ $sb['dokter'] }}</b></div>
      <div class="rowi"><span>Klinik</span><b>{{ $sb['poli'] }}</b></div>
      <div class="rowi"><span>Jadwal</span><b>{{ Waktu::indo($sb['tanggal']) }}<br>{{ $sb['jam_mulai'] }}–{{ $sb['jam_selesai'] }} WIB</b></div>
      <div class="rowi"><span>Perkiraan dilayani</span><b>±{{ Waktu::jam((int) $kb['estimasi']) }} WIB</b></div>
      <div class="mt-3"><a class="kb-btn w-100" href="{{ url('tiket?kode=' . $kb['kode']) }}"><i class="bi bi-ticket-perforated"></i> Lihat tiket</a></div>
    </div></article>
@else
  <div class="kb-card mb-3">
    <div class="kb-sub mb-1">Jadwal Anda sebelumnya</div>
    <b style="color:var(--heading-color)">{{ $lama['dokter'] }}</b> · Poli {{ $lama['poli'] }}<br>
    <span class="kb-sub">{{ Waktu::indo($lama['tanggal']) }}, {{ $lama['jam_mulai'] }} WIB · antrean {{ $k['label'] }}</span>
    <div class="mt-2"><span class="pil {!! $lama['status'] === 'BATAL' ? 'batal' : 'telat' !!}">{{ Antrean::LABEL_STATUS[$lama['status']] }}</span></div>
  </div>
  @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
  <h2 class="kb-sec-title mb-3">Pilih sesi pengganti</h2>
  <div class="d-flex flex-column gap-3">
    @if (!$opsi)<div class="kb-card kb-kosong"><i class="bi bi-calendar-x"></i>Belum ada sesi pengganti yang tersedia. Silakan hubungi admisi.<br><a class="kb-btn ghost mt-3" href="#" data-buka-chat>Chat dengan admisi</a></div>@endif
    @foreach ($opsi as $o)
@php
    [$y, $m, $dd] = explode('-', $o['tanggal']);
@endphp
      <form class="kb-card kb-day" method="post" action="{{ url('reschedule') }}">
        @csrf<input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="sesi" value="{{ (int) $o['id'] }}">
        <div class="tgl"><small>{{ Waktu::HARI[Waktu::hariKe($o['tanggal'])] }}</small>{{ (int) $dd }}<small>{{ Waktu::BULAN[(int) $m - 1] }}</small></div>
        <div class="info"><b style="color:var(--heading-color)">{{ $o['dokter'] }}</b>{!! $o['dokter_sama'] ? ' <span class="pil ok" style="margin-left:6px">Dokter yang sama</span>' : '' !!}<br>
          <span class="kb-sub">{{ $o['jam_mulai'] }}–{{ $o['jam_selesai'] }} WIB · {{ (int) $o['sisa'] }} antre · jika pilih sekarang ±{{ $o['estimasi_daftar'] }} WIB</span></div>
        <button class="kb-btn sm" type="submit">Pilih</button>
      </form>
    @endforeach
  </div>
@endif
</div></section>
@endsection
