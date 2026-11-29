<?php

// Simpan sebagai: app/Services/PengingatPeminjaman.php (buat folder Services jika belum ada)

namespace App\Services;

use App\Models\Peminjaman;
use App\Notifications\NotifikasiPeminjaman;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Mengirim notifikasi tenggat pengembalian:
 *   pengingat  = 30 menit sebelum jam selesai
 *   tenggat    = tepat jam selesai
 *   terlambat  = 15 menit setelah jam selesai (belum selesai)
 *
 * Dipanggil oleh command terjadwal DAN oleh lonceng notifikasi peminjam,
 * sehingga notifikasi tetap terkirim walaupun scheduler tidak sedang berjalan.
 */
class PengingatPeminjaman
{
    // Jam di form peminjaman diisi dalam WIB, jadi perbandingan waktu juga memakai WIB
    private const ZONA = 'Asia/Jakarta';

    // Status peminjaman yang dianggap masih berjalan. Ubah di sini jika alur status Anda berbeda.
    private const STATUS_BERJALAN = ['disetujui', 'sedang_dipinjam', 'terlambat'];

    private const MENIT_PENGINGAT = 30; // pengingat sebelum tenggat
    private const MENIT_TOLERANSI = 15; // lewat tenggat sekian menit = dianggap terlambat
    private const HARI_MAKS = 60;       // peminjaman yang tenggatnya lebih lama dari ini diabaikan

    /**
     * @param int|null $userId  null = periksa semua peminjam; angka = hanya milik user tersebut
     * @return int jumlah notifikasi yang dikirim
     */
    public function periksa(?int $userId = null): int
    {
        // Cegah dua proses (command + lonceng) mengirim notifikasi yang sama bersamaan
        $kunci = Cache::lock('pengingat-peminjaman', 15);

        if (! $kunci->get()) {
            return 0;
        }

        try {
            return $this->kirim($userId);
        } finally {
            $kunci->release();
        }
    }

    private function kirim(?int $userId): int
    {
        $sekarang = Carbon::now(self::ZONA);

        $query = Peminjaman::with(['user', 'detailPeminjamans.sarana'])
            ->whereIn('status', self::STATUS_BERJALAN)
            ->whereRaw(
                'TIMESTAMP(tanggal_peminjaman, waktu_selesai) <= ?',
                [$sekarang->copy()->addMinutes(self::MENIT_PENGINGAT)->toDateTimeString()]
            )
            ->whereRaw(
                'TIMESTAMP(tanggal_peminjaman, waktu_selesai) >= ?',
                [$sekarang->copy()->subDays(self::HARI_MAKS)->toDateTimeString()]
            );

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $terkirim = 0;

        foreach ($query->get() as $p) {
            if (! $p->user) {
                continue;
            }

            $batas = Carbon::parse(
                Carbon::parse($p->tanggal_peminjaman)->toDateString() . ' ' . $p->waktu_selesai,
                self::ZONA
            );

            // Hanya tahap yang sedang berlaku yang dikirim (tahap yang terlewat tidak dikirim susulan)
            $jenis = match (true) {
                $sekarang->gte($batas->copy()->addMinutes(self::MENIT_TOLERANSI)) => 'terlambat',
                $sekarang->gte($batas)                                            => 'tenggat',
                default                                                           => 'pengingat',
            };

            if ($this->sudahDikirim($p, $jenis)) {
                continue;
            }

            $p->user->notify(NotifikasiPeminjaman::dari($jenis, $p));
            $terkirim++;
        }

        return $terkirim;
    }

    private function sudahDikirim(Peminjaman $p, string $jenis): bool
    {
        return DB::table('notifications')
            ->where('type', NotifikasiPeminjaman::class)
            ->where('notifiable_id', $p->user_id)
            ->where('data->jenis', $jenis)
            ->where('data->peminjaman_id', $p->id)
            ->exists();
    }
}