@extends('layouts.publik', ['title' => 'Daftar Poli', 'aktif' => 'janji'])
@use('App\Services\Antrean')
@use('App\Services\Publik')
@use('App\Support\Teks')
@use('App\Support\Waktu')

@section('isi')
@php
    $sesiLain = Publik::sesiDokter((int) $s['dokter_id'], Waktu::tanggal(Waktu::sekarang()), Antrean::MAKS_HARI_DAFTAR + 1);
    $r = Antrean::sesiPublik(Antrean::ringkasSesi($s));
    $r['bisa_daftar'] = (bool) array_filter($sesiLain, fn($x) => $x['id'] === (int) $s['id'] && $x['bisa_daftar']);      // di luar H+7 atau sudah lewat: tidak bisa
    $r['daftar_loket'] = (bool) array_filter($sesiLain, fn($x) => $x['id'] === (int) $s['id'] && $x['daftar_loket']);
    $sehari = array_filter($sesiLain, fn($x) => $x['tanggal'] === $s['tanggal'] && $x['bisa_daftar']);
@endphp
@include('partials.judul', ['judul' => 'Daftar Poli ' . $s['poli'], 'sub' => $s['dokter'], 'crumbs' => ['Buat Janji' => 'poli', 'Dokter' => 'dokter?id=' . $s['dokter_id']]])
@php
    $est = $r['bisa_daftar'] ? Waktu::jam(Antrean::estimasiPendaftarBaru($s)) : null;
@endphp
<section class="kb-sec"><div class="container" style="max-width:620px">
  <div class="kb-card mb-3">
    <h3 class="mb-1">Pilih tanggal</h3>
    <div class="kb-sub mb-3">Hari ini sampai {{ Antrean::MAKS_HARI_DAFTAR }} hari ke depan. Pendaftaran online tutup 3 jam sebelum praktik dimulai. Pilih tanggal dulu, baru isi formulir.</div>
    @include('partials.tanggal-daftar', ['dokterId' => (int) $s['dokter_id'], 'sesi' => $sesiLain, 'pilih' => $s['tanggal'], 'tautan' => fn($t, $buka) => url('daftar?sesi=' . $buka[0]['id'])])
    @if (count($sehari) > 1)
      <div class="kb-chips mt-3" aria-label="Pilih jam">@foreach ($sehari as $x)<a class="kb-chip{{ $x['id'] === (int) $s['id'] ? ' on' : '' }}" href="{{ url('daftar?sesi=' . $x['id']) }}">{{ $x['jam_mulai'] }}–{{ $x['jam_selesai'] }}</a>@endforeach</div>
    @endif
  </div>
  <div class="kb-card mb-3">
    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
      <div><h3>{{ $s['dokter'] }}</h3><div class="kb-sub">Poli {{ $s['poli'] }}</div></div>
      <span class="pil {{ $r['kelas'] }}"><i class="bi {!! Teks::ikonStatus($r['kelas']) !!}"></i>{{ $r['label'] }}</span>
    </div>
    <hr class="my-3" style="border-color:var(--kb-line)">
    <div class="row g-2 kb-sub">
      <div class="col-6"><i class="bi bi-calendar3"></i> {{ Waktu::indo($s['tanggal']) }}</div>
      <div class="col-6"><i class="bi bi-clock"></i> {{ $s['jam_mulai'] }}–{{ $s['jam_selesai'] }} WIB</div>
      @if ($est)<div class="col-12"><i class="bi bi-hourglass-split"></i> Perkiraan dilayani jika daftar sekarang: <b style="color:var(--heading-color)">±{{ $est }} WIB</b> ({{ (int) $r['sisa'] }} antre)</div>@endif
    </div>
  </div>

  @if ($r['daftar_loket'])
    <div class="kb-alert warn" role="status"><i class="bi bi-shop"></i><div><b>Pendaftaran online sesi ini sudah ditutup</b> karena kurang dari 3 jam sebelum praktik. Silakan mendaftar langsung di <b>loket pendaftaran</b> rumah sakit, dan pantau aktivitas poli di <a href="{{ url('pantau') }}">Pantau Poli</a>.</div></div>
  @elseif (!$r['bisa_daftar'])
    <div class="kb-alert err"><i class="bi bi-x-octagon-fill"></i><div>Sesi ini tidak menerima pendaftaran. Pilih tanggal lain di atas atau <a href="{{ url('dokter?id=' . $s['dokter_id']) }}">lihat jadwal dokter</a>.</div></div>
  @else
  <form class="kb-card kb-form" method="post" action="{{ url('daftar') }}" novalidate>
    <input type="hidden" name="sesi" value="{!! $sesiId !!}">
    @csrf
    <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
    @include('partials.data-pasien')
    <div id="bagianAkhir" class="d-none">
    @include('partials.jenis-bayar', ['jenis' => $isi['jenis'], 'noBpjs' => $isi['noBpjs'], 'judulBayar' => 'Cara bayar'])
    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" required>
      <label class="form-check-label fw-normal" for="consent">Saya bersedia menerima pemberitahuan jadwal dan antrean lewat WhatsApp. Pesan tidak memuat data medis.</label>
    </div>
    <button class="kb-btn w-100" type="submit"><i class="bi bi-check2-circle"></i> Daftar sekarang</button>
    </div>
  </form>
  <script src="{{ url('assets/js/daftar.js') }}?v=1"></script>
  @endif
</div></section>
@endsection
