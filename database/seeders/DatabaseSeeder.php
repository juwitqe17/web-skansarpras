<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $daftarJurusan = [
            ['kode_jurusan' => 'APHP', 'nama_jurusan' => 'Agribisnis Pengolahan Hasil Pertanian', 'kompetensi_keahlian' => 'Pertanian', 'status' => 'aktif'],
            ['kode_jurusan' => 'ATPH', 'nama_jurusan' => 'Agribisnis Tanaman Pangan dan Hortikultura', 'kompetensi_keahlian' => 'Pertanian', 'status' => 'aktif'],
            ['kode_jurusan' => 'MKT', 'nama_jurusan' => 'Mekatronika', 'kompetensi_keahlian' => 'Elektronika', 'status' => 'aktif'],
            ['kode_jurusan' => 'RPL', 'nama_jurusan' => 'Rekayasa Perangkat Lunak', 'kompetensi_keahlian' => 'Informatika', 'status' => 'aktif'],
            ['kode_jurusan' => 'TKJ', 'nama_jurusan' => 'Teknik Komputer dan Jaringan', 'kompetensi_keahlian' => 'Informatika', 'status' => 'aktif'],
            ['kode_jurusan' => 'DKV', 'nama_jurusan' => 'Desain Komunikasi Visual', 'kompetensi_keahlian' => 'Informatika', 'status' => 'aktif'],
            ['kode_jurusan' => 'TPM', 'nama_jurusan' => 'Teknik Pemesinan', 'kompetensi_keahlian' => 'Pemesinan', 'status' => 'aktif'],
            ['kode_jurusan' => 'TL', 'nama_jurusan' => 'Teknik Pengelasan', 'kompetensi_keahlian' => 'Pemesinan', 'status' => 'aktif'],
            ['kode_jurusan' => 'TKR', 'nama_jurusan' => 'Teknik Kendaraan Ringan', 'kompetensi_keahlian' => 'Pemesinan', 'status' => 'aktif'],
            ['kode_jurusan' => 'TBKR', 'nama_jurusan' => 'Teknik Bodi Kendaraan Ringan', 'kompetensi_keahlian' => 'Pemesinan', 'status' => 'aktif'],
        ];

        foreach ($daftarJurusan as $jrs) {
            Jurusan::create($jrs);
        }

        User::updateOrCreate(
            ['email' => 'admin@sarpras.test'],
            [
                'name' => 'Admin Sarpras',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'jurusan_id' => null,
                'kelas' => null,
                'no_hp' => '081234567890',
            ]
        );
    }
}