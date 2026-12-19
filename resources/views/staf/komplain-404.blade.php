@extends('layouts.staf', ['title' => 'Komplain', 'aktif' => 'komplain'])

@section('isi')
<div class="kb-card kb-kosong">Tiket tidak ditemukan. <a href="{{ url('staf/komplain') }}">Kembali</a></div>
@endsection
