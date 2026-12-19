@extends('layouts.publik', ['title' => 'Daftar Poli', 'aktif' => 'janji'])

@section('isi')
@include('partials.judul', ['judul' => 'Daftar Poli', 'sub' => '', 'crumbs' => []])
<section class="kb-sec"><div class="container"><div class="kb-card kb-kosong"><i class="bi bi-search"></i>Sesi praktik tidak ditemukan.<br><a class="kb-btn mt-3" href="{{ url('poli') }}">Pilih poli</a></div></div></section>
@endsection
