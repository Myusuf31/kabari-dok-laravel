<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Fhir;
use App\Support\Waktu;
use Illuminate\Http\Request;

/**
 * Ekspor FHIR R4 (khusus ADMIN, hanya baca). Contoh: /api/fhir?r=Practitioner/1 | Schedule?date=YYYY-MM-DD | Slot | Appointment/KODE | Patient/ID
 */
class FhirController extends Controller
{
    public function __invoke(Request $req)
    {
        $r = (string) $req->query('r', '');
        [$path] = explode('?', $r, 2);
        $tgl = (string) ($req->query('date') ?? (preg_match('/date=([0-9-]{10})/', $r, $m) ? $m[1] : Waktu::tanggal(Waktu::sekarang())));
        [$jenis, $id] = array_pad(explode('/', trim($path, '/')), 2, '');
        $res = match ($jenis) {
            'Practitioner' => Fhir::practitioner((int) $id),
            'Schedule' => Fhir::schedule($tgl),
            'Slot' => Fhir::slot($tgl),
            'Appointment' => Fhir::appointment($id),
            'Patient' => Fhir::patient((int) $id),
            'Coverage' => Fhir::coverage($id),
            default => null,
        };
        $kosong = ['resourceType' => 'OperationOutcome', 'issue' => [['severity' => 'error', 'code' => 'not-found', 'diagnostics' => 'Sumber daya tidak ditemukan.']]];

        return response()->json($res ?: $kosong, $res ? 200 : 404, ['Content-Type' => 'application/fhir+json; charset=utf-8'],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
