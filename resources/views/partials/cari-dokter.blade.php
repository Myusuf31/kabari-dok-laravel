@use('App\Services\Publik')
@php
    $dokter = Publik::daftarDokter();
    $klinik = [];
    foreach ($dokter as $d) $klinik[$d['poli_id']] = $d['poli'];
@endphp
<div id="cariDokter" data-limit="{!! $batas !!}" data-poli-awal="{{ $poliAwal }}">
  <form class="kb-search" onsubmit="return false" role="search">
    <label class="kb-search-field"><i class="bi bi-search"></i>
      <input type="search" id="cariTeks" placeholder="Ketik nama dokter atau klinik…" autocomplete="off" aria-label="Cari dokter">
    </label>
    <label class="kb-search-field"><i class="bi bi-funnel"></i>
      <select id="cariPoli" aria-label="Pilih klinik">
        <option value="">Semua klinik</option>
        @foreach ($klinik as $id => $nama)<option value="{{ (int) $id }}">{{ $nama }}</option>@endforeach
      </select>
    </label>
    <button class="kb-btn" type="button" id="cariTombol"><i class="bi bi-calendar2-check"></i> Cari Jadwal</button>
  </form>

  <div class="kb-pills">
    <span><i class="bi bi-people"></i> <b>{!! count($dokter) !!}</b> Dokter</span>
    <span><i class="bi bi-heart-pulse"></i> <b>{!! count($klinik) !!}</b> Klinik</span>
    <span><i class="bi bi-whatsapp"></i> Kabar jadwal via <b>WhatsApp</b></span>
  </div>

  <div class="row g-3" id="cariDaftar">
    @foreach ($dokter as $d)
      <div class="col-12 col-md-6 col-xl-4" data-dok data-poli="{{ (int) $d['poli_id'] }}"
           data-cari="{{ mb_strtolower($d['nama'] . ' ' . $d['poli'] . ' ' . $d['spesialis']) }}">
        <article class="kb-card kb-dok">
          {!! Publik::fotoHtml($d) !!}
          <div class="isi">
            <span class="kb-chip-s">{{ mb_strtoupper($d['poli']) }}</span>
            <h3><a href="{{ url('dokter?id=' . $d['id']) }}">{{ $d['nama'] }}</a></h3>
            <div class="hari"><i class="bi bi-calendar3"></i> {!! $d['hari'] ? e(implode(', ', $d['hari'])) : 'Belum ada jadwal' !!}</div>
            <div class="aksi">
              <a class="lihat" href="{{ url('dokter?id=' . $d['id']) }}">Lihat profil <i class="bi bi-chevron-right"></i></a>
              <a class="kb-btn sm" href="{{ url('dokter?id=' . $d['id'] . '#jadwal') }}">Buat Janji</a>
            </div>
          </div>
        </article>
      </div>
    @endforeach
  </div>
  <div class="kb-kosong d-none" id="cariKosong"><i class="bi bi-search"></i>Dokter tidak ditemukan. Coba kata kunci atau klinik lain.</div>
  <div class="text-center mt-4"><button class="kb-btn ghost d-none" type="button" id="cariLebih"></button></div>
</div>
