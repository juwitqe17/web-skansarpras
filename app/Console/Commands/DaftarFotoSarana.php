<?php

// Simpan sebagai: app/Console/Commands/DaftarFotoSarana.php

namespace App\Console\Commands;

use App\Models\Sarana;
use App\Support\SaranaFoto;
use Illuminate\Console\Command;

class DaftarFotoSarana extends Command
{
    protected $signature = 'sarana:foto
                            {--belum : Tampilkan hanya sarana yang belum punya foto}
                            {--folder : Buat folder foto per jurusan di public/images/sarana}';

    protected $description = 'Daftar sarana beserta status foto dan nama file yang harus dibuat';

    public function handle(): int
    {
        $semua = Sarana::with('jurusan')->orderBy('jurusan_id')->orderBy('kode_sarana')->get();

        if ($semua->isEmpty()) {
            $this->warn('Belum ada data sarana di database.');

            return self::SUCCESS;
        }

        if ($this->option('folder')) {
            $this->buatFolder($semua);
        }

        $baris = [];
        $ringkasan = [];

        foreach ($semua as $s) {
            $ada = SaranaFoto::berkas($s) !== null;
            $jurusan = $s->jurusan->nama_jurusan ?? '-';

            $ringkasan[$jurusan]['total'] = ($ringkasan[$jurusan]['total'] ?? 0) + 1;
            $ringkasan[$jurusan]['ada'] = ($ringkasan[$jurusan]['ada'] ?? 0) + ($ada ? 1 : 0);

            if ($this->option('belum') && $ada) {
                continue;
            }

            $baris[] = [
                $jurusan,
                $s->kode_sarana,
                $s->nama_sarana,
                $ada ? 'ada' : 'BELUM',
                $ada ? '' : SaranaFoto::lokasiDiharapkan($s),
            ];
        }

        $this->table(['Jurusan', 'Kode', 'Nama', 'Foto', 'Simpan foto sebagai'], $baris);

        $this->newLine();
        $this->info('Ringkasan per jurusan:');
        $this->table(
            ['Jurusan', 'Sudah ada foto', 'Total sarana'],
            collect($ringkasan)->map(fn ($r, $j) => [$j, $r['ada'], $r['total']])->values()->all()
        );

        $this->line('Nama file harus sama dengan kode sarana. Format: jpg, jpeg, png, atau webp.');

        return self::SUCCESS;
    }

    private function buatFolder($semua): void
    {
        $dibuat = 0;

        foreach ($semua as $s) {
            $awalan = strtolower(strtok((string) $s->kode_sarana, '-') ?: '');

            if ($awalan === '') {
                continue;
            }

            $dir = public_path('images/sarana/' . $awalan);

            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
                $this->line("Folder dibuat: public/images/sarana/{$awalan}");
                $dibuat++;
            }
        }

        $this->info($dibuat > 0 ? "{$dibuat} folder dibuat." : 'Semua folder sudah ada.');
        $this->newLine();
    }
}