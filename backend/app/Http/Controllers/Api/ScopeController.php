<?php

namespace App\Http\Controllers\Api;

use App\Models\Lingkungan;
use App\Support\Scope;
use Illuminate\Http\Request;

class ScopeController extends ApiController
{
    /** Daftar RT yang boleh dipilih di ScopeSwitcher. */
    public function index(Request $request)
    {
        $u = $request->user();

        $q = Lingkungan::query()->with('parent')
            ->where('jenis', 'RT')->where('status', 'VERIFIED')->orderBy('nama');

        if ($u->peran === 'KETUA_RW') {
            $q->where('parent_id', $u->lingkungan_id);
        } elseif ($u->peran !== 'SUPER_ADMIN') {
            $q->whereIn('id', Scope::ids($u));
        }

        $scopes = $q->get()->map(function ($l) {
            preg_match('/RT\s*\d+/i', $l->nama, $rt);
            preg_match('/RW\s*\d+/i', $l->nama, $rw);

            return [
                'id'    => (int) $l->id,
                'rt'    => $rt[0] ?? $l->nama,
                'rw'    => $l->parent?->nama ?? ($rw[0] ?? null),
                'label' => $l->nama,
            ];
        })->values();

        $own = (int) ($u->rumah?->lingkungan_id ?? $u->lingkungan_id);
        $default = $scopes->firstWhere('id', $own)['id'] ?? ($scopes->first()['id'] ?? null);

        return response()->json(['scopes' => $scopes, 'default' => $default]);
    }
}
