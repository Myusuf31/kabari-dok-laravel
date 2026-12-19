@extends('layouts.staf', ['title' => 'Integrasi SIMRS', 'aktif' => 'kelola_simrs'])
@use('App\Services\SimrsApi')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h"><div><h1>Integrasi SIMRS</h1><div class="kb-sub">KABARI-DOK berdiri sendiri dan mengambil data dari SIMRS lewat API (hanya membaca).</div></div>
  @if ($apiAktif)<span class="pil ok"><i class="bi bi-plug-fill"></i> Tersambung lewat API{!! $apiSim ? ' · SIMRS simulasi' : '' !!}</span>
  @else<span class="pil telat"><i class="bi bi-plug"></i> Sambungan API nonaktif</span>@endif</div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif

<div class="kb-card mb-3" id="api" style="border-top:5px solid var(--accent-color)">
  <div class="d-flex justify-content-between flex-wrap gap-2 align-items-start">
    <div><h3 class="mb-1"><i class="bi bi-arrow-left-right text-primary"></i> Sambungan API SIMRS</h3>
      <div class="kb-sub">Tiap {!! SimrsApi::INTERVAL_DTK !!} detik (saat dasbor staf terbuka / lewat cron) KABARI-DOK mengambil: <b>poli & dokter</b>, <b>jadwal mingguan</b>, <b>izin/perubahan praktik dokter</b>, dan <b>registrasi rawat jalan</b> (hari ini s.d. +2).
        Perubahan jadwal dari SIMRS otomatis dikabarkan ke pasien lewat WA.</div></div>
    @if ($apiSim && config('kabari.demo_mode'))<a class="kb-btn ghost sm" href="{{ url('simrs-khanza') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka SIMRS Khanza (simulasi)</a>@endif
  </div>
  @if ($apiSim)<div class="kb-alert warn mt-2 mb-0" style="font-size:13px"><i class="bi bi-info-circle-fill"></i><div><b>Sumber data: SIMRS Khanza SIMULASI</b>, yaitu SIMRS tiruan di server yang sama, menyediakan API dengan struktur data seperti Khanza.
    Adaptor KABARI-DOK di halaman ini <b>berjalan sungguhan</b> (memanggil API, membandingkan, menerapkan). Untuk SIMRS vendor rumah sakit: ganti alamat API & token, lalu sesuaikan pemetaan data bila formatnya berbeda.</div></div>@endif
  <div class="row g-3 mt-1">
    <div class="col-lg-6">
      <form method="post" action="{{ url('staf/kelola_simrs') }}" class="kb-form">
        @csrf<input type="hidden" name="aksi" value="api_simpan">
        <label>Alamat API SIMRS</label><input class="form-control mb-2" name="api_url" value="{{ $apiUrl }}" placeholder="https://simrs.rs.local/api" maxlength="300">
        <label>Token API <span class="kb-sub">(kosongkan bila tidak diganti)</span></label><input class="form-control mb-2" name="api_token" type="password" autocomplete="new-password" placeholder="{!! $apiTok ? 'tersimpan: ' . e(substr($apiTok, 0, 4)) . '••••••' : 'belum diisi' !!}">
        <label class="d-flex align-items-center gap-2 mb-2" style="font-weight:400"><input type="checkbox" name="api_aktif" value="1"{!! $apiAktif ? ' checked' : '' !!}> Aktifkan sinkron otomatis</label>
        <button class="kb-btn ghost sm" type="submit"><i class="bi bi-save"></i> Simpan pengaturan</button>
      </form>
    </div>
    <div class="col-lg-6">
      <form method="post" action="{{ url('staf/kelola_simrs#api') }}" class="d-flex gap-2 flex-wrap mb-2">@csrf
        <button class="kb-btn ghost" name="aksi" value="api_tes"><i class="bi bi-activity"></i> Tes koneksi</button>
        <button class="kb-btn" name="aksi" value="api_sinkron"><i class="bi bi-arrow-repeat"></i> Sinkronkan sekarang</button>
      </form>
      @if ($apiHasil)<div class="kb-alert {!! $apiHasil['ok'] ? 'ok' : 'err' !!} mb-2"><i class="bi {!! $apiHasil['ok'] ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' !!}"></i><div>{{ $apiHasil['teks'] }}
        @php
    $dt = $apiHasil['detail'] ?? null;
