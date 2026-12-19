@extends('layouts.staf', ['title' => 'Kelola Dokter', 'aktif' => 'kelola_dokter'])
@use('App\Services\Publik')
@use('App\Support\Teks')

@section('isi')
<div class="staf-h">
  <div><h1>Kelola Dokter &amp; Jadwal</h1><div class="kb-sub">Tambah dokter, ubah data dan foto, atur jadwal praktik mingguan. Sesi 15 hari ke depan otomatis menyesuaikan.</div></div>
  <div class="d-flex gap-2 flex-wrap"><a class="kb-btn ghost" href="{{ url('staf/cuti') }}"><i class="bi bi-calendar-x"></i> Atur cuti</a><a class="kb-btn" href="{{ url('staf/kelola_dokter_form') }}"><i class="bi bi-plus-lg"></i> Tambah dokter</a></div>
</div>
@include('partials.flash')
<div class="kb-card" style="padding:8px"><table class="kb-tbl"><thead><tr><th>Dokter</th><th>Klinik</th><th>Hari praktik</th><th>WhatsApp</th><th>Status</th><th></th></tr></thead><tbody>
@foreach ($dokter as $d)
@php
    $h = [];
    foreach (Publik::URUT_HARI as $x) if (!empty($hari[(int) $d['id']][$x])) $h[] = Publik::HARI_PENDEK[$x];
@endphp
  <tr class="{!! $d['aktif'] ? '' : 'lewat' !!}">
    <td data-l="Dokter"><div class="d-flex align-items-center gap-2">{!! Publik::fotoHtml($d, 'sm') !!}<b style="color:var(--heading-color)">{{ $d['nama'] }}</b></div></td>
    <td data-l="Klinik">{{ $d['poli'] }}</td>
    <td data-l="Hari praktik">{!! $h ? e(implode(', ', $h)) : '<span class="kb-sub">belum ada jadwal</span>' !!}</td>
    <td data-l="WhatsApp">{{ Teks::samarkanWa($d['no_wa']) }}</td>
    <td data-l="Status"><span class="pil {!! $d['aktif'] ? 'ok' : 'selesai' !!}">{!! $d['aktif'] ? 'Aktif' : 'Nonaktif' !!}</span>@if (!empty($cuti[(int) $d['id']]))<br><span class="kb-sub">Cuti {{ $cuti[(int) $d['id']] }}</span>@endif</td>
    <td><a class="kb-btn sm" href="{{ url('staf/kelola_dokter_form?id=' . $d['id']) }}"><i class="bi bi-pencil"></i> Ubah</a></td>
  </tr>
@endforeach
</tbody></table></div>
@endsection
