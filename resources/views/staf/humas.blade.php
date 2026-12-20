@extends('layouts.staf', ['title' => 'Dashboard Humas', 'aktif' => 'humas'])

@section('isi')
<div class="staf-h"><div><h1>Dashboard Humas &amp; Marketing</h1><div class="kb-sub">Kepuasan pasien dan penanganan keluhan, agar keluhan selesai di dalam RS sebelum menjadi komplain terbuka di ruang publik.</div></div>
  <div class="kb-chips">@foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari'] as $h => $l)<a class="kb-chip{!! $d['hari'] === $h ? ' on' : '' !!}" href="?hari={!! $h !!}">{!! $l !!}</a>@endforeach</div></div>
@if ($d['ada_contoh'])<div class="kb-alert warn mb-3" style="font-size:13px"><i class="bi bi-info-circle-fill"></i><div>Sebagian tiket komplain dan testimoni adalah <b>data contoh</b> untuk demo (diberi label "contoh"); data nyata dari pasien ikut dihitung.</div></div>@endif

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="kb-card h-100"><div class="kb-sub" style="font-size:13px">Rata-rata penilaian</div><div class="mu-big">{!! $fmt($d['rata']) !!} <small>/ 5 ★</small></div><div class="kb-sub" style="font-size:12.5px">{!! $d['ulasan'] !!} ulasan · {!! $fmt($d['persen_puas'], '%') !!} puas (4–5★)</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100"><div class="kb-sub" style="font-size:13px">Komplain terbuka</div><div class="mu-big" style="{!! $d['lewat_batas'] ? 'color:var(--kb-batal)' : '' !!}">{!! $d['terbuka'] !!}</div><div class="kb-sub" style="font-size:12.5px">{!! $d['lewat_batas'] !!} lewat batas tanggap · {!! $d['komplain'] !!} masuk periode ini</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100"><div class="kb-sub" style="font-size:13px">Ditanggapi tepat waktu</div><div class="mu-big">{!! $fmt($d['persen_tepat_waktu'], '%') !!}</div><div class="kb-sub" style="font-size:12.5px">median tanggap pertama {{ $tanggap }}</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100"><div class="kb-sub" style="font-size:13px">Komplain selesai</div><div class="mu-big">{!! $d['selesai'] !!}</div><div class="kb-sub" style="font-size:12.5px">median tuntas {!! $d['median_tuntas_jam'] === null ? '-' : $d['median_tuntas_jam'] . ' jam' !!} · {!! $d['moderasi'] !!} testimoni menunggu ditinjau</div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7"><div class="kb-card h-100">
    <div class="d-flex justify-content-between align-items-center mb-2"><b style="color:var(--heading-color)">Komplain perlu ditindaklanjuti</b><a class="kb-btn ghost sm" href="{{ url('staf/komplain') }}">Semua komplain</a></div>
    @if (!$d['daftar_terbuka'])<div class="kb-kosong p-3"><i class="bi bi-check2-all"></i> Tidak ada komplain terbuka.</div>@endif
    @foreach ($d['daftar_terbuka'] as $k)
      <a class="d-block py-2" style="border-bottom:1px solid var(--kb-line);color:inherit;text-decoration:none" href="{{ url('staf/komplain?id=' . (int) $k['id']) }}">
        <div class="d-flex justify-content-between flex-wrap gap-2"><b style="color:var(--heading-color)">{{ $k['kode'] }} · {{ $k['kategori_label'] }}{!! $k['contoh'] ? ' <span class="tag">contoh</span>' : '' !!}</b><span class="pil {!! $k['sla_kelas'] !!}">{{ $k['sla'] }}</span></div>
        <div style="font-size:13.5px;color:#3c4858">{{ $k['isi'] }}…</div><div class="kb-sub" style="font-size:12px">{{ $k['nama'] }}{!! $k['poli'] ? ' · ' . e($k['poli']) : '' !!} · prioritas {{ strtolower($k['prioritas']) }}</div></a>
    @endforeach
  </div></div>
  <div class="col-lg-5"><div class="kb-card h-100">
    <b style="color:var(--heading-color)">Topik keluhan terbanyak</b>
    <div class="hm-bars mt-2">@foreach ($d['kategori'] as $r)<div class="hm-bar" title="{{ $r['kategori'] . ': ' . $r['n'] }}"><span>{{ $r['kategori'] }}</span><span class="tr"><i style="width:{!! round($r['n'] / $maxKat * 100) !!}%"></i></span><b>{!! $r['n'] !!}</b></div>@endforeach
      @if (!$d['kategori'])<div class="kb-sub">Belum ada data.</div>@endif</div>
    <b class="d-block mt-3" style="color:var(--heading-color)">Poli dengan keluhan terbanyak</b>
    <div class="hm-bars mt-2">@foreach ($d['poli'] as $r)<div class="hm-bar" title="{{ $r['poli'] . ': ' . $r['n'] }}"><span>{{ $r['poli'] }}</span><span class="tr"><i style="width:{!! round($r['n'] / $maxPoli * 100) !!}%"></i></span><b>{!! $r['n'] !!}</b></div>@endforeach
      @if (!$d['poli'])<div class="kb-sub">Belum ada data.</div>@endif</div>
  </div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-4"><div class="kb-card h-100"><b style="color:var(--heading-color)">Sebaran penilaian</b>
    <div class="hm-bars mt-2">@for ($s = 5; $s >= 1; $s--)<div class="hm-bar" style="grid-template-columns:60px 1fr 34px" title="{!! $s !!} bintang: {!! $d['distribusi'][$s] !!}"><span>{!! $s !!} ★</span><span class="tr"><i style="width:{!! round($d['distribusi'][$s] / $maxDist * 100) !!}%;{!! $s <= 2 ? 'background:var(--kb-batal)' : ($s === 3 ? 'background:#e0a020' : '') !!}"></i></span><b>{!! $d['distribusi'][$s] !!}</b></div>@endfor</div>
    <div class="kb-sub mt-2" style="font-size:12px">Penilaian ≤ 3★ otomatis menjadi tiket komplain.</div></div></div>
  <div class="col-lg-4"><div class="kb-card h-100"><b style="color:var(--heading-color)">Komplain masuk per minggu</b>
    @php
        $mg = fn ($x) => preg_replace('/^.*,\s*/', '', $x['label']);
        $garis = ['jenis' => 'garis', 'label' => array_map(fn ($x) => ['pendek' => $mg($x), 'penuh' => 'Minggu ' . $mg($x)], $d['tren']), 'seri' => [['nama' => 'Komplain', 'warna' => 'biru', 'nilai' => array_map('intval', array_column($d['tren'], 'komplain'))]]];
    @endphp
    <div class="mt-2" data-grafik="{{ json_encode($garis) }}"></div></div></div>
  <div class="col-lg-4"><div class="kb-card h-100"><b style="color:var(--heading-color)">Sumber keluhan</b>
    <div class="hm-bars mt-2">@php
    $maxS = max(1, ...array_column($d['sumber'] ?: [['n' => 1]], 'n'));
