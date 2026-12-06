<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Tabel `pengguna` dipakai sebagai model login Laravel.
 * Kolom sandi bernama `kata_sandi` (bukan `password`), dan tabel tidak punya
 * remember_token maupun updated_at, jadi ketiganya disesuaikan di sini.
 */
class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';
    public $timestamps = false;
    protected $guarded = [];
    protected $hidden = ['kata_sandi'];

    public function getAuthPassword()
    {
        return $this->kata_sandi;
    }

    public function getAuthPasswordName()
    {
        return 'kata_sandi';
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function lingkungan()
    {
        return $this->belongsTo(Lingkungan::class, 'lingkungan_id');
    }

    public function rumah()
    {
        return $this->belongsTo(Rumah::class, 'rumah_id');
    }
}
