@extends('layouts.staf', ['title' => 'Chat Pasien', 'aktif' => 'chat'])

@section('isi')
<div class="staf-h">
  <div><h1>Chat Pasien</h1><div class="kb-sub">Pertanyaan, keluhan, dan saran dari pengunjung situs. Balas langsung di sini.</div></div>
  <span class="kb-live" id="csLive">Memuat…</span>
</div>
<div class="kb-cs" id="csRoot">
  <div class="kb-cs-list-w">
    <div class="kb-chips mb-2"><button class="kb-chip on" data-cs-status="OPEN">Terbuka</button><button class="kb-chip" data-cs-status="CLOSED">Ditutup</button></div>
    <div class="kb-card kb-cs-list" id="csList"><div class="kb-sub p-3">Memuat…</div></div>
  </div>
  <div class="kb-card kb-cs-main" id="csMain"><div class="kb-kosong m-auto"><i class="bi bi-chat-dots"></i>Pilih percakapan di sebelah kiri.</div></div>
</div>
@endsection
