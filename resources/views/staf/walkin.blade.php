@extends('layouts.staf', ['title' => 'Walk-in', 'aktif' => 'walkin'])
@use('App\Services\Bpjs')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h"><div><h1>Pendaftaran Walk-in</h1><div class="kb-sub">Pasien di loket masuk ke antrean yang sama dengan pendaftar online (urut waktu daftar). Nomor WA dan persetujuan wajib.</div></div></div>
<div class="row g-3"><div class="col-lg-6">
  <form class="kb-card kb-form" method="post" action="{{ url('staf/walkin') }}">
    @csrf
    @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
    <div class="mb-3"><label for="sesi">Dokter &amp; sesi</label>
      <select class="form-control" id="sesi" name="sesi" required>
        <option value="">Pilih dokter dan sesi</option>
        @foreach ($opsi as $o)
          <option value="{{ (int) $o['id'] }}"{!! $isi['sesi'] === (int) $o['id'] ? ' selected' : '' !!}>{{ ($o['tanggal'] === $today ? 'Hari ini' : Waktu::pendek($o['tanggal'])) . ' · ' . $o['jam_mulai'] . '–' . $o['jam_selesai'] . ' · ' . $o['dokter'] . ' (' . $o['poli'] . ') · antre ' . $o['sisa'] }}</option>
        @endforeach
      </select></div>
    <div class="mb-3"><label for="nama">Nama pasien</label><input class="form-control" id="nama" name="nama" value="{{ $isi['nama'] }}" required maxlength="100" autocomplete="off"></div>
    <div class="mb-3"><label for="no_wa">Nomor WhatsApp aktif</label><input class="form-control" id="no_wa" name="no_wa" value="{{ $isi['noWa'] }}" inputmode="tel" placeholder="08xxxxxxxxxx" required maxlength="20" autocomplete="off"></div>
    @include('partials.jenis-bayar', ['jenis' => (request()->post('jenis_bayar') ?? 'UMUM') === 'BPJS' && $galat ? 'BPJS' : 'UMUM', 'noBpjs' => $galat ? (string) (request()->post('no_bpjs') ?? '') : ''])
    <div class="form-check mb-4"><input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" required>
      <label class="form-check-label fw-normal" for="consent">Pasien menyetujui menerima pemberitahuan jadwal dan antrean lewat WhatsApp.</label></div>
    <button class="kb-btn w-100" type="submit"><i class="bi bi-person-plus"></i> Daftarkan</button>
  </form></div>
  @if ($hasil)
@php
    $k = $hasil['kunjungan'];
@endphp
  <div class="col-lg-6"><div class="kb-card kb-ticket" style="margin:0">
    <div class="tophead"><small>Berhasil didaftarkan · loket</small><div class="label">{{ $k['label'] }}</div><span class="kodebox">{{ $k['kode'] }}</span></div>
    <div class="body">
      <div class="rowi"><span>Dokter</span><b>{{ $hasil['sesi']['dokter'] }}</b></div>
      <div class="rowi"><span>Klinik</span><b>{{ $hasil['sesi']['poli'] }}</b></div>
      <div class="rowi"><span>Jadwal</span><b>{{ Waktu::indo($hasil['sesi']['tanggal']) }}<br>{{ $hasil['sesi']['jam_mulai'] }}–{{ $hasil['sesi']['jam_selesai'] }} WIB</b></div>
      <div class="rowi"><span>Jenis pasien</span><b>{!! $k['jenis_bayar'] === 'BPJS' ? 'BPJS Kesehatan<br><small>' . e(Bpjs::samarkan($k['no_bpjs'])) . ' · hasil simulasi</small>' : 'Umum' !!}</b></div>
      <div class="rowi"><span>Perkiraan dilayani</span><b>±{{ Waktu::jam((int) $k['estimasi']) }} WIB</b></div>
      @if ($hasil['warning'])<div class="kb-alert warn mt-2"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $hasil['warning'] }}</div></div>@endif
      <div class="kb-sub mt-3">Detail dikirim ke WhatsApp pasien. Beri tahu pasien kode booking di atas.</div>
    </div></div></div>
  @endif
</div>
@endsection
