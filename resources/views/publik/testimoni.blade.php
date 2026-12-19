@extends('layouts.publik', ['title' => 'Testimoni', 'aktif' => 'beranda'])
@use('App\Support\Teks')

@section('isi')
@include('partials.judul', ['judul' => 'Testimoni Pasien', 'sub' => 'Pengalaman pasien setelah dilayani. Testimoni ditinjau petugas sebelum ditampilkan.', 'crumbs' => []])
<section class="kb-sec"><div class="container"><div class="row g-4">
  <div class="col-lg-5">
    <div class="kb-card kb-form" id="tulis" style="scroll-margin-top:110px">
      <h3 class="mb-3"><i class="bi bi-chat-heart text-primary"></i> Tulis testimoni</h3>
      @if ($terkirim)
        <div class="kb-alert ok"><i class="bi bi-check-circle-fill"></i><div><b>Terima kasih!</b> Testimoni Anda sudah diterima dan akan tampil setelah ditinjau petugas.
          @if ($terkirim <= 3)<br>Mohon maaf atas pengalaman yang kurang menyenangkan. <b>Tim Humas kami akan menghubungi Anda</b> untuk menindaklanjuti masukan ini.@endif</div></div>
      @elseif ($k)
        <form method="post" action="{{ url('testimoni') }}" novalidate>
          @csrf
          <input type="hidden" name="kode" value="{{ $k['kode'] }}">
          <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
          @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
          <p class="kb-sub">Kunjungan <b>{{ $k['label'] }}</b> · Poli {{ $k['poli'] }}. Nama tampil: <b>{{ Teks::namaSingkat($k['nama']) }}</b></p>
          <div class="mb-3"><label>Penilaian Anda</label>
            <div class="kb-rate" role="radiogroup" aria-label="Penilaian">
              @for ($i = 5; $i >= 1; $i--)<input type="radio" name="skor" id="sk{!! $i !!}" value="{!! $i !!}"{!! (int) (request()->post('skor') ?? 0) === $i ? ' checked' : '' !!}><label for="sk{!! $i !!}" title="{!! $i !!} bintang"><i class="bi bi-star-fill"></i></label>@endfor
            </div></div>
          <div class="mb-3"><label for="komentar">Pengalaman Anda</label>
            <textarea class="form-control" id="komentar" name="komentar" rows="4" maxlength="500" placeholder="Ceritakan pelayanan yang Anda terima…">{{ request()->post('komentar') ?? '' }}</textarea>
            <div class="kb-sub mt-1">Jangan menuliskan diagnosis atau data medis pribadi.</div></div>
          <button class="kb-btn w-100" type="submit"><i class="bi bi-send"></i> Kirim testimoni</button>
        </form>
      @else
        <p class="kb-sub">Testimoni dapat diisi oleh pasien yang sudah selesai dilayani. Masukkan kode booking dan nomor WhatsApp Anda.</p>
        @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
        <form method="post" action="{{ url('testimoni') }}">
          @csrf<input type="hidden" name="cek" value="1">
          <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
          <div class="mb-3"><label for="kode">Kode booking</label><input class="form-control text-uppercase" id="kode" name="kode" maxlength="8" required style="letter-spacing:.15em" autocomplete="off"></div>
          <div class="mb-3"><label for="no_wa">Nomor WhatsApp</label><input class="form-control" id="no_wa" name="no_wa" inputmode="tel" placeholder="08xxxxxxxxxx" required></div>
          <button class="kb-btn w-100" type="submit"><i class="bi bi-search"></i> Lanjut</button>
        </form>
      @endif
    </div>
  </div>
  <div class="col-lg-7">
    <div class="d-flex align-items-center gap-3 mb-3 flex-wrap">
      <h2 class="kb-sec-title mb-0">Apa kata mereka</h2>
      @if ($stat['n'])<span class="pil jalan"><i class="bi bi-star-fill"></i> {{ number_format($stat['rata'], 1, ',', '') }} / 5 · {{ (int) $stat['n'] }} ulasan</span>@endif
    </div>
    @if (config('kabari.demo_mode') && array_filter($daftar, fn($t) => $t['contoh']))<div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Sebagian testimoni di bawah adalah <b>contoh tampilan (data demo)</b>, bukan ulasan asli.</div></div>@endif
    <div class="d-flex flex-column gap-3">
      @if (!$daftar)<div class="kb-card kb-kosong"><i class="bi bi-chat-heart"></i>Belum ada testimoni. Jadilah yang pertama setelah dilayani.</div>@endif
      @foreach ($daftar as $t)
        <article class="kb-card kb-testi">{!! Teks::bintang((int) $t['skor']) !!}<p>“{{ $t['komentar'] }}”</p>
          <div class="who"><span class="av">{{ mb_substr($t['nama'], 0, 1) }}</span><div><b>{{ $t['nama'] }}</b><small>{!! $t['poli'] ? 'Pasien Poli ' . e($t['poli']) : 'Pasien' !!}{!! $t['contoh'] ? ' · contoh demo' : '' !!}</small></div></div></article>
      @endforeach
    </div>
  </div>
</div></div></section>
@endsection
