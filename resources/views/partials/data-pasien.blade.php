{{-- Bagian "siapa pasiennya" pada formulir pendaftaran: pasien lama (RM + tanggal lahir) atau pasien baru. Perilaku: assets/js/daftar.js --}}
@use('App\Services\KhanzaSimulasi')
@use('App\Services\PasienSimrs')
@use('App\Support\Waktu')
@php
    $hariIni = Waktu::tanggal(Waktu::sekarang());
@endphp
<div class="mb-3">
  <label>Apakah pasien pernah berobat di rumah sakit ini?</label>
  <div class="kb-bayar" role="radiogroup" aria-label="Pasien lama atau baru">
    <input type="radio" name="pasien" id="psLama" value="LAMA"{!! $isi['pasien'] === 'LAMA' ? ' checked' : '' !!}>
    <label for="psLama"><i class="bi bi-folder2-open"></i><b>Pasien lama</b><small>Sudah punya nomor rekam medis</small></label>
    <input type="radio" name="pasien" id="psBaru" value="BARU"{!! $isi['pasien'] === 'BARU' ? ' checked' : '' !!}>
    <label for="psBaru"><i class="bi bi-person-plus"></i><b>Pasien baru</b><small>Belum pernah berobat di sini</small></label>
  </div>
</div>

{{-- ---------- pasien lama ---------- --}}
<div id="bagianLama" class="d-none">
  <div class="row g-3 mb-3">
    <div class="col-sm-6">
      <label for="no_rm">Nomor rekam medis (No. RM)</label>
      <input class="form-control" id="no_rm" name="no_rm" value="{{ $isi['noRm'] }}" inputmode="numeric" maxlength="{{ PasienSimrs::PANJANG_RM }}" autocomplete="off" placeholder="{{ PasienSimrs::PANJANG_RM }} angka">
    </div>
    <div class="col-sm-6">
      <label for="tgl_lahir_lama">Tanggal lahir pasien</label>
      <input class="form-control" id="tgl_lahir_lama" name="tgl_lahir_lama" type="date" min="1900-01-01" max="{{ $hariIni }}" value="{{ $isi['tglLahirLama'] }}">
    </div>
  </div>
  <button type="button" class="kb-btn ghost w-100 mb-3" id="btnCekRm"><i class="bi bi-search"></i> Cek data pasien</button>
  <div id="hasilRm" aria-live="polite"></div>

  <details class="kb-foto-rm mb-3" id="fotoRm" open>
    <summary><i class="bi bi-question-circle"></i> Nomor rekam medis yang mana?</summary>
    <img src="{{ url('assets/img/contoh-nomor-rm.jpg') }}" width="738" height="605" alt="Sampul rekam medis. Nomor rekam medis berada pada kotak-kotak di bawah tulisan No. RM, di sisi kanan.">
    <div class="kb-sub">Lihat kotak di bawah tulisan <b>No. RM</b> di sisi kanan sampul rekam medis, lalu ketik angkanya dari atas ke bawah.</div>
  </details>

  @if (config('kabari.demo_mode'))
  <div class="kb-demo-tag mb-3" id="dummyRm"><i class="bi bi-info-circle-fill"></i><div><b>Mode demo:</b> data dari SIMRS simulasi, bukan pasien sungguhan. Klik salah satu pasien dummy:
    <span class="kb-uji">@foreach (KhanzaSimulasi::PASIEN_LAMA as $p)<button type="button" data-rm="{{ $p[0] }}" data-lahir="{{ $p[2] }}" title="{{ $p[1] }}, lahir {{ date('d-m-Y', strtotime($p[2])) }}">{{ $p[0] }}</button>@endforeach</span></div></div>
  @endif
</div>

{{-- ---------- pasien baru ---------- --}}
<div id="bagianBaru" class="d-none">
  <div class="mb-3">
    <label for="nama">Nama pasien</label>
    <input class="form-control" id="nama" name="nama" value="{{ $isi['nama'] }}" autocomplete="name" maxlength="100" placeholder="Sesuai KTP / kartu keluarga">
  </div>
  <div class="row g-3 mb-3">
    <div class="col-sm-6">
      <label for="tgl_lahir">Tanggal lahir</label>
      <input class="form-control" id="tgl_lahir" name="tgl_lahir" type="date" min="1900-01-01" max="{{ $hariIni }}" value="{{ $isi['tglLahir'] }}">
    </div>
    <div class="col-sm-6">
      <label>Jenis kelamin</label>
      <div class="kb-jk" role="radiogroup" aria-label="Jenis kelamin">
        <input type="radio" name="jk" id="jkL" value="L"{!! $isi['jk'] === 'L' ? ' checked' : '' !!}><label for="jkL">Laki-laki</label>
        <input type="radio" name="jk" id="jkP" value="P"{!! $isi['jk'] === 'P' ? ' checked' : '' !!}><label for="jkP">Perempuan</label>
      </div>
    </div>
  </div>
  <div class="mb-3">
    <label for="alamat">Alamat</label>
    <input class="form-control" id="alamat" name="alamat" value="{{ $isi['alamat'] }}" autocomplete="street-address" maxlength="200" placeholder="Jalan, desa/kelurahan, kota">
  </div>
</div>

{{-- ---------- nomor WA (dipakai keduanya) ---------- --}}
<div id="bagianWa" class="d-none mb-3">
  <div id="waTersimpan" class="d-none">
    <label>Nomor WhatsApp</label>
    <div class="kb-wa-simpan"><span><i class="bi bi-whatsapp"></i> <b data-wa></b></span><button type="button" class="kb-btn ghost sm" id="btnUbahWa"><i class="bi bi-pencil"></i> Ubah nomor</button></div>
    <div class="kb-sub mt-1">Masih aktif? Bila sudah ganti nomor, klik <b>Ubah nomor</b> agar kabar WhatsApp tetap sampai.</div>
    @if (config('kabari.demo_mode'))
    <div class="kb-sub mt-1" style="font-size:12.5px"><b>Mode demo:</b> nomor contoh tidak dikirimi WA asli. Untuk mencoba WA asli, ubah ke nomor Anda.</div>
    @endif
  </div>
  <div id="waIsi">
    <label for="no_wa">Nomor WhatsApp aktif</label>
    <input class="form-control" id="no_wa" name="no_wa" value="{{ $isi['noWa'] }}" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" maxlength="20">
    <div class="kb-sub mt-1">Kabar jadwal dan nomor antrean dikirim ke nomor ini. <button type="button" class="kb-tautan d-none" id="btnBatalWa">Tetap pakai nomor lama</button></div>
  </div>
</div>
