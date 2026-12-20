@extends('layouts.staf', ['title' => 'Dashboard Humas', 'aktif' => 'humas'])

@php
    $garis = ['jenis' => 'garis', 'label' => array_map(fn ($x) => ['pendek' => $x['pendek'], 'penuh' => $x['penuh']], $d['tren']), 'seri' => [['nama' => 'Komplain', 'warna' => 'biru', 'nilai' => array_column($d['tren'], 'komplain')]]];
    $bintang = [];
    for ($s = 5; $s >= 1; $s--) $bintang[] = ['nama' => $s . ' bintang', 'n' => $d['distribusi'][$s]];
    $baris = fn (array $r, string $k) => array_map(fn ($x) => ['nama' => $x[$k], 'n' => $x['n']], $r);
    $rincian = [
        ['Topik keluhan', $baris($d['kategori'], 'kategori'), ''],
        ['Poli yang dikeluhkan', $baris($d['poli'], 'poli'), ''],
        ['Asal keluhan', $baris($d['sumber'], 'sumber'), $d['chat'] . ' percakapan chat situs pada periode ini.'],
        ['Sebaran penilaian', $d['ulasan'] ? $bintang : [], 'Penilaian 3 bintang ke bawah otomatis menjadi tiket komplain.'],
    ];
@endphp

@section('isi')
<div class="staf-h"><div><h1>Dashboard Humas</h1><div class="kb-sub">Kepuasan pasien dan penanganan keluhan, {{ $periode->label }}.</div></div></div>
<div class="st-alatbar">
  <form class="st-cari" role="search" action="{{ url('staf/komplain') }}" method="get"><input type="hidden" name="f" value="semua">
    <i class="bi bi-search" aria-hidden="true"></i><input type="search" name="q" id="hmQ" maxlength="80" autocomplete="off" placeholder="Cari tiket, nama pasien, poli, atau isi keluhan" aria-label="Cari komplain dan testimoni"></form>
  <form method="get" class="st-periode">@include('partials.periode')</form>
</div>
<div id="hmHasil" class="kb-card hm-hasil d-none" aria-live="polite"></div>
@if ($d['ada_contoh'])<p class="st-catatan"><i class="bi bi-info-circle" aria-hidden="true"></i><span>Sebagian tiket dan testimoni adalah <b>data contoh</b> untuk demo (berlabel "contoh"), digabung dengan data dari pasien.</span></p>@endif

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="kb-card h-100 hm-angka"><span>Rata-rata penilaian</span><b>{{ $fmt($d['rata']) }}@if ($d['rata'] !== null)<small>/ 5</small>@endif</b><span>{{ $d['ulasan'] }} ulasan, {{ $fmt($d['persen_puas'], '%') }} puas</span></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 hm-angka{{ $d['lewat_batas'] ? ' awas' : '' }}"><span>Komplain terbuka</span><b>{{ $d['terbuka'] }}</b><span>dari {{ $d['komplain'] }} yang masuk, {{ $d['lewat_batas'] }} lewat batas</span></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 hm-angka"><span>Ditanggapi tepat waktu</span><b>{{ $fmt($d['persen_tepat_waktu'], '%') }}</b><span>median tanggap pertama {{ $tanggap }}</span></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 hm-angka"><span>Komplain selesai</span><b>{{ $d['selesai'] }}</b><span>median tuntas {{ $d['median_tuntas_jam'] === null ? '-' : $d['median_tuntas_jam'] . ' jam' }}</span></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7"><section class="kb-card gr-kartu h-100">
    <div class="hm-kepala"><h2>Perlu ditindaklanjuti sekarang</h2><a class="kb-btn ghost sm" href="{{ url('staf/komplain') }}">Semua komplain</a></div>
    @forelse (array_slice($d['daftar_terbuka'], 0, 4) as $k)
      <a class="hm-tiket" href="{{ url('staf/komplain?id=' . (int) $k['id']) }}">
        <span class="atas"><b>{{ $k['kode'] }}</b> {{ $k['kategori_label'] }}@if ($k['contoh']) <span class="tag">contoh</span>@endif<span class="pil {{ $k['sla_kelas'] }}">{{ $k['sla'] }}</span></span>
        <span class="teks">{{ $k['isi'] }}</span><span class="kb-sub">{{ $k['nama'] }}{{ $k['poli'] ? ' · ' . $k['poli'] : '' }} · prioritas {{ strtolower($k['prioritas']) }}</span></a>
    @empty<p class="gr-kosong">Semua komplain sudah selesai ditangani.</p>@endforelse
    @if ($d['moderasi'])<a class="hm-lain" href="{{ url('staf/testimoni?status=MENUNGGU') }}">{{ $d['moderasi'] }} testimoni menunggu ditinjau</a>@endif
  </section></div>
  <div class="col-lg-5"><section class="kb-card gr-kartu h-100"><div class="hm-kepala"><h2>Komplain masuk per {{ $periode->bulan ? 'minggu' : 'bulan' }}</h2></div>
    @if ($d['tren'])<div data-grafik="{{ json_encode($garis) }}"></div>@else<p class="gr-kosong">Periode ini belum berjalan.</p>@endif</section></div>
</div>

<div class="hm-rincian">
  @foreach ($rincian as [$judul, $isiBaris, $ket])
    @php
        $maks = max(1, ...array_column($isiBaris ?: [['n' => 1]], 'n'));
    @endphp
    <section class="kb-card gr-kartu"><div class="hm-kepala"><h2>{{ $judul }}</h2></div>
      @if ($isiBaris)<ul class="hm-batang">@foreach ($isiBaris as $r)<li><span>{{ $r['nama'] }}</span><b>{{ $r['n'] }}</b><i><em style="width:{{ round($r['n'] / $maks * 100) }}%"></em></i></li>@endforeach</ul>
      @else<p class="gr-kosong">Belum ada data pada periode ini.</p>@endif
      @if ($ket)<p class="kb-sub mt-3 mb-0">{{ $ket }}</p>@endif</section>
  @endforeach
</div>

<details class="kb-card hm-pedoman"><summary>Pedoman etika komunikasi (KODERSI)<i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
  <ul class="mu-list">
    <li>Tanggapi keluhan dengan santun, empatik, dan tanpa menyalahkan pasien maupun petugas; jangan membuka informasi medis pasien di kanal publik.</li>
    <li>Testimoni hanya ditampilkan setelah ditinjau, tanpa mengubah isi, dan tidak berisi klaim kesembuhan/keunggulan berlebihan.</li>
    <li>Ajakan memberi ulasan publik ditujukan kepada <b>semua</b> pasien secara sama, tidak memilih hanya pasien yang puas.</li>
    <li>Promosi layanan bersifat informatif, jujur, tidak membandingkan atau merendahkan fasilitas kesehatan lain.</li>
  </ul></details>
@endsection
