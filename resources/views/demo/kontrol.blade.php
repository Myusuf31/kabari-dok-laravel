@extends('layouts.staf', ['title' => 'Kontrol Demo', 'aktif' => 'demo'])
@use('App\Services\WaGateway')
@use('App\Support\Waktu')

@section('isi')
<div class="staf-h"><div><h1>Kontrol Demo</h1><div class="kb-sub">Atur jam sistem dan jalankan proses terjadwal supaya skenario bisa diperagakan tanpa menunggu. Tidak aktif saat produksi.</div></div></div>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="kb-card mb-3">
      <div class="kb-sub">Jam sistem</div>
      <div id="kcJam" style="font:800 2.2rem/1.1 var(--heading-font);color:var(--heading-color)">—</div>
      <div class="kb-sub" id="kcInfo"></div>
      <hr style="border-color:var(--kb-line)">
      <div class="mb-2"><b style="color:var(--heading-color)">Lompat ke</b></div>
      <form class="d-flex gap-2 flex-wrap mb-2" id="kcForm">
@php
    $hn = Waktu::tanggal((int) (microtime(true) * 1000));
@endphp
        <input class="form-control" name="tanggal" type="date" value="{{ $hn }}" min="{{ Waktu::tambahHari($hn, -1) }}" max="{{ Waktu::tambahHari($hn, 60) }}" style="max-width:170px" required>
        <input class="form-control" name="jam" type="time" value="06:00" style="max-width:130px" required>
        <button class="kb-btn" type="submit">Atur hari &amp; jam</button>
      </form>
      <div class="kb-sub mb-2" id="kcHariPilih" style="font-size:12.5px"></div>
      <div class="d-flex gap-2 flex-wrap"><button class="kb-btn sm ghost" data-geser="15">+15 menit</button><button class="kb-btn sm ghost" data-geser="30">+30 menit</button><button class="kb-btn sm ghost" data-geser="60">+1 jam</button><button class="kb-btn sm ghost" data-geser="1440">+1 hari</button><button class="kb-btn sm ghost" data-nyata="1">Kembali ke waktu nyata</button></div>
      <div class="kb-sub mt-2" style="font-size:12.5px">Seluruh situs (pendaftaran, Pantau Poli, tiket, WA) mengikuti hari &amp; jam ini. Konfirmasi ke dokter terkirim otomatis saat waktu mencapai 24 jam sebelum praktik (sekali per sesi). Dokter yang tidak praktik pada hari tersebut tidak bisa dipilih.</div>
    </div>
    <div class="kb-card">
      <div class="mb-2"><b style="color:var(--heading-color)">Jalankan proses terjadwal sekarang</b></div>
      <div class="d-flex gap-2 flex-wrap">
        <button class="kb-btn sm ghost" data-job="confirm-h1"><i class="bi bi-whatsapp"></i> Konfirmasi H-1 ke dokter</button>
        <button class="kb-btn sm ghost" data-job="confirm-morning"><i class="bi bi-whatsapp"></i> Konfirmasi pagi ke dokter</button>
        <button class="kb-btn sm ghost" data-job="remind-doctor"><i class="bi bi-alarm"></i> Pengingat 1 jam sebelum praktik (dokter)</button>
        <button class="kb-btn sm ghost" data-job="remind-turn"><i class="bi bi-bell"></i> Pengingat menjelang giliran (pasien)</button>
        <button class="kb-btn sm ghost" data-job="timeout"><i class="bi bi-hourglass-split"></i> Periksa batas waktu</button>
      </div>
      <div class="kb-sub mt-2" style="font-size:12.5px">Di server nyata ketiganya berjalan otomatis lewat <code>php artisan schedule:run</code> tiap menit.</div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="kb-card mb-3" style="border-top:5px solid var(--accent-color)">
      <h3 class="mb-1"><i class="bi bi-play-circle text-primary"></i> Skenario: dokter batal pukul 06.30</h3>
      <div class="kb-sub mb-3" id="kcSkenario">Memuat…</div>
      <button class="kb-btn w-100 mb-3" id="kcSiap"><i class="bi bi-magic"></i> Siapkan skenario</button>
      <ol class="kb-sub" style="padding-left:1.2rem;display:grid;gap:6px;font-size:14px">
        <li>Klik <b>Siapkan skenario</b>: jam jadi 06.00 hari praktik dan konfirmasi dikirim ke WhatsApp dokter.</li>
        <li>Buka <a href="{{ url('demo/simulator') }}" target="_blank">Simulator</a> → HP Dokter (pilih dr. Iin Novita). Pesan konfirmasi sudah masuk.</li>
        <li>Klik <b>+30 menit</b> (06.30), lalu di HP Dokter tekan <b>Batal praktik</b>. <span style="opacity:.8">(Variasi: <b>Terlambat → 30 menit</b>, lalu lihat estimasi pasien bergeser. Satu pesan hanya bisa dijawab sekali; jalankan <i>Konfirmasi pagi</i> lagi bila ingin mengulang.)</span></li>
        <li>Di HP Pasien: beberapa pasien tekan <b>Pilih jadwal lain</b> atau <b>Batalkan</b>; sisanya dibiarkan. Cek <a href="{{ url('pantau') }}" target="_blank">Pantau Poli</a> berubah jadi batal.</li>
        <li>Klik <b>+30 menit</b> lagi → pasien yang belum menjawab menjadi <i>perlu ditelepon</i>.</li>
        <li>Buka <a href="{{ url('staf/perubahan') }}">Perubahan</a> → Detail → <b>Sudah ditelepon</b> + catatan.</li>
        <li>Lihat <a href="{{ url('staf/metrik') }}">Metrik</a>: waktu terkirim, respons mandiri, kontak manual.</li>
      </ol>
    </div>
    @php
    $waMode = WaGateway::mode();
@endphp
    <div class="kb-card mb-3">
      <div class="mb-2"><b style="color:var(--heading-color)">Saluran WhatsApp</b> <span class="pil {!! $waMode === 'gateway' ? 'ok' : 'telat' !!}" id="kcWaPil">{!! $waMode === 'gateway' ? 'WA asli + simulator' : 'Simulator saja' !!}</span></div>
      <div class="d-flex gap-2 flex-wrap">
        <button class="kb-btn sm ghost" data-wa-mode="simulasi"><i class="bi bi-phone"></i> Simulator saja</button>
        <button class="kb-btn sm ghost" data-wa-mode="gateway"{!! config('kabari.wa_gateway_url') === '' ? ' disabled title="WA_GATEWAY_URL belum diisi"' : '' !!}><i class="bi bi-whatsapp"></i> WA asli + simulator</button>
      </div>
      <div class="kb-sub mt-2" style="font-size:12.5px">Bila WA asli bermasalah saat demo, pindah ke <b>Simulator saja</b> — alur tetap berjalan. WA asli dikirim ke pasien yang mendaftar lewat formulir, dan ke dokter yang nomornya diatur di Staf IT → Saluran WhatsApp.</div>
    </div>
    <div class="kb-card">
      <div class="mb-2"><b style="color:var(--heading-color)">Data demo</b></div>
      <button class="kb-btn sm danger" id="kcReset"><i class="bi bi-arrow-counterclockwise"></i> Reset data demo</button>
      <div class="kb-sub mt-2" style="font-size:12.5px">Menghapus pendaftaran, pesan WA, chat, dan testimoni, lalu memuat ulang data contoh.</div>
    </div>
  </div>
</div>
@push('skrip')
<script src="{{ url('assets/js/kontrol.js') }}?v=6"></script>
@endpush
@endsection
