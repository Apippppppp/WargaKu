<?php

namespace App\Support;

/**
 * Pemetaan peran database (Indonesia) <-> kode peran yang dipakai frontend Vue.
 */
class Roles
{
    public const FRONT = [
        'KEPALA_KELUARGA'  => 'RESIDENT_HEAD',
        'ANGGOTA_KELUARGA' => 'RESIDENT_MEMBER',
        'BENDAHARA'        => 'TREASURER',
        'KETUA_RT'         => 'RT_ADMIN',
        'KETUA_RW'         => 'RW_ADMIN',
        'SUPER_ADMIN'      => 'PLATFORM_ADMIN',
    ];

    public const PERMISSIONS = [
        'KEPALA_KELUARGA'  => ['VIEW_BILLS', 'PAY_BILLS', 'INVITE_MEMBERS'],
        'ANGGOTA_KELUARGA' => ['VIEW_BILLS'],
        'BENDAHARA'        => ['VERIFY_PAYMENTS', 'VIEW_REPORTS', 'MANAGE_FEES'],
        'KETUA_RT'         => ['MANAGE_HOUSEHOLDS', 'GENERATE_BILLS', 'MANAGE_ANNOUNCEMENTS', 'VIEW_REPORTS'],
        'KETUA_RW'         => ['MANAGE_HOUSEHOLDS', 'GENERATE_BILLS', 'MANAGE_ANNOUNCEMENTS', 'VIEW_REPORTS', 'VIEW_RW_RECAP'],
        'SUPER_ADMIN'      => ['VERIFY_ENV', 'CONFIG_PLATFORM', 'VIEW_AUDIT_LOGS'],
    ];

    public static function front(string $peran): string
    {
        return self::FRONT[$peran] ?? 'RESIDENT_MEMBER';
    }

    public static function permissions(string $peran): array
    {
        return self::PERMISSIONS[$peran] ?? [];
    }
}
