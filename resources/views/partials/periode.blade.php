{{-- Pilihan bulan & tahun. $periode: App\Support\Periode, $semua: izinkan "Semua waktu". Dipakai di dalam <form method="get">; berubah = langsung dimuat (staf.js). --}}
@use('App\Support\Periode')
<label class="st-pilih"><span>Bulan</span><select name="bulan" data-periode>
  <option value="0">Semua bulan</option>
  @foreach (Periode::BULAN as $i => $nama)<option value="{{ $i + 1 }}"@selected($periode->bulan === $i + 1)>{{ $nama }}</option>@endforeach
</select></label>
<label class="st-pilih"><span>Tahun</span><select name="tahun" data-periode>
  @if (!empty($semua))<option value="">Semua tahun</option>@endif
  @foreach (array_unique([...Periode::pilihanTahun(), ...($periode->tahun ? [$periode->tahun] : [])]) as $t)<option value="{{ $t }}"@selected($periode->tahun === $t)>{{ $t }}</option>@endforeach
</select></label>
