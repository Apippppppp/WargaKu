<?php

namespace App\Http\Controllers\Api;

use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HouseholdController extends ApiController
{
    /** Tabel "Rumah dan warga" + jumlah & total tunggakan per rumah. */
    public function index(Request $request)
    {
        $ids = $this->scopeIds($request);
        $today = Carbon::today()->toDateString();

        $rows = DB::select(
            "SELECT r.id, r.nomor_rumah, r.nomor_telepon, r.status, kk.nama_lengkap AS kepala,
                    (SELECT COUNT(*) FROM anggota_keluarga a
                      WHERE a.rumah_id = r.id AND a.status = 'AKTIF') AS anggota,
                    (SELECT COUNT(*) FROM tagihan t
                      WHERE t.rumah_id = r.id AND t.status NOT IN ('LUNAS','DIBATALKAN')
                        AND t.jatuh_tempo < ?) AS tunggakan_n,
                    COALESCE((SELECT SUM(t.total - t.dibayar) FROM tagihan t
                      WHERE t.rumah_id = r.id AND t.status NOT IN ('LUNAS','DIBATALKAN')
                        AND t.jatuh_tempo < ?), 0) AS tunggakan_total
               FROM rumah r
               LEFT JOIN pengguna kk ON kk.id = r.kepala_keluarga_id
              WHERE r.lingkungan_id IN (" . Scope::marks($ids) . ')
              ORDER BY r.nomor_rumah',
            array_merge([$today, $today], $ids)
        );

        $status = ['AKTIF' => 'Aktif', 'NONAKTIF' => 'Nonaktif', 'KOSONG' => 'Kosong'];

        return response()->json(collect($rows)->map(fn ($r) => [
            'id'            => (int) $r->id,
            'houseNo'       => $r->nomor_rumah,
            'headName'      => $r->kepala,
            'phone'         => $r->nomor_telepon,
            'membersCount'  => (int) $r->anggota,
            'status'        => $status[$r->status] ?? $r->status,
            'arrearsCount'  => (int) $r->tunggakan_n,
            'totalArrears'  => (float) $r->tunggakan_total,
            'nik'           => null,
        ])->values());
    }
}