@endphp
@foreach ($d['sumber'] as $r)
<div class="hm-bar" title="{{ $r['sumber'] . ': ' . $r['n'] }}"><span>{{ $r['sumber'] }}</span><span class="tr"><i style="width:{!! round($r['n'] / $maxS * 100) !!}%"></i></span><b>{!! $r['n'] !!}</b></div>@endforeach
      @if (!$d['sumber'])<div class="kb-sub">Belum ada data.</div>@endif</div>
    <div class="kb-sub mt-2" style="font-size:12px">{!! $d['chat'] !!} percakapan chat situs dalam periode ini.</div></div></div>
</div>

<div class="kb-card mb-3"><b style="color:var(--heading-color)"><i class="bi bi-shield-check text-primary"></i> Pedoman etika komunikasi (KODERSI)</b>
  <ul class="mu-list mt-2" style="font-size:13.5px">
    <li>Tanggapi keluhan dengan santun, empatik, dan tanpa menyalahkan pasien maupun petugas; jangan membuka informasi medis pasien di kanal publik.</li>
    <li>Testimoni hanya ditampilkan setelah ditinjau, tanpa mengubah isi, dan tidak berisi klaim kesembuhan/keunggulan berlebihan.</li>
    <li>Ajakan memberi ulasan publik ditujukan kepada <b>semua</b> pasien secara sama, tidak memilih hanya pasien yang puas.</li>
    <li>Promosi layanan bersifat informatif, jujur, tidak membandingkan atau merendahkan fasilitas kesehatan lain.</li>
  </ul></div>
@endsection
