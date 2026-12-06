<?php

namespace App\Http\Controllers\Api;

use App\Models\JenisIuran;
use App\Models\Rumah;
use App\Models\Tagihan;
use App\Support\Audit;
use App\Support\Fmt;
use App\Support\Presenters;
use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillController extends ApiController
{
    public function index(Request $request)
    {
        $u = $request->user();

        $q = Tagihan::query()
            ->with('rumah.kepalaKeluarga')
            ->withSum(['pembayaran as pending_amount' => fn ($p) => $p->where('status', 'MENUNGGU')], 'nominal')
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id');

        if ($this->isResident($request)) {
            // Warga hanya boleh melihat tagihan rumahnya sendiri.
            $q->where('rumah_id', $u->rumah_id);
        } else {
            $ids = $this->scopeIds($request);
            $q->whereHas('rumah', fn ($r) => $r->whereIn('lingkungan_id', $ids));
        }

        return response()->json(
            $q->limit(1000)->get()->map(fn ($t) => Presenters::bill($t))->values()
        );
    }

    /** Tombol "Terbitkan tagihan" milik Ketua RT. */
    public function issue(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'jenisIuranId'  => 'nullable|integer',
            'feeType'       => 'nullable|string|max:100|required_without:jenisIuranId',
            'period'        => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'lingkungan_id' => 'nullable|integer',
        ]);

        $lingkId = Scope::one($u, $data['lingkungan_id'] ?? null);

        $jenis = JenisIuran::where('lingkungan_id', $lingkId)->where('aktif', 1)
            ->when(
                $data['jenisIuranId'] ?? null,
                fn ($q, $id) => $q->where('id', $id),
                function ($q) use ($data) {
                    $needle = trim($data['feeType'] ?? '');
                    $q->where(fn ($w) => $w
                        ->where('nama', 'like', '%' . addcslashes($needle, '%_\\') . '%')
                        ->orWhere('kategori', strtoupper(str_replace(' ', '_', $needle))));
                }
            )->first();

        abort_unless($jenis, 422, 'Jenis iuran tidak ditemukan untuk lingkungan ini.');

        $hari = min(28, max(1, (int) $jenis->hari_jatuh_tempo));
        $due = Carbon::createFromFormat('Y-m-d', $data['period'] . '-01')->day($hari)->toDateString();
        $judul = $jenis->nama . ', ' . Fmt::periodLong($data['period']);

        $houses = Rumah::where('lingkungan_id', $lingkId)->where('status', 'AKTIF')->count();

        // INSERT IGNORE + UNIQUE KEY uq_tagihan_rutin: rumah yang sudah punya tagihan serupa dilewati.
        $issued = DB::affectingStatement(
            "INSERT IGNORE INTO tagihan
                (rumah_id, jenis_iuran_id, judul, kategori, periode, total, status, jatuh_tempo, diterbitkan_oleh, diterbitkan_pada)
             SELECT r.id, ?, ?, ?, ?, ?, 'BELUM_DIBAYAR', ?, ?, ?
               FROM rumah r
              WHERE r.lingkungan_id = ? AND r.status = 'AKTIF'",
            [$jenis->id, $judul, $jenis->kategori, $data['period'], $jenis->nominal, $due, $u->id, now(), $lingkId]
        );

        Audit::log($u, 'TERBITKAN_TAGIHAN', 'Periode ' . Fmt::period($data['period']), "Total {$issued} rumah ({$jenis->nama})", $lingkId);

        return response()->json([
            'issued'  => $issued,
            'houses'  => $houses,
            'skipped' => max(0, $houses - $issued),
            'message' => "Tagihan diterbitkan ke {$issued} rumah.",
        ], 201);
    }
}
