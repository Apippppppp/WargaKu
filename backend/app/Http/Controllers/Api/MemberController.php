<?php

namespace App\Http\Controllers\Api;

use App\Models\AnggotaKeluarga;
use App\Models\UndanganAnggota;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberController extends ApiController
{
    private const RELATION = [
        'KEPALA_KELUARGA' => 'Kepala Keluarga',
        'ISTRI'           => 'Istri',
        'SUAMI'           => 'Suami',
        'ANAK'            => 'Anak',
        'LAINNYA'         => 'Anggota keluarga',
    ];

    public function index(Request $request)
    {
        $rows = AnggotaKeluarga::where('rumah_id', $request->user()->rumah_id)
            ->whereIn('status', ['AKTIF', 'MENUNGGU_DITERIMA'])
            ->orderByRaw("hubungan = 'KEPALA_KELUARGA' DESC")->orderBy('id')->get();

        return response()->json($rows->map(fn ($a) => [
            'id'       => (int) $a->id,
            'name'     => $a->nama_lengkap,
            'relation' => self::RELATION[$a->hubungan] ?? $a->hubungan,
            'status'   => $a->status === 'AKTIF' ? 'ACTIVE' : 'INVITED',
        ])->values());
    }

    /** Tombol "Undang anggota" (hanya kepala keluarga). Pengiriman email belum dibuat: token disimpan di database. */
    public function invite(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'name'  => 'required|string|max:100',
            'email' => 'required|email|max:150',
        ]);

        DB::transaction(function () use ($u, $data) {
            $dup = UndanganAnggota::where('rumah_id', $u->rumah_id)
                ->where('email', $data['email'])->where('status', 'MENUNGGU')->exists();
            if ($dup) {
                throw ValidationException::withMessages(['email' => 'Undangan untuk email ini masih menunggu diterima.']);
            }

            UndanganAnggota::create([
                'rumah_id'      => $u->rumah_id,
                'nama'          => $data['name'],
                'email'         => $data['email'],
                'token'         => Str::random(48),
                'status'        => 'MENUNGGU',
                'diundang_oleh' => $u->id,
                'diundang_pada' => now(),
            ]);

            AnggotaKeluarga::create([
                'rumah_id'     => $u->rumah_id,
                'nama_lengkap' => $data['name'],
                'hubungan'     => 'LAINNYA',
                'status'       => 'MENUNGGU_DITERIMA',
            ]);

            Audit::log($u, 'UNDANG_ANGGOTA', 'Rumah ' . $u->rumah?->nomor_rumah, 'Mengundang ' . $data['email'], $u->lingkungan_id);
        });

        return response()->json(['message' => 'Undangan dicatat untuk ' . $data['email']], 201);
    }
}
