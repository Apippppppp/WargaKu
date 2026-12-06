<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HashPasswords extends Command
{
    protected $signature = 'wargaku:hash-passwords';
    protected $description = 'Ubah kata_sandi teks polos pada data contoh SQL menjadi hash bcrypt';

    public function handle(): int
    {
        $count = 0;

        Pengguna::query()->orderBy('id')->each(function (Pengguna $u) use (&$count) {
            $pw = (string) $u->kata_sandi;
            if (str_starts_with($pw, '$2y$') || str_starts_with($pw, '$argon')) {
                return;
            }
            // update langsung agar tidak memicu mutator/event lain
            DB::table('pengguna')->where('id', $u->id)->update(['kata_sandi' => Hash::make($pw)]);
            $count++;
        });

        $this->info("Selesai: {$count} kata sandi di-hash.");

        return self::SUCCESS;
    }
}
