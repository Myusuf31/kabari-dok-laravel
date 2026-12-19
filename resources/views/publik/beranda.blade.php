@extends('layouts.publik', ['title' => 'Beranda', 'aktif' => 'beranda'])
@use('App\Services\Pengaturan')
@use('App\Services\Publik')
@use('App\Support\Teks')

@section('isi')
<section class="kb-hero">
  <div class="container">
    <div class="row align-items-center gy-5">
      <div class="col-lg-6">
        <span class="pil jalan mb-3"><i class="bi bi-whatsapp"></i> Kabar langsung lewat WhatsApp</span>
        <h1>Jadwal dokter berubah? <em>Anda tahu lebih dulu.</em></h1>
        <p class="lead mt-3">Cari dokter spesialis, buat janji poli, dan pantau antrean dari rumah. Bila dokter terlambat atau berhalangan, kabarnya sampai ke WhatsApp Anda — di HP maupun komputer.</p>
        <div class="kb-hero-cta">
          <a class="kb-btn" href="#cari"><i class="bi bi-search"></i> Cari Dokter</a>
          <a class="kb-btn ghost" href="{{ url('pantau') }}"><i class="bi bi-broadcast"></i> Pantau Poli</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="kb-hero-img">
          <div class="frame"><img src="{{ $hero }}" alt="Dua tenaga kesehatan berjas putih di meja registrasi" fetchpriority="high"></div>
          <div class="badge-f b2"><i class="bi bi-broadcast"></i><span><b>Antrean langsung</b><br>nomor yang sedang dilayani</span></div>
          <div class="badge-f b1"><i class="bi bi-whatsapp"></i><span><b>Kabar otomatis</b><br>terlambat atau batal</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="kb-sec kb-cari-sec" id="cari">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="kb-sec-title">Cari Dokter Spesialis</h2>
      <p class="kb-sub mx-auto" style="max-width:560px">Temukan jadwal praktik dan profil dokter kami, lalu buat janji sesuai klinik yang Anda tuju.</p>
    </div>
    @include('partials.cari-dokter', ['poliAwal' => '', 'batas' => 9])
  </div>
</section>

<section class="kb-sec">
  <div class="container">
    <div class="kb-card kb-mini">
      <div class="head"><span><i class="bi bi-broadcast text-primary"></i> Sedang dilayani sekarang</span><span class="kb-live" id="miniLive">Langsung</span></div>
      <div id="miniBoard"><div class="kb-kosong" style="padding:28px"><i class="bi bi-hourglass"></i>Memuat…</div></div>
      <div class="text-center p-3 border-top" style="border-color:var(--kb-line)!important"><a class="kb-btn ghost sm" href="{{ url('pantau') }}">Lihat semua klinik <i class="bi bi-arrow-right"></i></a></div>
    </div>
  </div>
</section>

