@extends('layouts.staf', ['title' => 'Metrik Saya', 'aktif' => 'metrik_saya'])

@section('isi')
@php
    $t = $m['total'];
    $rs = $m['rata_rs'];
    $l = $m['layanan'];
    $pct = fn ($v) => $v === null ? '—' : str_replace('.', ',', (string) $v) . '%';
    $pil = fn ($st) => $st ? '<span class="pil ' . ['baik' => 'ok', 'perhatian' => 'telat', 'buruk' => 'batal'][$st] . '">' . ['baik' => 'Sesuai target', 'perhatian' => 'Sedikit di bawah target', 'buruk' => 'Di bawah target'][$st] . '</span>' : '';
@endphp
<div class="staf-h"><div><h1>Metrik Saya</h1><div class="kb-sub">{{ $m['nama'] }} · {{ $m['label'] }}</div></div>
  <div class="kb-chips">@foreach ([7 => '7 hari', 30 => '30 hari', 60 => '60 hari'] as $h => $x)<a class="kb-chip{{ $m['hari'] === $h ? ' on' : '' }}" href="{{ url('staf/metrik_saya?hari=' . $h) }}">{{ $x }}</a>@endforeach</div></div>
@if ($m['contoh'])<div class="kb-alert warn mb-3"><i class="bi bi-info-circle-fill"></i><div><b>Data contoh untuk demo.</b> Ketepatan waktu, konfirmasi, dan pembatalan memakai riwayat buatan yang digabung dengan data dari sistem, jadi <b>bukan kinerja dokter sebenarnya</b>. Karena itu nama disamarkan menjadi {{ $m['nama'] }}, sama seperti di halaman Metrik Humas.</div></div>@endif

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="kb-card h-100 mu-kpi"><div class="kb-sub">Mulai tepat waktu</div><div class="mu-big">{{ $pct($t['persen_tepat']) }}</div><div class="kb-sub">{{ $t['tepat'] }} dari {{ $t['berjalan'] }} praktik · rata-rata RS {{ $pct($rs['persen_tepat']) }}</div><div class="mt-2">{!! $pil($t['st_tepat']) !!}</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 mu-kpi"><div class="kb-sub">Konfirmasi dijawab sendiri</div><div class="mu-big">{{ $pct($t['persen_konfirmasi']) }}</div><div class="kb-sub">{{ $t['dijawab_sendiri'] }} dari {{ $t['dikirimi'] }} · rata-rata RS {{ $pct($rs['persen_konfirmasi']) }}</div><div class="mt-2">{!! $pil($t['st_konfirmasi']) !!}</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 mu-kpi"><div class="kb-sub">Rata-rata keterlambatan</div><div class="mu-big">{!! $t['rata_telat'] === null ? '—' : $t['rata_telat'] . ' <small>menit</small>' !!}</div><div class="kb-sub">{{ $t['terlambat'] }} praktik terlambat</div></div></div>
  <div class="col-6 col-lg-3"><div class="kb-card h-100 mu-kpi"><div class="kb-sub">Praktik dibatalkan</div><div class="mu-big">{{ $t['batal'] }}</div><div class="kb-sub">{{ $t['batal_mendadak'] }} mendadak (kurang dari {{ App\Services\IndikatorMutu::BATAL_MENDADAK_JAM }} jam)</div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6"><div class="kb-card h-100"><h3 class="mb-3">Ketepatan waktu per minggu</h3>
    @forelse ($m['tren'] as $w)
      <div class="mu-tren"><span>{{ $w['label'] }}</span>@if ($w['persen_tepat'] === null)<span class="kb-sub">Tidak ada praktik berjalan</span>@else<div class="mu-bar" title="{{ $w['tepat'] }} dari {{ $w['berjalan'] }} praktik tepat waktu"><div class="mu-track"><span class="mu-fill mu-{{ $w['st'] }}" style="width:{{ max(2, $w['persen_tepat']) }}%"></span><i class="mu-target" style="left:{{ $m['target']['tepat'] }}%"></i></div><b>{{ $w['tepat'] }}/{{ $w['berjalan'] }}</b></div>@endif</div>
    @empty<div class="kb-sub">Belum ada data.</div>@endforelse
    <div class="kb-sub mt-2">Angka = praktik tepat waktu / praktik berjalan. Garis tipis = target {{ $m['target']['tepat'] }}%.</div></div></div>
  <div class="col-lg-6"><div class="kb-card h-100"><h3 class="mb-3">Pelayanan pasien</h3>
    <dl class="jd-dl">
      <dt>Pasien selesai dilayani</dt><dd>{{ $l['selesai'] }}</dd>
      <dt>Pasien tidak hadir</dt><dd>{{ $l['absen'] }}</dd>
      <dt>Lama layanan per pasien</dt><dd>{{ $l['lama'] === null ? 'Belum ada data' : $l['lama'] . ' menit' }} <small class="kb-sub">perkiraan sistem {{ $l['rencana'] }} menit</small></dd>
      <dt>Penilaian pasien</dt><dd>{{ $l['rata'] === null ? 'Belum ada ulasan' : str_replace('.', ',', (string) $l['rata']) . ' / 5 dari ' . $l['ulasan'] . ' ulasan' }}</dd>
    </dl>
    <div class="kb-sub">Bagian ini hanya menghitung pasien yang tercatat di sistem, tanpa riwayat contoh.</div></div></div>
</div>
<div class="kb-card"><h3 class="mb-2">Catatan untuk Anda</h3><ul class="mu-list mb-0">@foreach ($m['saran'] as $x)<li>{{ $x }}</li>@endforeach</ul></div>
@endsection
