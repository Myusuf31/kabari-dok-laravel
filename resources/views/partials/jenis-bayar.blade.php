@use('App\Services\Bpjs')
@php
    $sim = Bpjs::simulasi();
    $viaKartu = strlen(preg_replace('/\D/', '', $noBpjs)) === 13;
@endphp
<div class="mb-3">
  <label>{{ $judulBayar ?? 'Jenis pasien' }}</label>
  <div class="kb-bayar" role="radiogroup" aria-label="{{ $judulBayar ?? 'Jenis pasien' }}">
    <input type="radio" name="jenis_bayar" id="jbUmum" value="UMUM"{!! $jenis !== 'BPJS' ? ' checked' : '' !!}>
    <label for="jbUmum"><i class="bi bi-person-vcard"></i><b>Umum</b><small>Bayar mandiri / asuransi lain</small></label>
    <input type="radio" name="jenis_bayar" id="jbBpjs" value="BPJS"{!! $jenis === 'BPJS' ? ' checked' : '' !!}>
    <label for="jbBpjs"><i class="bi bi-shield-plus"></i><b>BPJS Kesehatan</b><small>Peserta JKN-KIS</small></label>
  </div>
</div>
<div class="kb-bpjs{!! $jenis === 'BPJS' ? '' : ' d-none' !!}" id="boxBpjs">
  {{-- pasien lama yang nomor kartunya sudah tercatat di SIMRS tidak perlu mengetik ulang (diatur assets/js/daftar.js) --}}
  <div id="kartuTersimpan" class="d-none"><div class="kb-alert ok"><i class="bi bi-shield-check"></i><div>Memakai kartu BPJS yang tercatat di rumah sakit: <b data-kartu></b><br>
    <button type="button" class="kb-tautan" data-kartu-lain>Pakai NIK / nomor kartu lain</button></div></div></div>
  <div id="isiBpjs">
  <div class="kb-via mb-2" role="radiogroup" aria-label="Cek kepesertaan dengan">
    <span>Cek dengan</span>
    <input type="radio" name="bpjs_via" id="viaNik" value="NIK"{!! $viaKartu ? '' : ' checked' !!}><label for="viaNik">NIK (KTP)</label>
    <input type="radio" name="bpjs_via" id="viaKartu" value="KARTU"{!! $viaKartu ? ' checked' : '' !!}><label for="viaKartu">Nomor kartu BPJS</label>
  </div>
  <label for="no_bpjs" id="lblBpjs">{!! $viaKartu ? 'Nomor kartu BPJS / KIS (13 digit)' : 'NIK sesuai KTP (16 digit)' !!}</label>
  <div class="d-flex gap-2">
    <input class="form-control" id="no_bpjs" name="no_bpjs" value="{{ $noBpjs }}" inputmode="numeric" maxlength="{!! $viaKartu ? 13 : 16 !!}" autocomplete="off" placeholder="{!! $viaKartu ? '0001234567890' : '16 digit angka' !!}">
    <button type="button" class="kb-btn ghost sm" id="btnCekBpjs" style="white-space:nowrap"><i class="bi bi-search"></i> Cek kepesertaan</button>
  </div>
  <div id="hasilBpjs" class="mt-2" aria-live="polite"></div>
  <div class="kb-sub mt-2" style="font-size:12.5px">NIK hanya dipakai untuk mencari data peserta dan tidak disimpan. Bawa kartu BPJS/KIS dan KTP saat datang; ketentuan rujukan mengikuti aturan BPJS Kesehatan.</div>
  @if ($sim)
    <div class="kb-demo-tag mt-2"><i class="bi bi-info-circle-fill"></i><span><b>Mode demo:</b> pengecekan kepesertaan <b>disimulasikan</b> (data contoh) dan belum terhubung ke server BPJS Kesehatan. Klik nomor uji:
      <span class="kb-uji">
        <button type="button" data-uji="3300000000000001">NIK aktif</button>
        <button type="button" data-uji="3300000000010000">NIK tidak aktif</button>
        <button type="button" data-uji="9900000000000001">NIK tidak terdaftar</button>
        <button type="button" data-uji="0002000123456">Kartu aktif</button>
      </span>
      <a href="{{ url('integrasi') }}">Status integrasi</a></span></div>
  @endif
  </div>
