<?php

namespace App\Support;

/**
 * Menentukan URL gambar sebuah sarana.
 *
 * Urutan pencarian gambar:
 *   1. Kolom `gambar` pada tabel saranas (jika file-nya ada).
 *   2. Foto yang dinamai sesuai KODE SARANA, tanpa perlu mengubah database. Contoh sarana dengan
 *      kode RPL-LPT-001 -> public/images/sarana/rpl/RPL-LPT-001.jpg (atau .png / .webp / .jpeg).
 *   3. Foto per jenis barang (mis. public/images/sarana/laptop.png).
 *   4. Ilustrasi bawaan per jenis (public/images/sarana/*.svg), lalu gambar kotak umum.
 */
class SaranaFoto
{
    private const EKSTENSI = ['jpg', 'jpeg', 'png', 'webp'];

    private const JENIS = [
        'laptop'    => '/laptop|macbook|notebook|chromebook/',
        'mouse'     => '/mouse/',
        'headphone' => '/headphone|headset|earphone|earbud/',
        'monitor'   => '/monitor|\blcd\b|\bled\b|layar/',
        'keyboard'  => '/keyboard|papan ketik/',
        'mikrofon'  => '/mikrofon|microphone|\bmic\b/',
        'proyektor' => '/proyektor|projector|infocus/',
        'kamera'    => '/kamera|camera|dslr/',
        'wajan'     => '/wajan|panci|kompor|penggorengan|alat masak|spatula/',
        'cangkul'   => '/cangkul|pacul|sekop|arit|garpu tanah/',
        'helm-las'  => '/helm las|topi las|mesin las|las listrik|welding/',
        'helm'      => '/helm|topi keselamatan|safety/',
        'katelpak'  => '/katelpak|katelpack|wearpack|wear pack|coverall|overall|baju kerja/',
        'robot'     => '/robot|\bplc\b|arduino|mekatronika/',
        'router'    => '/router|switch|modem|access point|kabel lan|crimping|\butp\b|mikrotik/',
        'jangka-sorong' => '/jangka sorong|mikrometer|caliper|bubut|frais/',
        'kunci'     => '/kunci|obeng|\btang\b|toolbox|toolkit/',
        'spray'     => '/spray|kompresor|\bcat\b|dempul|amplas/',
    ];

    public static function url($sarana): string
    {
        $berkas = self::berkas($sarana);

        if ($berkas) {
            return preg_match('#^(https?:)?//#', $berkas) ? $berkas : asset($berkas);
        }

        $nama = data_get($sarana, 'nama_sarana') ?? data_get($sarana, 'nama');
        $jenis = self::jenis($nama);

        // Foto sendiri per jenis (mis. public/images/sarana/laptop.png) menggantikan ilustrasi bawaan
        foreach (self::EKSTENSI as $ext) {
            if (file_exists(public_path("images/sarana/{$jenis}.{$ext}"))) {
                return asset("images/sarana/{$jenis}.{$ext}");
            }
        }

        if (file_exists(public_path("images/sarana/{$jenis}.svg"))) {
            return asset("images/sarana/{$jenis}.svg");
        }
        if (file_exists(public_path('images/sarana/generik.svg'))) {
            return asset('images/sarana/generik.svg');
        }

        // Cadangan terakhir: gambar kotak bawaan, supaya gambar tidak pernah tampil rusak
        return self::gambarCadangan();
    }

    /**
     * Lokasi foto ASLI sarana (bukan ilustrasi bawaan), atau null jika belum ada.
     * Berupa alamat relatif terhadap folder public, atau URL penuh.
     */
    public static function berkas($sarana): ?string
    {
        // 1. Kolom gambar di database
        $gambar = data_get($sarana, 'gambar') ?? data_get($sarana, 'foto');

        if ($gambar) {
            if (preg_match('#^(https?:)?//#', $gambar)) {
                return $gambar;
            }

            $path = ltrim($gambar, '/');

            if (file_exists(public_path('storage/' . $path))) {
                return 'storage/' . $path;
            }
            if (file_exists(public_path($path))) {
                return $path;
            }
        }

        // 2. Foto yang dinamai sesuai kode sarana
        $kode = trim((string) data_get($sarana, 'kode_sarana'));

        if ($kode !== '') {
            foreach (self::folderKode($kode) as $folder) {
                foreach ([$kode, strtolower($kode)] as $nama) {
                    foreach (self::EKSTENSI as $ext) {
                        $path = "{$folder}/{$nama}.{$ext}";

                        if (file_exists(public_path($path))) {
                            return $path;
                        }
                    }
                }
            }
        }

        return null;
    }

    /** Lokasi yang diharapkan untuk foto sarana (dipakai perintah sarana:foto). */
    public static function lokasiDiharapkan($sarana): string
    {
        $kode = trim((string) data_get($sarana, 'kode_sarana'));

        return 'public/' . self::folderKode($kode)[0] . '/' . $kode . '.jpg';
    }

    /** Folder pencarian: per jurusan (awalan kode sebelum tanda "-"), lalu folder umum. */
    private static function folderKode(string $kode): array
    {
        $awalan = strtok($kode, '-') ?: $kode;

        return array_values(array_unique([
            'images/sarana/' . strtolower($awalan),
            'images/sarana/' . $awalan,
            'images/sarana',
        ]));
    }

    private static function gambarCadangan(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 220"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#D5EBDD"/><stop offset="1" stop-color="#EEF2F6"/></linearGradient></defs><rect width="320" height="220" rx="16" fill="url(#g)"/><path d="M94 90L160 124V190L94 156Z" fill="#2E4A3B" stroke="#10291D" stroke-width="4" stroke-linejoin="round"/><path d="M226 90L160 124V190L226 156Z" fill="#10291D" stroke="#10291D" stroke-width="4" stroke-linejoin="round"/><path d="M160 56L226 90L160 124L94 90Z" fill="#D5EBDD" stroke="#10291D" stroke-width="4" stroke-linejoin="round"/></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function jenis(?string $nama): string
    {
        $nama = strtolower((string) $nama);

        foreach (self::JENIS as $jenis => $pola) {
            if (preg_match($pola, $nama)) {
                return $jenis;
            }
        }

        return 'generik';
    }
}