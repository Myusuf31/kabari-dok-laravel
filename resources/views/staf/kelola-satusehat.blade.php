@extends('layouts.staf', ['title' => 'Integrasi SATUSEHAT', 'aktif' => 'kelola_satusehat'])
@use('App\Services\Satusehat')

@section('isi')
<div class="staf-h"><div><h1>Integrasi SATUSEHAT</h1><div class="kb-sub">Koneksi sungguhan ke platform SATUSEHAT Kemenkes (FHIR R4), lingkungan <b>{{ config('kabari.satusehat_env') }}</b>.</div></div>
  @if ($lengkap)<span class="pil ok"><i class="bi bi-shield-check"></i> Kredensial terisi · {{ config('kabari.satusehat_env') }}</span>@else<span class="pil telat"><i class="bi bi-key"></i> Kredensial belum lengkap</span>@endif</div>
@if ($hasil)<div class="kb-alert ok mb-3"><i class="bi bi-check-circle-fill"></i><div>{{ $hasil }}</div></div>@endif

@if ($galat)<div class="kb-alert err mb-3"><i class="bi bi-x-octagon-fill"></i><div>{{ $galat }}</div></div>@endif

<div class="kb-card mb-3">
  <h3 class="mb-2"><i class="bi bi-key text-primary"></i> Kredensial</h3>
  <table class="kb-tbl mb-2"><tbody>
    <tr><td style="width:200px">Lingkungan</td><td><b>{{ config('kabari.satusehat_env') }}</b> · <code>{{ Satusehat::base() }}</code></td></tr>
    <tr><td>Organization ID</td><td>{!! $siap['org'] ? '<code>' . e(config('kabari.satusehat_org_id')) . '</code>' : '<span class="pil batal">belum diisi</span>' !!}</td></tr>
    {{-- "sidik": 8 karakter awal hash SHA-256 + panjang — untuk membandingkan isian di dua server tanpa menampilkan nilainya --}}
@php
    $sidik = function (string $v): string {
        $w = preg_match('/^\s|\s$/', $v) ? ' <span class="pil batal">ada spasi di awal/akhir</span>' : '';
        $c = stripos($v, 'ISI-') === 0 ? ' <span class="pil batal">masih teks contoh</span>' : '';
        return '<span class="kb-sub" style="font-size:12.5px">' . strlen($v) . ' karakter · sidik <code>' . substr(hash('sha256', $v), 0, 8) . '</code></span>' . $w . $c;
    };
@endphp
    <tr><td>Client ID</td><td>{!! $siap['client_id'] ? '<span class="pil ok">terisi</span> ' . $sidik(config('kabari.satusehat_client_id')) : '<span class="pil batal">belum diisi</span>' !!}</td></tr>
    <tr><td>Client Secret</td><td>{!! $siap['secret'] ? '<span class="pil ok">terisi</span> <span class="kb-sub">(tidak ditampilkan)</span> ' . $sidik(config('kabari.satusehat_client_secret')) : '<span class="pil batal">belum diisi</span>' !!}</td></tr>
  </tbody></table>
  @if (!$lengkap)<div class="kb-alert warn mb-2" style="font-size:13.5px"><i class="bi bi-info-circle-fill"></i><div>Buka portal SATUSEHAT → mode <b>Sandbox</b> → menu <b>Kode Akses API</b>, lalu salin <b>Client ID</b> dan <b>Client Secret</b> ke berkas
    <code>.env</code> (kunci <code>SATUSEHAT_CLIENT_ID</code> dan <code>SATUSEHAT_CLIENT_SECRET</code>). Kredensial sengaja <b>tidak</b> bisa diisi dari halaman ini agar tidak tersimpan di basis data/cadangan SQL.</div></div>@endif
  <form method="post">@csrf<button class="kb-btn" name="aksi" value="tes"{!! $lengkap ? '' : ' disabled' !!}><i class="bi bi-activity"></i> Tes koneksi</button></form>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="kb-card h-100">
    <h3 class="mb-1"><span class="ss-no">1</span> Cari pasien (NIK → ID IHS)</h3>
    <div class="kb-sub mb-2" style="font-size:13px">Di sandbox gunakan <b>NIK pasien dummy</b> dari menu Panduan Integrasi/dokumentasi sandbox SATUSEHAT. NIK tidak disimpan oleh KABARI-DOK; log hanya mencatat 4+4 digit.</div>
    <form method="post" class="d-flex gap-2">@csrf<input type="hidden" name="aksi" value="pasien"><input class="form-control" name="nik" inputmode="numeric" maxlength="16" placeholder="NIK 16 digit" required><button class="kb-btn ghost"{!! $lengkap ? '' : ' disabled' !!}>Cari</button></form>
  </div></div>
  <div class="col-lg-6"><div class="kb-card h-100">
    <h3 class="mb-1"><span class="ss-no">2</span> Pasangkan dokter dengan nakes SATUSEHAT</h3>
    <div class="kb-sub mb-2" style="font-size:13px">Cari nakes lewat NIK (sandbox: <b>NIK nakes dummy</b>), lalu pasangkan ke dokter KABARI-DOK. Dibutuhkan untuk mengirim kunjungan.</div>
    <form method="post" class="row g-2">@csrf<input type="hidden" name="aksi" value="nakes">
      <div class="col-sm-7"><select class="form-select" name="dokter" required><option value="">Pilih dokter…</option>@foreach ($dokter as $d)<option value="{{ (int) $d['id'] }}">{{ $d['nama'] . ', ' . $d['poli'] }}</option>@endforeach</select></div>
      <div class="col-sm-5 d-flex gap-2"><input class="form-control" name="nik" inputmode="numeric" maxlength="16" placeholder="NIK nakes" required><button class="kb-btn ghost"{!! $lengkap ? '' : ' disabled' !!}>Pasang</button></div>
    </form>
    @php
    $terpasang = array_filter($dokter, fn($d) => Satusehat::ambilPeta(Satusehat::kunciDokter($d['slug'])));
