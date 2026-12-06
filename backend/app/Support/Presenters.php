<?php

namespace App\Support;

use App\Models\Pengguna;

/**
 * Mengubah baris database menjadi bentuk JSON yang sudah dipakai frontend
 * (nama field & nilai status sama dengan src/stores/data.js bawaan).
 */
class Presenters
{
    public static function user(Pengguna $u): array
    {
        $u->loadMissing('lingkungan', 'rumah.lingkungan');
        $ling = $u->rumah?->lingkungan ?? $u->lingkungan;
        $nama = $ling?->nama ?? '';

        preg_match('/RT\s*(\d+)/i', $nama, $rt);
        preg_match('/RW\s*(\d+)/i', $nama, $rw);
        $rtNo = $rt[1] ?? null;
        $rwNo = $rw[1] ?? null;

        $label = match ($u->peran) {
            'KEPALA_KELUARGA'  => 'Kepala Keluarga',
            'ANGGOTA_KELUARGA' => 'Anggota Keluarga',
            'BENDAHARA'        => 'Bendahara RT ' . $rtNo,
            'KETUA_RT'         => 'Ketua RT ' . $rtNo,
            'KETUA_RW'         => 'Ketua RW ' . $rwNo,
            default            => 'Platform Administrator',
        };

        return [
            'id'            => $u->id,
            'name'          => $u->nama_lengkap,
            'email'         => $u->email,
            'username'      => strstr($u->email, '@', true) ?: $u->email,
            'role'          => Roles::front($u->peran),
            'roleLabel'     => $label,
            'houseNo'       => $u->rumah?->nomor_rumah,
            'rt'            => $u->peran === 'KETUA_RW' ? 'Semua' : $rtNo,
            'rw'            => $rwNo,
            'lingkunganId'  => $ling?->id,
            'permissions'   => Roles::permissions($u->peran),
        ];
    }

    public static function bill($t): array
    {
        $total = (float) $t->total;
        $paid = (float) $t->dibayar;

        return [
            'id'              => (int) $t->id,
            'title'           => $t->judul,
            'dueDate'         => Fmt::date($t->jatuh_tempo),
            'dueDateRaw'      => substr((string) $t->jatuh_tempo, 0, 10),
            'totalAmount'     => $total,
            'paidAmount'      => $paid,
            'remainingAmount' => max(0, $total - $paid),
            'pendingAmount'   => (float) ($t->pending_amount ?? 0),
            'status'          => $t->status === 'DIBATALKAN' ? 'CANCELLED' : Fmt::billStatus($t->status, $t->jatuh_tempo),
            'houseNo'         => $t->rumah?->nomor_rumah,
            'residentName'    => $t->rumah?->kepalaKeluarga?->nama_lengkap,
            'category'        => Fmt::CATEGORY[$t->kategori] ?? $t->kategori,
            'period'          => Fmt::period($t->periode),
            'periodRaw'       => $t->periode,
        ];
    }

    public static function pendingPayment($p): array
    {
        return [
            'id'           => (int) $p->id,
            'houseNo'      => $p->tagihan?->rumah?->nomor_rumah,
            'residentName' => $p->pembayar?->nama_lengkap,
            'billTitle'    => $p->tagihan?->judul,
            'billId'       => (int) $p->tagihan_id,
            'method'       => Fmt::method($p->metode, $p->referensi_metode),
            'amount'       => (float) $p->nominal,
            'date'         => Fmt::dateTime($p->dibayar_pada),
            'proofUrl'     => '#',
            'status'       => 'PENDING',
        ];
    }

    public static function transaction($p): array
    {
        return [
            'id'           => (int) $p->id,
            'date'         => Fmt::date($p->dibayar_pada),
            'houseNo'      => $p->tagihan?->rumah?->nomor_rumah,
            'residentName' => $p->pembayar?->nama_lengkap,
            'billTitle'    => $p->tagihan?->judul,
            'amount'       => (float) $p->nominal,
            'method'       => Fmt::method($p->metode, $p->referensi_metode),
            'status'       => Fmt::PAYMENT_STATUS[$p->status] ?? $p->status,
            'reason'       => $p->status === 'DITOLAK' ? $p->catatan : null,
        ];
    }

    public static function announcement($a): array
    {
        return [
            'id'       => (int) $a->id,
            'title'    => $a->judul,
            'body'     => $a->isi,
            'date'     => Fmt::dayDate($a->tanggal),
            'dateRaw'  => $a->tanggal ? substr((string) $a->tanggal, 0, 10) : null,
            'location' => $a->lokasi,
            'category' => ucfirst(strtolower($a->kategori)),
            'status'   => $a->status === 'PUBLISHED' ? 'Published' : 'Draft',
        ];
    }

    public static function activity($k): array
    {
        return [
            'id'       => (int) $k->id,
            'name'     => $k->judul,
            'schedule' => Fmt::schedule($k->tanggal_mulai),
            'startAt'  => $k->tanggal_mulai,
            'location' => $k->lokasi,
            'pic'      => $k->pic,
            'status'   => $k->status,
        ];
    }

    public static function log($l): array
    {
        return [
            'id'        => (int) $l->id,
            'timestamp' => Fmt::dateTime($l->created_at),
            'actor'     => $l->pengguna?->nama_lengkap,
            'action'    => Audit::label($l->aksi),
            'target'    => $l->target,
            'details'   => $l->detail,
        ];
    }

    public static function environment($l): array
    {
        return [
            'id'             => (int) $l->id,
            'name'           => $l->nama,
            'type'           => $l->jenis,
            'applicant'      => $l->nama_pemohon,
            'submittedDate'  => Fmt::date($l->tanggal_daftar),
            'registeredDate' => Fmt::date($l->tanggal_daftar),
            'status'         => ['DITOLAK' => 'REJECTED', 'NONAKTIF' => 'INACTIVE'][$l->status] ?? $l->status,
            'totalHouses'    => (int) $l->estimasi_rumah,
        ];
    }

    public static function feeType($j): array
    {
        return [
            'id'       => (int) $j->id,
            'name'     => $j->nama,
            'category' => $j->tipe === 'RUTIN' ? 'Rutin' : 'Insidental',
            'amount'   => (float) $j->nominal,
            'period'   => ucfirst(strtolower($j->frekuensi)),
            'dueDate'  => (int) $j->hari_jatuh_tempo,
        ];
    }
}
