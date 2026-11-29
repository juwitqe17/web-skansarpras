<?php
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JadwalPenggunaanController;
use App\Http\Controllers\Admin\JurusanController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\PengembalianController as AdminPengembalianController;
use App\Http\Controllers\Admin\SaranaController as AdminSaranaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Peminjam\PengajuanController as PeminjamPengajuanController;
use App\Http\Controllers\Peminjam\PengembalianController as PeminjamPengembalianController;
use App\Http\Controllers\Peminjam\SaranaController as PeminjamSaranaController;
use App\Http\Controllers\Peminjam\RiwayatController;
use App\Http\Controllers\Peminjam\RiwayatHapusController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', fn () => view('homepage'))->name('homepage');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/user', [UserController::class, 'index'])->name('user.index');
        Route::get('/user/create', [UserController::class, 'create'])->name('user.create');
        Route::post('/user', [UserController::class, 'store'])->name('user.store');
        Route::get('/user/{user}/edit', [UserController::class, 'edit'])->name('user.edit');
        Route::put('/user/{user}', [UserController::class, 'update'])->name('user.update');
        Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
        Route::get('/user/export', [UserController::class, 'export'])->name('user.export');
        Route::get('/user/template', [UserController::class, 'downloadTemplate'])->name('user.template');
        Route::post('/user/import', [UserController::class, 'import'])->name('user.import');

        Route::get('/jurusan', [JurusanController::class, 'index'])->name('jurusan.index');
        Route::get('/jurusan/create', [JurusanController::class, 'create'])->name('jurusan.create');
        Route::post('/jurusan', [JurusanController::class, 'store'])->name('jurusan.store');
        Route::get('/jurusan/{jurusan}/edit', [JurusanController::class, 'edit'])->name('jurusan.edit');
        Route::put('/jurusan/{jurusan}', [JurusanController::class, 'update'])->name('jurusan.update');
        Route::delete('/jurusan/{jurusan}', [JurusanController::class, 'destroy'])->name('jurusan.destroy');

        Route::get('/sarana', [AdminSaranaController::class, 'index'])->name('sarana.index');
        Route::get('/sarana/create', [AdminSaranaController::class, 'create'])->name('sarana.create');
        Route::post('/sarana', [AdminSaranaController::class, 'store'])->name('sarana.store');
        Route::get('/sarana/{sarana}/edit', [AdminSaranaController::class, 'edit'])->name('sarana.edit');
        Route::put('/sarana/{sarana}', [AdminSaranaController::class, 'update'])->name('sarana.update');
        Route::delete('/sarana/{sarana}', [AdminSaranaController::class, 'destroy'])->name('sarana.destroy');
        Route::get('/sarana/export', [AdminSaranaController::class, 'export'])->name('sarana.export');
        Route::get('/sarana/template', [AdminSaranaController::class, 'downloadTemplate'])->name('sarana.template');
        Route::get('/sarana/import', [AdminSaranaController::class, 'import'])->name('sarana.import');

        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/{peminjaman}', [AdminPengajuanController::class, 'show'])->name('pengajuan.show');
        Route::patch('/pengajuan/{peminjaman}/approve', [AdminPengajuanController::class, 'approve'])->name('pengajuan.approve');
        Route::patch('/pengajuan/{peminjaman}/reject', [AdminPengajuanController::class, 'reject'])->name('pengajuan.reject');

        Route::get('/pengembalian', [AdminPengembalianController::class, 'index']) ->name('pengembalian.index');
        Route::get('/pengembalian/{pengembalian}', [AdminPengembalianController::class, 'show'])->name('pengembalian.show');
        Route::get('/pengembalian/{pengembalian}/verify', [AdminPengembalianController::class, 'verify'])->name('pengembalian.verify');
        Route::patch('/pengembalian/{pengembalian}/process', [AdminPengembalianController::class, 'process'])->name('pengembalian.process');

        Route::get('/jadwal', [JadwalPenggunaanController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/{jadwalPenggunaan}', [JadwalPenggunaanController::class, 'show'])->name('jadwal.show');
        Route::get('/jadwal/export-pdf', [JadwalPenggunaanController::class, 'exportPdf'])->name('admin.jadwal.export-pdf');

        Route::post('/notifikasi/baca-semua', function (Request $request) {
        $request->user()?->unreadNotifications->markAsRead();

        return response()->json([
            'ok'           => true,
            'unread_count' => 0,
        ]);
    })->name('admin.notifikasi.baca-semua');

    });

/*
|--------------------------------------------------------------------------
| user
|--------------------------------------------------------------------------
*/
    Route::middleware(['auth', 'role:peminjam'])
    ->prefix('peminjam')
    ->name('peminjam.')
    ->group(function () {

        // Route::get('/dashboard', [DashboardController::class, 'index'])
        //     ->name('dashboard');
        Route::get('/dashboard', function () { return view('peminjam.dashboard'); })->name('dashboard');

        // PROFIL
        Route::get('/profil', function () { return view('peminjam.profil'); })->name('profil');

        // NOTIFIKASI (menandai semua notifikasi sudah dibaca)
        Route::post('/notifikasi/baca', function () {
            auth()->user()->unreadNotifications->markAsRead();
            return response()->noContent();
        })->name('notifikasi.baca');

        // SARANA
        Route::get('/sarana', [PeminjamSaranaController::class, 'index'])
            ->name('sarana.index');

        Route::get('/sarana/{sarana}', [PeminjamSaranaController::class, 'show'])
            ->name('sarana.show');

        // PENGAJUAN
        // Halaman daftar pengajuan disatukan dengan Riwayat (tampilan yang sama)
        Route::get('/pengajuan', [RiwayatController::class, 'index'])
            ->name('pengajuan.index');

        Route::get('/pengajuan/create', [PeminjamPengajuanController::class, 'create'])
            ->name('pengajuan.create');

        Route::post('/pengajuan', [PeminjamPengajuanController::class, 'store'])
            ->name('pengajuan.store');

        Route::get('/pengajuan/{peminjaman}', [PeminjamPengajuanController::class, 'show'])
            ->name('pengajuan.show');

        Route::patch('/pengajuan/{peminjaman}/cancel', [PeminjamPengajuanController::class, 'cancel'])
            ->name('pengajuan.cancel');

        // PENGEMBALIAN
        Route::get('/pengembalian', [PeminjamPengembalianController::class, 'index'])
            ->name('pengembalian.index');

        Route::get('/pengembalian/{pengembalian}', [PeminjamPengembalianController::class, 'show'])
            ->name('pengembalian.show');

        // RIWAYAT
        Route::get('/riwayat', [RiwayatController::class, 'index'])
            ->name('riwayat.index');

        Route::get('/riwayat/{peminjaman}', [RiwayatController::class, 'show'])
            ->name('riwayat.show');

        // HAPUS RIWAYAT (disembunyikan dari riwayat peminjam, data admin tetap tersimpan)
        Route::delete('/riwayat', [RiwayatHapusController::class, 'bersihkan'])
            ->name('riwayat.bersihkan');

        Route::delete('/riwayat/{peminjaman}', [RiwayatHapusController::class, 'destroy'])
            ->name('riwayat.destroy');
    });