@endphp
@if ($dt)
<ul class="mb-0 mt-1" style="font-size:13px;padding-left:1.1rem">
          @foreach (array_merge(array_map(fn($x) => 'Jadwal diperbarui: ' . $x, $dt['jadwal_berubah']), $dt['izin_diterapkan'], array_map(fn($x) => 'Dilewati: ' . $x, array_merge($dt['izin_dilewati'], $dt['registrasi_dilewati'])),
                array_map(fn($x) => 'Dokter belum dikenali: ' . $x, $dt['dokter_tak_dikenal'])) as $b)
<li>{{ $b }}</li>@endforeach</ul>@endif</div></div>@endif
      <div class="kb-sub" style="font-size:13px"><b>Sinkron terakhir:</b> {!! $sync ? e(($sync['tanggal'] ?? '') . ' ' . ($sync['jam'] ?? '') . ': ' . ($sync['ringkas'] ?? '')) : 'belum pernah' !!}</div>
    </div>
  </div>
</div>

<div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Selain API, pertukaran data juga bisa lewat <b>berkas CSV</b> (di bawah) untuk SIMRS yang belum menyediakan API. Lihat juga <a href="{{ url('integrasi') }}">Kesiapan Integrasi</a>.
  @if (config('kabari.demo_mode'))<br><b>Mode demo:</b> kode dokter di bawah (DR001, DR002, …) adalah <b>kode contoh</b>; ganti dengan kode asli dari SIMRS.@endif</div></div>

<div class="row g-3">
  <div class="col-lg-6"><div class="kb-card h-100">
    <h3 class="mb-1"><i class="bi bi-file-earmark-arrow-up text-primary"></i> Impor jadwal dokter (CSV)</h3>
    <div class="kb-sub mb-3">Format kolom: <code>kode_dokter, hari, jam_mulai, jam_selesai</code>. Hari: Senin–Minggu atau 1–7. Satu baris per rentang jam.
      Dokter dicocokkan lewat <b>Kode SIMRS</b>. Jadwal dokter yang ada di berkas akan <b>menggantikan</b> jadwal mingguannya; sesi mendatang menyesuaikan.</div>
    <form method="post" enctype="multipart/form-data" action="{{ url('staf/kelola_simrs') }}" class="kb-form">
      @csrf
      <input class="form-control mb-2" type="file" name="berkas" accept=".csv,text/csv,text/plain" required>
      <div class="d-flex gap-2 flex-wrap">
        <button class="kb-btn ghost" type="submit" name="aksi" value="periksa"><i class="bi bi-search"></i> Periksa dulu</button>
        <button class="kb-btn" type="submit" name="aksi" value="impor" onclick="return confirm('Terapkan jadwal dari berkas? Jadwal mingguan dokter yang ada di berkas akan diganti.')"><i class="bi bi-check2"></i> Terapkan</button>
        <a class="kb-btn ghost" href="{{ url('staf/simrs_unduh?jenis=templat') }}"><i class="bi bi-download"></i> Unduh templat</a>
      </div>
    </form>
    @if ($hasil)
      <div class="mt-3 kb-sub" style="color:var(--heading-color)">
        <b>{!! $hasil['diterapkan'] ? 'Diterapkan' : 'Hasil pemeriksaan' !!}:</b> {{ (int) $hasil['dokter_cocok'] }} dokter cocok{!! $hasil['kode_tak_dikenal'] ? ', kode tak dikenal: <b>' . e(implode(', ', $hasil['kode_tak_dikenal'])) . '</b>' : '' !!}.
        @if ($hasil['diterapkan']) Sesi kosong dihapus: {{ (int) $hasil['sesi_dihapus'] }}.@if ($hasil['sesi_berpasien_tidak_cocok']) <b>Perhatian:</b> {{ (int) $hasil['sesi_berpasien_tidak_cocok'] }} sesi berpasien tidak lagi sesuai jadwal. Tangani manual dari Ringkasan.@endif
