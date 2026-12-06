<?php

namespace App\Http\Controllers\Api;

use App\Models\LogAktivitas;
use App\Support\Presenters;
use Illuminate\Http\Request;

class AuditLogController extends ApiController
{
    public function index(Request $request)
    {
        $q = LogAktivitas::with('pengguna')->orderByDesc('created_at')->orderByDesc('id')->limit(300);

        // Super admin melihat semua log; pengurus hanya log lingkungannya.
        if ($request->user()->peran !== 'SUPER_ADMIN') {
            $q->whereIn('lingkungan_id', $this->scopeIds($request));
        }

        return response()->json($q->get()->map(fn ($l) => Presenters::log($l))->values());
    }
}
