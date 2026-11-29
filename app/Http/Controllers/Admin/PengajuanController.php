<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPenggunaan;
use App\Models\Jurusan;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Persetujuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanController extends Controller
{
    public function index(Request $request)
    {
        $query = Peminjaman::with([
            'user.jurusan',
            'detailPeminjamans.sarana',
            'persetujuans.admin',
        ]);

        if ($request->filled('jurusan_id')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('jurusan_id', $request->jurusan_id);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $pengajuans = $query->latest('tanggal_pengajuan')->paginate(10)->withQueryString();

        $statQuery = Peminjaman::query();
        if ($request->filled('jurusan_id')) {
            $statQuery->whereHas('user', function ($q) use ($request) {
                $q->where('jurusan_id', $request->jurusan_id);
            });
        }

        $totalPengajuan = (clone $statQuery)->count();
        $disetujuiHariIni = (clone $statQuery)->where('status', 'disetujui')
            ->whereDate('updated_at', today())
            ->count();
        $ditolakCount = (clone $statQuery)->where('status', 'ditolak')->count();
        $menungguCount = (clone $statQuery)->where('status', 'menunggu')->count();

        $jurusans = Jurusan::orderBy('nama_jurusan')->get();

        return view('admin.pengajuan.index', compact(
            'pengajuans',
            'jurusans',
            'totalPengajuan',
            'disetujuiHariIni',
            'ditolakCount',
            'menungguCount'
        ));
    }

    public function show($id)
    {
        $peminjaman = Peminjaman::with([
            'user',
            'detailPeminjamans.sarana',
            'persetujuans',
        ])->findOrFail($id);

        $latestPersetujuan = $peminjaman->persetujuans()->latest('tanggal_persetujuan')->first();
        $alasanTolak = ($peminjaman->status === 'ditolak')
            ? ($peminjaman->catatan ?: ($latestPersetujuan->alasan ?? null))
            : null;

        return response()->json([
            'id'                 => $peminjaman->id,
            'status'             => $peminjaman->status,
            'status_label'       => ucfirst($peminjaman->status),
            'user_name'          => $peminjaman->user->name ?? 'Peminjam',
            'user_email'         => $peminjaman->user->email ?? '-',
            'user_kelas'         => $peminjaman->user->kelas ?? '-',
            'user_hp'            => $peminjaman->user->no_hp ?? '-',
            'keperluan'          => $peminjaman->keperluan,
            'created_at'         => \Carbon\Carbon::parse($peminjaman->created_at)->translatedFormat('d F Y • H.i'),
            'tanggal_peminjaman' => \Carbon\Carbon::parse($peminjaman->tanggal_peminjaman)->translatedFormat('l, d F Y'),
            'waktu'              => \Carbon\Carbon::parse($peminjaman->waktu_mulai)->format('H.i') . ' - ' . \Carbon\Carbon::parse($peminjaman->waktu_selesai)->format('H.i') . ' WIB',
            'lokasi'             => $peminjaman->detailPeminjamans->first()->sarana->lokasi ?? '-',
            'alasan_tolak'       => $alasanTolak,
            'items'              => $peminjaman->detailPeminjamans->map(function ($detail) {
                $sarana = $detail->sarana;
                $rawGambar = $sarana->gambar ?? $sarana->foto ?? null;

                if (!empty($rawGambar)) {
                    $gambarUrl = str_starts_with($rawGambar, 'http://') || str_starts_with($rawGambar, 'https://')
                        ? $rawGambar
                        : asset('storage/' . ltrim($rawGambar, '/'));
                } else {
                    $label = urlencode(substr($sarana->nama_sarana ?? 'Sarana', 0, 12));
                    $gambarUrl = "https://placehold.co/150x150/e2e8f0/0f3022?text={$label}";
                }

                return [
                    'nama'   => $sarana->nama_sarana ?? 'Barang',
                    'kode'   => $sarana->kode_sarana ?? '-',
                    'jumlah' => $detail->jumlah,
                    'gambar' => $gambarUrl,
                ];
            }),
            'approve_url' => route('admin.pengajuan.approve', $peminjaman->id),
            'reject_url'  => route('admin.pengajuan.reject', $peminjaman->id),
        ]);
    }

    public function approve(Peminjaman $peminjaman)
    {
        if ($peminjaman->status !== 'menunggu') {
            return redirect()
                ->back()
                ->with('error', 'Pengajuan ini sudah diproses.');
        }

        try {
            DB::transaction(function () use ($peminjaman) {
                $peminjaman->update([
                    'status' => 'disetujui',
                ]);

                $peminjaman->loadMissing('detailPeminjamans.sarana');
                foreach ($peminjaman->detailPeminjamans as $detail) {
                    if (!$detail->sarana) {
                        continue;
                    }

                    if ($detail->sarana->jumlah_tersedia < $detail->jumlah) {
                        throw new \RuntimeException("Stok {$detail->sarana->nama_sarana} tidak mencukupi.");
                    }

                    $detail->sarana->decrement('jumlah_tersedia', $detail->jumlah);

                    JadwalPenggunaan::create([
                        'peminjaman_id' => $peminjaman->id,
                        'sarana_id'     => $detail->sarana_id,
                        'tanggal'       => $peminjaman->tanggal_peminjaman,
                        'waktu_mulai'   => $peminjaman->waktu_mulai,
                        'waktu_selesai' => $peminjaman->waktu_selesai,
                        'status'        => 'berlangsung',
                    ]);
                }

                Persetujuan::create([
                    'peminjaman_id'       => $peminjaman->id,
                    'admin_id'            => auth()->id(),
                    'status'              => 'disetujui',
                    'tanggal_persetujuan' => now(),
                    'alasan'              => null,
                ]);

                Pengembalian::create([
                    'peminjaman_id'        => $peminjaman->id,
                    'admin_id'             => auth()->id(),
                    'tanggal_pengembalian' => now(),
                    'kelayakan'            => [],
                    'status'               => 'menunggu_verifikasi',
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', 'Pengajuan berhasil disetujui dan masuk ke manajemen pengembalian & jadwal penggunaan.');
    }

    public function reject(Request $request, Peminjaman $peminjaman)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.min'      => 'Alasan penolakan minimal 3 karakter.',
            'alasan.max'      => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        if ($peminjaman->status !== 'menunggu') {
            return redirect()
                ->route('admin.pengajuan.index')
                ->with('error', 'Hanya pengajuan yang masih menunggu yang bisa ditolak.');
        }

        DB::transaction(function () use ($peminjaman, $data) {
            $peminjaman->forceFill([
                'status'  => 'ditolak',
                'catatan' => $data['alasan'],
            ])->save();

            Persetujuan::create([
                'peminjaman_id'       => $peminjaman->id,
                'admin_id'            => auth()->id(),
                'status'              => 'ditolak',
                'tanggal_persetujuan' => now(),
                'alasan'              => $data['alasan'],
            ]);
        });

        // Redirect ke index agar tidak menampilkan response JSON dari endpoint show
        return redirect()
            ->route('admin.pengajuan.index')
            ->with('success', 'Pengajuan ditolak dan alasannya sudah disimpan.');
    }
}