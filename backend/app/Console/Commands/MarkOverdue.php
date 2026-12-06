<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarkOverdue extends Command
{
    protected $signature = 'wargaku:mark-overdue';
    protected $description = 'Tandai tagihan yang lewat jatuh tempo sebagai TERLAMBAT (query operasional no. 8 di SQL)';

    public function handle(): int
    {
        $n = DB::update(
            "UPDATE tagihan SET status = 'TERLAMBAT'
              WHERE status IN ('BELUM_DIBAYAR','DIBAYAR_SEBAGIAN') AND jatuh_tempo < CURDATE()"
        );
        $this->info("{$n} tagihan diperiksa.");

        return self::SUCCESS;
    }
}
