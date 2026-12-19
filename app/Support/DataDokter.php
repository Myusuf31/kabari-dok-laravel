<?php

namespace App\Support;

/**
 * Data klinik & dokter awal (sumber: daftar jadwal dari pihak RS).
 */
class DataDokter
{
    /** kode => [nama klinik, label spesialisasi] */
    public const KLINIK = [
        'OG' => ['Kandungan', 'Obstetri & Ginekologi'],
        'AN' => ['Anak', 'Spesialis Anak'],
        'TH' => ['THT', 'THT-KL'],
        'MT' => ['Mata', 'Spesialis Mata'],
        'PD' => ['Penyakit Dalam', 'Penyakit Dalam'],
        'SR' => ['Saraf', 'Neurologi'],
        'PA' => ['Patologi Anatomi', 'Patologi Anatomi'],
        'PR' => ['Paru', 'Pulmonologi'],
        'RD' => ['Radiologi', 'Radiologi'],
        'BD' => ['Bedah Umum', 'Bedah Umum'],
        'OT' => ['Ortopedi', 'Ortopedi'],
        'JW' => ['Jiwa', 'Kedokteran Jiwa'],
        'KK' => ['Kulit dan Kelamin', 'Dermatologi & Venereologi'],
        'GG' => ['Gigi', 'Dokter Gigi'],
        'JT' => ['Jantung', 'Jantung & Pembuluh Darah'],
        'RM' => ['Rehabilitasi Medik', 'Kedokteran Fisik & Rehabilitasi'],
        'FR' => ['Forensik', 'Forensik'],
        'PS' => ['Psikologi Klinis', 'Psikologi Klinis'],
    ];

    public const DOKTER = [
        // [nama, kode klinik, [[hari...], 'jam mulai-selesai'], ...]
        ['Dr. dr. Aria Wibawa, SpOG (K) FM', 'OG', [[[1, 2, 3, 4], '09:00-11:00']]],
        ['dr. Supanji Raharja, SpOG (K)., M.A.R.S', 'OG', [[[1, 3, 4, 6], '15:00-17:00']]],
        ['dr. A. Prima Diana, SpOG', 'OG', [[[3, 5], '11:00-13:00']]],
        ['dr. Bima Suryantara Sp.OG, Subsp. Obginsos', 'OG', [[[2, 5], '15:00-17:00']]],

        ['dr. Restu Triwulandani Tolibin, SpA', 'AN', [[[1, 2, 3, 4, 5, 6], '07:00-09:00']]],
        ['dr. Medita Prasetyo, SpA', 'AN', [[[1], '12:00-15:00'], [[2, 3, 4, 5], '13:00-15:00']]],
        ['dr. Shinta Riana, SpA, M.Kes', 'AN', [[[1, 3, 5], '15:00-17:00']]],
        ['dr. Dina Rismawati, SpA, MSc', 'AN', [[[2, 4], '15:30-17:00']]],

        ['dr. Nurmala, SpTHT-KL, M.Kes', 'TH', [[[1, 3, 5], '12:00-13:00'], [[2, 4], '15:00-17:00']]],

        ['dr. Sahila Ermawati Sp. M', 'MT', [[[1, 3, 4], '07:00-09:00'], [[5], '13:00-15:00']]],

        ['dr. Iin Novita Nurhidayati Mahmuda, MSc., SpPD, Subsp. P.T.I.(K), FINASIM', 'PD', [[[1, 2, 3, 5], '10:00-12:00']]],
        ['dr. Yogo Pardi Wibowo, Sp. PD', 'PD', [[[1, 4, 6], '15:00-17:00']]],

        ['dr. Sulistyani, SpN', 'SR', [[[1, 2, 3, 4, 5, 6], '07:00-09:00']]],

        ['dr. Yuni Prastyo Kurniati, M.M., Sp.PA', 'PA', [[[1], '00:00-00:04']]],            // PERIKSA: jam tampak keliru

        ['dr. Musdalifah, Sp.P, M.Kes', 'PR', [[[2, 4, 6], '07:00-08:00'], [[5], '15:00-17:00']]],

        ['dr. Miftakhul Ulum Mahfud, MMR., SpRad', 'RD', [[[1, 2, 4], '11:00-13:00']]],

        ['dr. Hitaputra Agung Wardhana, SpB., FINACS', 'BD', [[[1, 3, 5], '15:30-17:00']]],
        ['dr. Aji Prabowo, SpB', 'BD', [[[5], '13:00-15:00'], [[6], '09:00-11:00']]],
        ['dr. Linda Jana Sintaningtyas, Sp.B., FINACS', 'BD', [[[2, 4], '13:00-15:00']]],

        ['dr. Hendra Cahya Kumara, Sp. OT (K) Subsp, A (K)', 'OT', [[[1], '16:00-17:00']]],
        ['dr. Asep Santoso, Sp.OT, SubSpPL(K),M.Kes', 'OT', [[[2], '15:30-17:30']]],

        ['Dr. dr. Adriesti Herdaetha, SpKJ, Subsp.ENP (K), MH', 'JW', [[[5], '15:00-17:00'], [[6], '08:00-12:00']]],

        ['Dr. dr. Flora Ramona Sigit Prakoeswa, M.Kes, Sp.DVE, Dipl. STD-HIV/AIDS, FINSDV, FAADV', 'KK', [[[2, 4], '14:30-16:30']]],
        ['dr. Ratih Pramuningtyas, SpDVE, FINSDV', 'KK', [[[1, 3, 5], '13:30-15:00']]],

        ['drg. Iin Ariestin, MM, FISQUA', 'GG', [[[1, 3], '14:00-17:00']]],
        ['drg. Suryasti Putri', 'GG', [[[2, 4, 5], '09:00-12:00']]],

        ['dr. Tyagita Verdena Rani Savitri, Sp.JP', 'JT', [[[1, 2, 3, 4, 5], '14:30-16:30']]],
        ['dr. M. Triadhy Nugraha Y, SpJP(K), FIHA,FAPSIC', 'JT', [[[2, 4], '16:00-17:00'], [[5], '15:00-17:00']]],

        ['dr. Wahidah, Sp.KFR', 'RM', [[[2, 3, 5], '16:00-17:00']]],

        ['dr. Busyra, M.Sc, Sp.F', 'FR', [[[1], '00:34-14:36']]],                           // PERIKSA: jam tampak keliru

        ['Achmad Sholeh, S.Psi., M.Psi., Psikolog', 'PS', [[[1, 3, 4], '13:00-17:00'], [[2], '08:00-12:00'], [[5, 6], '08:00-11:00']]],
    ];

    /** "dr. Hendra Cahya Kumara, Sp. OT (K)" -> "hendra-cahya-kumara" (nama berkas foto: assets/img/dokter/<slug>.jpg) */
    public static function slug(string $nama): string {
        $bagian = explode(',', $nama)[0];
        $kata = [];
        foreach (preg_split('/\s+/', trim($bagian)) as $k) {
            if (preg_match('/^(dr|drg|dr\.|drg\.)$/i', $k) && !$kata) continue;      // gelar depan
            if (preg_match('/^sp/i', $k)) break;                                      // gelar belakang tanpa koma
            $kata[] = $k;
        }
        $s = strtolower(implode('-', $kata));
        return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    }
}