@endif
        @if ($hasil['dokter'])<div class="mt-1" style="font-size:12.5px">{{ implode('; ', array_slice($hasil['dokter'], 0, 6)) }}{!! count($hasil['dokter']) > 6 ? '; …' : '' !!}</div>@endif
        @foreach (array_slice($hasil['galat'], 0, 8) as $g)<div style="color:var(--kb-batal)"><i class="bi bi-x-circle"></i> {{ $g }}</div>@endforeach
      </div>
    @endif
  </div></div>

  <div class="col-lg-6"><div class="kb-card h-100">
    <h3 class="mb-1"><i class="bi bi-file-earmark-arrow-down text-primary"></i> Ekspor antrean (CSV)</h3>
    <div class="kb-sub mb-3">Daftar pasien terdaftar per tanggal (nomor antrean, kode booking, jenis pasien Umum/BPJS) untuk dimasukkan ke SIMRS. Berkas memuat <b>data pribadi pasien</b>. Simpan dan bagikan seperlunya. Setiap ekspor dicatat.</div>
    <form method="get" action="{{ url('staf/simrs_unduh') }}" class="d-flex gap-2 flex-wrap">
      <input type="hidden" name="jenis" value="antrean">
      <input class="form-control" type="date" name="tanggal" value="{{ Waktu::tanggal(Waktu::sekarang()) }}" style="max-width:190px" required>
      <button class="kb-btn" type="submit"><i class="bi bi-download"></i> Unduh CSV</button>
    </form>
    <hr style="border-color:var(--kb-line)">
    <div class="kb-sub" style="font-size:13px"><i class="bi bi-cloud-arrow-up"></i> <b>Kirim balik ke SIMRS</b> (mis. pasien reschedule/batal) belum tersedia: KABARI-DOK sengaja hanya membaca SIMRS. Bila vendor menyediakan API tulis, bagian ini ditambahkan.</div>
  </div></div>

  <div class="col-12"><div class="kb-card">
    <h3 class="mb-1"><i class="bi bi-diagram-3 text-primary"></i> Kode padanan dokter <span class="kb-sub" style="font-size:.85rem">({!! $terisi !!} dari {!! count($dokter) !!} terisi)</span></h3>
    <div class="kb-sub mb-3">Kode dokter di SIMRS rumah sakit. Dipakai untuk mencocokkan data saat impor/ekspor dan, nanti, sinkronisasi otomatis.</div>
    <form method="post" action="{{ url('staf/kelola_simrs') }}" class="kb-form">
      @csrf<input type="hidden" name="aksi" value="kode">
      <div class="row g-2">
        @foreach ($dokter as $d)
          <div class="col-md-6 col-xl-4"><div class="d-flex gap-2 align-items-center">
            <input class="form-control" style="max-width:120px" name="kode[{{ (int) $d['id'] }}]" value="{{ $d['kode_simrs'] }}" maxlength="30" placeholder="kode" aria-label="Kode SIMRS {{ $d['nama'] }}">
            <div style="min-width:0"><div style="font-size:13.5px;color:var(--heading-color);white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $d['nama'] }}">{{ $d['nama'] }}</div><div class="kb-sub" style="font-size:12px">{{ $d['klinik'] }}</div></div>
          </div></div>
        @endforeach
      </div>
      <button class="kb-btn mt-3" type="submit"><i class="bi bi-check2"></i> Simpan kode</button>
    </form>
  </div></div>

  <div class="col-12"><div class="kb-card" style="padding:8px">
    <div class="p-2"><h3 class="mb-0" style="font-size:1rem"><i class="bi bi-journal-text text-primary"></i> Log pertukaran data</h3></div>
    <table class="kb-tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th>Ringkasan</th><th>Oleh</th><th>Hasil</th></tr></thead><tbody>
      @foreach ($log as $l)
        <tr><td data-l="Waktu">{{ Waktu::jam((int) $l['dibuat']) }} · {{ Waktu::pendek(Waktu::tanggal((int) $l['dibuat'])) }}</td><td data-l="Jenis"><span class="tag">{{ $l['jenis'] }}</span></td>
          <td data-l="Ringkasan">{{ $l['ringkas'] }}</td><td data-l="Oleh">{{ $l['oleh'] }}</td><td data-l="Hasil"><span class="pil {!! $l['hasil'] === 'OK' ? 'ok' : 'batal' !!}">{{ $l['hasil'] }}</span></td></tr>
      @endforeach
      @if (!$log)<tr><td colspan="5" class="kb-sub">Belum ada pertukaran data.</td></tr>@endif
    </tbody></table>
  </div></div>
</div>
@endsection
