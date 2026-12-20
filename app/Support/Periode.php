<?php

namespace App\Support;

/**
 * Pilihan periode laporan: satu bulan atau satu tahun penuh (parameter ?bulan=1..12|0&tahun=YYYY).
 * Tanpa parameter = bulan berjalan, atau semua waktu bila halaman mengizinkannya.
 */
final class Periode
{
    public const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public readonly string $dari;

    public readonly string $sampai;

    public readonly string $label;

    private function __construct(public readonly int $bulan, public readonly ?int $tahun)
    {
        if ($tahun === null) {
            [$this->dari, $this->sampai, $this->label] = ['2000-01-01', '2999-12-31', 'Semua waktu'];

            return;
        }
        $this->dari = sprintf('%04d-%02d-01', $tahun, $bulan ?: 1);
        $this->sampai = gmdate('Y-m-t', strtotime(sprintf('%04d-%02d-01T00:00:00Z', $tahun, $bulan ?: 12)));
        $this->label = $bulan ? self::BULAN[$bulan - 1].' '.$tahun : 'tahun '.$tahun;
    }

    public static function baca(array $in, bool $bolehSemua = false): self
    {
        $kini = Waktu::tanggal(Waktu::sekarang());
        $tahun = filter_var($in['tahun'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2999]]);
        if ($tahun === false) {
            return $bolehSemua ? new self(0, null) : new self((int) substr($kini, 5, 2), (int) substr($kini, 0, 4));
        }
        $bulan = filter_var($in['bulan'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 12]]);

        return new self((int) $bulan, $tahun);
    }

    /** Batas dalam milidetik untuk kolom waktu: [mulai, akhir) */
    public function ms(): array
    {
        return [Waktu::keMs($this->dari, '00:00'), Waktu::keMs(Waktu::tambahHari($this->sampai, 1), '00:00')];
    }

    public function query(): string
    {
        return $this->tahun === null ? '' : http_build_query(['bulan' => $this->bulan, 'tahun' => $this->tahun]);
    }

    /** Titik grafik: per minggu tanggal (1-7, 8-14, ...) untuk satu bulan, per bulan untuk satu tahun. Yang belum terjadi dilewati. */
    public function titik(): array
    {
        $kini = Waktu::tanggal(Waktu::sekarang());
        $o = [];
        if ($this->bulan) {
            $akhir = (int) substr($this->sampai, 8);
            foreach ([1, 8, 15, 22, 29] as $a) {
                if ($a > $akhir) {
                    break;
                }
                $b = $a === 29 ? $akhir : min($a + 6, $akhir);
                $rentang = $a === $b ? (string) $a : "$a-$b";
                $o[] = ['dari' => substr($this->dari, 0, 8).sprintf('%02d', $a), 'sampai' => substr($this->dari, 0, 8).sprintf('%02d', $b), 'pendek' => $rentang, 'penuh' => $rentang.' '.$this->label];
            }
        } else {
            foreach (self::BULAN as $i => $nama) {
                $d = sprintf('%04d-%02d-01', $this->tahun, $i + 1);
                $o[] = ['dari' => $d, 'sampai' => gmdate('Y-m-t', strtotime($d.'T00:00:00Z')), 'pendek' => Waktu::BULAN[$i], 'penuh' => $nama.' '.$this->tahun];
            }
        }
        $o = array_values(array_filter($o, fn ($x) => $x['dari'] <= $kini));
        foreach ($o as &$x) {
            $x['berjalan'] = $x['sampai'] >= $kini;
        }

        return $o;
    }

    /** Pada tampilan setahun, bulan-bulan awal sebelum ada data dibuang supaya grafik tidak kosong di depan. */
    public function pangkas(array $tren, string $kunci): array
    {
        $i = 0;
        while (! $this->bulan && $i < count($tren) - 1 && ! $tren[$i][$kunci]) {
            $i++;
        }

        return array_slice($tren, $i);
    }

    /** Tahun yang punya data, terbaru dulu. */
    public static function pilihanTahun(): array
    {
        $kini = (int) substr(Waktu::tanggal(Waktu::sekarang()), 0, 4);
        $awal = [$kini];
        if ($t = Kueri::nilai('SELECT MIN(tanggal) FROM sesi')) {
            $awal[] = (int) substr((string) $t, 0, 4);
        }
        if ($t = Kueri::nilai('SELECT MIN(tanggal) FROM mutu_contoh')) {
            $awal[] = (int) substr((string) $t, 0, 4);
        }
        if ($t = Kueri::nilai('SELECT MIN(dibuat) FROM komplain')) {
            $awal[] = (int) substr(Waktu::tanggal((int) $t), 0, 4);
        }

        return range($kini, max(2000, min($awal)));
    }
}
