<?php

namespace App\Http\Controllers\Api;

use App\Models\Kegiatan;
use App\Support\Audit;
use App\Support\Presenters;
use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ActivityController extends ApiController
{
    public function index(Request $request)
    {
        $ids = $this->scopeIds($request);

        $rows = Kegiatan::whereIn('lingkungan_id', $ids)->orderByDesc('tanggal_mulai')->limit(200)->get();

        return response()->json($rows->map(fn ($k) => Presenters::activity($k))->values());
    }

    public function store(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'name'          => 'required|string|max:150',
            'startAt'       => 'required|date',
            'location'      => 'nullable|string|max:150',
            'pic'           => 'nullable|string|max:100',
            'description'   => 'nullable|string|max:2000',
            'lingkungan_id' => 'nullable|integer',
        ]);

        $lingkId = Scope::one($u, $data['lingkungan_id'] ?? null);

        $k = Kegiatan::create([
            'lingkungan_id' => $lingkId,
            'judul'         => $data['name'],
            'deskripsi'     => $data['description'] ?? null,
            'tanggal_mulai' => Carbon::parse($data['startAt'])->format('Y-m-d H:i:s'),
            'lokasi'        => $data['location'] ?? null,
            'pic'           => $data['pic'] ?? null,
            'status'        => 'RENCANA',
            'created_by'    => $u->id,
            'created_at'    => now(),
        ]);

        Audit::log($u, 'TAMBAH_KEGIATAN', $k->judul, null, $lingkId);

        return response()->json(Presenters::activity($k->fresh()), 201);
    }
}
