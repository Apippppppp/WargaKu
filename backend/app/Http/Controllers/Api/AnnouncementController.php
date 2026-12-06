<?php

namespace App\Http\Controllers\Api;

use App\Models\Pengumuman;
use App\Support\Audit;
use App\Support\Presenters;
use App\Support\Scope;
use Illuminate\Http\Request;

class AnnouncementController extends ApiController
{
    public function index(Request $request)
    {
        $u = $request->user();
        $ids = $this->scopeIds($request);

        $q = Pengumuman::whereIn('lingkungan_id', $ids)->orderByDesc('created_at')->orderByDesc('id');

        // Hanya pengurus yang boleh melihat draf.
        if (! in_array($u->peran, ['KETUA_RT', 'KETUA_RW'], true)) {
            $q->where('status', 'PUBLISHED');
        }

        return response()->json($q->limit(200)->get()->map(fn ($a) => Presenters::announcement($a))->values());
    }

    public function store(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'title'         => 'required|string|max:150',
            'body'          => 'nullable|string|max:5000',
            'location'      => 'nullable|string|max:150',
            'date'          => 'nullable|date',
            'category'      => 'required|in:Informasi,Undangan,Peringatan,Kegiatan',
            'publish'       => 'nullable|boolean',
            'lingkungan_id' => 'nullable|integer',
        ]);

        $lingkId = Scope::one($u, $data['lingkungan_id'] ?? null);
        $publish = $data['publish'] ?? true;

        $a = Pengumuman::create([
            'lingkungan_id'    => $lingkId,
            'judul'            => $data['title'],
            'isi'              => $data['body'] ?? null,
            'lokasi'           => $data['location'] ?? null,
            'tanggal'          => $data['date'] ?? null,
            'kategori'         => strtoupper($data['category']),
            'status'           => $publish ? 'PUBLISHED' : 'DRAFT',
            'dibuat_oleh'      => $u->id,
            'dipublikasi_pada' => $publish ? now() : null,
            'created_at'       => now(),
        ]);

        if ($publish) {
            Audit::log($u, 'TERBITKAN_PENGUMUMAN', $a->judul, 'Kategori ' . $data['category'], $lingkId);
        }

        return response()->json(Presenters::announcement($a->fresh()), 201);
    }

    /** Draf -> Terbit. */
    public function publish(Request $request, int $id)
    {
        $u = $request->user();
        $a = Pengumuman::findOrFail($id);
        abort_unless(in_array((int) $a->lingkungan_id, Scope::ids($u), true), 403, 'Pengumuman ini di luar wilayah Anda.');

        if ($a->status !== 'PUBLISHED') {
            $a->update(['status' => 'PUBLISHED', 'dipublikasi_pada' => now()]);
            Audit::log($u, 'TERBITKAN_PENGUMUMAN', $a->judul, 'Draf diterbitkan', $a->lingkungan_id);
        }

        return response()->json(Presenters::announcement($a->fresh()));
    }
}
