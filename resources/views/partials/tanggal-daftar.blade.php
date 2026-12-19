{{-- Pilihan tanggal pendaftaran: hari ini s.d. H+7. Butuh: $dokterId, $sesi (Publik::sesiDokter), $pilih (tanggal), $tautan (fn tanggal, sesi terbuka) --}}
@use('App\Services\Publik')
@use('App\Support\Waktu')
<div class="kb-tgl" role="group" aria-label="Pilih tanggal">
  @foreach (Publik::tanggalDaftar($dokterId, $sesi) as $t)
@php
    [$y, $m, $dd] = explode('-', $t['tanggal']);
    $isiTgl = '<small>' . ($loop->first ? 'Hari ini' : Waktu::HARI[Waktu::hariKe($t['tanggal'])]) . '</small><b>' . (int) $dd . '</b><small>' . Waktu::BULAN[(int) $m - 1] . '</small><em>' . e($t['label']) . '</em>';
@endphp
    @if ($t['terbuka'])<a href="{{ $tautan($t['tanggal'], $t['terbuka']) }}"{!! $t['tanggal'] === $pilih ? ' class="on" aria-current="date"' : '' !!}>{!! $isiTgl !!}</a>
    @else<span class="tutup{{ $t['label'] === 'Cuti' ? ' cuti' : '' }}" aria-disabled="true">{!! $isiTgl !!}</span>@endif
  @endforeach
</div>
