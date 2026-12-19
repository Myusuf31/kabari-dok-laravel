@extends('layouts.staf', ['title' => 'Pesan Unit', 'aktif' => 'pesan'])
@use('App\Services\PesanUnit')

@section('isi')
<div class="staf-h"><div><h1>Pesan Antar-Unit</h1><div class="kb-sub">Koordinasi cepat antara admisi, perawat poli, dokter, dan humas. Jangan menulis data medis pasien — cukup nomor antrean atau kode booking.</div></div>
  <span class="kb-live" id="piLive">Memuat…</span></div>
<div class="row g-3">
  <div class="col-lg-4"><div class="kb-card">
    <b style="color:var(--heading-color)">Tulis pesan</b>
    <form id="piForm" class="kb-form mt-2">
      <label>Kepada</label>
      <select class="form-select mb-2" name="tujuan" id="piTujuan">
        @foreach (PesanUnit::PERAN as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
        <optgroup label="Satu poli (perawat & dokter poli + admisi)">
          @foreach ($poli as $p)
@php
    if ($terbatas && (int) $p['id'] !== (int) ($u['poli_id'] ?? 0)) continue;
@endphp
<option value="POLI:{{ (int) $p['id'] }}">Poli {{ $p['nama'] }}</option>@endforeach
        </optgroup>
      </select>
      <textarea class="form-control mb-2" name="isi" rows="4" maxlength="1000" placeholder="mis. Poli Anak: dr. Yoga mulai 09.30, mohon infokan pasien yang sudah datang." required></textarea>
      <label class="d-flex align-items-center gap-2 mb-2" style="font-weight:400"><input type="checkbox" name="penting" value="1"> Tandai <b style="color:var(--kb-batal)">penting</b></label>
      <button class="kb-btn w-100"><i class="bi bi-send"></i> Kirim</button>
    </form>
  </div></div>
  <div class="col-lg-8"><div class="kb-card" style="padding:0;overflow:hidden">
    <div class="d-flex justify-content-between align-items-center px-3 py-2" style="border-bottom:1px solid var(--kb-line)"><b style="color:var(--heading-color)">Kotak pesan</b><span class="kb-sub" style="font-size:12.5px">Diperbarui otomatis</span></div>
    <div id="piList"><div class="kb-kosong p-4">Memuat…</div></div>
  </div></div>
</div>
@push('skrip')
<script>
(function () {
  var BASE = document.body.getAttribute('data-base') || '', CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var PERAN = { ADMIN: 'Admin', ADMISI: 'Admisi', PERAWAT_POLI: 'Perawat', DOKTER: 'Dokter', HUMAS: 'Humas' };
  function muat() {
    fetch(BASE + '/api/staf?r=pesan_daftar&baca=1', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      $('piLive').textContent = 'Langsung · ' + d.jam + ' WIB';
      $('piList').innerHTML = d.items.length ? d.items.map(function (m) {
        return '<div class="pi-item' + (m.baru ? ' baru' : '') + (m.penting ? ' penting' : '') + '"><div class="pi-head"><b>' + esc(m.dari) + '</b><span class="tag">' + esc(PERAN[m.peran] || m.peran) + '</span>' +
          '<span><i class="bi bi-arrow-right"></i> ' + esc(m.tujuan) + '</span>' + (m.penting ? '<span class="pil batal" style="padding:2px 8px">penting</span>' : '') +
          '<span class="ms-auto">' + esc(m.tanggal) + ' ' + esc(m.jam) + (m.baru ? ' · <b style="color:var(--accent-color)">baru</b>' : '') + '</span></div>' +
          '<div class="pi-isi">' + esc(m.isi) + '</div>' + (m.sendiri ? '<div class="kb-sub" style="font-size:12px;margin-top:4px"><i class="bi bi-check2-all"></i> dibaca ' + m.dibaca_n + ' orang</div>' : '') + '</div>';
      }).join('') : '<div class="kb-kosong p-4">Belum ada pesan.</div>';
      var nb = $('navPesanN'); if (nb) nb.classList.add('d-none');
    }).catch(function () { $('piLive').textContent = 'Terputus'; });
  }
  $('piForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = e.target, t = f.tujuan.value, body = { isi: f.isi.value, penting: f.penting.checked };
    if (t.indexOf('POLI:') === 0) { body.tujuan = 'POLI'; body.poli = Number(t.slice(5)); } else body.tujuan = t;
    var b = f.querySelector('button'); b.disabled = true;
    fetch(BASE + '/api/staf?r=pesan_kirim', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); })
      .then(function () { f.isi.value = ''; f.penting.checked = false; muat(); })
      .catch(function (er) { alert(er.message); }).then(function () { b.disabled = false; });
  });
  muat(); setInterval(function () { if (!document.hidden) muat(); }, 8000);
})();
</script>
@endpush
@endsection
