@extends('layouts.staf', ['title' => 'Saluran WhatsApp', 'aktif' => 'kelola_wa'])

@section('isi')
<div class="staf-h"><div><h1>Saluran WhatsApp</h1><div class="kb-sub">Pesan otomatis (konfirmasi dokter, kabar perubahan jadwal, tiket, survei) dikirim lewat saluran yang dipilih di sini.</div></div>
  @if ($mode === 'gateway')<span class="pil ok"><i class="bi bi-whatsapp"></i> WA asli + simulator</span>@else<span class="pil telat"><i class="bi bi-phone"></i> Simulator saja</span>@endif</div>
@include('partials.flash')
@if ($hasil)<div class="kb-alert ok mb-3"><i class="bi bi-check-circle-fill"></i><div>{{ $hasil }}</div></div>@endif

@if ($galat)<div class="kb-alert err mb-3"><i class="bi bi-x-octagon-fill"></i><div>{{ $galat }}</div></div>@endif

<div class="row g-3 mb-3">
  <div class="col-lg-7"><div class="kb-card h-100">
    <h3 class="mb-2"><i class="bi bi-toggles text-primary"></i> Mode pengiriman</h3>
    <form method="post">@csrf<input type="hidden" name="aksi" value="simpan">
      <div class="kb-bayar mb-3" role="radiogroup" aria-label="Mode WhatsApp">
        <input type="radio" name="mode" id="mSim" value="simulasi"{!! $modeSimpan !== 'gateway' ? ' checked' : '' !!}>
        <label for="mSim"><i class="bi bi-phone"></i><b>Simulator saja</b><small>Semua pesan hanya di Simulator WA. Aman bila internet/gateway bermasalah.</small></label>
        <input type="radio" name="mode" id="mGw" value="gateway"{!! $modeSimpan === 'gateway' ? ' checked' : '' !!}>
        <label for="mGw"><i class="bi bi-whatsapp"></i><b>WA asli + simulator</b><small>Dikirim ke WhatsApp sungguhan lewat gateway tim; salinannya tetap di simulator sebagai cadangan.</small></label>
      </div>
      <label for="nu">Nomor dokter/tim yang boleh menerima WA asli</label>
      <textarea class="form-control mb-1" id="nu" name="nomor_uji" rows="2" placeholder="mis. 0812xxxxxxx, 0857xxxxxxx">{{ implode(', ', array_map(fn($n) => '0' . substr($n, 2), $nomorUji)) }}</textarea>
      @if (config('kabari.demo_mode'))
      <div class="form-check my-3"><input class="form-check-input" type="checkbox" id="dd" name="dokter_demo" value="1"{!! App\Services\Pengaturan::ambil('WA_DOKTER_DEMO') === '1' ? ' checked' : '' !!}>
        <label class="form-check-label fw-normal" for="dd"><b>HP demo untuk semua dokter.</b> Pesan ke dokter yang nomornya masih contoh dikirim ke nomor <b>pertama</b> di kotak ini, diawali nama dokternya. Kiriman massal ke banyak dokter tetap hanya di simulator.</label></div>
      @endif
      <div class="kb-sub mb-3" style="font-size:12.5px"><i class="bi bi-shield-check"></i> <b>Pasien:</b> otomatis. Siapa pun yang mendaftar online atau di loket dikirimi WA asli ke nomor yang didaftarkan.<br>
        <b>Dokter:</b> ganti nomor contoh dokter di Staf IT → Dokter &amp; Jadwal. WA langsung dikirim ke nomor itu.<br>
        Pasien &amp; dokter contoh memakai <b>nomor fiktif yang bisa saja milik orang lain</b>, jadi mereka tidak dikirimi WA asli.</div>
      <button class="kb-btn"><i class="bi bi-save"></i> Simpan</button>
    </form>
  </div></div>
  <div class="col-lg-5"><div class="kb-card h-100">
    <h3 class="mb-2"><i class="bi bi-hdd-network text-primary"></i> Gateway tim</h3>
    <table class="kb-tbl mb-2" style="font-size:13.5px"><tbody>
      <tr><td>Alamat kirim</td><td>{!! config('kabari.wa_gateway_url') !== '' ? '<code>' . e(config('kabari.wa_gateway_url')) . '</code>' : '<span class="pil batal">belum diisi</span>' !!}</td></tr>
      <tr><td>Token</td><td>{!! config('kabari.wa_gateway_key') !== '' ? '<span class="pil ok">terisi</span>' : '<span class="kb-sub">kosong</span>' !!} <span class="kb-sub">· {{ config('kabari.wa_gateway_auth') }}</span></td></tr>
      <tr><td>Format kirim</td><td><code>{"{{ config('kabari.wa_gateway_field_to') }}": "{{ config('kabari.wa_gateway_no_format') === '0' ? '08…' : (config('kabari.wa_gateway_no_format') === 'jid' ? '628…@s.whatsapp.net' : '628…') }}", "{{ config('kabari.wa_gateway_field_msg') }}": "…"}</code></td></tr>
    </tbody></table>
    <div class="kb-sub mb-2" style="font-size:12.5px">Diatur di <code>.env</code> (<code>WA_GATEWAY_*</code>). Tombol balasan dikirim sebagai pilihan bernomor ("Balas dengan angka: 1. …").</div>
    <form method="post" class="d-flex gap-2">@csrf<input type="hidden" name="aksi" value="uji">
      <input class="form-control" name="no" inputmode="tel" placeholder="Nomor dokter/tim tujuan" value="{!! $nomorUji ? e('0' . substr($nomorUji[0], 2)) : '' !!}">
      <button class="kb-btn ghost"{!! config('kabari.wa_gateway_url') === '' ? ' disabled' : '' !!}><i class="bi bi-send"></i> Kirim uji</button></form>
  </div></div>
