<?php

namespace App\Http\Controllers\Api;

use App\Models\Lingkungan;
use App\Support\Audit;
use App\Support\Presenters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnvironmentController extends ApiController
{
    private const DB_STATUS = [
        'PENDING'  => 'PENDING',
        'VERIFIED' => 'VERIFIED',
        'REJECTED' => 'DITOLAK',
        'INACTIVE' => 'NONAKTIF',
    ];

    /** ?status=PENDING (antrean verifikasi) atau VERIFIED (lingkungan aktif). */
    public function index(Request $request)
    {
        $q = Lingkungan::query()->orderByDesc('tanggal_daftar')->orderByDesc('id');

        $status = self::DB_STATUS[strtoupper((string) $request->query('status'))] ?? null;
        if ($status) {
            $q->where('status', $status);
        }

        return response()->json($q->get()->map(fn ($l) => Presenters::environment($l))->values());
    }

    public function verify(Request $request, int $id)
    {
        $u = $request->user();

        $data = $request->validate([
            'status' => 'required|in:VERIFIED,REJECTED',
            'reason' => 'nullable|string|max:200|required_if:status,REJECTED',
        ]);

        DB::transaction(function () use ($u, $id, $data) {
            $l = Lingkungan::lockForUpdate()->find($id);
            abort_unless($l, 404, 'Lingkungan tidak ditemukan.');
            if ($l->status !== 'PENDING') {
                throw ValidationException::withMessages(['status' => 'Pendaftaran ini sudah diproses.']);
            }

            $ok = $data['status'] === 'VERIFIED';
            $l->update([
                'status'            => $ok ? 'VERIFIED' : 'DITOLAK',
                'diverifikasi_oleh' => $u->id,
                'diverifikasi_pada' => now(),
            ]);

            // Alasan penolakan tidak punya kolom sendiri: disimpan di log aktivitas.
            Audit::log($u, 'VERIFIKASI_LINGKUNGAN', $l->nama, $ok ? 'Status diubah ke VERIFIED' : 'Ditolak: ' . $data['reason'], null);
        });

        return response()->json(['message' => 'Status lingkungan diperbarui.']);
    }
}
