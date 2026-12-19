@extends('layouts.publik', ['title' => 'Kesiapan Integrasi', 'aktif' => 'beranda'])

@section('isi')
@include('partials.judul', ['judul' => 'Kesiapan Integrasi', 'sub' => 'Status terbuka tiap sambungan ke layanan luar pada purwarupa ini, dan langkah menuju produksi.', 'crumbs' => []])
<section class="kb-sec"><div class="container" style="max-width:980px">
  <div class="kb-alert info mb-3"><i class="bi bi-info-circle-fill"></i><div>Ini adalah <b>purwarupa</b>. Sambungan yang berlabel <b>Simulasi</b> memakai adaptor yang sudah dirancang agar mudah diganti dengan koneksi sungguhan — tidak ada data yang dikirim ke BPJS Kesehatan, WhatsApp, atau SATUSEHAT.</div></div>
  <table class="kb-integ"><tbody>
    @foreach ($komponen as [$nama, $kelas, $label, $sekarang, $produksi])
      <tr>
        <td><b style="color:var(--heading-color)">{{ $nama }}</b><div class="mt-2"><span class="pil {!! $pil[$kelas] !!}">{{ $label }}</span></div></td>
        <td><div class="kb-sub" style="font-weight:700">Saat ini</div>{!! $sekarang !!}</td>
        <td><div class="kb-sub" style="font-weight:700">Untuk produksi</div>{!! $produksi !!}</td>
      </tr>
    @endforeach
  </tbody></table>
  <p class="kb-sub mt-3">Informasi resmi kepesertaan: <a href="https://www.bpjs-kesehatan.go.id" target="_blank" rel="noopener">bpjs-kesehatan.go.id</a>.</p>
</div></section>
@endsection
