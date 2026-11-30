@extends('layouts.admin')

@section('page-content')

<style>
    /* Elemen khusus laporan: disembunyikan di layar, tampil saat cetak */
    .print-only {
        display: none;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        /* Pastikan warna latar ikut tercetak ke PDF */
        *, *::before, *::after {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        aside,
        header,
        nav,
        .no-print,
        .print\:hidden,
        #jadwalPopover {
            display: none !important;
        }

        .print-only {
            display: block !important;
        }

        .print-break {
            break-before: page;
            page-break-before: always;
        }

        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            background: #ffffff !important;
            overflow: visible !important;
        }

        /* Reset padding & margin pada wrapper layout (sidebar, dll) agar laporan mentok ke kiri.
           Isi laporan (#laporan-jadwal) sengaja dikecualikan supaya spasinya tidak rusak. */
        main,
        main > div,
        main > div > div,
        [class*="pl-"]:not(#laporan-jadwal):not(#laporan-jadwal *),
        [class*="ml-"]:not(#laporan-jadwal):not(#laporan-jadwal *),
        [class*="px-"]:not(#laporan-jadwal):not(#laporan-jadwal *),
        [class*="mx-"]:not(#laporan-jadwal):not(#laporan-jadwal *) {
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
        }

        .shadow-sm,
        .shadow-md,
        .shadow-lg,
        .shadow-xl {
            box-shadow: none !important;
        }

        /* Jarak antar bagian laporan dibuat lebih rapat */
        #laporan-jadwal > * + * {
            margin-top: 10px !important;
        }

        /* ---------- KALENDER ---------- */
        .cal-head {
            background: #073b2b !important;
        }

        .cal-head > div {
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.2) !important;
            padding-top: 6px !important;
            padding-bottom: 6px !important;
            font-size: 10px !important;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .print-calendar-cell {
            min-height: 62px !important;
            padding: 4px !important;
            border-color: #d1d5db !important;
        }

        .print-weekend {
            background: #f8fafc !important;
        }

        .jadwal-item {
            break-inside: avoid;
            page-break-inside: avoid;
            padding: 2px 5px !important;
            font-size: 9px !important;
            border-left-width: 3px !important;
        }

        /* ---------- TABEL RINCIAN ---------- */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            color: #1f2937;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table th {
            background: #073b2b !important;
            color: #ffffff !important;
            padding: 7px 8px;
            text-align: left;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .report-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .report-table tbody tr:nth-child(even) td {
            background: #f8fafc !important;
        }

        .report-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

@php
    $namaJurusanAktif = $selectedJurusan
        ? optional($jurusans->firstWhere('id', $selectedJurusan))->nama_jurusan
        : 'Semua Jurusan';

    $labelStatusAktif = match($selectedStatus) {
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        default => 'Semua Status',
    };

    $awalKalender = $bulan->copy()
        ->startOfMonth()
        ->startOfWeek(\Carbon\Carbon::MONDAY);

    $akhirKalender = $bulan->copy()
        ->endOfMonth()
        ->endOfWeek(\Carbon\Carbon::SUNDAY);

    $tanggalKalender = [];
    $tanggal = $awalKalender->copy();

    while ($tanggal->lte($akhirKalender)) {
        $tanggalKalender[] = $tanggal->copy();
        $tanggal->addDay();
    }

    $jadwalPerTanggal = $jadwals->groupBy(function ($jadwal) {
        return \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d');
    });

    // ===== DATA UNTUK LAPORAN CETAK / PDF =====
    $jadwalBulanIni = $jadwals->filter(function ($jadwal) use ($bulan) {
        return \Carbon\Carbon::parse($jadwal->tanggal)->isSameMonth($bulan);
    });

    $totalJadwal      = $jadwalBulanIni->count();
    $totalBerlangsung = $jadwalBulanIni->where('status', 'berlangsung')->count();
    $totalSelesai     = $jadwalBulanIni->where('status', 'selesai')->count();
    $totalSarana      = $jadwalBulanIni->pluck('sarana.nama_sarana')->filter()->unique()->count();

    $rincianJadwal = $jadwalBulanIni
        ->sortBy(function ($jadwal) {
            return \Carbon\Carbon::parse($jadwal->tanggal)->format('Y-m-d')
                . ' '
                . \Carbon\Carbon::parse($jadwal->waktu_mulai)->format('H:i');
        })
        ->values();
@endphp

<div id="laporan-jadwal" class="space-y-6">

    {{-- ========================================================= --}}
    {{-- KOP LAPORAN (HANYA MUNCUL SAAT PRINT / PDF) --}}
    {{-- ========================================================= --}}
    <div class="print-only rounded-2xl border border-gray-200 bg-white p-4">

        {{-- Judul & periode --}}
        <div class="flex items-center justify-between gap-4 border-b-2 border-[#073b2b] pb-3">

            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 p-1.5">
                    <img
                        src="{{ asset('images/logo.png') }}"
                        alt="Logo SMK Negeri 1 Purwosari"
                        onerror="this.style.display='none'"
                        class="h-full w-full object-contain"
                    >
                </div>

                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#32846b]">
                        SMK Negeri 1 Purwosari
                    </p>
                    <p class="text-lg font-extrabold leading-tight tracking-tight text-[#073b2b]">
                        Laporan Jadwal Penggunaan Sarana &amp; Prasarana
                    </p>
                </div>
            </div>

            <div class="rounded-xl bg-[#073b2b]/5 px-4 py-2 text-right ring-1 ring-[#073b2b]/15">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-gray-500">
                    Periode
                </p>
                <p class="text-base font-extrabold leading-tight tracking-tight text-[#073b2b]">
                    {{ $bulan->translatedFormat('F Y') }}
                </p>
            </div>

        </div>

        {{-- Filter aktif --}}
        <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-1 rounded-xl bg-gray-50 px-3.5 py-2 text-[11px] text-gray-700 ring-1 ring-gray-200">
            <span><strong class="font-semibold text-gray-900">Jurusan:</strong> {{ $namaJurusanAktif }}</span>
            <span><strong class="font-semibold text-gray-900">Status:</strong> {{ $labelStatusAktif }}</span>
            <span><strong class="font-semibold text-gray-900">Pencarian:</strong> {{ filled($search) ? '"' . $search . '"' : 'Semua' }}</span>
            <span class="ml-auto text-gray-500">
                Dicetak: {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
            </span>
        </div>

        {{-- Ringkasan angka --}}
        <div class="mt-3 grid grid-cols-4 gap-3">

            <div class="rounded-xl border border-gray-200 border-l-4 border-l-[#073b2b] bg-white px-3.5 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Total Jadwal</p>
                <p class="text-xl font-extrabold leading-tight text-gray-900">{{ $totalJadwal }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 border-l-4 border-l-emerald-500 bg-white px-3.5 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Berlangsung</p>
                <p class="text-xl font-extrabold leading-tight text-emerald-700">{{ $totalBerlangsung }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 border-l-4 border-l-gray-400 bg-white px-3.5 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Selesai</p>
                <p class="text-xl font-extrabold leading-tight text-gray-700">{{ $totalSelesai }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 border-l-4 border-l-[#32846b] bg-white px-3.5 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">Sarana Digunakan</p>
                <p class="text-xl font-extrabold leading-tight text-[#073b2b]">{{ $totalSarana }}</p>
            </div>

        </div>

        {{-- Keterangan warna --}}
        <div class="mt-3 flex items-center gap-5 text-[10px] text-gray-600">
            <span class="font-semibold text-gray-700">Keterangan:</span>
            <span class="flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span> Sedang Berlangsung
            </span>
            <span class="flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-gray-400"></span> Selesai
            </span>
        </div>

    </div>

    {{-- HEADER --}}
    <div class="no-print">
        <h1 class="text-2xl font-bold text-gray-900">
            Manajemen Jadwal Penggunaan
        </h1>

        <p class="mt-1 text-sm text-gray-500">
            Monitor pemakaian sarana berdasarkan jadwal penggunaan.
        </p>
    </div>

    {{-- FILTER & CONTROL --}}
    <div class="no-print print:hidden rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">

        {{-- BARIS 1 : PERIODE --}}
        <div class="flex flex-col gap-5">

            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

                {{-- PERIODE --}}
                <div>
                    <p class="mb-2 text-xs font-medium text-gray-500">
                        Periode
                    </p>

                    <div class="flex flex-wrap items-center gap-2">

                        <a
                            href="{{ route('admin.jadwal.index', [
                                'bulan' => $bulan->copy()->subMonth()->format('Y-m')
                            ]) }}"
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-lg text-gray-500 transition hover:bg-gray-100"
                        >
                            ‹
                        </a>

                        <div
                            class="flex h-10 min-w-[160px] items-center justify-center rounded-xl border border-gray-200 bg-gray-50 px-4"
                        >
                            <p class="text-sm font-semibold text-gray-900">
                                {{ $bulan->translatedFormat('F Y') }}
                            </p>
                        </div>

                        <a
                            href="{{ route('admin.jadwal.index', [
                                'bulan' => $bulan->copy()->addMonth()->format('Y-m')
                            ]) }}"
                            class="flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-lg text-gray-500 transition hover:bg-gray-100"
                        >
                            ›
                        </a>

                        {{-- HARI INI --}}
                        <a
                            href="{{ route('admin.jadwal.index') }}"
                            class="ml-1 flex h-10 items-center rounded-xl border border-gray-200 bg-gray-50 px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-100"
                        >
                            Hari ini
                        </a>

                        {{-- EXPORT PDF (CETAK BROWSER) --}}
                        <button
                            type="button"
                            onclick="exportJadwalPdf()"
                            class="ml-1 flex h-10 cursor-pointer items-center gap-2 rounded-xl bg-[#0f2e24] px-4 text-sm font-semibold text-white transition hover:bg-[#163f32]"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"
                                />
                            </svg>

                            Export PDF
                        </button>

                    </div>
                </div>

            </div>

            {{-- BARIS 2 : FILTER & SEARCH --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                {{-- JURUSAN --}}
                <div>
                    <p class="mb-2 text-xs font-medium text-gray-500">
                        Jurusan
                    </p>

                    <form
                        method="GET"
                        action="{{ route('admin.jadwal.index') }}"
                    >
                        <input
                            type="hidden"
                            name="bulan"
                            value="{{ $bulan->format('Y-m') }}"
                        >

                        @if($selectedStatus)
                            <input
                                type="hidden"
                                name="status"
                                value="{{ $selectedStatus }}"
                            >
                        @endif

                        @if(filled($search))
                            <input
                                type="hidden"
                                name="search"
                                value="{{ $search }}"
                            >
                        @endif

                        <select
                            name="jurusan_id"
                            onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50 px-4 text-sm text-gray-700 focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800"
                        >
                            <option value="">
                                Semua Jurusan
                            </option>

                            @foreach($jurusans as $jurusan)
                                <option
                                    value="{{ $jurusan->id }}"
                                    {{ $selectedJurusan == $jurusan->id ? 'selected' : '' }}
                                >
                                    {{ $jurusan->nama_jurusan }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                {{-- STATUS --}}
                <div>
                    <p class="mb-2 text-xs font-medium text-gray-500">
                        Status
                    </p>

                    <form
                        method="GET"
                        action="{{ route('admin.jadwal.index') }}"
                    >
                        <input
                            type="hidden"
                            name="bulan"
                            value="{{ $bulan->format('Y-m') }}"
                        >

                        @if($selectedJurusan)
                            <input
                                type="hidden"
                                name="jurusan_id"
                                value="{{ $selectedJurusan }}"
                            >
                        @endif

                        @if(filled($search))
                            <input
                                type="hidden"
                                name="search"
                                value="{{ $search }}"
                            >
                        @endif

                        <select
                            name="status"
                            onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50 px-4 text-sm text-gray-700 focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800"
                        >
                            <option value="">
                                Semua Status
                            </option>

                            <option
                                value="berlangsung"
                                {{ $selectedStatus === 'berlangsung' ? 'selected' : '' }}
                            >
                                Berlangsung
                            </option>

                            <option
                                value="selesai"
                                {{ $selectedStatus === 'selesai' ? 'selected' : '' }}
                            >
                                Selesai
                            </option>
                        </select>
                    </form>
                </div>

                {{-- SEARCH --}}
                <div>
                    <p class="mb-2 text-xs font-medium text-gray-500">
                        Pencarian
                    </p>

                    <form
                        method="GET"
                        action="{{ route('admin.jadwal.index') }}"
                        class="relative"
                    >
                        <input
                            type="hidden"
                            name="bulan"
                            value="{{ $bulan->format('Y-m') }}"
                        >

                        @if($selectedJurusan)
                            <input
                                type="hidden"
                                name="jurusan_id"
                                value="{{ $selectedJurusan }}"
                            >
                        @endif

                        @if($selectedStatus)
                            <input
                                type="hidden"
                                name="status"
                                value="{{ $selectedStatus }}"
                            >
                        @endif

                        <svg
                            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="m21 21-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"
                            />
                        </svg>

                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari sarana / peminjam..."
                            class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pl-9 pr-4 text-sm text-gray-700 focus:border-emerald-800 focus:ring-2 focus:ring-emerald-800"
                        >
                    </form>
                </div>

            </div>

        </div>

    </div>

    {{-- KETERANGAN STATUS (di PDF diganti keterangan ringkas di kop laporan) --}}
    <div class="no-print rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">

        <div class="flex flex-wrap items-center gap-5 text-xs text-gray-600">

            <span class="font-semibold text-gray-700">
                Keterangan:
            </span>

            <span class="flex items-center gap-2">
                <span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                Sedang Berlangsung
            </span>

            <span class="flex items-center gap-2">
                <span class="h-3 w-3 rounded-full bg-gray-400"></span>
                Selesai
            </span>

        </div>

    </div>

    {{-- CALENDAR (TETAP MUNCUL SAAT PRINT) --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        {{-- HEADER HARI --}}
        <div class="cal-head grid grid-cols-7 border-b border-gray-200 bg-gray-50">

            @foreach([
                'Senin',
                'Selasa',
                'Rabu',
                'Kamis',
                'Jumat',
                'Sabtu',
                'Minggu'
            ] as $hari)

                <div class="border-r border-gray-200 px-2 py-2.5 text-center text-xs font-semibold text-gray-600 last:border-r-0">
                    {{ $hari }}
                </div>

            @endforeach

        </div>

        {{-- GRID TANGGAL --}}
        <div class="grid grid-cols-7">

            @foreach($tanggalKalender as $tanggal)

                @php
                    $tanggalKey = $tanggal->format('Y-m-d');

                    $jadwalHariIni = $jadwalPerTanggal->get(
                        $tanggalKey,
                        collect()
                    );

                    $diluarBulan = $tanggal->month !== $bulan->month;
                @endphp

                <div
                    class="print-calendar-cell relative min-h-[100px] border-b border-r border-gray-200 p-2.5
                    {{ $diluarBulan ? 'bg-gray-200/80' : 'bg-white' }}
                    {{ (!$diluarBulan && $tanggal->isWeekend()) ? 'print-weekend' : '' }}"
                >

                    {{-- NOMOR TANGGAL --}}
                    <div
                        class="mb-1.5 text-right text-xs font-medium
                        {{ $diluarBulan ? 'text-gray-400 font-normal' : ($tanggal->isToday() ? 'text-emerald-800 font-bold' : 'text-gray-700') }}"
                    >
                        {{ $tanggal->day }}
                    </div>

                    {{-- JADWAL --}}
                    <div class="space-y-1">

                        @foreach($jadwalHariIni as $jadwal)

                            @php

                                $statusClass = match($jadwal->status) {

                                    'berlangsung'
                                        => 'border-emerald-400 bg-emerald-50 text-emerald-800',

                                    'selesai'
                                        => 'border-gray-400 bg-gray-50 text-gray-600',

                                    default
                                        => 'border-blue-400 bg-blue-50 text-blue-700',

                                };

                            @endphp

                            <button
                                type="button"
                                onclick="openJadwal({{ $jadwal->id }}, event)"
                                class="jadwal-item w-full cursor-pointer rounded-lg border-l-4 px-2 py-1.5 text-left text-xs transition hover:brightness-95 {{ $statusClass }}"
                            >

                                <div class="truncate font-semibold">
                                    {{ \Carbon\Carbon::parse($jadwal->waktu_mulai)->format('H:i') }}
                                    -
                                    {{ \Carbon\Carbon::parse($jadwal->waktu_selesai)->format('H:i') }}
                                </div>

                                <div class="mt-0.5 truncate font-medium">
                                    {{ $jadwal->sarana->nama_sarana ?? '-' }}
                                </div>

                            </button>

                        @endforeach

                    </div>

                </div>

            @endforeach

        </div>

    </div>

    {{-- ========================================================= --}}
    {{-- RINCIAN JADWAL (HANYA MUNCUL SAAT PRINT / PDF, HALAMAN 2) --}}
    {{-- ========================================================= --}}
    @if($rincianJadwal->isNotEmpty())
        <div class="print-only print-break rounded-2xl border border-gray-200 bg-white p-4">

            <div class="flex items-end justify-between border-b-2 border-[#073b2b] pb-2">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#32846b]">
                        Rincian
                    </p>
                    <p class="text-base font-extrabold leading-tight tracking-tight text-[#073b2b]">
                        Daftar Jadwal Penggunaan &ndash; {{ $bulan->translatedFormat('F Y') }}
                    </p>
                </div>

                <span class="rounded-full bg-[#073b2b]/10 px-3 py-1 text-[11px] font-semibold text-[#073b2b]">
                    {{ $totalJadwal }} jadwal
                </span>
            </div>

            <table class="report-table mt-3">
                <thead>
                    <tr>
                        <th style="width: 4%;">No</th>
                        <th style="width: 11%;">Tanggal</th>
                        <th style="width: 10%;">Waktu</th>
                        <th style="width: 19%;">Sarana</th>
                        <th style="width: 13%;">Jurusan</th>
                        <th style="width: 14%;">Peminjam</th>
                        <th style="width: 19%;">Keperluan</th>
                        <th style="width: 10%;">Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($rincianJadwal as $i => $jadwal)

                        @php
                            $statusPill = match($jadwal->status) {
                                'berlangsung' => 'bg-emerald-100 text-emerald-800',
                                'selesai'     => 'bg-gray-100 text-gray-600',
                                default       => 'bg-blue-100 text-blue-700',
                            };

                            $statusLabel = match($jadwal->status) {
                                'berlangsung' => 'Berlangsung',
                                'selesai'     => 'Selesai',
                                default       => ucfirst((string) $jadwal->status),
                            };
                        @endphp

                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="whitespace-nowrap">{{ \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('d M Y') }}</td>
                            <td class="whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($jadwal->waktu_mulai)->format('H:i') }}
                                &ndash;
                                {{ \Carbon\Carbon::parse($jadwal->waktu_selesai)->format('H:i') }}
                            </td>
                            <td>
                                <strong class="text-gray-900">{{ $jadwal->sarana->nama_sarana ?? '-' }}</strong>
                                <br>
                                <span class="text-[9.5px] text-gray-500">{{ $jadwal->sarana->kode_sarana ?? '-' }}</span>
                            </td>
                            <td>{{ $jadwal->sarana->jurusan->nama_jurusan ?? '-' }}</td>
                            <td>{{ $jadwal->peminjaman->user->name ?? '-' }}</td>
                            <td>{{ $jadwal->peminjaman->keperluan ?? '-' }}</td>
                            <td>
                                <span class="inline-block rounded-full px-2 py-0.5 text-[9.5px] font-semibold {{ $statusPill }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                        </tr>

                    @endforeach
                </tbody>
            </table>

        </div>
    @endif

    {{-- PENUTUP LAPORAN (HANYA MUNCUL SAAT PRINT / PDF) --}}
    <div class="print-only border-t border-gray-200 pt-2 text-[10px] text-gray-500">
        Dokumen ini dihasilkan otomatis oleh SkanSarpras &middot; SMK Negeri 1 Purwosari
        &middot; {{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
    </div>

</div>


{{-- ========================================================= --}}
{{-- POPOVER DETAIL --}}
{{-- ========================================================= --}}

<div
    id="jadwalPopover"
    class="fixed z-[100] hidden w-[320px]"
>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xl">

        {{-- HEADER --}}
        <div class="flex items-center justify-between">

            <span
                id="popoverStatus"
                class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800"
            >
                Berlangsung
            </span>

            <button
                type="button"
                onclick="closeJadwal()"
                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-gray-400 hover:bg-gray-100"
            >
                ×
            </button>

        </div>

        {{-- TITLE --}}
        <div class="mt-4">

            <h3
                id="popoverTitle"
                class="text-base font-bold text-gray-900"
            >
                -
            </h3>

            <p
                id="popoverSubtitle"
                class="mt-1 text-xs text-gray-400"
            >
                -
            </p>

        </div>

        {{-- DETAIL --}}
        <div class="mt-5 space-y-4">

            <div>
                <p class="text-xs font-medium text-gray-400">
                    Peminjam
                </p>

                <p
                    id="popoverPeminjam"
                    class="mt-1 text-sm text-gray-700"
                >
                    -
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400">
                    Waktu
                </p>

                <p
                    id="popoverWaktu"
                    class="mt-1 text-sm text-gray-700"
                >
                    -
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-400">
                    Keperluan
                </p>

                <p
                    id="popoverKeperluan"
                    class="mt-1 text-sm leading-relaxed text-gray-700"
                >
                    -
                </p>
            </div>

        </div>

        {{-- BUTTON --}}
        <div class="mt-5 flex justify-end">
            <a
                id="popoverDetail"
                href="#"
                class="inline-flex items-center rounded-xl bg-[#0f2e24] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#163f32]"
            >
                Lihat Detail Peminjaman
            </a>
        </div>

    </div>

</div>

@php
    $jadwalData = $jadwals->map(function ($jadwal) {
        $pengembalianId = optional(optional($jadwal->peminjaman)->pengembalian)->id;

        $pengembalianUrl = $pengembalianId
            ? route('admin.pengembalian.show', $pengembalianId)
            : route('admin.pengembalian.index');

        return [
            'id' => $jadwal->id,
            'pengembalian_id' => $pengembalianId,
            'detail_url' => $pengembalianUrl,
            'status' => $jadwal->status,
            'nama_sarana' => $jadwal->sarana->nama_sarana ?? '-',
            'kode_sarana' => $jadwal->sarana->kode_sarana ?? '-',
            'jurusan' => $jadwal->sarana->jurusan->nama_jurusan ?? '-',
            'peminjam' => $jadwal->peminjaman->user->name ?? '-',
            'tanggal' => \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('d F Y'),
            'waktu_mulai' => \Carbon\Carbon::parse($jadwal->waktu_mulai)->format('H:i'),
            'waktu_selesai' => \Carbon\Carbon::parse($jadwal->waktu_selesai)->format('H:i'),
            'keperluan' => $jadwal->peminjaman->keperluan ?? '-',
        ];
    });
@endphp

{{-- DATA & INTERAKSI --}}
<script>
    const jadwalData = @json($jadwalData);

    function exportJadwalPdf() {
        closeJadwal();
        window.print();
    }

    function openJadwal(id, event) {
        event.stopPropagation();

        const jadwal = jadwalData.find(item => item.id === id);
        if (!jadwal) return;

        document.getElementById('popoverTitle').textContent = jadwal.nama_sarana;
        document.getElementById('popoverSubtitle').textContent = `${jadwal.kode_sarana} • ${jadwal.jurusan}`;
        document.getElementById('popoverPeminjam').textContent = jadwal.peminjam;
        document.getElementById('popoverWaktu').textContent = `${jadwal.tanggal} • ${jadwal.waktu_mulai} - ${jadwal.waktu_selesai}`;
        document.getElementById('popoverKeperluan').textContent = jadwal.keperluan;

        const status = document.getElementById('popoverStatus');
        if (jadwal.status === 'berlangsung') {
            status.textContent = 'Berlangsung';
            status.className = 'rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800';
        } else {
            status.textContent = 'Selesai';
            status.className = 'rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600';
        }

        const detailLink = document.getElementById('popoverDetail');
        if (detailLink) {
            detailLink.href = jadwal.detail_url || '{{ route('admin.pengembalian.index') }}';
        }

        const popover = document.getElementById('jadwalPopover');
        popover.classList.remove('hidden');

        const button = event.currentTarget;
        const rect = button.getBoundingClientRect();

        let left = rect.left;
        let top = rect.bottom + 8;

        if (left + popover.offsetWidth > window.innerWidth - 15) {
            left = window.innerWidth - popover.offsetWidth - 15;
        }

        if (top + popover.offsetHeight > window.innerHeight - 15) {
            top = rect.top - popover.offsetHeight - 8;
        }

        popover.style.left = `${left}px`;
        popover.style.top = `${top}px`;
    }

    function closeJadwal() {
        document.getElementById('jadwalPopover').classList.add('hidden');
    }

    window.addEventListener('scroll', function() {
        closeJadwal();
    }, { passive: true });

    document.addEventListener('click', function(event) {
        const popover = document.getElementById('jadwalPopover');
        if (!popover.contains(event.target) && !event.target.closest('.jadwal-item')) {
            closeJadwal();
        }
    });
</script>
@endsection
