@extends('layouts.publik', ['title' => 'Buat Janji', 'aktif' => 'janji'])

@section('isi')
@include('partials.judul', ['judul' => 'Buat Janji', 'sub' => 'Pilih klinik atau cari nama dokter, lalu lihat profil dan jadwalnya.', 'crumbs' => []])
<section class="kb-sec kb-cari-sec"><div class="container">
  @include('partials.cari-dokter', ['poliAwal' => $awal === '0' ? '' : $awal, 'batas' => 12])
</div></section>
@endsection
