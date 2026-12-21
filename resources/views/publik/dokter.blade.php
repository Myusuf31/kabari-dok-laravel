@extends('layouts.publik', ['title' => $d['nama'], 'aktif' => 'janji'])
@use('App\Services\Antrean')
@use('App\Services\CutiDokter')
@use('App\Services\Publik')
@use('App\Support\Teks')
@use('App\Support\Waktu')

@section('isi')
@php
    $today = Waktu::tanggal(Waktu::sekarang());
    $hariIni = Waktu::hariKe($today);
    $sesi = Publik::sesiDokter((int) $d['id'], $today, Antrean::MAKS_HARI_DAFTAR + 1);
    $pilih = (string) request()->query('tanggal', '');
    $tampil = in_array($pilih, array_column($sesi, 'tanggal'), true) ? array_filter($sesi, fn($s) => $s['tanggal'] === $pilih) : $sesi;
    $cuti = CutiDokter::dalamRentang((int) $d['id'], $today, Waktu::tambahHari($today, 14));
    $mingguan = Publik::jadwalMingguan((int) $d['id']);
    $lain = array_slice(array_values(array_filter(Publik::daftarDokter(), fn($x) => (int) $x['poli_id'] === (int) $d['poli_id'] && (int) $x['id'] !== (int) $d['id'])), 0, 3);
@endphp
<div class="page-title kb-title"><div class="heading"><div class="container">
  <div class="kb-prof justify-content-center text-center text-md-start">
    {!! Publik::fotoHtml($d, 'lg') !!}
    <div style="max-width:640px">
      <span class="kb-chip-s">{{ mb_strtoupper($d['poli']) }}</span>
      <h1>{{ $d['nama'] }}</h1>
      <div class="kb-sub mb-3">{{ $d['spesialis'] }} · Klinik {{ $d['poli'] }} · {{ config('kabari.hospital') }}</div>
      <a class="kb-btn" href="#jadwal"><i class="bi bi-calendar2-check"></i> Buat Janji</a>
    </div>
  </div>
</div></div>
<nav class="breadcrumbs"><div class="container"><ol>
  <li><a href="{{ url('') }}">Beranda</a></li>
  <li><a href="{{ url('poli') }}">Buat Janji</a></li>
  <li><a href="{{ url('poli?poli=' . $d['poli_id']) }}">Klinik {{ $d['poli'] }}</a></li>
  <li class="current">Profil dokter</li>
</ol></div></nav></div>

<section class="kb-sec"><div class="container">
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="kb-card mb-3">
        <h3 class="mb-3"><i class="bi bi-person-vcard text-primary"></i> Profil</h3>
        @if (!empty($d['profil']))
          <p class="mb-3">{!! nl2br(e($d['profil'])) !!}</p>
        @endif
        <div class="row rowi-p g-2 kb-sub">
          <div class="col-5">Nama</div><div class="col-7"><b style="color:var(--heading-color)">{{ $d['nama'] }}</b></div>
          <div class="col-5">Spesialisasi</div><div class="col-7"><b style="color:var(--heading-color)">{{ $d['spesialis'] }}</b></div>
          <div class="col-5">Klinik</div><div class="col-7"><b style="color:var(--heading-color)">{{ $d['poli'] }}</b></div>
          <div class="col-5">Lama layanan</div><div class="col-7"><b style="color:var(--heading-color)">±{{ (int) round($d['avg_min']) }} menit / pasien</b></div>
        </div>
      </div>
      <div class="kb-card">
        <h3 class="mb-2"><i class="bi bi-calendar-week text-primary"></i> Jadwal praktik mingguan</h3>
        <table class="kb-jdw"><tbody>
          @foreach (Publik::URUT_HARI as $h)
            <tr class="{!! $h === $hariIni ? 'hari-ini' : '' !!}">
              <td>{{ Waktu::HARI[$h] }}{!! $h === $hariIni ? ' <span class="kb-sub">(hari ini)</span>' : '' !!}</td>
              <td class="{!! empty($mingguan[$h]) ? 'libur' : '' !!}">{!! empty($mingguan[$h]) ? '—' : e(implode(' · ', $mingguan[$h])) . ' WIB' !!}</td>
            </tr>
          @endforeach
        </tbody></table>
      </div>
    </div>

    <div class="col-lg-7" id="jadwal" style="scroll-margin-top:110px">
      <h2 class="kb-sec-title">Pilih tanggal &amp; daftar</h2>
      <p class="kb-sub mb-3">Pendaftaran dibuka untuk hari ini sampai {{ Antrean::MAKS_HARI_DAFTAR }} hari ke depan.</p>
      @foreach ($cuti as $c)<div class="kb-alert warn mb-3"><i class="bi bi-calendar-x"></i><div>Dokter cuti {{ CutiDokter::rentang($c['mulai'], $c['selesai']) }}.</div></div>@endforeach
      @include('partials.tanggal-daftar', ['dokterId' => (int) $d['id'], 'pilih' => $pilih, 'tautan' => fn($t, $buka) => url('dokter?id=' . $d['id'] . '&tanggal=' . $t) . '#jadwal'])
      <p class="kb-sub my-3">@if (count($tampil) < count($sesi))Menampilkan {{ Waktu::indo($pilih) }}. <a href="{{ url('dokter?id=' . $d['id']) }}#jadwal">Tampilkan semua tanggal</a>@else Estimasi dihitung dari antrean saat ini dan rata-rata lama layanan dokter.@endif</p>
      <div class="d-flex flex-column gap-3">
        @if (!$sesi)<div class="kb-card kb-kosong"><i class="bi bi-calendar-x"></i>Tidak ada sesi praktik {{ Antrean::MAKS_HARI_DAFTAR }} hari ke depan.</div>@endif
        @foreach ($tampil as $s)
