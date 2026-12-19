@extends('layouts.staf', ['title' => 'Akun Staf', 'aktif' => 'kelola_akun'])
@use('App\Services\Akses')

@section('isi')
<div class="staf-h"><div><h1>Akun Staf</h1><div class="kb-sub">Buat akun admisi, perawat poli, dokter, humas, atau superadmin. Kata sandi disimpan terenkripsi (tidak bisa dilihat, hanya diganti).</div></div>
  @if (!$form)<a class="kb-btn" href="{{ url('staf/kelola_akun?baru=1') }}"><i class="bi bi-person-plus"></i> Tambah akun</a>@endif</div>
@include('partials.flash')
@if ($galat)<div class="kb-alert err mb-3" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ $galat }}</div></div>@endif

@if ($form)
<form method="post" action="{{ url('staf/kelola_akun') }}" class="kb-card kb-form mb-4" style="max-width:720px" autocomplete="off">
  @csrf<input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="{{ (int) $id }}">
  <h3 class="mb-3">{!! $edit ? 'Ubah akun ' . e($edit['username']) : 'Akun baru' !!}</h3>
  <div class="row g-3 mb-3">
    <div class="col-sm-6"><label for="username">Nama pengguna</label><input class="form-control" id="username" name="username" value="{{ $f['username'] }}" required maxlength="40" autocapitalize="none"></div>
    <div class="col-sm-6"><label for="nama">Nama tampil</label><input class="form-control" id="nama" name="nama" value="{{ $f['nama'] }}" required maxlength="120"></div>
    <div class="col-sm-6"><label for="role">Peran</label><select class="form-control" id="role" name="role">@foreach (Akses::NAMA_PERAN as $k => $v)<option value="{!! $k !!}"{!! $f['role'] === $k ? ' selected' : '' !!}>{{ $v }}</option>@endforeach</select></div>
    <div class="col-sm-6" id="boxPoli"><label for="poli_id">Klinik (khusus Perawat Poli)</label><select class="form-control" id="poli_id" name="poli_id"><option value="">-</option>@foreach ($polis as $p)<option value="{{ (int) $p['id'] }}"{!! (int) $f['poli_id'] === (int) $p['id'] ? ' selected' : '' !!}>{{ $p['nama'] }}</option>@endforeach</select></div>
    <div class="col-sm-6" id="boxDokter"><label for="dokter_id">Dokter (khusus akun Dokter)</label><select class="form-control" id="dokter_id" name="dokter_id"><option value="">-</option>@foreach ($dokters as $dk)<option value="{{ (int) $dk['id'] }}"{!! (int) $f['dokter_id'] === (int) $dk['id'] ? ' selected' : '' !!}>{{ $dk['nama'] }}</option>@endforeach</select></div>
    <div class="col-sm-6"><label for="password">{!! $edit ? 'Kata sandi baru (kosongkan bila tidak diganti)' : 'Kata sandi (min. 8 karakter)' !!}</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password"{!! $edit ? '' : ' required' !!} minlength="8"></div>
  </div>
  <div class="d-flex gap-2"><button class="kb-btn" type="submit"><i class="bi bi-check2"></i> Simpan</button><a class="kb-btn ghost" href="{{ url('staf/kelola_akun') }}">Batal</a></div>
</form>
<script>
(function () { var r = document.getElementById('role'); function t() { document.getElementById('boxPoli').style.display = r.value === 'PERAWAT_POLI' ? '' : 'none'; document.getElementById('boxDokter').style.display = r.value === 'DOKTER' ? '' : 'none'; } r.addEventListener('change', t); t(); })();
</script>
@endif
<div class="kb-card" style="padding:8px"><table class="kb-tbl"><thead><tr><th>Pengguna</th><th>Nama</th><th>Peran</th><th>Terkait</th><th></th></tr></thead><tbody>
@foreach ($users as $x)
  <tr><td data-l="Pengguna"><b>{{ $x['username'] }}</b>{!! (int) $x['id'] === (int) $u['id'] ? ' <span class="tag online">Anda</span>' : '' !!}</td><td data-l="Nama">{{ $x['nama'] }}</td>
    <td data-l="Peran"><span class="tag">{{ Akses::NAMA_PERAN[$x['role']] ?? $x['role'] }}</span></td>
    <td data-l="Terkait">{!! e($x['dokter'] ?: ($x['role'] === 'PERAWAT_POLI' ? ($x['poli'] ? 'Klinik ' . $x['poli'] : '') : '')) ?: '-' !!}</td>
    <td class="d-flex gap-2 flex-wrap"><a class="kb-btn sm ghost" href="{{ url('staf/kelola_akun?id=' . $x['id']) }}"><i class="bi bi-pencil"></i> Ubah</a>
      @if ($x['role'] === 'DOKTER' && $x['dokter_id'])<a class="kb-btn sm ghost" href="{{ url('staf/wajah?dokter=' . $x['dokter_id']) }}"><i class="bi bi-person-bounding-box"></i> {{ $x['wajah'] ? 'Wajah terdaftar' : 'Daftarkan wajah' }}</a>@endif
      @if ((int) $x['id'] !== (int) $u['id'])<form method="post" action="{{ url('staf/kelola_akun') }}" onsubmit="return confirm('Hapus akun {{ $x['username'] }}?')">@csrf<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="{{ (int) $x['id'] }}"><button class="kb-btn sm danger" type="submit"><i class="bi bi-trash"></i></button></form>@endif</td></tr>
@endforeach
</tbody></table></div>
@endsection
