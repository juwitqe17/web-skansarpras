@extends('layouts.admin')

<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

@section('page-content')
<div x-data="{
    openModal: false,
    loading: false,
    data: {},
    approveModalOpen: false,
    approveUrl: '',
    approveLabel: '',
    openApproveModal(url, label = '') {
        this.openModal = false;
        this.approveUrl = url;
        this.approveLabel = label;
        this.approveModalOpen = true;
    },
    closeApproveModal() {
        this.approveModalOpen = false;
        this.approveUrl = '';
        this.approveLabel = '';
    },
    fetchDetail(id) {
        this.openModal = true;
        this.loading = true;
        fetch(`/admin/pengajuan/${id}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => {
                if (!res.ok) throw new Error('Network error');
                return res.json();
            })
            .then(resData => {
                this.data = resData;
                this.loading = false;
            })
            .catch(() => {
                alert('Gagal mengambil data detail');
                this.openModal = false;
                this.loading = false;
            });
    }
}" class="space-y-6 text-gray-800 text-sm">

    <!-- Header Page -->
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Manajemen Pengajuan</h1>
        <p class="text-sm text-gray-500 mt-1">Persetujuan dan pemantauan pengajuan sarana & prasarana.</p>
    </div>

    <!-- Alert Notifikasi -->
    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-xl flex justify-between items-center">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-800 font-bold">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 bg-red-50 border border-red-200 text-red-800 text-sm rounded-xl flex justify-between items-center">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-red-800 font-bold">&times;</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-red-50 border border-red-200 text-red-800 text-sm rounded-xl space-y-1">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Form Filter & Statistik Utama -->
    <form method="GET" action="{{ route('admin.pengajuan.index') }}" id="filterForm">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <input type="hidden" name="search" value="{{ request('search') }}">

        <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-4 border-b border-gray-100">
                <div class="flex items-center space-x-3">
                    <div class="p-2.5 bg-gray-100 rounded-xl text-gray-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 text-sm">Pilih Kategori Departemen / Jurusan</h3>
                        <p class="text-xs text-gray-500">Data sarana & prasarana akan disaring sesuai dengan departemen.</p>
                    </div>
                </div>

                <div class="w-full sm:w-72">
                    <select name="jurusan_id" onchange="this.form.submit()" class="w-full text-sm text-gray-700 bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-800 font-medium cursor-pointer">
                        <option value="">Semua Departemen / Jurusan</option>
                        @foreach($jurusans as $jurusan)
                            <option value="{{ $jurusan->id }}" {{ request('jurusan_id') == $jurusan->id ? 'selected' : '' }}>
                                {{ $jurusan->nama_jurusan }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Grid Statistik (4 Cards) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl border border-gray-200 bg-white flex flex-col justify-between space-y-2">
                    <span class="text-xs font-medium text-gray-600">Jumlah Pengajuan</span>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-bold text-gray-900">{{ $totalPengajuan }}</span>
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-gray-200 bg-white flex flex-col justify-between space-y-2">
                    <span class="text-xs font-medium text-gray-600">Disetujui Hari ini</span>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-bold text-gray-900">{{ $disetujuiHariIni }}</span>
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-gray-200 bg-white flex flex-col justify-between space-y-2">
                    <span class="text-xs font-medium text-gray-600">Ditolak/Dibatalkan</span>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-bold text-gray-900">{{ $ditolakCount }}</span>
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>

                <div class="p-4 rounded-xl border border-gray-200 bg-white flex flex-col justify-between space-y-2">
                    <span class="text-xs font-medium text-gray-600">Menunggu</span>
                    <div class="flex items-end justify-between">
                        <span class="text-2xl font-bold text-gray-900">{{ $menungguCount }}</span>
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Search & Status Filter Controls -->
    <form method="GET" action="{{ route('admin.pengajuan.index') }}" class="bg-white p-4 rounded-2xl border border-gray-200 shadow-sm flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="jurusan_id" value="{{ request('jurusan_id') }}">

        <div class="relative flex-1">
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. pengajuan, pemohon, atau keperluan..." class="w-full text-sm pl-9 pr-3 py-2 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-800">
        </div>

        <div class="w-full sm:w-48">
            <select name="status" onchange="this.form.submit()" class="w-full text-sm text-gray-600 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-800 cursor-pointer">
                <option value="">Status</option>
                <option value="menunggu" {{ request('status') == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="disetujui" {{ request('status') == 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
        </div>
    </form>

    <!-- Main Table Container Card -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center space-x-2">
            <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            <h3 class="font-semibold text-gray-900 text-sm">Persetujuan Pengajuan dan Peminjaman</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-[#0A261D] text-white text-xs uppercase tracking-wider">
                        <th class="p-4 font-semibold">NO. PENGAJUAN / TANGGAL</th>
                        <th class="p-4 font-semibold">PEMOHON & KEPERLUAN</th>
                        <th class="p-4 font-semibold">SARANA & PRASARANA</th>
                        <th class="p-4 font-semibold">STATUS</th>
                        <th class="p-4 font-semibold text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                    @forelse($pengajuans as $item)
                        <tr class="hover:bg-gray-50/50">
                            <td class="p-4 align-top">
                                <span class="font-bold text-gray-900">#{{ $item->id }}</span>
                                <div class="text-xs text-gray-400 mt-1">
                                    {{ \Carbon\Carbon::parse($item->tanggal_pengajuan)->translatedFormat('d F Y') }}
                                </div>
                            </td>

                            <td class="p-4 align-top space-y-1">
                                <div class="font-semibold text-gray-900">{{ $item->user->name ?? 'User Hilang' }}</div>
                                <div class="text-xs text-gray-400">{{ $item->user->email ?? '-' }}</div>
                                <div class="text-xs text-emerald-700 font-medium">
                                    Jurusan: {{ $item->user->jurusan->nama_jurusan ?? '-' }}
                                </div>
                                <div class="inline-block bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded mt-1">
                                    Keperluan: {{ $item->keperluan }}
                                </div>
                            </td>

                            <td class="p-4 align-top">
                                <ul class="list-disc list-inside space-y-1">
                                    @forelse($item->detailPeminjamans as $detail)
                                        <li>
                                            <span class="font-semibold text-gray-800">{{ $detail->sarana->nama_sarana ?? 'Sarana' }}</span>
                                            <span class="text-gray-500">({{ $detail->jumlah }} Unit)</span>
                                        </li>
                                    @empty
                                        <span class="text-gray-400 italic text-xs">Tidak ada sarana</span>
                                    @endforelse
                                </ul>
                            </td>

                            <td class="p-4 align-top">
                                @if($item->status == 'menunggu')
                                    <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-3 py-1 rounded-full inline-flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> Menunggu
                                    </span>
                                @elseif($item->status == 'disetujui')
                                    <span class="bg-emerald-100 text-emerald-800 text-xs font-semibold px-3 py-1 rounded-full inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Disetujui
                                    </span>
                                @elseif($item->status == 'selesai')
                                    <span class="bg-blue-100 text-blue-800 text-xs font-semibold px-3 py-1 rounded-full inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> Selesai
                                    </span>
                                @else
                                    <span class="bg-red-100 text-red-700 text-xs font-semibold px-3 py-1 rounded-full inline-flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg> Ditolak
                                    </span>
                                @endif
                            </td>

                            <td class="p-4 align-top text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button @click="fetchDetail({{ $item->id }})" type="button" class="border border-gray-300 text-gray-700 text-xs font-medium px-2.5 py-1 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer">
                                        Detail
                                    </button>

                                    @if($item->status == 'menunggu')
                                        <button type="button"
                                                @click="openApproveModal('{{ route('admin.pengajuan.approve', $item->id) }}', '#{{ $item->id }} - {{ addslashes($item->user->name ?? 'Peminjam') }}')"
                                                class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium transition cursor-pointer">
                                            Setujui
                                        </button>

                                        <button type="button"
                                                onclick="openRejectModal('{{ route('admin.pengajuan.reject', $item->id) }}')"
                                                class="border border-red-400 text-red-500 text-xs font-medium px-2.5 py-1 rounded-lg hover:bg-red-50 transition-colors cursor-pointer">
                                            Tolak
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-gray-400 text-sm">Belum ada data pengajuan yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-gray-500">
            <div>
                Menampilkan <span class="font-semibold text-gray-700">{{ $pengajuans->firstItem() ?? 0 }}</span> sampai <span class="font-semibold text-gray-700">{{ $pengajuans->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-gray-700">{{ $pengajuans->total() }}</span> data
            </div>
            <div>
                {{ $pengajuans->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Setujui (Full Layar via Teleport) -->
    <template x-teleport="body">
        <div x-show="approveModalOpen"
             x-transition.opacity
             class="fixed inset-0 w-screen h-screen z-[9999] overflow-y-auto"
             style="display: none;">
            <div class="fixed inset-0 w-screen h-screen bg-slate-900/60" @click="closeApproveModal()"></div>
            <div class="relative z-10 flex min-h-screen items-center justify-center p-4">
                <div @click.stop
                     class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-200 text-sm">
                    <div class="space-y-1">
                        <h3 class="font-bold text-gray-900 text-base">Konfirmasi Persetujuan Pengajuan</h3>
                        <p class="text-sm text-gray-500">
                            Yakin ingin menyetujui pengajuan <span class="font-semibold text-gray-800" x-text="approveLabel"></span>? Data akan diteruskan ke bagian pengembalian.
                        </p>
                    </div>

                    <form :action="approveUrl" method="POST" class="flex justify-end gap-2 pt-2">
                        @csrf
                        @method('PATCH')
                        <button type="button"
                                @click="closeApproveModal()"
                                class="px-4 py-2 border border-gray-300 text-sm font-semibold rounded-xl text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition cursor-pointer">
                            Ya, Setujui
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Alasan Penolakan (Full Layar) -->
    <div id="rejectModal" class="fixed inset-0 w-screen h-screen hidden overflow-y-auto z-[9999]">
        <div class="fixed inset-0 w-screen h-screen bg-slate-900/60" onclick="closeRejectModal()"></div>
        <div class="relative z-10 flex min-h-screen items-center justify-center p-4">
            <div onclick="event.stopPropagation()" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-200 text-sm">
                <div class="space-y-1">
                    <h3 class="font-bold text-gray-900 text-base">Alasan Penolakan Pengajuan</h3>
                    <p class="text-sm text-gray-500">Tuliskan alasan penolakan agar pemohon mengetahui status pengajuannya.</p>
                </div>

                <form id="rejectForm" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <textarea id="rejectReasonInput" name="alasan" rows="3" required minlength="3" maxlength="500" placeholder="Tuliskan alasan penolakan..." class="w-full text-sm p-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeRejectModal()" class="px-4 py-2 border border-gray-300 text-sm font-semibold rounded-xl text-gray-600 hover:bg-gray-50 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-red-600 text-white text-sm font-semibold rounded-xl hover:bg-red-700 transition cursor-pointer">Kirim Penolakan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail (Full Layar via Teleport & Scroll Aman) -->
    <template x-teleport="body">
        <div x-show="openModal"
             x-transition.opacity
             class="fixed inset-0 w-screen h-screen z-[9990] overflow-y-auto"
             style="display: none;">
            <div class="fixed inset-0 w-screen h-screen bg-slate-900/60" @click="openModal = false"></div>
            <div class="relative z-10 flex min-h-screen items-center justify-center p-4">
                <div @click.stop
                     class="bg-white rounded-3xl shadow-2xl border border-slate-200/80 w-full max-w-2xl p-6 sm:p-8 space-y-6 my-6 relative text-sm">

                    <div x-show="loading" class="py-12 text-center space-y-3">
                        <div class="inline-block w-8 h-8 border-4 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
                        <p class="text-sm text-slate-500 font-medium">Memuat detail pengajuan...</p>
                    </div>

                    <div x-show="!loading" class="space-y-6">
                        <div class="space-y-2">
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border capitalize"
                                      :class="{
                                        'bg-amber-100 text-amber-800 border-amber-200': data.status == 'menunggu',
                                        'bg-emerald-100 text-emerald-800 border-emerald-200': data.status == 'disetujui',
                                        'bg-blue-100 text-blue-800 border-blue-200': data.status == 'selesai',
                                        'bg-red-100 text-red-700 border-red-200': data.status == 'ditolak'
                                      }">
                                    <span x-text="data.status_label"></span>
                                </span>
                            </div>

                            <div class="space-y-1">
                                <h2 class="text-xl font-bold text-[#0f3022] tracking-tight">
                                    Detail Lengkap Permohonan Peminjaman Aset
                                </h2>
                                <div class="text-xs font-medium text-slate-500 flex items-center gap-2 flex-wrap">
                                    <span>Diajukan pada <strong class="text-slate-900 font-bold" x-text="data.created_at"></strong></span>
                                    <span class="text-slate-300">•</span>
                                    <span>Oleh <strong class="text-slate-900 font-bold" x-text="data.user_name"></strong></span>
                                </div>
                            </div>
                        </div>

                        <hr class="border-slate-100">

                        <!-- Identitas Peminjam -->
                        <div class="bg-[#f0f4f5] border border-slate-200/60 rounded-2xl p-4 space-y-3">
                            <div class="text-[#0f3022] text-xs font-extrabold uppercase tracking-wider">
                                IDENTITAS PEMINJAM
                            </div>

                            <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-[#d1fae5] text-[#065f46] font-extrabold flex items-center justify-center text-xs shrink-0" x-text="data.user_name ? data.user_name.substring(0, 2).toUpperCase() : 'BS'"></div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-900" x-text="data.user_name"></h4>
                                        <p class="text-xs text-slate-400">Email: <span x-text="data.user_email"></span></p>
                                        <p class="text-xs text-slate-400">Kelas: <span x-text="data.user_kelas"></span></p>
                                    </div>
                                </div>

                                <div class="bg-[#f8fafc] border border-slate-200/80 rounded-lg p-1.5 flex items-center gap-2 text-xs">
                                    <span class="text-xs text-slate-500 font-medium pl-1">Kontak Peminjam</span>
                                    <a :href="'https://wa.me/' + (data.user_hp ? data.user_hp.replace(/[^0-9]/g, '') : '')" target="_blank" class="bg-[#0f3022] hover:bg-emerald-900 text-white text-xs px-3 py-1 rounded-md font-medium inline-flex items-center gap-1.5 transition">
                                        <span x-text="'+' + data.user_hp"></span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Keperluan & Jadwal -->
                        <div x-show="data.status !== 'ditolak'" class="bg-[#f0f4f5] border border-slate-200/60 rounded-2xl p-4 space-y-3">
                            <div class="text-[#0f3022] text-xs font-extrabold uppercase tracking-wider">
                                KEPERLUAN & JADWAL PENGGUNAAN
                            </div>

                            <div class="bg-white p-4 rounded-xl border border-slate-200/80 space-y-3">
                                <div>
                                    <p class="text-xs uppercase font-bold text-slate-400 tracking-wider">TUJUAN PENGGUNAAN FASILITAS:</p>
                                    <p class="text-sm font-bold text-slate-900 mt-0.5" x-text="data.keperluan"></p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                    <div class="bg-[#f8fafc] p-2.5 rounded-lg border border-slate-200/70">
                                        <p class="text-xs font-semibold text-slate-400">Waktu Peminjaman:</p>
                                        <p class="text-xs font-bold text-slate-800"><span x-text="data.tanggal_peminjaman"></span> (<span x-text="data.waktu"></span>)</p>
                                    </div>
                                    <div class="bg-[#f8fafc] p-2.5 rounded-lg border border-slate-200/70">
                                        <p class="text-xs font-semibold text-slate-400">Lokasi:</p>
                                        <p class="text-xs font-bold text-slate-800" x-text="data.lokasi"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Barang Yang Diajukan -->
                        <div class="bg-[#f0f4f5] border border-slate-200/60 rounded-2xl p-4 space-y-3">
                            <div class="text-[#0f3022] text-xs font-extrabold uppercase tracking-wider">
                                BARANG YANG DIAJUKAN
                            </div>

                            <template x-for="item in data.items" :key="item.nama + '-' + item.kode">
                                <div class="bg-white p-3 rounded-xl border border-slate-200/80 flex items-center justify-between gap-3 mb-2">
                                    <div class="flex items-center gap-3">
                                        <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                                            <img :src="item.gambar" :alt="item.nama" class="w-full h-full object-cover">
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-900" x-text="item.nama"></h4>
                                            <p class="text-xs text-slate-400 mt-0.5">Kode: <span x-text="item.kode"></span></p>
                                        </div>
                                    </div>
                                    <span class="px-3.5 py-1.5 bg-[#e2e8f0]/60 text-slate-800 text-xs font-extrabold rounded-lg border border-slate-200/50">
                                        <span x-text="item.jumlah"></span> Unit
                                    </span>
                                </div>
                            </template>
                        </div>

                        <!-- Kotak Alasan Penolakan -->
                        <div x-show="data.status === 'ditolak'" class="bg-red-50 border border-red-200 rounded-2xl p-4 space-y-2">
                            <p class="text-xs font-extrabold text-red-600 uppercase tracking-wider">ALASAN:</p>
                            <div class="bg-white p-3.5 rounded-xl border border-red-200 text-sm font-medium text-slate-800" x-text="data.alasan_tolak ?? 'Tidak ada alasan yang diberikan.'"></div>
                        </div>

                        <!-- Action Buttons di Modal Detail -->
                        <div class="flex items-center justify-between pt-3">
                            <button @click="openModal = false" type="button" class="px-5 py-2 border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition cursor-pointer">
                                Batal
                            </button>

                            <div x-show="data.status === 'menunggu'" class="flex items-center gap-2.5">
                                <button type="button"
                                        @click="openModal = false; openRejectModal(data.reject_url)"
                                        class="px-4 py-2 bg-[#ff4d4d] hover:bg-red-600 text-white text-sm font-semibold rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer">
                                    Tolak
                                </button>

                                <button type="button"
                                        @click="openApproveModal(data.approve_url, '#' + data.id + ' - ' + data.user_name)"
                                        class="px-4 py-2 bg-[#0f3022] hover:bg-emerald-950 text-white text-sm font-semibold rounded-xl transition inline-flex items-center gap-1.5 cursor-pointer">
                                    Setujui
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>

<script>
    function openRejectModal(actionUrl) {
        const modal = document.getElementById('rejectModal');
        const form = document.getElementById('rejectForm');
        const textarea = document.getElementById('rejectReasonInput');

        if (modal && modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        form.action = actionUrl;
        if (textarea) {
            textarea.value = '';
        }

        modal.classList.remove('hidden');
        setTimeout(() => {
            if (textarea) textarea.focus();
        }, 50);
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectModal');
        modal.classList.add('hidden');
    }
</script>
@endsection