@endphp
@if ($terpasang)
      <div class="mt-2" style="font-size:13px">@foreach ($terpasang as $d)<div class="d-flex justify-content-between align-items-center gap-2 border-bottom py-1"><span>{{ $d['nama'] }} → <code>{{ Satusehat::ambilPeta(Satusehat::kunciDokter($d['slug'])) }}</code></span>
        <form method="post">@csrf<input type="hidden" name="aksi" value="lepas"><input type="hidden" name="dokter" value="{{ (int) $d['id'] }}"><button class="btn btn-link btn-sm p-0">lepas</button></form></div>@endforeach</div>
    @endif
  </div></div>
  <div class="col-lg-6"><div class="kb-card h-100">
    <h3 class="mb-1"><span class="ss-no">3</span> Daftarkan lokasi poli</h3>
    <div class="kb-sub mb-2" style="font-size:13px">Setiap poli didaftarkan sekali sebagai <code>Location</code> milik organisasi Anda. Dilakukan otomatis saat mengirim kunjungan bila belum ada.</div>
    <div style="max-height:220px;overflow:auto;font-size:13px">@foreach ($poli as $p)
@php
    $lid = Satusehat::ambilPeta(Satusehat::kunciPoli($p['kode']));
@endphp
      <div class="d-flex justify-content-between align-items-center gap-2 border-bottom py-1"><span>Poli {{ $p['nama'] }}</span>
        @if ($lid)<code title="{{ $lid }}">{{ substr($lid, 0, 8) }}…</code>@else<form method="post">@csrf<input type="hidden" name="aksi" value="lokasi"><input type="hidden" name="poli" value="{{ (int) $p['id'] }}"><button class="kb-btn ghost sm"{!! $lengkap ? '' : ' disabled' !!}>Daftarkan</button></form>@endif</div>
    @endforeach</div>
  </div></div>
  <div class="col-lg-6"><div class="kb-card h-100" style="border-top:5px solid var(--accent-color)">
    <h3 class="mb-1"><span class="ss-no">4</span> Kirim kunjungan (Encounter)</h3>
    <div class="kb-sub mb-2" style="font-size:13px">Data kunjungan rawat jalan dari KABARI-DOK (poli, dokter, waktu) dikirim ke SATUSEHAT untuk pasien dengan NIK yang diisi. Dokter pada kode booking harus sudah dipasangkan (langkah 2).</div>
    <form method="post" class="row g-2">@csrf<input type="hidden" name="aksi" value="encounter">
      <div class="col-sm-5"><input class="form-control" name="kode" maxlength="8" placeholder="Kode booking, cth: QYPR3C" aria-label="Kode booking (bukan nomor antrean)" value="{{ $kodeContoh }}" required></div>
      <div class="col-sm-7 d-flex gap-2"><input class="form-control" name="nik" inputmode="numeric" maxlength="16" placeholder="NIK pasien (dummy)" required><button class="kb-btn"{!! $lengkap ? '' : ' disabled' !!}><i class="bi bi-send"></i> Kirim</button></div>
    </form>
  </div></div>
</div>

<div class="kb-card" style="padding:8px">
  <div class="p-2"><h3 class="mb-0" style="font-size:1rem"><i class="bi bi-journal-text text-primary"></i> Log transaksi SATUSEHAT</h3></div>
  <table class="kb-tbl"><thead><tr><th>Waktu</th><th>Lingkungan</th><th>Resource</th><th>HTTP</th><th>Ringkasan</th><th>ID</th></tr></thead><tbody>
    @foreach ($log as $l)<tr><td data-l="Waktu">{{ date('d/m H:i:s', intdiv((int) $l['dibuat'], 1000)) }}</td><td data-l="Lingkungan">{{ $l['lingkungan'] }}</td>
      <td data-l="Resource"><span class="tag">{{ $l['method'] . ' ' . $l['resource'] }}</span></td><td data-l="HTTP"><span class="pil {!! $l['hasil'] === 'OK' ? 'ok' : 'batal' !!}">{{ (int) $l['http'] }}</span></td>
      <td data-l="Ringkasan" style="font-size:13px">{{ $l['ringkas'] }}</td><td data-l="ID" style="font-size:12px"><code>{{ $l['resource_id'] ?? '' }}</code></td></tr>@endforeach
    @if (!$log)<tr><td colspan="6" class="kb-sub">Belum ada transaksi.</td></tr>@endif
  </tbody></table>
</div>
@endsection
