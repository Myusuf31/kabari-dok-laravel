@extends('layouts.staf', ['title' => $d ? 'Ubah Dokter' : 'Tambah Dokter', 'aktif' => 'kelola_dokter'])
@use('App\Services\KelolaDokter')
@use('App\Services\Publik')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h"><div><a class="kb-sub" href="{{ url('staf/kelola_dokter') }}"><i class="bi bi-arrow-left"></i> Daftar dokter</a><h1 class="mt-1">{!! $d ? 'Ubah Dokter' : 'Tambah Dokter' !!}</h1></div></div>
@if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif
<form method="post" enctype="multipart/form-data" action="{{ url('staf/kelola_dokter_form') }}" class="kb-form">
  @csrf<input type="hidden" name="id" value="{{ (int) $id }}">
  <div class="row g-3">
    <div class="col-lg-7"><div class="kb-card">
      <h3 class="mb-3">Data dokter</h3>
      <div class="mb-3"><label for="nama">Nama lengkap dengan gelar</label><input class="form-control" id="nama" name="nama" value="{{ $f['nama'] }}" required maxlength="160" placeholder="dr. Nama Lengkap, Sp.XX"></div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6"><label for="poli_id">Klinik</label><select class="form-control" id="poli_id" name="poli_id">@foreach ($polis as $p)<option value="{{ (int) $p['id'] }}"{!! (int) $f['poli_id'] === (int) $p['id'] ? ' selected' : '' !!}>{{ $p['nama'] }}</option>@endforeach</select></div>
        <div class="col-sm-6"><label for="spesialis">Spesialisasi (tampil di profil)</label><input class="form-control" id="spesialis" name="spesialis" value="{{ $f['spesialis'] }}" maxlength="120" placeholder="kosong = nama klinik"></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6"><label for="no_wa">WhatsApp dokter</label><input class="form-control" id="no_wa" name="no_wa" value="{{ $f['no_wa'] }}" required inputmode="tel" placeholder="08xxxxxxxxxx"><div class="kb-sub mt-1">Untuk konfirmasi praktik lewat tombol WA.</div></div>
        <div class="col-sm-6"><label for="avg_min">Lama layanan / pasien (menit)</label><input class="form-control" id="avg_min" name="avg_min" value="{{ rtrim(rtrim(number_format((float) $f['avg_min'], 1, '.', ''), '0'), '.') }}" required inputmode="decimal"><div class="kb-sub mt-1">Dasar estimasi jam; menyesuaikan otomatis dari data layanan.</div></div>
      </div>
      <div class="mb-3"><label for="kode_simrs">Kode dokter di SIMRS (opsional)</label><input class="form-control" id="kode_simrs" name="kode_simrs" value="{{ $f['kode_simrs'] ?? '' }}" maxlength="30" placeholder="mis. D0123"><div class="kb-sub mt-1">Untuk pencocokan data saat impor/ekspor dan integrasi SIMRS nanti.</div></div>
      <div class="mb-3"><label for="profil">Profil singkat (opsional, tampil di halaman profil)</label><textarea class="form-control" id="profil" name="profil" rows="4" maxlength="1500" placeholder="Pendidikan, keahlian, atau minat klinis. Kosongkan bila belum ada.">{{ $f['profil'] }}</textarea></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"{!! $f['aktif'] ? ' checked' : '' !!}><label class="form-check-label fw-normal" for="aktif">Aktif (tampil di situs dan dibuatkan sesi praktik). Hapus centang untuk menonaktifkan dokter.</label></div>
    </div></div>
    <div class="col-lg-5">
      <div class="kb-card mb-3">
        <h3 class="mb-3">Foto</h3>
        <div class="d-flex gap-3 align-items-center mb-3">{!! Publik::fotoHtml(['slug' => $d['slug'] ?? 'x', 'nama' => $f['nama']], 'lg') !!}
          <div class="kb-sub">JPG/PNG/WEBP, maks 3 MB.<br>Foto potret (kepala &amp; bahu) hasilnya paling baik.</div></div>
        <input class="form-control" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
        @if ($fotoUrl)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="hf" name="hapus_foto" value="1"><label class="form-check-label fw-normal" for="hf">Hapus foto saat ini</label></div>@endif
      </div>
      <div class="kb-card">
        <h3 class="mb-1">Jadwal praktik mingguan</h3>
        <div class="kb-sub mb-3">Format <b>09:00-11:00</b>. Beberapa jam dipisah koma (<b>09:00-11:00, 15:00-17:00</b>). Kosongkan bila libur.</div>
        @foreach (KelolaDokter::URUT_HARI as $h)
          <div class="row g-2 align-items-center mb-2"><div class="col-4"><label class="mb-0" for="jam{!! $h !!}">{{ Waktu::HARI[$h] }}</label></div>
            <div class="col-8"><input class="form-control" id="jam{!! $h !!}" name="jam[{!! $h !!}]" value="{{ $jadwalTeks[$h] ?? '' }}" placeholder="libur" autocomplete="off"></div></div>
        @endforeach
      </div>
    </div>
  </div>
  <div class="d-flex gap-2 mt-3"><button class="kb-btn" type="submit"><i class="bi bi-check2"></i> Simpan</button><a class="kb-btn ghost" href="{{ url('staf/kelola_dokter') }}">Batal</a></div>
</form>
@endsection
