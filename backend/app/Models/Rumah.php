<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rumah extends Model
{
    protected $table = 'rumah';
    public $timestamps = false;
    protected $guarded = [];

    public function lingkungan()
    {
        return $this->belongsTo(Lingkungan::class, 'lingkungan_id');
    }

    public function kepalaKeluarga()
    {
        return $this->belongsTo(Pengguna::class, 'kepala_keluarga_id');
    }

    public function anggota()
    {
        return $this->hasMany(AnggotaKeluarga::class, 'rumah_id');
    }

    public function tagihan()
    {
        return $this->hasMany(Tagihan::class, 'rumah_id');
    }
}
