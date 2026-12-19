<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="csrf" content="{{ csrf_token() }}">
  <title>Masuk Dokter · {{ config('kabari.site_name') }}</title>
  <link href="{{ url('assets/img/favicon.png') }}" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/main.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/kabari.css') }}?v=3" rel="stylesheet">
  <link href="{{ url('assets/css/kabari2.css') }}?v=21" rel="stylesheet">
</head>
<body class="kb-page" style="min-height:100vh;display:grid;place-items:center;padding:20px">
  <main style="width:100%;max-width:420px">
    <a href="{{ url('') }}" class="d-flex align-items-center justify-content-center mb-4 text-decoration-none">
      <span class="kb-mark"><i class="bi bi-activity"></i></span><span class="sitename" style="font:800 1.5rem var(--heading-font);color:var(--heading-color)">{{ config('kabari.site_name') }}</span>
    </a>
    <div class="kb-card kb-form" id="wjMasuk" data-kirim="{{ url('masuk-dokter') }}">
      <h1 style="font-size:1.3rem;font-weight:700;margin-bottom:4px">Masuk Dokter</h1>
      <p class="kb-sub mb-3">Masuk dengan wajah, tanpa nama pengguna dan kata sandi.</p>
      @include('partials.kamera-wajah')
      <button class="kb-btn w-100 mt-3" type="button" id="wjMulai"><i class="bi bi-person-bounding-box"></i> Masuk dengan wajah</button>
      <div class="text-center mt-3"><a href="{{ url('staf/login') }}">Gunakan nama pengguna dan kata sandi</a></div>
    </div>
    <p class="kb-sub text-center mt-3" style="font-size:13px">Pertama kali? Masuk dengan kata sandi, lalu buka menu <b>Login Wajah</b>. Wajah diolah di perangkat ini dan fotonya tidak dikirim.</p>
  </main>
  <script src="{{ url('assets/js/wajah.js') }}?v=2"></script>
  <script src="{{ url('assets/vendor/face-api/face-api.js') }}" defer></script>
</body>
</html>