<section class="kb-sec kb-alur" id="cara-kerja">
  <div class="container">
    <div class="kb-head">
      <span class="kb-badge"><i class="bi bi-signpost-split"></i> CARA KERJA</span>
      <h2>Berobat Jadi <em>Lebih Tertata</em></h2>
      <div class="bar"></div>
      <p>Dari mendaftar sampai selesai dilayani, Anda selalu tahu apa yang terjadi — tanpa perlu mengunduh aplikasi.</p>
    </div>
    <div class="row g-4 kb-steps">
      <div class="col-md-6 col-xl-3"><div class="kb-step2"><span class="no">1</span><i class="ic bi bi-person-lines-fill"></i>
        <h3>Pilih dokter &amp; daftar</h3><p>Cari dokter spesialis, lihat profil dan jadwal praktiknya, lalu daftar online.</p>
        <ul><li>Isi nama dan nomor WhatsApp aktif</li><li>Setujui pemberitahuan lewat WhatsApp</li><li>Pasien yang daftar di loket masuk ke antrean yang sama</li></ul></div></div>
      <div class="col-md-6 col-xl-3"><div class="kb-step2"><span class="no">2</span><i class="ic bi bi-ticket-perforated"></i>
        <h3>Terima nomor antrean</h3><p>Begitu terdaftar, tiket Anda langsung terbit dan bisa dibuka kapan saja.</p>
        <ul><li>Nomor antrean dan kode booking</li><li>Perkiraan jam dilayani, diperbarui otomatis</li><li>Rincian juga dikirim ke WhatsApp Anda</li></ul></div></div>
      <div class="col-md-6 col-xl-3"><div class="kb-step2"><span class="no">3</span><i class="ic bi bi-whatsapp"></i>
        <h3>Dapat kabar otomatis</h3><p>Dokter terlambat atau berhalangan? Anda diberi tahu langsung, tidak perlu menebak-nebak.</p>
        <ul><li>Balas lewat tombol: tetap datang, pilih jadwal lain, atau batalkan</li><li>Jadwal pengganti bisa dipilih sendiri</li><li>Belum membalas? Admisi akan menghubungi Anda</li></ul></div></div>
      <div class="col-md-6 col-xl-3"><div class="kb-step2"><span class="no">4</span><i class="ic bi bi-broadcast"></i>
        <h3>Pantau &amp; datang tepat waktu</h3><p>Lihat nomor yang sedang dilayani dan sisa antrean secara langsung dari rumah.</p>
        <ul><li>Pantau Poli di HP, komputer, atau layar lobi</li><li>Datang saat giliran Anda mendekat</li><li>Setelah dilayani, ceritakan pengalaman Anda</li></ul></div></div>
    </div>
    <div class="kb-fitur">
      <span><i class="bi bi-phone"></i> Nyaman di HP maupun komputer</span>
      <span><i class="bi bi-people"></i> Satu antrean untuk online &amp; loket</span>
      <span><i class="bi bi-shield-check"></i> Pesan WhatsApp tanpa data medis</span>
    </div>
  </div>
</section>
@php
    $testi = Publik::testimoni(3);
    $tstat = Publik::statistikTestimoni();
    $kAlamat = Pengaturan::kontak('ALAMAT');
    $kTelp = Pengaturan::kontak('TELEPON');
    $kWa = Pengaturan::kontak('WA');
    $kEmail = Pengaturan::kontak('EMAIL');
    $kIgd = Pengaturan::kontak('IGD');
    $kPetaEmbed = Pengaturan::kontak('PETA_EMBED');
    $kPetaLink = Pengaturan::kontak('PETA_LINK');
    $kontak = [
    ['bi-geo-alt', 'Alamat', $kAlamat, null],
    ['bi-telephone', 'Telepon', $kTelp, $kTelp ? 'tel:' . preg_replace('/[^0-9+]/', '', $kTelp) : null],
    ['bi-whatsapp', 'WhatsApp Admisi', $kWa ? '+' . preg_replace('/\D/', '', $kWa) : '', $kWa ? Teks::tautanWa($kWa, 'Halo, saya ingin bertanya.') : null],
    ['bi-envelope', 'Email', $kEmail, $kEmail ? 'mailto:' . $kEmail : null],
    ['bi-clock-history', 'Jam layanan', Pengaturan::kontak('JAM'), null],
    ['bi-hospital', 'IGD 24 jam', $kIgd, $kIgd ? 'tel:' . preg_replace('/[^0-9+]/', '', $kIgd) : null],
    ];
