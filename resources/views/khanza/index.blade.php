@use('App\Services\KhanzaSimulasi')
@use('App\Support\Kueri')
@use('App\Support\Waktu')
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>SIMRS Khanza (Simulasi)</title>
<link href="{{ url('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ url('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
<style>
  :root { --kz: #1f6f5c; --kz-d: #154d40; --kz-bg: #eef2f1; }
  body { background: var(--kz-bg); font: 14px/1.45 Tahoma, Verdana, Segoe UI, sans-serif; color: #1d2b28; }
  .kz-top { background: linear-gradient(#2a8a73, var(--kz)); color: #fff; padding: 10px 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; border-bottom: 3px solid var(--kz-d); }
  .kz-top b { font-size: 17px; letter-spacing: .3px; }
  .kz-sim { background: #ffd54a; color: #4a3500; font-weight: 700; font-size: 12px; padding: 2px 8px; border-radius: 4px; }
  .kz-top .ms-auto { font-size: 12.5px; opacity: .9; }
  .kz-tabs { background: #dfe7e5; border-bottom: 1px solid #c3cfcc; padding: 0 12px; display: flex; gap: 2px; overflow-x: auto; }
  .kz-tabs a { padding: 9px 14px; color: #1d2b28; text-decoration: none; border: 1px solid transparent; border-bottom: 0; white-space: nowrap; }
  .kz-tabs a.on { background: #fff; border-color: #c3cfcc; font-weight: 700; color: var(--kz-d); }
  .kz-box { background: #fff; border: 1px solid #c3cfcc; border-radius: 4px; padding: 14px; margin-bottom: 14px; }
  .kz-box h2 { font-size: 15px; font-weight: 700; color: var(--kz-d); border-bottom: 1px solid #e3e9e7; padding-bottom: 6px; margin-bottom: 10px; }
  .kz-tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
  .kz-tbl th { background: #e9efee; border: 1px solid #c9d4d1; padding: 5px 7px; text-align: left; }
  .kz-tbl td { border: 1px solid #dbe3e1; padding: 5px 7px; vertical-align: middle; }
  .kz-tbl tr:nth-child(even) td { background: #f7faf9; }
  .btn-kz { background: var(--kz); color: #fff; border: 1px solid var(--kz-d); } .btn-kz:hover { background: var(--kz-d); color: #fff; }
  .form-control, .form-select { font-size: 13.5px; border-radius: 3px; }
  .st { font-size: 11.5px; padding: 1px 6px; border-radius: 3px; font-weight: 700; }
  .st.ok { background: #dff3e8; color: #17663e; } .st.no { background: #fde8e8; color: #9b1c1c; } .st.wait { background: #fff4d6; color: #7a5600; }
  code { color: #8a2c55; }
</style></head>
<body>
<div class="kz-top"><i class="bi bi-hospital" style="font-size:20px"></i><b>SIMRS Khanza</b><span class="kz-sim">SIMULASI</span>
  <span style="font-size:12.5px;opacity:.9">Rawat Jalan · {{ config('kabari.hospital') }}</span>
  <span class="ms-auto">Petugas: {{ $u['nama'] }} · {{ Waktu::indo($hariIni) }} {{ Waktu::jam(Waktu::sekarang()) }} · <a href="{{ url('staf/kelola_simrs') }}" style="color:#fff">KABARI-DOK →</a></span></div>
<div class="kz-tabs">
  @foreach (['izin' => 'Izin / Perubahan Dokter', 'jadwal' => 'Jadwal Dokter', 'registrasi' => 'Registrasi Rawat Jalan', 'api' => 'Info API'] as $k => $l)
    <a href="?tab={!! $k !!}" class="{!! $tab === $k ? 'on' : '' !!}">{{ $l }}</a>
  @endforeach
</div>
<div class="container-fluid py-3" style="max-width:1150px">
  <div class="alert alert-warning py-2" style="font-size:13px"><i class="bi bi-info-circle-fill"></i> Ini <b>SIMRS tiruan untuk demo</b>, bukan SIMRS sungguhan dan bukan perangkat lunak resmi Khanza.
    Struktur datanya meniru tabel umum SIMRS Khanza. KABARI-DOK membaca data ini <b>hanya lewat API</b>, sama seperti nanti dengan SIMRS rumah sakit.</div>
  @if ($pesan)<div class="alert alert-success py-2"><i class="bi bi-check-circle-fill"></i> {{ $pesan }} <a href="{{ url('staf/kelola_simrs#api') }}">Sinkronkan di KABARI-DOK</a></div>@endif
  @if ($galat)<div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle-fill"></i> {{ $galat }}</div>@endif

@if ($tab === 'izin')
@php
    $izin = Kueri::semua('SELECT i.*, d.nm_dokter FROM khz_izin_dokter i JOIN khz_dokter d ON d.kd_dokter = i.kd_dokter ORDER BY i.id DESC LIMIT 30');
@endphp
  <div class="kz-box"><h2><i class="bi bi-calendar-x"></i> Catat izin / perubahan praktik dokter</h2>
    <form method="post" class="row g-2 align-items-end">@csrf<input type="hidden" name="aksi" value="izin">
      <div class="col-md-5"><label class="form-label mb-0">Dokter</label><select class="form-select" name="kd_dokter" required>{!! $opsiDok($pilihDok) !!}</select></div>
      <div class="col-md-2"><label class="form-label mb-0">Tanggal</label><input class="form-control" type="date" name="tanggal" value="{{ $hariIni }}" required></div>
      <div class="col-md-2"><label class="form-label mb-0">Jenis</label><select class="form-select" name="jenis" id="kzJenis"><option value="BATAL">Batal praktik</option><option value="TERLAMBAT">Terlambat</option></select></div>
      <div class="col-md-1"><label class="form-label mb-0">Menit</label><input class="form-control" type="number" name="menit" min="5" max="240" placeholder="30"></div>
      <div class="col-md-2"><button class="btn btn-kz w-100"><i class="bi bi-save"></i> Simpan</button></div>
      <div class="col-12"><input class="form-control" name="keterangan" maxlength="200" placeholder="Keterangan, mis. tindakan operasi darurat"></div>
    </form></div>
  <div class="kz-box"><h2>Riwayat izin dokter</h2>
    <table class="kz-tbl"><tr><th>ID</th><th>Dicatat</th><th>Tanggal praktik</th><th>Dokter</th><th>Jenis</th><th>Keterangan</th><th>Diambil KABARI-DOK</th></tr>
    @foreach ($izin as $i)<tr><td>{{ (int) $i['id'] }}</td><td>{{ substr($i['dibuat'], 11, 5) }}</td><td>{{ $i['tanggal'] }}</td><td>{{ $i['nm_dokter'] }}</td>
      <td>{!! $i['jenis'] === 'BATAL' ? '<span class="st no">BATAL</span>' : '<span class="st wait">TERLAMBAT ' . (int) $i['menit'] . ' mnt</span>' !!}</td><td>{{ $i['keterangan'] }}</td>
      <td>{!! (int) $i['id'] <= $izinTerakhir ? '<span class="st ok">sudah</span>' : '<span class="st wait">menunggu sinkron</span>' !!}</td></tr>@endforeach
    @if (!$izin)<tr><td colspan="7" class="text-muted">Belum ada izin dokter.</td></tr>@endif</table></div>

@elseif ($tab === 'jadwal')
@php
    $jad = Kueri::semua("SELECT hari_kerja, TIME_FORMAT(jam_mulai, '%H:%i') AS m, TIME_FORMAT(jam_selesai, '%H:%i') AS s, kd_poli, kuota FROM khz_jadwal WHERE kd_dokter = ?
        ORDER BY FIELD(hari_kerja,'SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','AKHAD'), jam_mulai", [$pilihDok]);
@endphp
  <div class="kz-box"><h2><i class="bi bi-calendar-week"></i> Jadwal praktik dokter (tabel <code>jadwal</code>)</h2>
    <form method="get" class="d-flex gap-2 mb-3"><input type="hidden" name="tab" value="jadwal"><select class="form-select" name="dokter" onchange="this.form.submit()">{!! $opsiDok($pilihDok) !!}</select></form>
    <table class="kz-tbl"><tr><th>Hari</th><th>Jam mulai</th><th>Jam selesai</th><th>Poli</th><th>Kuota</th><th style="width:170px">Aksi</th></tr>
    @foreach ($jad as $i => $j)
@php
    $f = 'fj' . $i;
@endphp
<tr>
      <td><select class="form-select form-select-sm" name="hari_kerja" form="{!! $f !!}">@foreach (KhanzaSimulasi::HARI as $hk)<option{!! $hk === $j['hari_kerja'] ? ' selected' : '' !!}>{!! $hk !!}</option>@endforeach</select></td>
      <td><input class="form-control form-control-sm" type="time" name="jam_mulai" value="{{ $j['m'] }}" form="{!! $f !!}"></td><td><input class="form-control form-control-sm" type="time" name="jam_selesai" value="{{ $j['s'] }}" form="{!! $f !!}"></td>
      <td>{{ $j['kd_poli'] }}</td><td>{{ (int) $j['kuota'] }}</td>
      <td><form method="post" id="{!! $f !!}" class="d-flex gap-1">@csrf<input type="hidden" name="kd_dokter" value="{{ $pilihDok }}"><input type="hidden" name="kembali_dokter" value="{{ $pilihDok }}">
        <input type="hidden" name="hari_lama" value="{{ $j['hari_kerja'] }}"><input type="hidden" name="mulai_lama" value="{{ $j['m'] }}">
        <button class="btn btn-kz btn-sm" name="aksi" value="jadwal_ubah">Simpan</button><button class="btn btn-outline-danger btn-sm" name="aksi" value="jadwal_hapus" onclick="return confirm('Hapus baris jadwal ini?')">Hapus</button></form></td></tr>@endforeach
    @if (!$jad)<tr><td colspan="6" class="text-muted">Belum ada jadwal.</td></tr>@endif
    <tr><td><select class="form-select form-select-sm" name="hari_kerja" form="fjBaru">@foreach (KhanzaSimulasi::HARI as $hk)<option>{!! $hk !!}</option>@endforeach</select></td>
      <td><input class="form-control form-control-sm" type="time" name="jam_mulai" required form="fjBaru"></td><td><input class="form-control form-control-sm" type="time" name="jam_selesai" required form="fjBaru"></td><td colspan="2" class="text-muted">baris baru</td>
      <td><form method="post" id="fjBaru">@csrf<input type="hidden" name="aksi" value="jadwal_tambah"><input type="hidden" name="kd_dokter" value="{{ $pilihDok }}"><input type="hidden" name="kembali_dokter" value="{{ $pilihDok }}">
        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus"></i> Tambah</button></form></td></tr></table></div>

@elseif ($tab === 'registrasi')
@php
    $reg = Kueri::semua('SELECT r.*, p.nm_pasien, p.no_tlp, d.nm_dokter, (SELECT k.kode FROM kunjungan k WHERE k.ref_simrs = CONCAT(\'KHZ:\', r.no_rawat)) AS kabari
                FROM khz_reg_periksa r JOIN khz_pasien p ON p.no_rkm_medis = r.no_rkm_medis JOIN khz_dokter d ON d.kd_dokter = r.kd_dokter WHERE r.tgl_registrasi = ? ORDER BY r.no_rawat', [$tglReg]);
@endphp
  <div class="kz-box"><h2><i class="bi bi-person-plus"></i> Registrasi rawat jalan baru (tabel <code>reg_periksa</code>)</h2>
    <form method="post" class="row g-2 align-items-end">@csrf<input type="hidden" name="aksi" value="reg_baru"><input type="hidden" name="kembali_tgl" value="{{ $tglReg }}">
      <div class="col-md-3"><label class="form-label mb-0">Nama pasien</label><input class="form-control" name="nama" maxlength="60" required></div>
      <div class="col-md-2"><label class="form-label mb-0">No. telepon / WA</label><input class="form-control" name="no_tlp" inputmode="tel" maxlength="20" required></div>
      <div class="col-md-2"><label class="form-label mb-0">Tanggal periksa</label><input class="form-control" type="date" name="tanggal" value="{{ $tglReg }}" required></div>
      <div class="col-md-3"><label class="form-label mb-0">Dokter</label><select class="form-select" name="kd_dokter" required>{!! $opsiDok($pilihDok) !!}</select></div>
      <div class="col-md-2"><label class="form-label mb-0">Cara bayar</label><select class="form-select" name="kd_pj"><option value="UMU">Umum</option><option value="BPJ">BPJS</option></select></div>
      <div class="col-md-8"><label><input type="checkbox" name="setuju_wa" value="1" checked> Pasien setuju menerima kabar jadwal lewat WhatsApp <span class="text-muted">(kolom tambahan simulasi)</span></label></div>
      <div class="col-md-4"><button class="btn btn-kz w-100"><i class="bi bi-save"></i> Simpan registrasi</button></div>
    </form></div>
  <div class="kz-box"><h2>Daftar registrasi <form method="get" class="d-inline"><input type="hidden" name="tab" value="registrasi"><input type="date" name="tgl" value="{{ $tglReg }}" onchange="this.form.submit()" class="form-control form-control-sm d-inline" style="width:auto"></form></h2>
    <table class="kz-tbl"><tr><th>No. rawat</th><th>No. reg</th><th>Pasien</th><th>Telepon</th><th>Dokter</th><th>Bayar</th><th>WA</th><th>Status</th><th>Di KABARI-DOK</th><th></th></tr>
    @foreach ($reg as $r)<tr><td>{{ $r['no_rawat'] }}</td><td>{{ $r['no_reg'] }}</td><td>{{ $r['nm_pasien'] }}</td><td>{{ $r['no_tlp'] }}</td><td>{{ $r['nm_dokter'] }}</td>
      <td>{!! $r['kd_pj'] === 'BPJ' ? 'BPJS' : 'Umum' !!}</td><td>{!! $r['setuju_wa'] ? '<span class="st ok">setuju</span>' : '<span class="st no">tidak</span>' !!}</td>
      <td>{!! $r['stts'] === 'Batal' ? '<span class="st no">Batal</span>' : e($r['stts']) !!}</td><td>{!! $r['kabari'] ? '<span class="st ok">' . e($r['kabari']) . '</span>' : '<span class="st wait">belum</span>' !!}</td>
      <td>@if ($r['stts'] !== 'Batal')<form method="post" onsubmit="return confirm('Batalkan registrasi ini?')">@csrf<input type="hidden" name="aksi" value="reg_batal"><input type="hidden" name="kembali_tgl" value="{{ $tglReg }}"><input type="hidden" name="no_rawat" value="{{ $r['no_rawat'] }}"><button class="btn btn-outline-danger btn-sm">Batal</button></form>@endif</td></tr>@endforeach
    @if (!$reg)<tr><td colspan="10" class="text-muted">Belum ada registrasi pada tanggal ini.</td></tr>@endif</table></div>

@else
@php
    $url = config('kabari.khanza_api_url') ?: url('simrs-khanza/api');
@endphp
  <div class="kz-box"><h2><i class="bi bi-plug"></i> API SIMRS (simulasi) untuk KABARI-DOK</h2>
    <table class="kz-tbl mb-3"><tr><th style="width:180px">Alamat API</th><td><code>{{ $url }}</code></td></tr>
      <tr><th>Otentikasi</th><td>Header <code>X-Token</code>: <code id="kzTok">{{ substr(KhanzaSimulasi::token(), 0, 6) }}••••••••</code> <button class="btn btn-sm btn-outline-secondary" type="button" onclick="document.getElementById('kzTok').textContent='{{ KhanzaSimulasi::token() }}'">Tampilkan</button></td></tr>
      <tr><th>Format respons</th><td><code>{"metadata":{"code":200,"message":"Ok"},"response":{"list":[…]}}</code></td></tr></table>
    <table class="kz-tbl"><tr><th>Layanan</th><th>Isi</th></tr>
      <tr><td><code>?r=ping</code></td><td>Cek koneksi</td></tr>
      <tr><td><code>?r=poliklinik</code></td><td>Daftar poliklinik (kd_poli, nm_poli)</td></tr>
      <tr><td><code>?r=dokter</code></td><td>Daftar dokter (kd_dokter, nm_dokter)</td></tr>
      <tr><td><code>?r=jadwal</code></td><td>Jadwal mingguan (kd_dokter, hari_kerja, jam_mulai, jam_selesai, kd_poli)</td></tr>
      <tr><td><code>?r=registrasi&amp;dari=…&amp;sampai=…</code></td><td>Registrasi rawat jalan + data pasien (nama, telepon, persetujuan WA)</td></tr>
      <tr><td><code>?r=izin&amp;sejak_id=N</code></td><td>Izin/perubahan praktik dokter sejak ID tertentu</td></tr></table></div>
@endif
</div>
<script src="{{ url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body></html>