</div>

<div class="kb-card mb-3">
  <h3 class="mb-1"><i class="bi bi-arrow-return-left text-primary"></i> Callback (balasan dari WA asli)</h3>
  <div class="kb-sub mb-2">Berikan alamat ini ke pengelola gateway. Setiap pesan masuk ke nomor WA rumah sakit diteruskan ke sini (POST JSON), lalu diproses sama seperti balasan di simulator.</div>
  <div class="d-flex gap-2 align-items-center flex-wrap mb-2"><code id="cbUrl" style="word-break:break-all">{{ $cbUrl }}</code>
    <button class="kb-btn ghost sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('cbUrl').textContent).then(()=>this.textContent='Tersalin')">Salin</button></div>
  @if ($lokal)<div class="kb-alert warn mb-2" style="font-size:13px"><i class="bi bi-exclamation-triangle-fill"></i><div>Alamat di atas memakai <b>localhost</b> sehingga <b>tidak bisa dihubungi server gateway</b>. Callback baru berfungsi setelah KABARI-DOK di-<i>hosting</i> (domain publik). Mengirim WA dari laptop tetap bisa.</div></div>@endif
  <div class="kb-sub" style="font-size:12.5px">IP yang diizinkan tanpa kunci: <code>{{ config('kabari.wa_callback_ips') ?: '—' }}</code>. Bentuk yang dikenali: <code>{"from": "628…", "message": "1"}</code>
    (juga <code>sender/number/remoteJid</code> dan <code>text/body/message.conversation</code>). Pesan dengan <code>fromMe: true</code> diabaikan.</div>
</div>

<div class="kb-card" style="padding:8px">
  <div class="p-2"><h3 class="mb-0" style="font-size:1rem"><i class="bi bi-journal-text text-primary"></i> Log WhatsApp asli</h3></div>
  <table class="kb-tbl"><thead><tr><th>Waktu</th><th>Arah</th><th>Nomor</th><th>HTTP</th><th>Keterangan</th></tr></thead><tbody>
    @foreach ($log as $l)<tr><td data-l="Waktu">{{ date('d/m H:i:s', intdiv((int) $l['dibuat'], 1000)) }}</td><td data-l="Arah"><span class="tag">{!! $l['arah'] === 'OUT' ? 'keluar' : 'masuk' !!}</span></td>
      <td data-l="Nomor">{{ $l['phone'] }}</td><td data-l="HTTP"><span class="pil {!! $l['hasil'] === 'OK' ? 'ok' : 'batal' !!}">{{ (int) $l['http'] }}</span></td><td data-l="Keterangan" style="font-size:13px">{{ $l['ringkas'] }}</td></tr>@endforeach
    @if (!$log)<tr><td colspan="5" class="kb-sub">Belum ada pesan lewat WA asli.</td></tr>@endif
  </tbody></table>
</div>
@endsection
