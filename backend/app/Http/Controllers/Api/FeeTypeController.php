<?php

namespace App\Http\Controllers\Api;

use App\Models\JenisIuran;
use App\Support\Audit;
use App\Support\Fmt;
use App\Support\Presenters;
use App\Support\Scope;
use Illuminate\Http\Request;

class FeeTypeController extends ApiController
{
    public function index(Request $request)
    {
        $lingkId = Scope::one($request->user(), $this->requested($request));

        $rows = JenisIuran::where('lingkungan_id', $lingkId)->where('aktif', 1)->orderBy('id')->get();

        return response()->json($rows->map(fn ($j) => Presenters::feeType($j))->values());
    }

    /** "Pengaturan jenis iuran": nominal & tanggal jatuh tempo; berlaku untuk tagihan berikutnya. */
    public function update(Request $request, int $id)
    {
        $u = $request->user();

        $data = $request->validate([
            'amount'  => 'required|numeric|min:0|max:99999999',
            'dueDate' => 'required|integer|between:1,28',
        ]);

        $j = JenisIuran::findOrFail($id);
        abort_unless(in_array((int) $j->lingkungan_id, Scope::ids($u), true), 403, 'Jenis iuran ini di luar wilayah Anda.');

        $old = (float) $j->nominal;
        $j->update(['nominal' => $data['amount'], 'hari_jatuh_tempo' => $data['dueDate']]);

        if (abs($old - (float) $data['amount']) > 0.001) {
            Audit::log($u, 'UBAH_JENIS_IURAN', $j->nama, 'Nominal diubah dari ' . Fmt::rupiah($old) . ' ke ' . Fmt::rupiah($data['amount']), $j->lingkungan_id);
        }

        return response()->json(Presenters::feeType($j->fresh()));
    }
}