@php
    [$y, $m, $dd] = explode('-', $s['tanggal']);
@endphp
          <div class="kb-card kb-day">
            <div class="tgl"><small>{{ Waktu::HARI[Waktu::hariKe($s['tanggal'])] }}</small>{{ (int) $dd }}<small>{{ Waktu::BULAN[(int) $m - 1] }}</small></div>
            <div class="info">
              <div class="mb-1"><b style="color:var(--heading-color)">{{ $s['jam_mulai'] }}–{{ $s['jam_selesai'] }} WIB</b>
                @if ($s['tanggal'] === $today)<span class="kb-sub"> · hari ini</span>@endif</div>
              <span class="pil {{ $s['kelas'] }}"><i class="bi {!! Teks::ikonStatus($s['kelas']) !!}"></i>{{ $s['label'] }}{!! $s['status'] === 'TERLAMBAT' ? ' ±' . (int) $s['delay'] . ' mnt' : '' !!}</span>
              <div class="kb-sub mt-2">{{ (int) $s['sisa'] }} pasien antre{!! $s['estimasi_baru'] ? ' · jika daftar sekarang ±' . e($s['estimasi_baru']) . ' WIB' : '' !!}</div>
            </div>
            @if ($s['bisa_daftar'])
              <a class="kb-btn sm" href="{{ url('daftar?sesi=' . $s['id']) }}">Daftar</a>
            @elseif ($s['daftar_loket'])
              <span class="kb-sub" style="max-width:9rem;text-align:right">Online ditutup, daftar di loket</span>
            @else
              <span class="kb-sub">{!! $s['status'] === 'BATAL' ? 'Dibatalkan' : ($s['status'] === 'SELESAI' ? 'Selesai' : 'Ditutup') !!}</span>
            @endif
          </div>
        @endforeach
      </div>
    </div>
  </div>

  @if ($lain)
    <h2 class="kb-sec-title mt-5">Dokter lain di Klinik {{ $d['poli'] }}</h2>
    <div class="row g-3 mt-1">
      @foreach ($lain as $x)
        <div class="col-12 col-md-6 col-xl-4"><article class="kb-card kb-dok">
          {!! Publik::fotoHtml($x) !!}
          <div class="isi"><span class="kb-chip-s">{{ mb_strtoupper($x['poli']) }}</span>
            <h3><a href="{{ url('dokter?id=' . $x['id']) }}">{{ $x['nama'] }}</a></h3>
            <div class="hari"><i class="bi bi-calendar3"></i> {{ implode(', ', $x['hari']) }}</div>
            <div class="aksi"><a class="lihat" href="{{ url('dokter?id=' . $x['id']) }}">Lihat profil <i class="bi bi-chevron-right"></i></a></div></div>
        </article></div>
      @endforeach
    </div>
  @endif
</div></section>
@endsection
