{{-- Pemberitahuan cuti untuk dokter yang sedang masuk (sedang cuti atau mulai ≤ 3 hari lagi) --}}
@php
    $infoCuti = auth()->user()->role === 'DOKTER' ? App\Services\JadwalDokter::pemberitahuanCuti((int) auth()->user()->dokter_id) : null;
@endphp
@if ($infoCuti)<div class="kb-alert warn mb-3" role="status"><i class="bi bi-calendar-x"></i><div><b>{{ $infoCuti }}</b> Pendaftaran pasien ditutup pada tanggal tersebut. @if (! request()->is('staf/jadwal_saya'))<a href="{{ url('staf/jadwal_saya') }}">Lihat jadwal</a>@endif</div></div>@endif
