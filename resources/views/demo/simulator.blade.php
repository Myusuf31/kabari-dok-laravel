@extends('layouts.publik', ['title' => 'Simulator WhatsApp', 'aktif' => 'demo'])

@section('isi')
@include('partials.judul', ['judul' => 'Simulator WhatsApp', 'sub' => 'Layar HP dokter dan pasien untuk memperagakan kabar jadwal. Tombol balasan bisa ditekan seperti di WhatsApp sungguhan.', 'crumbs' => []])
<section class="kb-sec"><div class="container">
  <div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Mode demo: pesan tidak dikirim ke WhatsApp sungguhan. Saat produksi, bagian ini diganti WhatsApp Cloud API dan webhook yang sama.
    Jam sistem dapat diatur di <a href="{{ url('demo/kontrol') }}">Kontrol Demo</a> (perlu masuk staf).</div></div>
  <div class="kb-sim-tabs d-lg-none"><button class="kb-chip on" data-sim-tab="dokter">HP Dokter</button><button class="kb-chip" data-sim-tab="pasien">HP Pasien</button></div>
  <div class="row g-4 justify-content-center">
    <div class="col-lg-6 kb-sim-col" data-sim-col="dokter"><div class="kb-phone" id="phoneDokter" data-jenis="dokter">
      <div class="kb-phone-bar"><label>HP Dokter</label><select aria-label="Pilih dokter"></select></div>
      <div class="kb-wa-head"><span class="av"><i class="bi bi-hospital"></i></span><div><b>{{ config('kabari.site_name') }}</b><small>akun resmi · {{ config('kabari.hospital') }}</small></div></div>
      <div class="kb-wa-msgs"></div>
      <form class="kb-wa-ketik"><input maxlength="300" autocomplete="off" placeholder="Ketik pesan, mis. telat 40 menit" aria-label="Ketik balasan dokter"><button aria-label="Kirim"><i class="bi bi-send-fill"></i></button></form>
      <div class="kb-wa-foot">Tekan tombol pada pesan. Terlambat di luar 15/30/60 menit: pilih "Lainnya", lalu tulis angka menit (contoh: 40)</div></div></div>
    <div class="col-lg-6 kb-sim-col d-none d-lg-block" data-sim-col="pasien"><div class="kb-phone" id="phonePasien" data-jenis="pasien">
      <div class="kb-phone-bar"><label>HP Pasien</label><select aria-label="Pilih pasien"></select>
        <form class="kb-sim-buka"><input inputmode="tel" placeholder="atau ketik no. WA" aria-label="Nomor WA pasien"><button aria-label="Buka"><i class="bi bi-arrow-right"></i></button></form></div>
      <div class="kb-wa-head"><span class="av"><i class="bi bi-hospital"></i></span><div><b>{{ config('kabari.site_name') }}</b><small>akun resmi · {{ config('kabari.hospital') }}</small></div></div>
      <div class="kb-wa-msgs"></div><div class="kb-wa-foot">Balas dengan menekan tombol pada pesan</div></div></div>
  </div>
</div></section>
@push('skrip')
<script src="{{ url('assets/js/sim.js') }}?v=4"></script>
@endpush
@endsection
