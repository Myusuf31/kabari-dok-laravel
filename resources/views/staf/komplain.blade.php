@extends('layouts.staf', ['title' => 'Komplain', 'aktif' => 'komplain'])
@use('App\Services\Komplain')

@section('isi')
<div class="staf-h"><div><h1>Komplain Pasien</h1><div class="kb-sub">Keluhan ditangani di dalam rumah sakit lebih dulu (cepat, tercatat, dan ada penanggung jawab) sebelum menjadi komplain terbuka di ruang publik.</div></div>
  <button class="kb-btn" type="button" data-bs-toggle="collapse" data-bs-target="#kpBaru"><i class="bi bi-plus-lg"></i> Catat komplain</button></div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3"><i class="bi bi-x-octagon-fill"></i><div>{{ $galat }}</div></div>@endif
<div class="collapse{!! $galat ? ' show' : '' !!} mb-3" id="kpBaru"><div class="kb-card">
  <b style="color:var(--heading-color)">Catat komplain yang masuk lewat loket, telepon, WA, atau media sosial</b>
  <form method="post" class="row g-2 mt-1 kb-form">@csrf<input type="hidden" name="aksi" value="baru">
    <div class="col-md-3"><label>Sumber</label><select class="form-select" name="sumber">{!! $pilihan(array_diff_key(Komplain::SUMBER, ['TESTIMONI' => 1, 'CHAT' => 1]), 'LANGSUNG') !!}</select></div>
    <div class="col-md-3"><label>Nama pelapor</label><input class="form-control" name="nama" maxlength="80" placeholder="boleh dikosongkan"></div>
    <div class="col-md-3"><label>No. WA (opsional)</label><input class="form-control" name="kontak" inputmode="tel" maxlength="20"></div>
    <div class="col-md-3"><label>Poli terkait</label><select class="form-select" name="poli"><option value="">-</option>@foreach ($poliList as $p)<option>{{ $p }}</option>@endforeach</select></div>
    <div class="col-md-8"><label>Isi keluhan</label><textarea class="form-control" name="isi" rows="2" maxlength="2000" required></textarea></div>
    <div class="col-md-2"><label>Kategori</label><select class="form-select" name="kategori"><option value="">Otomatis</option>{!! $pilihan(Komplain::KATEGORI, null) !!}</select></div>
    <div class="col-md-2"><label>Prioritas</label><select class="form-select" name="prioritas">{!! $pilihan(['TINGGI' => 'Tinggi', 'SEDANG' => 'Sedang', 'RENDAH' => 'Rendah'], 'SEDANG') !!}</select></div>
    <div class="col-12"><button class="kb-btn"><i class="bi bi-save"></i> Simpan tiket</button></div>
  </form></div></div>
<div class="kb-sum" style="grid-template-columns:repeat(3,1fr)"><div class="kb-card"><b>{{ (int) $n['baru'] }}</b><span>Baru, belum ditanggapi</span></div><div class="kb-card"><b>{{ (int) $n['tangani'] }}</b><span>Sedang ditangani</span></div>
  <div class="kb-card"><b style="color:{!! (int) $n['lewat'] ? 'var(--kb-batal)' : 'inherit' !!}">{{ (int) $n['lewat'] }}</b><span>Lewat batas tanggap</span></div></div>
<form method="get" class="st-alatbar"><input type="hidden" name="f" value="{{ $f }}">
  <div class="st-cari"><i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" value="{{ $q }}" maxlength="80" autocomplete="off" placeholder="Cari tiket, nama pasien, poli, atau isi keluhan" aria-label="Cari komplain"></div>
  <label class="st-pilih"><span>Kategori</span><select name="kategori" data-periode><option value="">Semua kategori</option>{!! $pilihan(Komplain::KATEGORI, $kat) !!}</select></label>
  @include('partials.periode', ['semua' => true])
  <button class="kb-btn">Cari</button>
</form>
@php
    $saring = $q !== '' || $kat !== '' || $periode->tahun;
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><div class="kb-chips">@foreach (['terbuka' => 'Terbuka', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $kk => $ll)<a class="kb-chip{!! $f === $kk ? ' on' : '' !!}" href="?{{ http_build_query(array_filter(['f' => $kk, 'q' => $q, 'kategori' => $kat])) . ($periode->query() ? '&' . $periode->query() : '') }}">{!! $ll !!}</a>@endforeach</div>
  <span class="kb-sub">{{ count($list) }} tiket, {{ $periode->tahun ? $periode->label : 'semua waktu' }}@if ($saring) · <a href="?f={{ $f }}">Hapus filter</a>@endif</span></div>
<div class="kb-card" style="padding:8px"><table class="kb-tbl"><thead><tr><th>Tiket</th><th>Keluhan</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Batas</th></tr></thead><tbody>
  @foreach ($list as $k)
@php
    [$slaTeks, $slaKelas] = Komplain::labelSla($k);
@endphp
    <tr><td data-l="Tiket"><div><a href="?id={{ (int) $k['id'] }}"><b>{{ $k['kode'] }}</b></a><br><span class="kb-sub" style="font-size:12px">{{ Komplain::SUMBER[$k['sumber']] ?? '' }}{!! $k['contoh'] ? ' · contoh' : '' !!}</span></div></td>
      <td data-l="Keluhan" style="font-size:13.5px"><div><a href="?id={{ (int) $k['id'] }}" style="color:inherit">{{ mb_substr($k['isi'], 0, 90) }}{!! mb_strlen($k['isi']) > 90 ? '…' : '' !!}</a><br><span class="kb-sub" style="font-size:12px">{{ $k['nama'] }}{!! $k['poli'] ? ' · ' . e($k['poli']) : '' !!} · {{ $tglJam((int) $k['dibuat']) }}</span></div></td>
      <td data-l="Kategori"><span class="tag">{{ Komplain::KATEGORI[$k['kategori']] ?? $k['kategori'] }}</span></td>
      <td data-l="Prioritas"><span class="pil {!! ['TINGGI' => 'batal', 'SEDANG' => 'telat', 'RENDAH' => 'selesai'][$k['prioritas']] ?? '' !!}">{{ ucfirst(strtolower($k['prioritas'])) }}</span></td>
      <td data-l="Status"><div>{{ Komplain::STATUS[$k['status']] }}{!! $k['pic'] ? '<br><span class="kb-sub" style="font-size:12px">' . e($k['pic']) . '</span>' : '' !!}</div></td>
      <td data-l="Batas"><span class="pil {!! $slaKelas !!}">{{ $slaTeks }}</span></td></tr>
  @endforeach
  @if (!$list)<tr><td colspan="6" class="kb-sub">{{ $saring ? 'Tidak ada tiket yang cocok. Ubah kata kunci atau periode.' : 'Tidak ada komplain pada daftar ini.' }}</td></tr>@endif
</tbody></table></div>
@endsection
