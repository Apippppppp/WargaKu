<?php

namespace App\Http\Controllers\Api;

use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends ApiController
{
    /** Tiga angka "Tagihan terbit / Uang diterima / Belum dibayar". ?period=YYYY-MM opsional. */
    public function summary(Request $request)
    {
        $ids = $this->scopeIds($request);
        $period = $this->period($request);

        $sql = "SELECT COALESCE(SUM(t.total), 0) AS issued, COALESCE(SUM(t.dibayar), 0) AS received
                  FROM tagihan t JOIN rumah r ON r.id = t.rumah_id
                 WHERE r.lingkungan_id IN (" . Scope::marks($ids) . ") AND t.status <> 'DIBATALKAN'";
        $bind = $ids;
        if ($period) {
            $sql .= ' AND t.periode = ?';
            $bind[] = $period;
        }
        $row = DB::selectOne($sql, $bind);

        $issued = (float) $row->issued;
        $received = (float) $row->received;

        return response()->json([
            'totalIssued'   => $issued,
            'totalReceived' => $received,
            'totalUnpaid'   => max(0, $issued - $received),
        ]);
    }

    /** Tabel "Rekap per RT" milik Ketua RW. */
    public function rtRecap(Request $request)
    {
        $u = $request->user();
        $period = $this->period($request);

        $p = $period ? ' AND t.periode = ?' : '';
        $sub = "FROM tagihan t JOIN rumah r ON r.id = t.rumah_id
                 WHERE r.lingkungan_id = l.id AND t.status <> 'DIBATALKAN'" . $p;

        $bind = [];
        if ($period) {
            $bind[] = $period; // issued
            $bind[] = $period; // received
        }
        $bind[] = Carbon::today()->toDateString();
        $bind[] = $u->lingkungan_id;

        $rows = DB::select(
            "SELECT l.id, l.nama, l.estimasi_rumah,
                    (SELECT COUNT(*) FROM rumah r WHERE r.lingkungan_id = l.id AND r.status = 'AKTIF') AS rumah_aktif,
                    COALESCE((SELECT SUM(t.total) $sub), 0)   AS issued,
                    COALESCE((SELECT SUM(t.dibayar) $sub), 0) AS received,
                    COALESCE((SELECT SUM(t.total - t.dibayar)
                                FROM tagihan t JOIN rumah r ON r.id = t.rumah_id
                               WHERE r.lingkungan_id = l.id AND t.status NOT IN ('LUNAS','DIBATALKAN')
                                 AND t.jatuh_tempo < ?), 0) AS arrears
               FROM lingkungan l
              WHERE l.jenis = 'RT' AND l.status = 'VERIFIED' AND l.parent_id = ?
              ORDER BY l.nama",
            $bind
        );

        return response()->json(collect($rows)->map(function ($r) {
            preg_match('/RT\s*\d+/i', $r->nama, $m);

            return [
                'id'       => (int) $r->id,
                'rt'       => $m[0] ?? $r->nama,
                // Bila belum ada data rumah di database, tampilkan perkiraan jumlah rumah saat pendaftaran.
                'houses'   => (int) ($r->rumah_aktif ?: $r->estimasi_rumah),
                'issued'   => (float) $r->issued,
                'received' => (float) $r->received,
                'arrears'  => (float) $r->arrears,
            ];
        })->values());
    }

    private function period(Request $request): ?string
    {
        $p = $request->query('period');

        return is_string($p) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) ? $p : null;
    }
}
