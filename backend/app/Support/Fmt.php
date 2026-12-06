<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Format tanggal & status agar sama persis dengan data tiruan di frontend
 * (mis. "10 Nov 2026", "Sab 14 Nov 2026", status UNPAID/PAID).
 */
class Fmt
{
    private const MON = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    private const MON_LONG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const DAY_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    private const DAY_LONG = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public const BILL_STATUS = [
        'BELUM_DIBAYAR'    => 'UNPAID',
        'DIBAYAR_SEBAGIAN' => 'PARTIALLY_PAID',
        'LUNAS'            => 'PAID',
        'TERLAMBAT'        => 'OVERDUE',
        'DIBATALKAN'       => 'CANCELLED',
    ];

    public const PAYMENT_STATUS = [
        'MENUNGGU'     => 'PENDING',
        'DIKONFIRMASI' => 'CONFIRMED',
        'DITOLAK'      => 'REJECTED',
    ];

    public const CATEGORY = [
        'KEAMANAN'    => 'Keamanan',
        'KEBERSIHAN'  => 'Kebersihan',
        'KAS_RT'      => 'Kas RT',
        'PEMBANGUNAN' => 'Pembangunan',
        'SOSIAL'      => 'Sosial',
        'LAINNYA'     => 'Lainnya',
    ];

    /** "10 Nov 2026" */
    public static function date($v): ?string
    {
        if (! $v) {
            return null;
        }
        $c = Carbon::parse($v);

        return $c->format('d') . ' ' . self::MON[(int) $c->format('n')] . ' ' . $c->format('Y');
    }

    /** "02 Nov 2026 09:30" */
    public static function dateTime($v): ?string
    {
        if (! $v) {
            return null;
        }

        return self::date($v) . ' ' . Carbon::parse($v)->format('H:i');
    }

    /** "Sab 14 Nov 2026" */
    public static function dayDate($v): ?string
    {
        if (! $v) {
            return null;
        }
        $c = Carbon::parse($v);

        return self::DAY_SHORT[$c->dayOfWeek] . ' ' . $c->format('j') . ' ' . self::MON[(int) $c->format('n')] . ' ' . $c->format('Y');
    }

    /** "Minggu, 8 Nov 2026 - 07.00 WIB" */
    public static function schedule($v): ?string
    {
        if (! $v) {
            return null;
        }
        $c = Carbon::parse($v);

        return self::DAY_LONG[$c->dayOfWeek] . ', ' . $c->format('j') . ' ' . self::MON[(int) $c->format('n')] . ' ' . $c->format('Y') . ' - ' . $c->format('H.i') . ' WIB';
    }

    /** "2026-11" -> "Nov 2026" */
    public static function period(?string $ym): ?string
    {
        if (! $ym || ! preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
            return $ym;
        }

        return self::MON[(int) $m[2]] . ' ' . $m[1];
    }

    /** "2026-11" -> "November 2026" */
    public static function periodLong(string $ym): string
    {
        [$y, $m] = explode('-', $ym);

        return self::MON_LONG[(int) $m] . ' ' . $y;
    }

    public static function rupiah($n): string
    {
        return 'Rp' . number_format((float) $n, 0, ',', '.');
    }

    /**
     * Status tagihan untuk frontend. TERLAMBAT dihitung saat dibaca, bukan
     * hanya dari kolom: trigger trg_tagihan_sebelum_update mengembalikan
     * status ke DIBAYAR_SEBAGIAN setiap tagihan yang sudah dicicil diubah,
     * sehingga tagihan cicilan yang lewat jatuh tempo tidak pernah "terlambat".
     */
    public static function billStatus(string $status, $jatuhTempo): string
    {
        if (in_array($status, ['BELUM_DIBAYAR', 'DIBAYAR_SEBAGIAN'], true)
            && Carbon::parse($jatuhTempo)->lt(Carbon::today())) {
            $status = 'TERLAMBAT';
        }

        return self::BILL_STATUS[$status] ?? $status;
    }

    public static function method(string $metode, ?string $referensi): string
    {
        return match ($metode) {
            'ONLINE'   => 'Online (Simulasi QRIS)',
            'TRANSFER' => $referensi ?: 'Transfer',
            default    => 'Tunai',
        };
    }
}
