@extends('layouts.staf', ['title' => 'Jadwal Saya', 'aktif' => 'jadwal_saya'])
@use('App\Services\CutiDokter')
@use('App\Services\JadwalDokter')
@use('App\Support\Waktu')

@section('isi')
@php
    $b = $j['berikut'];
    $jam = intdiv($j['tujuh']['menit'], 60) . ($j['tujuh']['menit'] % 60 ? ',' . round($j['tujuh']['menit'] % 60 / 6) : '');
    $label = ['TERJADWAL' => '', 'RENCANA' => '', 'MENUNGGU_KONFIRMASI' => 'Belum dikonfirmasi', 'TERKONFIRMASI' => 'Hadir', 'TERLAMBAT' => 'Terlambat', 'BERLANGSUNG' => 'Berlangsung', 'SELESAI' => 'Selesai', 'BATAL' => 'Batal'];
@endphp
<div class="staf-h"><div><h1>Jadwal Saya</h1><div class="kb-sub">Praktik {{ JadwalDokter::MINGGU }} minggu ke depan. Perubahan jadwal dan cuti diatur oleh admisi atau Staf IT.</div></div></div>
@include('partials.cuti-dokter')
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="kb-card h-100"><div class="kb-sub">Praktik berikutnya</div>
    @if ($b)<div class="jd-besar">{{ Waktu::pendek($b['tanggal']) }}</div><div>{{ $b['jam_mulai'] }}–{{ $b['jam_selesai'] }} WIB{!! $b['id'] ? ' · <b>' . (int) $b['pasien'] . ' pasien</b>' : '' !!}</div>
    @else<div class="jd-besar">—</div><div class="kb-sub">Tidak ada praktik {{ JadwalDokter::MINGGU }} minggu ke depan.</div>@endif</div></div>
  <div class="col-md-4"><div class="kb-card h-100"><div class="kb-sub">7 hari ke depan</div><div class="jd-besar">{{ $j['tujuh']['sesi'] }} praktik</div><div>{{ $jam }} jam · <b>{{ $j['tujuh']['pasien'] }} pasien</b> terdaftar</div></div></div>
  <div class="col-md-4"><div class="kb-card h-100"><div class="kb-sub">Cuti saya</div>
    @forelse ($j['cuti'] as $c)<div class="{{ $loop->first ? 'jd-besar' : 'mt-2' }}">{{ $c['lagi'] <= 0 ? 'Sedang cuti' : JadwalDokter::lagi($c['lagi']) }}</div><div>{{ CutiDokter::rentang($c['mulai'], $c['selesai']) }}</div>
    @empty<div class="jd-besar">Tidak ada</div><div class="kb-sub">Pengingat dikirim ke WhatsApp 3 hari sebelum cuti dimulai.</div>@endforelse</div></div>
</div>

@foreach ($j['minggu'] as $i => $mg)
<h2 class="jd-judul">{{ $i === 0 ? 'Minggu ini' : ($i === 1 ? 'Minggu depan' : Waktu::pendek($mg[0]['tanggal']) . ' – ' . Waktu::pendek($mg[6]['tanggal'])) }}</h2>
<div class="jd-minggu">
  @foreach ($mg as $h)
  <div class="jd-hari{{ $h['hari_ini'] ? ' kini' : '' }}{{ $h['lewat'] ? ' lewat' : '' }}{{ $h['cuti'] ? ' cuti' : '' }}{{ !$h['sesi'] && !$h['cuti'] ? ' sepi' : '' }}">
    <div class="tgl"><span>{{ $h['hari_ini'] ? 'Hari ini' : Waktu::HARI[Waktu::hariKe($h['tanggal'])] }}</span><b>{{ (int) substr($h['tanggal'], 8) }}</b></div>
    <div class="isi">
      @if ($h['cuti'])<span class="pil batal"><i class="bi bi-calendar-x"></i> Cuti</span>@endif
      @foreach ($h['sesi'] as $s)
        @php
            $isiSesi = '<b>' . e($s['jam_mulai']) . '–' . e($s['jam_selesai']) . '</b>' . ($s['id'] ? '<span>' . (int) $s['pasien'] . ' pasien</span>' : '<span>Rencana</span>')
                . ($label[$s['status']] ?? '' ? '<em class="' . e(strtolower($s['status'])) . '">' . e($label[$s['status']]) . ($s['status'] === 'TERLAMBAT' ? ' ' . (int) $s['delay'] . ' mnt' : '') . '</em>' : '');
        @endphp
        @if ($s['id'])<a class="jd-sesi{{ $s['status'] === 'BATAL' ? ' batal' : '' }}" href="{{ url('staf/dokter?sesi=' . (int) $s['id']) }}">{!! $isiSesi !!}</a>@else<div class="jd-sesi">{!! $isiSesi !!}</div>@endif
      @endforeach
      @if (!$h['sesi'] && !$h['cuti'])<span class="kb-sub">{{ $h['lewat'] ? 'Lewat' : 'Tidak praktik' }}</span>@endif
    </div>
  </div>
  @endforeach
</div>
@endforeach
<p class="kb-sub mt-3">"Rencana" berarti mengikuti jadwal mingguan. Pendaftaran pasien dibuka {{ App\Services\Antrean::MAKS_HARI_DAFTAR }} hari sebelum praktik.</p>
@endsection
