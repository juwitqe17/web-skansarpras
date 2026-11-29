<?php

namespace App\Observers;

use App\Models\Peminjaman;
use App\Models\User;
use App\Notifications\AdminSarprasNotification;
use App\Notifications\NotifikasiPeminjaman;
use Illuminate\Support\Facades\Notification;

class PeminjamanObserver
{
    /**
     * Dipanggil otomatis saat pengajuan peminjaman baru dibuat.
     */
    public function created(Peminjaman $peminjaman): void
    {
        $admins = User::where('role', 'admin')->get();

        if ($admins->isEmpty()) {
            return;
        }

        $peminjaman->loadMissing('user');
        $namaPeminjam = $peminjaman->user->name ?? 'Peminjam';
        $keperluan = $peminjaman->keperluan ? " ({$peminjaman->keperluan})" : '';

        Notification::send(
            $admins,
            new AdminSarprasNotification(
                title: 'Pengajuan Peminjaman Baru',
                message: "{$namaPeminjam} mengajukan peminjaman sarana{$keperluan}.",
                url: route('admin.pengajuan.index', ['status' => 'menunggu'])
            )
        );
    }

    /**
     * Dipanggil otomatis setiap kali data peminjaman disimpan.
     */
    public function updated(Peminjaman $peminjaman): void
    {
        if (! $peminjaman->wasChanged('status')) {
            return;
        }

        $jenis = match ($peminjaman->status) {
            'disetujui' => 'disetujui',
            'ditolak'   => 'ditolak',
            'selesai'   => 'selesai',
            default     => null,
        };

        if ($jenis && $peminjaman->user) {
            $peminjaman->user->notify(NotifikasiPeminjaman::dari($jenis, $peminjaman));
        }
    }
}