</div>
<script>
(function () {
  var box = document.getElementById('boxBpjs'), no = document.getElementById('no_bpjs'), out = document.getElementById('hasilBpjs'),
      lbl = document.getElementById('lblBpjs'), nama = document.getElementById('nama'), btn = document.getElementById('btnCekBpjs'),
      base = {!! json_encode(request()->getBaseUrl()) !!}, isiOtomatis = '';
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function via() { return document.getElementById('viaKartu').checked ? 'KARTU' : 'NIK'; }
  function aturVia() {
    var k = via() === 'KARTU';
    lbl.textContent = k ? 'Nomor kartu BPJS / KIS (13 digit)' : 'NIK sesuai KTP (16 digit)';
    no.maxLength = k ? 13 : 16; no.placeholder = k ? '0001234567890' : '16 digit angka'; out.innerHTML = '';
  }
  document.querySelectorAll('input[name="jenis_bayar"]').forEach(function (r) {
    r.addEventListener('change', function () { box.classList.toggle('d-none', document.getElementById('jbBpjs').checked === false); out.innerHTML = ''; });
  });
  document.querySelectorAll('input[name="bpjs_via"]').forEach(function (r) { r.addEventListener('change', function () { no.value = ''; aturVia(); no.focus(); }); });
  no.addEventListener('input', function () { no.value = no.value.replace(/\D/g, ''); out.innerHTML = ''; });
  function baris(k, v) { return v ? '<div><span>' + esc(k) + '</span><b>' + esc(v) + '</b></div>' : ''; }
  function cek() {
    out.innerHTML = '<span class="kb-sub"><span class="spinner-border spinner-border-sm"></span> Menghubungi layanan kepesertaan…</span>'; btn.disabled = true;
    fetch(base + '/api/bpjs', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ no: no.value }) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
      .then(function (j) {
        var pil = '<span class="pil ' + (j.aktif ? 'ok' : 'batal') + '"><i class="bi ' + (j.aktif ? 'bi-check-circle-fill' : 'bi-x-octagon-fill') + '"></i>' + esc(j.label) + '</span>';
        var sim = j.simulasi ? '<span class="tag" title="Hasil simulasi, bukan data BPJS Kesehatan">DATA SIMULASI</span>' : '';
        if (!j.peserta) { out.innerHTML = pil + ' ' + sim; return; }
        var p = j.peserta, html = '<div class="kb-peserta' + (j.aktif ? '' : ' off') + '"><div class="kb-peserta-h"><i class="bi bi-shield-check"></i><b>Data peserta JKN</b>' + sim + '</div>' +
          '<div class="kb-peserta-b">' + baris('Nama', p.nama) + baris('No. kartu', j.kartu) + baris('Jenis peserta', p.jenis) + baris('Hak kelas', p.kelas) +
          baris('Faskes tingkat 1', p.faskes) + baris('Keterangan', p.keterangan) + '</div><div class="kb-peserta-f">' + pil + '</div>';
        if (j.aktif && nama && nama.offsetParent && (nama.value.trim() === '' || nama.value === isiOtomatis)) {
          nama.value = isiOtomatis = p.nama;
          html += '<div class="kb-sub mt-1" style="font-size:12.5px"><i class="bi bi-magic"></i> Nama pasien diisi otomatis dari data peserta. Periksa kembali.</div>';
        }
        if (!j.aktif) html += '<div class="kb-sub mt-1" style="font-size:12.5px">Silakan daftar sebagai pasien <b>Umum</b> atau hubungi admisi.</div>';
        out.innerHTML = html + '</div>';
      }).catch(function (e) { out.innerHTML = '<span class="kb-sub" style="color:var(--kb-batal)">' + esc(e.message) + '</span>'; }).then(function () { btn.disabled = false; });
  }
  btn.addEventListener('click', cek);
  no.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cek(); } });
  box.querySelectorAll('[data-uji]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-uji');
      document.getElementById(v.length === 13 ? 'viaKartu' : 'viaNik').checked = true; aturVia(); no.value = v; cek();
    });
  });
})();
</script>
