@use('App\Services\Akses')
@use('App\Services\Pengaturan')
@use('App\Support\Waktu')
@php
    $aktif = $aktif ?? '';
    $geser = Waktu::geser() !== 0;
    $sekarang = Waktu::sekarang();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#175cdd">
  <title>{{ $title }} · {{ config('kabari.site_name') }}</title>
  <meta name="description" content="Jadwal dokter, antrean poli, dan kabar langsung lewat WhatsApp — {{ config('kabari.hospital') }}.">
  <link href="{{ url('assets/img/favicon.png') }}" rel="icon">
  <link href="{{ url('assets/img/apple-touch-icon.png') }}" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Montserrat:wght@500;600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/main.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/kabari.css') }}?v=5" rel="stylesheet">
  <link href="{{ url('assets/css/kabari2.css') }}?v=22" rel="stylesheet">
</head>
<body class="kb-page {{ $bodyKelas ?? '' }}" data-base="{{ request()->getBaseUrl() }}">

<header id="header" class="header fixed-top">
  <div class="topbar d-flex align-items-center dark-background">
    <div class="container d-flex justify-content-between align-items-center">
      <div class="contact-info d-flex align-items-center">
        <i class="bi bi-hospital d-flex align-items-center"><span>{{ config('kabari.hospital') }}</span></i>
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="{{ url('staf/login') }}" class="kb-link-light d-none d-md-inline" style="font-size:13px"><i class="bi bi-box-arrow-in-right"></i> Masuk Staf</a>
        <span class="kb-clock{!! $geser ? ' geser' : '' !!}" id="kbClock" data-now="{!! $sekarang !!}" title="{!! $geser ? 'Jam demo (bukan jam asli)' : 'Waktu setempat (WIB)' !!}">
          <i class="bi bi-clock"></i> <span>{{ Waktu::indo(Waktu::tanggal($sekarang)) }} · {{ Waktu::jam($sekarang) }} WIB</span>
        </span>
      </div>
    </div>
  </div>
  <div class="branding d-flex align-items-center">
    <div class="container position-relative d-flex align-items-center justify-content-between">
      <a href="{{ url('') }}" class="logo d-flex align-items-center">
        <span class="kb-mark" aria-hidden="true"><i class="bi bi-activity"></i></span>
        <h1 class="sitename">{{ config('kabari.site_name') }}</h1>
      </a>
      <nav id="navmenu" class="navmenu">
        <ul>
          @foreach (Akses::NAV_PASIEN as [$k, $href, $label])
            <li><a href="{{ url($href) }}"{!! $aktif === $k ? ' class="active"' : '' !!}>{{ $label }}</a></li>
          @endforeach
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
    </div>
  </div>
</header>

<main class="main">
@yield('isi')
</main>

<footer class="footer kb-footer">
  <div class="container">
    <div class="row gy-3 align-items-center">
      <div class="col-md-8">
        <strong>{{ config('kabari.site_name') }}</strong> — Smart Doctor Scheduling &amp; Patient Notification System<br>
        <small class="opacity-75">{{ config('kabari.hospital') }}. Pesan WhatsApp hanya memuat nama, poli, dokter, jam, dan nomor antrean — tanpa data medis.</small>
      </div>
      <div class="col-md-4 text-md-end">
        <a href="{{ url('pantau') }}" class="kb-link-light">Pantau Poli</a> ·
        <a href="{{ url('tiket') }}" class="kb-link-light">Cek Tiket</a> ·
        <a href="{{ url('integrasi') }}" class="kb-link-light">Kesiapan Integrasi</a> ·
        <a href="{{ url('staf/login') }}" class="kb-link-light"><i class="bi bi-box-arrow-in-right"></i> Masuk Staf</a>@if (config('kabari.demo_mode')) ·
        <a href="{{ url('demo/simulator') }}" class="kb-link-light"><i class="bi bi-phone"></i> Simulator WA (demo)</a>@endif
      </div>
    </div>
  </div>
</footer>

<nav class="kb-tabbar" aria-label="Menu utama">
  @foreach (Akses::NAV_PASIEN as [$k, $href, $label, $ikon])
    <a href="{{ url($href) }}" class="{!! $aktif === $k ? 'on' : '' !!}"><i class="bi {!! $ikon !!}"></i><span>{{ $label }}</span></a>
  @endforeach
</nav>

<button type="button" class="kb-chat-btn" id="kbChatBtn" aria-label="Tanya Kami, chat dengan admisi">@include('partials.maskot')<span class="teks">Tanya Kami</span><b class="dot d-none" id="kbChatDot"></b></button>
<section class="kb-chat d-none" id="kbChat" role="dialog" aria-label="Chat dengan admisi" data-jam="{{ Pengaturan::kontak('JAM') }}">
  <header>@include('partials.maskot')<div class="me-auto"><b>Chat dengan Admisi</b><small><i class="bi bi-circle-fill"></i> {{ config('kabari.hospital') }}</small></div>
    <button type="button" id="kbChatX" aria-label="Tutup chat"><i class="bi bi-x-lg"></i></button></header>
  <div id="kbChatBody"></div>
</section>

<script src="{{ url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ url('assets/js/main.js?v=3') }}"></script>
<script src="{{ url('assets/js/kabari.js') }}?v=5"></script>
<script src="{{ url('assets/js/chat.js') }}?v=1"></script>
@stack('skrip')
</body>
</html>
