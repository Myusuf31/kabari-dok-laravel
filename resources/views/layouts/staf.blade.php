@use('App\Services\Akses')
@use('App\Support\Waktu')
@php
    $u = auth()->user();
    $geser = Waktu::geser() !== 0;
    $sekarang = Waktu::sekarang();
    $adaBel = Akses::peranPemberitahuan($u) !== null;
    $menu = Akses::menu($u);
    $lencana = ['chat' => 'navChatN', 'pesan' => 'navPesanN'];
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
  <link href="{{ url('assets/css/kabari.css') }}?v=5" rel="stylesheet">
  <link href="{{ url('assets/css/kabari2.css') }}?v=21" rel="stylesheet">
  <link href="{{ url('assets/css/staf.css') }}?v=3" rel="stylesheet">
</head>
<body class="kb-page staf" data-base="{{ request()->getBaseUrl() }}" data-role="{{ $u['role'] }}">
<a class="st-lewati" href="#isi">Langsung ke isi halaman</a>
<header class="st-atas" id="header">
  <div class="st-bilah">
    <button type="button" class="st-buka" id="stBuka" aria-label="Buka menu" aria-expanded="false" aria-controls="stMenu"><i class="bi bi-list" aria-hidden="true"></i></button>
    <a href="{{ url(Akses::beranda($u['role'])) }}" class="st-merek"><span class="kb-mark" aria-hidden="true"><i class="bi bi-activity"></i></span>{{ config('kabari.site_name') }}</a>
    <nav class="st-menu" id="stMenu" aria-label="Menu utama">
      @foreach ($menu as $mi)
        @if (empty($mi[4]))
          <a href="{{ url($mi[1]) }}"{!! $aktif === $mi[0] ? ' aria-current="page"' : '' !!}>{{ $mi[2] }}@isset($lencana[$mi[0]])<span class="nav-badge d-none" id="{{ $lencana[$mi[0]] }}">0</span>@endisset</a>
        @else
          <details{!! in_array($aktif, array_column($mi[4], 0), true) ? ' class="kini"' : '' !!}>
            <summary>{{ $mi[2] }}<i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
            <div class="st-sub">
              @foreach ($mi[4] as [$ak, $ah, $al])
                <a href="{{ url($ah) }}"{!! $aktif === $ak ? ' aria-current="page"' : '' !!}>{{ $al }}@isset($lencana[$ak])<span class="nav-badge d-none" id="{{ $lencana[$ak] }}">0</span>@endisset</a>
              @endforeach
            </div>
          </details>
        @endif
      @endforeach
      <div class="st-akun-hp"><b>{{ $u['nama'] }}</b>{{ Akses::NAMA_PERAN[$u['role']] ?? $u['role'] }}
        <div><a href="{{ url('staf/akun') }}">Akun</a><a href="{{ url('') }}" target="_blank" rel="noopener">Situs pasien</a><a href="{{ url('staf/logout') }}">Keluar</a></div>
      </div>
    </nav>
    <span class="kb-clock{!! $geser ? ' geser' : '' !!}" id="kbClock" data-now="{!! $sekarang !!}"{!! $geser ? ' title="Jam demo sedang digeser"' : '' !!}><span>{{ Waktu::indo(Waktu::tanggal($sekarang)) }} · {{ Waktu::jam($sekarang) }} WIB</span></span>
    @if ($adaBel)
      <div class="kb-bell" id="kbBell">
        <button type="button" id="bellBtn" aria-label="Pemberitahuan" aria-expanded="false" aria-controls="bellPanel"><i class="bi bi-bell" aria-hidden="true"></i><span class="n d-none" id="bellN">0</span></button>
        <div class="panel d-none" id="bellPanel"><div class="ph"><b>Pemberitahuan</b><a href="#" id="bellRead">Tandai dibaca</a></div><div id="bellList" class="pl"><div class="kb-sub p-3">Memuat pemberitahuan…</div></div></div>
      </div>
    @endif
    <details class="st-akun">
      <summary aria-label="Akun {{ $u['nama'] }}"><i class="bi bi-person" aria-hidden="true"></i></summary>
      <div class="st-sub"><p><b>{{ $u['nama'] }}</b>{{ Akses::NAMA_PERAN[$u['role']] ?? $u['role'] }}</p>
        <a href="{{ url('staf/akun') }}">Akun saya</a><a href="{{ url('') }}" target="_blank" rel="noopener">Situs pasien</a><a href="{{ url('staf/logout') }}">Keluar</a></div>
    </details>
  </div>
</header>
<main class="main" id="isi">
<div class="kb-staf-wrap">
@yield('isi')
</div>
</main>
<div id="kbToast" class="kb-toast" role="status" aria-live="polite"></div>
<script src="{{ url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ url('assets/js/main.js?v=3') }}"></script>
<script src="{{ url('assets/js/kabari.js') }}?v=2"></script>
<script src="{{ url('assets/js/grafik.js') }}?v=1"></script>
<script src="{{ url('assets/js/staf.js') }}?v=10"></script>
@stack('skrip')
</body>
</html>
