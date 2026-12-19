@extends('layouts.staf', ['title' => 'Cuti Dokter', 'aktif' => 'cuti'])
@use('App\Services\CutiDokter')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h"><div><h1>Cuti Dokter</h1><div class="kb-sub">Pada tanggal cuti, pasien tidak bisa mendaftar. Jadwal mingguan tidak berubah dan kembali normal setelah cuti selesai.</div></div></div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif

<div class="row g-3">
  <div class="col-lg-5"><form class="kb-card kb-form" method="post" action="{{ url('staf/cuti') }}">
    @csrf
    @if ($dampak)
      @php
          $jumlah = array_sum(array_column($dampak, 'pasien'));
          $nama = collect($dokter)->firstWhere('id', $f['dokter_id'])['nama'] ?? '';
      @endphp
      @foreach ($f as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
      <input type="hidden" name="yakin" value="1">
      <h3 class="mb-2">Ada {{ $jumlah }} pasien terdaftar</h3>
      <p class="kb-sub">{{ $nama }}, cuti {{ CutiDokter::rentang($f['mulai'], $f['selesai']) }}. Sesi berikut akan <b>dibatalkan</b> dan pasiennya dikabari lewat WhatsApp untuk memilih jadwal lain:</p>
      <ul class="mb-3">@foreach ($dampak as $s)<li>{{ Waktu::indo($s['tanggal']) }}, {{ $s['jam_mulai'] }}–{{ $s['jam_selesai'] }} · <b>{{ (int) $s['pasien'] }} pasien</b></li>@endforeach</ul>
      <div class="d-flex gap-2 flex-wrap"><button class="kb-btn" type="submit"><i class="bi bi-check2"></i> Simpan &amp; kabari pasien</button><a class="kb-btn ghost" href="{{ url('staf/cuti') }}">Batal</a></div>
    @else
      <h3 class="mb-3">Tambah cuti</h3>
      <div class="mb-3"><label for="dokter_id">Dokter</label><select class="form-control" id="dokter_id" name="dokter_id" required><option value="">Pilih dokter</option>
        @foreach ($dokter as $d)<option value="{{ (int) $d['id'] }}"{!! $f['dokter_id'] === (int) $d['id'] ? ' selected' : '' !!}>{{ $d['nama'] }} ({{ $d['poli'] }})</option>@endforeach</select></div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6"><label for="mulai">Mulai</label><input class="form-control" type="date" id="mulai" name="mulai" min="{{ $hariIni }}" value="{{ $f['mulai'] }}" required></div>
        <div class="col-sm-6"><label for="selesai">Selesai</label><input class="form-control" type="date" id="selesai" name="selesai" min="{{ $hariIni }}" value="{{ $f['selesai'] }}" required></div>
      </div>
      <div class="mb-3"><label for="keterangan">Catatan internal (opsional)</label><input class="form-control" id="keterangan" name="keterangan" maxlength="200" value="{{ $f['keterangan'] }}" autocomplete="off"><div class="kb-sub mt-1">Hanya terlihat oleh admin dan admisi. Pasien hanya melihat tulisan "Cuti".</div></div>
      <button class="kb-btn w-100" type="submit"><i class="bi bi-calendar-x"></i> Simpan cuti</button>
      <div class="kb-sub mt-2">Bila ada pasien yang sudah terdaftar, daftarnya ditampilkan dulu sebelum disimpan.</div>
    @endif
  </form></div>

  <div class="col-lg-7"><div class="kb-card" style="padding:8px">
    <table class="kb-tbl"><thead><tr><th>Dokter</th><th>Tanggal cuti</th><th>Catatan</th><th></th></tr></thead><tbody>
    @foreach ($daftar as $c)
      <tr><td data-l="Dokter"><b style="color:var(--heading-color)">{{ $c['dokter'] }}</b><br><span class="kb-sub">{{ $c['poli'] }}</span></td>
        <td data-l="Tanggal cuti">{{ CutiDokter::rentang($c['mulai'], $c['selesai']) }}{!! $c['mulai'] <= $hariIni ? '<br><span class="pil telat">Sedang cuti</span>' : ($c['diingatkan'] ? '<br><span class="kb-sub">Dokter sudah diingatkan lewat WA</span>' : '') !!}</td>
        <td data-l="Catatan">{{ $c['keterangan'] ?? '-' }}</td>
        <td><form method="post" action="{{ url('staf/cuti') }}" onsubmit="return confirm('Hapus cuti ini? Sesi praktik dibuka lagi.')">@csrf<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="{{ (int) $c['id'] }}">
          <button class="kb-btn sm ghost"><i class="bi bi-trash"></i> Hapus</button></form></td></tr>
    @endforeach
    @if (!$daftar)<tr><td colspan="4" class="kb-sub">Belum ada dokter yang cuti.</td></tr>@endif
    </tbody></table></div></div>
</div>
@endsection
