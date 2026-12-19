@extends('layouts.publik', ['title' => 'Dokter tidak ditemukan', 'aktif' => 'janji'])

@section('isi')
@include('partials.judul', ['judul' => 'Dokter tidak ditemukan', 'sub' => '', 'crumbs' => []])
<section class="kb-sec"><div class="container text-center"><a class="kb-btn" href="{{ url('poli') }}">Cari dokter lain</a></div></section>
@endsection