@endphp
<section class="kb-sec kb-testi-wrap" id="testimoni">
  <div class="container">
    <div class="kb-head mb-3">
      <span class="kb-badge"><i class="bi bi-chat-heart-fill"></i> TESTIMONI</span>
      <h2>Apa Kata <em>Pasien Kami</em>?</h2>
      <div class="bar"></div>
      <p>Pengalaman pasien setelah dilayani di {{ config('kabari.hospital') }}. Testimoni ditulis pasien dan ditinjau petugas sebelum ditampilkan.</p>
    </div>
    @if ($tstat['n'])<div class="text-center"><span class="kb-rating">{!! Teks::bintang((int) round($tstat['rata'])) !!} <b>{{ number_format($tstat['rata'], 1, ',', '') }}</b> dari 5 · {{ (int) $tstat['n'] }} ulasan</span></div>@endif
    @if (config('kabari.demo_mode') && array_filter($testi, fn($t) => $t['contoh']))<div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Sebagian testimoni di bawah adalah <b>contoh tampilan (data demo)</b>. Testimoni asli muncul setelah pasien mengisi dan disetujui petugas.</div></div>@endif
    <div class="row g-3">
      @foreach ($testi as $t)
        <div class="col-md-4"><article class="kb-card kb-testi">{!! Teks::bintang((int) $t['skor']) !!}<p>“{{ $t['komentar'] }}”</p>
          <div class="who"><span class="av">{{ mb_substr($t['nama'], 0, 1) }}</span><div><b>{{ $t['nama'] }}</b><small>{!! $t['poli'] ? 'Pasien Poli ' . e($t['poli']) : 'Pasien' !!}</small></div></div></article></div>
      @endforeach
      @if (!$testi)<div class="col-12"><div class="kb-card kb-kosong"><i class="bi bi-chat-heart"></i>Belum ada testimoni. Pasien dapat menulis testimoni setelah selesai dilayani.</div></div>@endif
    </div>
    <div class="d-flex gap-2 flex-wrap justify-content-center mt-4">
      <a class="kb-btn ghost" href="{{ url('testimoni') }}">Lihat semua testimoni</a>
      <a class="kb-btn" href="{{ url('testimoni') }}#tulis"><i class="bi bi-pencil-square"></i> Tulis testimoni</a>
    </div>
  </div>
</section>

<section class="kb-sec kb-kontak-sec" id="kontak">
  <div class="container">
    <div class="mb-4"><h2 class="kb-sec-title">Hubungi Kami</h2><p class="kb-sub mb-0">Alamat, kontak, dan jam layanan {{ config('kabari.hospital') }}.</p></div>
    <div class="row g-3">
      <div class="col-lg-6">
        <div class="row g-3">
          @foreach ($kontak as [$ikon, $judul, $isi, $href])
@php
    if ($isi === '' && !config('kabari.demo_mode')) continue;
@endphp
            <div class="col-sm-6"><div class="kb-card kb-kt"><span class="ic"><i class="bi {!! $ikon !!}"></i></span><div>
              <h3>{{ $judul }}</h3>
              @if ($isi === '')<p class="kosong">Belum diisi — atur di Staf IT → Kontak RS</p>
              @elseif ($href)<a href="{{ $href }}"{!! strpos($href, 'http') === 0 ? ' target="_blank" rel="noopener"' : '' !!}>{{ $isi }}</a>
              @else<p>{{ $isi }}</p>@endif</div></div></div>
          @endforeach
        </div>
      </div>
      <div class="col-lg-6">
        <div class="kb-peta">
          @if ($kPetaEmbed)<iframe src="{{ $kPetaEmbed }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi {{ config('kabari.hospital') }}" allowfullscreen></iframe>
          @else<div><i class="bi bi-map fs-1 d-block mb-2"></i>Peta lokasi belum diatur.<br><small>Atur di Staf IT → Kontak RS.</small></div>@endif
        </div>
        @if ($kPetaLink)<a class="kb-btn ghost mt-3" href="{{ $kPetaLink }}" target="_blank" rel="noopener"><i class="bi bi-signpost-split"></i> Petunjuk arah</a>@endif
      </div>
    </div>
    <div class="kb-cta-chat mt-4">
      <div><h3><i class="bi bi-chat-dots-fill"></i> Ada pertanyaan atau keluhan?</h3><p>Chat langsung dengan admisi. Dibalas pada jam layanan ({{ Pengaturan::kontak('JAM') }}). Keadaan darurat: segera ke IGD.</p></div>
      <a class="kb-btn" href="#" data-buka-chat><i class="bi bi-chat-text"></i> Mulai Chat</a>
    </div>
  </div>
</section>
@endsection
