<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
  <title>Masuk Staf · {{ config('kabari.site_name') }}</title>
  <link href="{{ url('assets/img/favicon.png') }}" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/main.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/kabari.css') }}?v=3" rel="stylesheet">
</head>
<body class="kb-page" style="min-height:100vh;display:grid;place-items:center;padding:20px">
  <div style="width:100%;max-width:420px">
    <a href="{{ url('') }}" class="d-flex align-items-center justify-content-center mb-4 text-decoration-none">
      <span class="kb-mark"><i class="bi bi-activity"></i></span><span class="sitename" style="font:800 1.5rem var(--heading-font);color:var(--heading-color)">{{ config('kabari.site_name') }}</span>
    </a>
    <form class="kb-card kb-form" method="post" action="{{ url('staf/login') }}">
      <h1 style="font-size:1.3rem;font-weight:700;margin-bottom:4px">Masuk Staf</h1>
      <p class="kb-sub mb-3">{{ config('kabari.hospital') }} · admisi, perawat poli, dokter, humas, admin</p>
      @csrf
      <input type="hidden" name="next" value="{{ $next }}">
      @if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
      <div class="mb-3"><label for="username">Nama pengguna</label><input class="form-control" id="username" name="username" autocomplete="username" autocapitalize="none" required autofocus></div>
      <div class="mb-4"><label for="password">Kata sandi</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div>
      <button class="kb-btn w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
      <a class="kb-btn ghost w-100 mt-2" href="{{ url('masuk-dokter') }}"><i class="bi bi-person-bounding-box"></i> Dokter: masuk dengan wajah</a>
    </form>
    @if (config('kabari.demo_mode') && config('kabari.tampil_akun_demo'))
      <div class="kb-card mt-3 kb-sub" style="font-size:13px"><b style="color:var(--heading-color)">Akun demo</b><br>
        admisi / admisi123 · perawat / perawat123<br>dokter_a, dokter_b, dokter_c / dokter123 · humas / humas123 · admin / admin123</div>
    @endif
  </div>
</body>
</html>
