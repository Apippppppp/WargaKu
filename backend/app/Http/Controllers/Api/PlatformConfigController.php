<?php

namespace App\Http\Controllers\Api;

use App\Models\PengaturanPlatform;
use App\Support\Audit;
use Illuminate\Http\Request;

class PlatformConfigController extends ApiController
{
    public function show()
    {
        return response()->json($this->payload(PengaturanPlatform::find(1)));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'platformName'  => 'required|string|max:100',
            'contactEmail'  => 'nullable|email|max:150',
            'simulatedMode' => 'required|boolean',
            'adminFee'      => 'required|numeric|min:0|max:100',
        ]);

        $row = PengaturanPlatform::updateOrCreate(['id' => 1], [
            'nama_platform'      => $data['platformName'],
            'email_kontak'       => $data['contactEmail'] ?? null,
            'mode_simulasi'      => $data['simulatedMode'] ? 1 : 0,
            'biaya_admin_persen' => $data['adminFee'],
        ]);

        Audit::log($request->user(), 'UBAH_KONFIGURASI', 'Konfigurasi platform', null, null);

        return response()->json($this->payload($row));
    }

    private function payload(?PengaturanPlatform $c): array
    {
        return [
            'platformName'  => $c->nama_platform ?? 'WargaKu',
            'contactEmail'  => $c->email_kontak ?? null,
            'simulatedMode' => (bool) ($c->mode_simulasi ?? true),
            'adminFee'      => (float) ($c->biaya_admin_persen ?? 0),
        ];
    }
}
