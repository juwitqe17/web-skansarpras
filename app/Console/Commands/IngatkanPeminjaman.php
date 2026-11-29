<?php

// Simpan sebagai: app/Console/Commands/IngatkanPeminjaman.php

namespace App\Console\Commands;

use App\Services\PengingatPeminjaman;
use Illuminate\Console\Command;

class IngatkanPeminjaman extends Command
{
    protected $signature = 'peminjaman:ingatkan';

    protected $description = 'Kirim notifikasi tenggat pengembalian dan keterlambatan ke peminjam';

    public function handle(PengingatPeminjaman $pengingat): int
    {
        $terkirim = $pengingat->periksa();

        $this->info("{$terkirim} notifikasi terkirim.");

        return self::SUCCESS;
    }
}