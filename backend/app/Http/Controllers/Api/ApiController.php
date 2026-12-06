<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Scope;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /** ?lingkungan_id= dari frontend (pilihan RT di ScopeSwitcher), atau null. */
    protected function requested(Request $r): ?int
    {
        $v = $r->query('lingkungan_id', $r->input('lingkungan_id'));

        return is_numeric($v) && (int) $v > 0 ? (int) $v : null;
    }

    /** @return int[] lingkungan yang boleh diakses akun ini. */
    protected function scopeIds(Request $r): array
    {
        return Scope::ids($r->user(), $this->requested($r));
    }

    protected function isResident(Request $r): bool
    {
        return in_array($r->user()->peran, ['KEPALA_KELUARGA', 'ANGGOTA_KELUARGA'], true);
    }
}
