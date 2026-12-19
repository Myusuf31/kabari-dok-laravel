@use('App\Services\Akses')
@use('App\Support\Waktu')
@php
    $u = auth()->user();
    $geser = Waktu::geser() !== 0;
    $sekarang = Waktu::sekarang();
    $adaBel = Akses::peranPemberitahuan($u) !== null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf" content="{{ csrf_token() }}">
  <title>{{ $title }} · Staf {{ config('kabari.site_name') }}</title>
  <link href="{{ url('assets/img/favicon.png') }}" rel="icon">
  <link href="https://fonts.googleapis.com" rel="preconnect"><link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Montserrat:wght@500;600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/main.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/kabari.css') }}?v=3" rel="stylesheet">
  <link href="{{ url('assets/css/kabari2.css') }}?v=21" rel="stylesheet">
</head>
<body class="kb-page staf" data-base="{{ request()->getBaseUrl() }}" data-role="{{ $u['role'] }}">
<header id="header" class="header fixed-top">
  <div class="topbar d-flex align-items-center dark-background">
    <div class="container d-flex justify-content-between align-items-center">
      <div class="contact-info d-flex align-items-center"><i class="bi bi-person-circle d-flex align-items-center"><span>{{ $u['nama'] }} · {{ Akses::NAMA_PERAN[$u['role']] ?? $u['role'] }}</span></i></div>
      <span class="kb-toplinks"><a href="{{ url('') }}" target="_blank" rel="noopener">Situs Pasien</a><a href="{{ url('staf/akun') }}">Akun</a><a href="{{ url('staf/logout') }}">Keluar</a></span>
      <span class="kb-clock{!! $geser ? ' geser' : '' !!}" id="kbClock" data-now="{!! $sekarang !!}"><i class="bi bi-clock"></i> <span>{{ Waktu::indo(Waktu::tanggal($sekarang)) }} · {{ Waktu::jam($sekarang) }} WIB</span></span>
    </div>
  </div>
  <div class="branding d-flex align-items-center">
    <div class="container position-relative d-flex align-items-center justify-content-between">
      <a href="{{ url(Akses::beranda($u['role'])) }}" class="logo d-flex align-items-center"><span class="kb-mark"><i class="bi bi-activity"></i></span><h1 class="sitename">{{ config('kabari.site_name') }} <small style="font-size:.5em;color:var(--accent-color)">STAF</small></h1></a>
      <nav id="navmenu" class="navmenu">
        <ul>
          @foreach (Akses::menu($u) as $mi)
@php
    [$k, $href, $label] = $mi;
    $anak = $mi[4] ?? null;
@endphp
@if ($anak)
@php
    $aktifAnak = in_array($aktif, array_column($anak, 0), true);
@endphp
            <li class="dropdown"><a href="#"{!! $aktifAnak ? ' class="active"' : '' !!}><span>{{ $label }}</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
              <ul>@foreach ($anak as [$ak, $ah, $al])<li><a href="{{ url($ah) }}"{!! $aktif === $ak ? ' class="active"' : '' !!}>{{ $al }}</a></li>@endforeach</ul></li>
          @else<li><a href="{{ url($href) }}"{!! $aktif === $k ? ' class="active"' : '' !!}>{{ $label }}{!! $k === 'chat' ? ' <span class="nav-badge d-none" id="navChatN">0</span>' : ($k === 'pesan' ? ' <span class="nav-badge d-none" id="navPesanN">0</span>' : '') !!}</a></li>@endif
@endforeach
        </ul>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>
      @if ($adaBel)
        <div class="kb-bell" id="kbBell">
          <button type="button" id="bellBtn" aria-label="Pemberitahuan"><i class="bi bi-bell"></i><span class="n d-none" id="bellN">0</span></button>
          <div class="panel d-none" id="bellPanel"><div class="ph"><b>Pemberitahuan</b><a href="#" id="bellRead">Tandai dibaca</a></div><div id="bellList" class="pl"><div class="kb-sub p-3">Memuat…</div></div></div>
        </div>
      @endif
    </div>
  </div>
</header>
<main class="main">
<div class="container kb-staf-wrap">
@yield('isi')
</div>
</main>
<div id="kbToast" class="kb-toast" role="status" aria-live="polite"></div>
<script src="{{ url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ url('assets/js/main.js?v=3') }}"></script>
<script src="{{ url('assets/js/kabari.js') }}?v=2"></script>
<script src="{{ url('assets/js/staf.js') }}?v=7"></script>
@stack('skrip')
</body>
</html>
