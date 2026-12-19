@extends('layouts.staf', ['title' => 'Komplain', 'aktif' => 'komplain'])
@use('App\Services\Komplain')
@use('App\Support\Teks')

@section('isi')
@php
    [$slaTeks, $slaKelas] = Komplain::labelSla($k);
@endphp
<div class="staf-h"><div><a href="{{ url('staf/komplain') }}" class="kb-sub" style="font-size:13px"><i class="bi bi-arrow-left"></i> Semua komplain</a>
  <h1>{{ $k['kode'] }} · {{ Komplain::KATEGORI[$k['kategori']] ?? $k['kategori'] }}{!! $k['contoh'] ? ' <span class="tag">contoh</span>' : '' !!}</h1>
  <div class="kb-sub">{{ Komplain::SUMBER[$k['sumber']] ?? $k['sumber'] }} · masuk {{ $tglJam((int) $k['dibuat']) }} WIB{!! $k['poli'] ? ' · Poli ' . e($k['poli']) : '' !!}</div></div>
  <span class="pil {!! $slaKelas !!}"><i class="bi bi-stopwatch"></i>{{ $slaTeks }}</span></div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3"><i class="bi bi-x-octagon-fill"></i><div>{{ $galat }}</div></div>@endif
<div class="row g-3">
  <div class="col-lg-7">
    <div class="kb-card mb-3">
      <div class="d-flex justify-content-between flex-wrap gap-2 mb-2"><b style="color:var(--heading-color)">{{ $k['nama'] }}</b>
        <span class="kb-sub">{!! $k['skor'] ? str_repeat('★', (int) $k['skor']) . str_repeat('☆', 5 - (int) $k['skor']) . ' · ' : '' !!}{!! $k['kontak'] ? 'WA ' . e(Teks::samarkanWa($k['kontak'])) : 'tanpa nomor kontak' !!}</span></div>
      <blockquote class="kp-isi">“{!! nl2br(e($k['isi'])) !!}”</blockquote>
      @if ($k['resolusi'])<div class="kb-alert ok mt-2"><i class="bi bi-check2-circle"></i><div><b>Penyelesaian:</b> {!! nl2br(e($k['resolusi'])) !!}</div></div>@endif
    </div>
    <div class="kb-card"><b style="color:var(--heading-color)">Riwayat tindak lanjut</b>
      <ul class="kp-log mt-2">@foreach ($log as $l)<li><span>{{ $tglJam((int) $l['dibuat']) }}</span><b>{{ ['DIBUAT' => 'Tiket dibuat', 'STATUS' => 'Status', 'PIC' => 'Penanggung jawab', 'UNIT' => 'Unit', 'KATEGORI' => 'Kategori', 'PRIORITAS' => 'Prioritas', 'CATATAN' => 'Catatan', 'RESOLUSI' => 'Penyelesaian', 'WA_PASIEN' => 'WA ke pasien'][$l['aksi']] ?? $l['aksi'] }}</b>
        {!! $l['catatan'] ? '<div>' . nl2br(e($l['catatan'])) . '</div>' : '' !!}<small>{{ $l['oleh'] }}</small></li>@endforeach</ul></div>
  </div>
  <div class="col-lg-5"><div class="kb-card">
    <b style="color:var(--heading-color)">Tindak lanjut</b>
    <form method="post" class="kb-form mt-2">@csrf<input type="hidden" name="aksi" value="ubah">
      <div class="row g-2">
        <div class="col-6"><label>Status</label><select class="form-select" name="status">{!! $pilihan(Komplain::STATUS, $k['status']) !!}</select></div>
        <div class="col-6"><label>Prioritas</label><select class="form-select" name="prioritas">{!! $pilihan(['TINGGI' => 'Tinggi (4 jam)', 'SEDANG' => 'Sedang (24 jam)', 'RENDAH' => 'Rendah (72 jam)'], $k['prioritas']) !!}</select></div>
        <div class="col-6"><label>Penanggung jawab</label><input class="form-control" name="pic" value="{{ $k['pic'] ?? '' }}" maxlength="80" placeholder="{{ $u['nama'] }}"></div>
        <div class="col-6"><label>Unit terkait</label><select class="form-select" name="unit"><option value="">-</option>{!! $pilihan(array_combine(Komplain::UNIT, Komplain::UNIT), $k['unit']) !!}</select></div>
        <div class="col-12"><label>Kategori</label><select class="form-select" name="kategori">{!! $pilihan(Komplain::KATEGORI, $k['kategori']) !!}</select></div>
        <div class="col-12"><label>Catatan internal</label><textarea class="form-control" name="catatan" rows="2" maxlength="1000" placeholder="mis. pasien sudah ditelepon, menunggu klarifikasi unit"></textarea></div>
        @if ($k['kontak'])<div class="col-12"><label>Kirim tanggapan ke pasien (WA) <span class="kb-sub">opsional</span></label>
          <textarea class="form-control" name="pesan_wa" rows="2" maxlength="1000" placeholder="Bapak/Ibu {{ $k['nama'] }}, terima kasih atas masukannya. Kami mohon maaf…"></textarea>
          <div class="kb-sub" style="font-size:12px">Gunakan bahasa santun, tanpa menyalahkan pasien/petugas dan tanpa membuka informasi medis (KODERSI).</div></div>@endif
        <div class="col-12"><label>Ringkasan penyelesaian <span class="kb-sub">wajib saat status Selesai</span></label><textarea class="form-control" name="resolusi" rows="2" maxlength="2000">{{ $k['resolusi'] ?? '' }}</textarea></div>
      </div>
      <button class="kb-btn mt-3 w-100"><i class="bi bi-save"></i> Simpan tindak lanjut</button>
    </form>
  </div></div>
</div>
@endsection
