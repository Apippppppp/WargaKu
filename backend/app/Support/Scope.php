<?php

namespace App\Support;

use App\Models\Lingkungan;
use App\Models\Pengguna;
use App\Models\Rumah;

/**
 * Menentukan lingkungan (RT) mana yang boleh dilihat/diubah sebuah akun.
 * Semua controller memakai ini, jadi warga RT lain tidak pernah ikut terbaca
 * meski parameter ?lingkungan_id= diubah-ubah dari browser.
 */
class Scope
{
    /** @return int[] */
    public static function ids(Pengguna $u, ?int $requested = null): array
    {
        switch ($u->peran) {
            case 'KEPALA_KELUARGA':
            case 'ANGGOTA_KELUARGA':
                $id = Rumah::whereKey($u->rumah_id)->value('lingkungan_id');

                return [$id ? (int) $id : 0];

            case 'BENDAHARA':
            case 'KETUA_RT':
                return [(int) $u->lingkungan_id];

            case 'KETUA_RW':
                $children = Lingkungan::where('parent_id', $u->lingkungan_id)
                    ->where('status', 'VERIFIED')
                    ->pluck('id')->map(fn ($v) => (int) $v)->all();

                if ($requested) {
                    abort_unless(
                        in_array($requested, $children, true) || $requested === (int) $u->lingkungan_id,
                        403,
                        'Wilayah tersebut di luar kewenangan Anda.'
                    );

                    return [$requested];
                }

                return $children ?: [0];

            case 'SUPER_ADMIN':
                if ($requested) {
                    return [$requested];
                }
                $all = Lingkungan::where('status', 'VERIFIED')->pluck('id')->map(fn ($v) => (int) $v)->all();

                return $all ?: [0];
        }

        return [0];
    }

    /** Satu lingkungan saja, untuk membuat data baru (pengumuman, kegiatan, tagihan). */
    public static function one(Pengguna $u, ?int $requested = null): int
    {
        return self::ids($u, $requested)[0];
    }

    /** Placeholder "?,?,?" untuk klausa IN pada query mentah. */
    public static function marks(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '?'));
    }
}
