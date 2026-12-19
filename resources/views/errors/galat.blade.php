<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
  <title>{{ $kode }} · {{ config('kabari.site_name') }}</title>
  <link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/main.css') }}" rel="stylesheet">
  <link href="{{ url('assets/css/kabari.css') }}?v=4" rel="stylesheet">
</head>
<body class="kb-page" style="min-height:100vh;display:grid;place-items:center;padding:20px">
  <div class="kb-card kb-kosong" style="max-width:480px"><i class="bi bi-exclamation-circle"></i>
    <b>{{ $kode }}</b><br>{{ $pesan }}<br>
    <a class="kb-btn mt-3" href="{{ url('') }}">Ke beranda</a></div>
</body>
</html>
