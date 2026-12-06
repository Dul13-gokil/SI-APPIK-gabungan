@extends('layouts.app')

@section('title', 'Pusat Kendali Operator - Pengaduan Infrastruktur')
@section('header_title', 'Pusat Kendali Operator')

@section('content')

<div class="py-4 sm:py-6 space-y-5">

    @php
        $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';

        $tabMetaPhp = [
            'verify' => [
                'title' => 'Verifikasi & Telaah Kelayakan Aduan',
                'subtitle' => 'Periksa keabsahan data dan kelayakan laporan sebelum penerbitan penugasan teknis.',
                'count' => $pendingVerification->count(),
            ],
            'dispatched' => [
                'title' => 'Daftar Aduan yang Telah Ditugaskan',
                'subtitle' => 'Laporan yang telah diverifikasi dan diterbitkan surat tugas, menunggu pengerjaan di lapangan.',
                'count' => $dispatched->count(),
            ],
            'ready' => [
                'title' => 'Penugasan (Verifikasi AI)',
                'subtitle' => 'Laporan yang sudah lolos verifikasi otomatis AI. Operator hanya perlu menugaskan atau menolak.',
                'count' => $readyToDispatch->count(),
            ],
            'inprogress' => [
                'title' => 'Pemantauan Pengerjaan Lapangan',
                'subtitle' => 'Awasi progres fisik perbaikan dan kepatuhan batas waktu penyelesaian (SLA).',
                'count' => $inProgress->count(),
            ],
            'validation' => [
                'title' => 'Validasi Hasil Pengerjaan (AI & Lokasi)',
                'subtitle' => 'Pantau laporan menunggu validasi hasil kerja berdasarkan kesesuaian foto AI dan radius lokasi.',
                'count' => $waitingValidation->count(),
            ],
            'archive' => [
                'title' => 'Arsip Aduan & Rekam Jejak Penanganan',
                'subtitle' => 'Dokumentasi permanen laporan yang telah selesai ditangani maupun ditolak.',
                'count' => $completed->count(),
            ],
            'monitoring' => [
                'title' => 'Pemantauan Eksekutif & Laporan Kinerja',
                'subtitle' => 'Analisis sebaran wilayah kerusakan, evaluasi ketepatan waktu dinas, dan cetak laporan resmi.',
                'count' => 0,
            ],
        ];
        $currentTabMeta = $tabMetaPhp[$activeTab] ?? reset($tabMetaPhp);
    @endphp

    @if(!empty($aiDegraded))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 flex items-start gap-3">
            <i data-lucide="triangle-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
            <div class="text-[12px] text-amber-800 leading-relaxed">
                <b>Klasifikasi AI sedang bermasalah.</b>
                Percobaan terakhir gagal pada {{ $aiFailureAt }}.
                Laporan baru tetap masuk sebagai &quot;Menunggu&quot; tanpa penilaian AI otomatis,
                sehingga perlu diverifikasi manual sampai layanan AI pulih.
            </div>
        </div>
    @endif

    <!-- Header Keterangan Section (Seragam Desain Admin) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <div>
            <h2 id="operatorSectionTitle" class="font-outfit font-bold text-lg sm:text-xl text-[#0F172A] leading-tight">
                {{ $currentTabMeta['title'] }}
            </h2>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3.5 py-2 rounded-lg bg-white text-[#0F172A] text-xs font-semibold border border-[#E2E8F0] flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-[#2563EB]"></i>
                <span class="live-wita-clock">{{ $todayStr }}</span>
            </span>
        </div>
    </div>

    <!-- Ringkasan Statistik Utama 6 KPI Cards -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    <!-- Wadah Kartu Terpadu Operator (Seragam Daftar Pengguna & Daftar Aduan) -->
    <div id="operatorUnifiedCard" class="card-white rounded-2xl p-5 sm:p-6 bg-white border border-[#E2E8F0] shadow-xs space-y-4 {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
    <!-- Filter Bar: Tipe Pelaporan & Pencarian Cepat (Di Bawah Sub Halaman) -->
    <div id="operatorFilterBar" class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3 {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                <i data-lucide="layers" class="w-4 h-4"></i>
            </div>
            <h3 id="operatorUnifiedTitle" class="font-outfit font-bold text-sm sm:text-base text-[#0F172A]">
                {{ match($activeTab) { 'ready' => 'Daftar Penugasan', 'dispatched' => 'Daftar Ditugaskan', 'inprogress' => 'Sedang Dikerjakan', 'validation' => 'Daftar Validasi', 'archive' => 'Arsip Aduan', default => 'Daftar Pengaduan' } }}
            </h3>
        </div>

        <div class="flex flex-wrap items-center gap-2 flex-1 xl:justify-end">
        <!-- Search Input -->
        <div class="relative flex-1 min-w-[160px] sm:max-w-xs">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#64748B] pointer-events-none"></i>
            <input type="text" id="filterSearchInput" placeholder="Cari kode, pelapor, atau lokasi..." 
                class="w-full bg-[#F8FAFC] border border-[#E2E8F0] rounded-xl pl-9 pr-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2563EB] focus:bg-white focus:ring-2 focus:ring-[#2563EB]/15 transition"
                oninput="applyFilters()">
        </div>

        <!-- Filter Controls -->
        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto shrink-0">
            <select id="filterCategorySelect" onchange="applyFilters()" 
                class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition shrink-0">
                <option value="ALL">Kategori: Semua</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>

            <select id="filterDamageTypeSelect" onchange="applyFilters()" 
                class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition shrink-0">
                <option value="ALL">Tipe: Semua</option>
                <option value="minor">Titik</option>
                <option value="major">Berat</option>
            </select>

            <!-- Dropdown Status Khusus Tab Arsip (Selesai vs Ditolak) -->
            <div id="filterArchiveStatusContainer" class="{{ $activeTab === 'archive' ? 'flex' : 'hidden' }} shrink-0">
                <select id="filterArchiveStatusSelect" onchange="applyFilters()" 
                    class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition shrink-0">
                    <option value="ALL">Status: Semua</option>
                    <option value="COMPLETED">Selesai</option>
                    <option value="CANCELLED">Dibatalkan</option>
                    <option value="REJECTED">Ditolak</option>
                </select>
            </div>

            <!-- Tombol Reset Filter -->
            <button type="button" id="operatorResetBtn" onclick="resetFilters()"
                class="hidden px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1 shrink-0 cursor-pointer">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Reset</span>
            </button>

            <!-- Toggle Tata Letak Daftar / Petak (Rata Kanan) -->
            <div class="inline-flex items-center p-0.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] shrink-0 ml-auto" role="group" aria-label="Tata letak aduan">
                <button type="button" id="opLayoutBtn-list" onclick="setOperatorLayout('list')"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#2563EB] text-white">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" id="opLayoutBtn-grid" onclick="setOperatorLayout('grid')"
                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#475569] hover:text-[#0F172A]">
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Petak</span>
                </button>
            </div>
        </div>
        </div>
    </div>

    <!-- TAB 1: VERIFIKASI AWAL & DISPOSISI -->
    <div id="tabPanel-verify" class="tab-panel {{ $activeTab === 'verify' ? '' : 'hidden' }} space-y-4">

            @if($pendingVerification->isEmpty())
                <div class="card-white rounded-2xl p-12 text-center space-y-2 bg-white border border-[#E2E8F0]">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <i data-lucide="check" class="w-5 h-5 text-emerald-600"></i>
                    </div>
                    <h4 class="font-bold text-sm text-slate-800">Semua Laporan Telah Terverifikasi!</h4>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto">Tidak ada antrean laporan baru yang menunggu verifikasi saat ini.</p>
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-verify', 'rowClass' => 'operator-verify-row', 'items' => $pendingVerification, 'mode' => 'operator-verify', 'hidden' => false])
                <!-- Grid Card Antrean (Lebar Proporsional, Rapi, & Sejajar) -->
                <div id="verifyCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach($pendingVerification as $c)
                        <div onclick="if (window.innerWidth < 768) { openOperatorModal({{ $c->id }}); }" class="complaint-verify-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                            data-category="{{ $c->category_id }}"
                            data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                            data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                            
                            <div class="space-y-3">
                                <!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Kategori (Kiri) & Waktu (Kanan) -->
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                    <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                            #{{ $c->public_code }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            <span>{{ $c->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                            {{ $c->category?->name ?? 'Infrastruktur' }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                        <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                        <span>{{ $c->created_at->diffForHumans() }}</span>
                                    </span>
                                </div>

                                <!-- 2. Konten Utama: Foto Kerusakan (Kiri) & Rincian Lengkap (Kanan) -->
                                <div class="flex gap-4 items-stretch">
                                    @php
                                        $firstPhotoUrl = $c->photos->isNotEmpty() 
                                            ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) 
                                            : null;
                                    @endphp
                                    
                                    <!-- Thumbnail Foto Proporsional -->
                                    <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                        @if($firstPhotoUrl)
                                            <img src="{{ $firstPhotoUrl }}" alt="Foto Kerusakan" class="w-full h-full object-cover">
                                            @if($c->photos->count() > 1)
                                                <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                    <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                    +{{ $c->photos->count() }}
                                                </span>
                                            @endif
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                                <i data-lucide="image-off" class="w-5 h-5 text-slate-300"></i>
                                                <span>Tanpa Foto</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Rincian Informasi Aduan: Sejajar Sempurna dengan Foto -->
                                    <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                        <!-- Baris 1: Judul Laporan -->
                                        <div class="flex items-center justify-between gap-2 min-w-0">
                                            <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </h4>
                                        </div>

                                        <!-- Baris 2: Lokasi Fisik (1 Baris Rapi) -->
                                        <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                            <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                        </div>

                                        <!-- Baris 3: Info Pelapor & No Telepon (1 Baris Rapi) -->
                                        <div class="flex items-center gap-2 text-xs min-w-0">
                                            <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                                <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                                <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $c->citizen?->name ?? 'Warga' }}</span>
                                                @if($c->citizen?->phone)
                                                    <span class="text-blue-300 shrink-0">•</span>
                                                    <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $c->citizen->phone }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Baris 4: Tombol Detail Lengkap & Foto (1 Baris Rapi) -->
                                        <div class="relative z-10 hidden md:block">
                                            <button type="button" onclick="openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                <span>Lihat Rincian Lengkap & Foto</span>
                                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Tombol Aksi Verifikasi -->
                            <div onclick="event.stopPropagation();" class="pt-3 border-t border-slate-100/90 cursor-default">
                                <button type="button" onclick="openDispatchModal({{ $c->id }})" 
                                    class="w-full py-2.5 px-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] active:scale-[0.99] text-white font-bold text-xs shadow-xs hover:shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                    <span>Lakukan Verifikasi</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Notifikasi Jika Filter Tidak Menemukan Hasil -->
                <div id="emptyFilterNotice" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                    Tidak ditemukan laporan yang cocok dengan kata kunci atau kategori filter yang dipilih.
                </div>
            @endif
    </div>

    <!-- TAB 1b: SIAP DITUGASKAN (SUDAH DIVERIFIKASI AI) -->
    <div id="tabPanel-ready" class="tab-panel {{ $activeTab === 'ready' ? '' : 'hidden' }} space-y-4">
        @if($readyToDispatch->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center space-y-2 bg-white border border-[#E2E8F0]">
                <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                </div>
                <h4 class="font-bold text-sm text-slate-800">Belum ada laporan siap ditugaskan</h4>
                <p class="text-xs text-slate-400 max-w-md mx-auto">
                    Laporan yang lolos verifikasi otomatis AI (keyakinan &ge; 80%) akan muncul di sini untuk ditugaskan ke regu lapangan.
                </p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-ready', 'rowClass' => 'operator-ready-row', 'items' => $readyToDispatch, 'mode' => 'operator-ready', 'hidden' => false])
            <div id="readyCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($readyToDispatch as $c)
                    @php
                        $firstPhotoUrl = $c->photos->isNotEmpty()
                            ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key))
                            : null;
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openOperatorModal({{ $c->id }}); }" class="complaint-ready-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                        data-status="{{ $c->status }}"
                        data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                        #{{ $c->public_code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        <span>{{ $c->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                    </span>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                        {{ $c->category?->name ?? 'Infrastruktur' }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                    <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                    <span>{{ $c->created_at->diffForHumans() }}</span>
                                </span>
                            </div>

                            <div class="flex gap-4 items-stretch">
                                <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                    @if($firstPhotoUrl)
                                        <img src="{{ $firstPhotoUrl }}" alt="Foto Kerusakan" class="w-full h-full object-cover">
                                        @if($c->photos->count() > 1)
                                            <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                +{{ $c->photos->count() }}
                                            </span>
                                        @endif
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                            <i data-lucide="image-off" class="w-5 h-5 text-slate-300"></i>
                                            <span>Tanpa Foto</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                    <div class="flex items-center justify-between gap-2 min-w-0">
                                        <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $c->title }}">
                                            {{ $c->title }}
                                        </h4>
                                    </div>
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs min-w-0">
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                            <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                            <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $c->citizen?->name ?? 'Warga' }}</span>
                                            @if($c->citizen?->phone)
                                                <span class="text-blue-300 shrink-0">•</span>
                                                <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $c->citizen->phone }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="relative z-10 hidden md:block">
                                        <button type="button" onclick="openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <span>Lihat Rincian Lengkap &amp; Foto</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10.5px] inline-flex items-center gap-1">
                                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                <span>Diverifikasi AI</span>
                            </span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" onclick="openDispatchModal({{ $c->id }})"
                                    class="px-3 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-xs inline-flex items-center gap-1.5 transition cursor-pointer">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    <span>Tugaskan</span>
                                </button>
                                <button type="button" onclick="confirmRejectComplaint({{ $c->id }}, '{{ $c->public_code }}')"
                                    title="Tolak Laporan" aria-label="Tolak Laporan"
                                    class="w-8 h-8 rounded-lg bg-white hover:bg-red-50 text-red-600 border border-red-200 inline-flex items-center justify-center transition cursor-pointer shrink-0">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div id="emptyFilterNotice-ready" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                Tidak ditemukan laporan penugasan yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- TAB 2: LAPORAN DITUGASKAN (MENUNGGU PENGAWAS LAPANGAN MULAI BEKERJA) -->
    <div id="tabPanel-dispatched" class="tab-panel {{ $activeTab === 'dispatched' ? '' : 'hidden' }} space-y-4">
        <div class="space-y-4">
            @if($dispatched->isEmpty())
                <div class="card-white rounded-2xl p-12 text-center text-slate-400 text-xs bg-white border border-[#E2E8F0]">
                    Belum ada laporan yang berstatus ditugaskan.
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-dispatched', 'rowClass' => 'operator-dispatched-row', 'items' => $dispatched, 'mode' => 'operator-dispatched', 'dispatchMode' => $dispatchMode ?? 'HYBRID', 'hidden' => false])
                <div id="dispatchedCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach($dispatched as $c)
                        @php
                            $disp = $c->latestDisposition;
                            $deadline = $disp?->deadline;
                            $firstPhotoUrl = $c->photos->isNotEmpty() 
                                ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) 
                                : null;
                        @endphp
                        <div onclick="if (window.innerWidth < 768) { openOperatorModal({{ $c->id }}); }" class="complaint-dispatched-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                            data-category="{{ $c->category_id }}"
                            data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                            data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                            
                            <div class="space-y-3">
                                <!-- 1. Header Card: 2 Baris - Baris 1: Kode+Tipe+Waktu | Baris 2: Kategori -->
                                <!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Kategori (Kiri) & Waktu (Kanan) -->
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                    <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                            #{{ $c->public_code }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            <span>{{ $c->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                            {{ $c->category?->name ?? 'Infrastruktur' }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                        <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                        <span>{{ $c->created_at->diffForHumans() }}</span>
                                    </span>
                                </div>

                                <!-- 2. Konten Utama: Foto di Kiri & Rincian di Kanan -->
                                <div class="flex gap-4 items-stretch">
                                    <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                        @if($firstPhotoUrl)
                                            <img src="{{ $firstPhotoUrl }}" alt="Foto Kerusakan" class="w-full h-full object-cover">
                                            @if($c->photos->count() > 1)
                                                <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                    <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                    +{{ $c->photos->count() }}
                                                </span>
                                            @endif
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                                <i data-lucide="image-off" class="w-5 h-5 text-slate-300"></i>
                                                <span>Tanpa Foto</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Rincian Informasi Aduan: Sejajar Sempurna dengan Foto -->
                                    <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                        <!-- Baris 1: Judul Laporan -->
                                        <div class="flex items-center justify-between gap-2 min-w-0">
                                            <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </h4>
                                        </div>

                                        <!-- Baris 2: Lokasi Fisik (1 Baris Rapi) -->
                                        <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                            <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                        </div>

                                        <!-- Baris 3: Info Pelapor & No Telepon (1 Baris Rapi) -->
                                        <div class="flex items-center gap-2 text-xs min-w-0">
                                            <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                                <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                                <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $c->citizen?->name ?? 'Warga' }}</span>
                                                @if($c->citizen?->phone)
                                                    <span class="text-blue-300 shrink-0">•</span>
                                                    <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $c->citizen->phone }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Baris 4: Tombol Detail Lengkap & Foto (1 Baris Rapi) -->
                                        <div class="relative z-10 hidden md:block">
                                            <button type="button" onclick="openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                <span>Lihat Rincian Lengkap & Foto</span>
                                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Target SLA & Info Regu Lapangan -->
                            <div class="pt-2 border-t border-slate-100 space-y-2">
                                @if($deadline)
                                <div class="p-2.5 rounded-xl bg-blue-50/50 border border-blue-100/90 flex items-center justify-between text-[10px]">
                                    <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                                        <i data-lucide="clock" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                        <span>Target: <strong class="text-slate-900 font-semibold">{{ \Carbon\Carbon::parse($deadline)->locale('id')->isoFormat('D MMM Y') }}</strong></span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 bg-blue-100/80 text-[#2563EB]">
                                        {{ \Carbon\Carbon::parse($deadline)->diffForHumans() }}
                                    </span>
                                </div>
                                @endif

                                <!-- Status Regu Ditugaskan -->
                                <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        @if($disp && $disp->team)
                                            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-[#2563EB] border border-blue-200 font-bold text-[11px] flex items-center gap-1.5 truncate">
                                                <i data-lucide="users" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                                <span class="truncate">Regu: [{{ $disp->team->code }}] {{ $disp->team->name }}</span>
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[11px] flex items-center gap-1.5">
                                                <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                                                <span>Regu Belum Ditunjuk</span>
                                            </span>
                                        @endif
                                    </div>

                                    @if(($dispatchMode ?? 'HYBRID') === 'SELF_CLAIM_ONLY')
                                        <span class="text-[10px] text-slate-400 italic">
                                            Klaim Mandiri (Mobile)
                                        </span>
                                    @else
                                        <button type="button" 
                                            onclick="openAssignTeamModal({{ $c->id }}, '{{ $c->public_code }}', '{{ addslashes($c->title) }}', '{{ $disp?->team_id ?? '' }}', '{{ addslashes($disp?->instruction ?? '') }}')"
                                            class="px-3 py-1.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs flex items-center gap-1.5 shadow-2xs transition cursor-pointer shrink-0">
                                            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                                            <span>{{ $disp?->team_id ? 'Ubah Regu' : 'Tempatkan Regu' }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Notifikasi Filter Kosong Tab Ditugaskan -->
                <div id="emptyFilterNotice-dispatched" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                    Tidak ditemukan laporan penugasan yang cocok dengan filter yang dipilih.
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 3: SEDANG DIKERJAKAN FISIK DI LAPANGAN -->
    <div id="tabPanel-inprogress" class="tab-panel {{ $activeTab === 'inprogress' ? '' : 'hidden' }} space-y-4">
        <div class="space-y-4">
            @if($inProgress->isEmpty())
                <div class="card-white rounded-2xl p-12 text-center text-slate-400 text-xs bg-white border border-[#E2E8F0]">
                    Belum ada tugas lapangan yang sedang berjalan.
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-inprogress', 'rowClass' => 'operator-inprogress-row', 'items' => $inProgress, 'mode' => 'operator-inprogress', 'hidden' => false])
                <div id="inprogressCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach($inProgress as $c)
                        @php
                            $disp = $c->latestDisposition;
                            $deadline = $disp?->deadline;
                            $isOverdue = $deadline && now()->greaterThan($deadline);
                            $firstPhotoUrl = $c->photos->isNotEmpty() 
                                ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) 
                                : null;
                        @endphp
                        <div onclick="if (window.innerWidth < 768) { openOperatorModal({{ $c->id }}); }" class="complaint-inprogress-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                            data-category="{{ $c->category_id }}"
                            data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                            data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                            
                            <div class="space-y-3">
                                <!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Kategori (Kiri) & Waktu (Kanan) -->
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                    <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                            #{{ $c->public_code }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            <span>{{ $c->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                            {{ $c->category?->name ?? 'Infrastruktur' }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                        <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                        <span>{{ $c->created_at->diffForHumans() }}</span>
                                    </span>
                                </div>

                                <!-- 2. Konten Utama: Foto Kiri + Rincian Kanan (Sejajar Sempurna) -->
                                <div class="flex gap-4 items-stretch">
                                    <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                        @if($firstPhotoUrl)
                                            <img src="{{ $firstPhotoUrl }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                            @if($c->photos->count() > 1)
                                                <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                    <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                    +{{ $c->photos->count() }}
                                                </span>
                                            @endif
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                                <i data-lucide="image-off" class="w-5 h-5 text-slate-300"></i>
                                                <span>Tanpa Foto</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Rincian Informasi Aduan: Sejajar Sempurna dengan Foto -->
                                    <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                        <!-- Baris 1: Judul Laporan -->
                                        <div class="flex items-center justify-between gap-2 min-w-0">
                                            <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </h4>
                                        </div>

                                        <!-- Baris 2: Lokasi Fisik (1 Baris Rapi) -->
                                        <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                            <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                        </div>

                                        <!-- Baris 3: Info Pelapor & No Telepon (1 Baris Rapi) -->
                                        <div class="flex items-center gap-2 text-xs min-w-0">
                                            <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                                <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                                <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $c->citizen?->name ?? 'Warga' }}</span>
                                                @if($c->citizen?->phone)
                                                    <span class="text-blue-300 shrink-0">•</span>
                                                    <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $c->citizen->phone }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Baris 4: Tombol Detail Lengkap & Foto (1 Baris Rapi) -->
                                        <div class="relative z-10 hidden md:block">
                                            <button type="button" onclick="openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                <span>Lihat Rincian Lengkap & Foto</span>
                                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Target SLA Pengerjaan -->
                            <div class="pt-2 border-t border-slate-100">
                                <div class="p-2.5 rounded-xl {{ $isOverdue ? 'bg-red-50/80 border border-red-200/90' : 'bg-blue-50/50 border border-blue-100/90' }} flex items-center justify-between text-[10px]">
                                    <span class="flex items-center gap-1.5 {{ $isOverdue ? 'text-red-700 font-bold' : 'text-slate-600 font-medium' }}">
                                        <i data-lucide="{{ $isOverdue ? 'alert-triangle' : 'clock' }}" class="w-3 h-3 {{ $isOverdue ? 'text-red-600' : 'text-[#2563EB]' }} shrink-0"></i>
                                        <span>{{ $isOverdue ? 'Lewat Batas' : 'Target' }}: <strong class="{{ $isOverdue ? 'text-red-800' : 'text-slate-900' }} font-semibold">{{ $deadline ? \Carbon\Carbon::parse($deadline)->locale('id')->isoFormat('D MMM Y') : 'Segera' }}</strong></span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 {{ $isOverdue ? 'bg-red-100 text-red-700' : 'bg-blue-100/80 text-[#2563EB]' }}">
                                        {{ $deadline ? $deadline->diffForHumans() : 'SOP' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Notifikasi Filter Kosong Tab Dikerjakan -->
                <div id="emptyFilterNotice-inprogress" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                    Tidak ditemukan laporan pengerjaan fisik yang cocok dengan filter yang dipilih.
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 4: VALIDASI HASIL PENGERJAAN (AI + RADIUS LOKASI) -->
    <div id="tabPanel-validation" class="tab-panel {{ $activeTab === 'validation' ? '' : 'hidden' }} space-y-4">
        @if($waitingValidation->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center space-y-2 bg-white border border-[#E2E8F0]">
                <div class="w-10 h-10 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <h4 class="font-bold text-sm text-slate-800">Belum ada laporan menunggu validasi</h4>
                <p class="text-xs text-slate-400 max-w-md mx-auto">
                    Laporan yang bukti perbaikannya memerlukan tinjauan validasi lokasi &amp; foto AI akan muncul di sini.
                </p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-validation', 'rowClass' => 'operator-validation-row', 'items' => $waitingValidation, 'mode' => 'operator-validation', 'hidden' => false])
            <div id="validationCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($waitingValidation as $c)
                    @php
                        $firstPhotoUrl = $c->photos->isNotEmpty()
                            ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key))
                            : null;
                    @endphp
                    <div onclick="openOperatorModal({{ $c->id }})" class="complaint-validation-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-amber-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                        data-status="{{ $c->status }}"
                        data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                        #{{ $c->public_code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-amber-50 text-amber-700 border border-amber-300 whitespace-nowrap shrink-0">
                                        VALIDASI
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                    <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                    <span>{{ $c->created_at->diffForHumans() }}</span>
                                </span>
                            </div>
                            <div class="flex gap-4 items-stretch">
                                <div class="relative w-24 h-24 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0">
                                    @if($firstPhotoUrl)
                                        <img src="{{ $firstPhotoUrl }}" alt="Foto Bukti" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400 text-[10px]">Tanpa Foto</div>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                    <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 truncate">{{ $c->title }}</h4>
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate">{{ $c->address }}</span>
                                    </div>
                                    <button type="button" onclick="event.stopPropagation(); openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 w-fit cursor-pointer">
                                        <span>Tinjau Bukti &amp; Validasi</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div id="emptyFilterNotice-validation" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                Tidak ditemukan laporan validasi yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- TAB 5: ARSIP LAPORAN SELESAI & PERMANEN -->
    <div id="tabPanel-archive" class="tab-panel {{ $activeTab === 'archive' ? '' : 'hidden' }} space-y-4">
        @if($completed->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center text-slate-400 text-xs bg-white border border-[#E2E8F0]">
                Belum ada laporan yang selesai dan diarsipkan.
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-archive', 'rowClass' => 'operator-archive-row', 'items' => $completed, 'mode' => 'operator-archive', 'hidden' => false])
            <!-- Grid Card Arsip 2 Kolom Rapi & Sejajar -->
            <div id="archiveCardsContainer" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($completed as $c)
                    @php
                        $isRejected = ($c->status === 'REJECTED');
                        $beforePhoto = $c->photos->where('type', 'evidence_before')->first() ?? $c->photos->first();
                        $afterPhoto = $c->photos->where('type', 'resolution_after')->first() ?? $c->photos->last();
                        $beforeUrl = $beforePhoto ? ($beforePhoto->url ?? asset('storage/' . $beforePhoto->storage_key)) : null;
                        $afterUrl = $afterPhoto && $afterPhoto->id !== ($beforePhoto?->id) ? ($afterPhoto->url ?? asset('storage/' . $afterPhoto->storage_key)) : null;
                        $displayPhoto = $afterUrl ?: $beforeUrl;
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openOperatorModal({{ $c->id }}); }" class="complaint-archive-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                        data-status="{{ $c->status }}"
                        data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}">
                        
                        <div class="space-y-3">
                            <!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Status + Kategori (Kiri) & Waktu (Kanan) -->
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                        #{{ $c->public_code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        <span>{{ $c->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                    </span>
                                    @if($isRejected)
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold whitespace-nowrap shrink-0">
                                            DITOLAK
                                        </span>
                                    @elseif($c->status === 'CANCELLED')
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold whitespace-nowrap shrink-0">
                                            DIBATALKAN
                                        </span>
                                    @endif
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                        {{ $c->category?->name ?? 'Infrastruktur' }}
                                    </span>
                                </div>
                                <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                    <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                    <span>{{ $c->created_at->diffForHumans() }}</span>
                                </span>
                            </div>

                            <!-- 2. Konten Utama: 1 Foto Bukti + Rincian (Sejajar Sempurna) -->
                            <div class="flex gap-4 items-stretch">
                                <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                    @if($displayPhoto)
                                        <img src="{{ $displayPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                        @if($afterUrl)
                                            <span class="absolute bottom-1.5 left-1.5 bg-emerald-800/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded shadow-xs">
                                                Hasil Selesai
                                            </span>
                                        @endif
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                            <i data-lucide="image-off" class="w-5 h-5 text-slate-300"></i>
                                            <span>Tanpa Foto</span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Rincian Informasi Aduan: Sejajar Sempurna dengan Foto -->
                                <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                    <!-- Baris 1: Judul Laporan -->
                                    <div class="flex items-center justify-between gap-2 min-w-0">
                                        <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $c->title }}">
                                            {{ $c->title }}
                                        </h4>
                                    </div>

                                    <!-- Baris 2: Lokasi Fisik (1 Baris Rapi) -->
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                    </div>

                                    <!-- Baris 3: Info Pelapor & No Telepon (1 Baris Rapi) -->
                                    <div class="flex items-center gap-2 text-xs min-w-0">
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                            <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                            <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $c->citizen?->name ?? 'Warga' }}</span>
                                            @if($c->citizen?->phone)
                                                <span class="text-blue-300 shrink-0">•</span>
                                                <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $c->citizen->phone }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Baris 4: Tombol Detail Lengkap & Foto (1 Baris Rapi) -->
                                    <div class="relative z-10 hidden md:block">
                                        <button type="button" onclick="openOperatorModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <span>Lihat Rincian Lengkap & Foto</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Footer: Status Arsip / Target SLA -->
                        @if($isRejected)
                            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                                <span class="text-red-600 text-xs font-medium flex items-center gap-1">
                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                    <span>Laporan Ditolak</span>
                                </span>
                                <button type="button" onclick="openOperatorModal({{ $c->id }})" 
                                    class="py-1 px-3 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1 cursor-pointer" 
                                    title="Lihat Detail Lengkap">
                                    <span>Rincian</span>
                                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                                </button>
                            </div>
                        @else
                            @php
                                $archiveDeadline = $c->latestDisposition?->deadline 
                                    ? \Carbon\Carbon::parse($c->latestDisposition->deadline) 
                                    : \Carbon\Carbon::parse($c->created_at)->addDays($c->damage_type === 'major' ? 7 : 2);
                            @endphp
                            <div class="pt-2 border-t border-slate-100">
                                <div class="p-2.5 rounded-xl bg-blue-50/50 border border-blue-100/90 flex items-center justify-between text-[10px]">
                                    <span class="flex items-center gap-1.5 text-slate-600 font-medium">
                                        <i data-lucide="clock" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                        <span>Target: <strong class="text-slate-900 font-semibold">{{ $archiveDeadline->locale('id')->isoFormat('D MMM Y') }}</strong></span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 bg-blue-100/80 text-[#2563EB]">
                                        {{ $archiveDeadline->diffForHumans() }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Notifikasi Filter Kosong Tab Arsip -->
            <div id="emptyFilterNotice-archive" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                Tidak ditemukan laporan arsip yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- Pagination Bar Operator (5 / 10 / 50 per halaman, default 10) -->
    <div id="operatorPaginationBar" class="p-3.5 rounded-xl bg-white border border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
        <div class="flex flex-wrap items-center gap-3 text-[#475569]">
            <div class="flex items-center gap-2">
                <span class="font-medium">Tampilkan:</span>
                <select id="operatorPageSizeSelect" onchange="changeOperatorPageSize(this.value)" aria-label="Jumlah laporan per halaman"
                    class="text-xs font-semibold rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] px-2.5 py-1.5 focus:outline-none focus:border-[#2563EB] cursor-pointer">
                    <option value="5">5 laporan</option>
                    <option value="10" selected>10 laporan</option>
                    <option value="50">50 laporan</option>
                </select>
            </div>
            <span id="operatorPageInfo" class="font-medium">Menampilkan 0 dari 0 laporan</span>
        </div>
        <div id="operatorPageControls" class="flex items-center gap-1 flex-wrap"></div>
    </div>
    </div>

    <!-- TAB 5: PETA WILAYAH GIS -->
    <div id="tabPanel-regions-gis" class="tab-panel {{ $activeTab === 'regions-gis' ? '' : 'hidden' }} space-y-6">
        @include('partials.role_split_gis', [
            'mapId' => 'operatorMap',
            'prefix' => 'operator',
            'focusFn' => 'focusDistrictOnOperatorMap',
            'mapTitle' => 'Peta Spasial 15 Kecamatan',
            'districtStats' => $districtStats
        ])
    </div>

    <!-- TAB 6: LAPORAN KINERJA & EVALUASI PENANGANAN -->
    <div id="tabPanel-monitoring" class="tab-panel {{ $activeTab === 'monitoring' ? '' : 'hidden' }} space-y-6">
        @include('partials.executive_monitoring_reporting')
    </div>

</div>

<!-- Pop-up Modal Detail Lengkap Operator (1:1 Konsisten Landing Page Blue & Cream V2) -->
<div id="operatorDetailModal" class="fixed inset-0 z-[99999] hidden flex items-end sm:items-center justify-center p-0 sm:p-6 bg-[#183654]/65 backdrop-blur-[3px] overscroll-contain">
    <div class="bg-white w-full sm:max-w-[820px] rounded-t-[14px] sm:rounded-[12px] border-t-[4px] border-t-[#3368A0] shadow-[0_24px_64px_rgba(12,28,46,0.36)] overflow-hidden flex flex-col max-h-[92vh] sm:max-h-[90vh]">

        <!-- Subtle Mobile Bottom Sheet Drag Cue -->
        <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#C8DFDB]"></span>
        </div>

        <!-- Scrollable Main Surface (1:1 Layout Landing Page Blue & Cream V2) -->
        <div class="px-5 pt-4 pb-5 sm:px-8 sm:pt-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

            <!-- Top Row: Solid Status Badge + Code & Date + Close Button -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">
                    <span id="opModalStatusBadge" class="shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#047857] text-white leading-none">
                        Selesai
                    </span>
                    <span class="text-[12.5px] sm:text-[13px] text-[#49637A] font-normal">
                        <span id="opModalCode" class="font-semibold text-[#183654]">#ADU-0000</span>
                        <span class="mx-1.5">&bull;</span>
                        <span>Dilaporkan <span id="opModalDate">03 Des 2026</span></span>
                    </span>
                </div>

                <button type="button" onclick="closeOperatorModal()" aria-label="Tutup Rincian"
                    class="w-10 h-10 sm:w-9 sm:h-9 rounded-[8px] bg-[#F2EFE7] hover:bg-[#E6E2D8] text-[#183654] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Title & Category • Damage Type Subtitle -->
            <div class="space-y-1">
                <h3 id="opModalTitle" class="font-outfit font-bold text-[20px] sm:text-[24px] text-[#183654] leading-tight">
                    Judul Laporan
                </h3>
                <p class="text-[13px] sm:text-[13.5px] text-[#49637A] flex items-center flex-wrap gap-1.5">
                    <span id="opModalCategoryBadge">Infrastruktur</span>
                    <span>&bull;</span>
                    <span id="opModalTypeBadge">Kerusakan Titik</span>
                </p>
            </div>

            <!-- 1. Side-by-Side Before & After Photos (1:1 Landing Page + Panah Kiri/Kanan Saat > 1 Foto) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div id="opModalCitizenPhotoSection">
                    <div class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#183654] relative flex items-center justify-center group">
                        <img id="opModalCitizenPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Kondisi Dilaporkan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="opPhotoPrevBtn" onclick="event.stopPropagation(); stepOpCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="opPhotoNextBtn" onclick="event.stopPropagation(); stepOpCitizenPhoto(1)" aria-label="Foto berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="opPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                        <div class="absolute bottom-3 left-3 bg-[#183654]/92 text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] pointer-events-none">
                            <span id="opModalCitizenPhotoLabel">Kondisi Dilaporkan</span>
                        </div>
                    </div>
                </div>

                <div id="opModalOfficerPhotoSection">
                    <div id="opModalOfficerBox" class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group">
                        <img id="opModalOfficerPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="opOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepOpOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="opOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepOpOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="opOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                        <div id="opModalOfficerPlaceholder" class="hidden inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]">
                            <i id="opModalOfficerIcon" data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i>
                            <span id="opModalOfficerPlaceholderText" class="text-xs font-bold text-[#183654] leading-tight">Menunggu Dokumentasi Perbaikan</span>
                        </div>
                        <div id="opModalOfficerPill" class="absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none">
                            <span>&#10003;</span>
                            <span id="opModalOfficerPhotoLabel">Hasil Perbaikan</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Warm Cream #F2EFE7 Info Block (1:1 Landing Page) -->
            <div class="bg-[#F2EFE7] rounded-[8px] p-5 sm:px-6 sm:py-5 space-y-4">
                <div class="space-y-1.5">
                    <span class="text-[12px] font-semibold text-[#49637A] block">Lokasi Kerusakan</span>
                    <p id="opModalFullAddress" class="text-[15px] font-bold text-[#183654] leading-snug">
                        Alamat lokasi kerusakan...
                    </p>
                    <span id="opModalRoad" class="hidden"></span>
                    <span id="opModalVillage" class="hidden"></span>
                    <span id="opModalDistrict" class="hidden"></span>
                    <span id="opModalRegency" class="hidden"></span>
                    <span id="opModalCoords" class="hidden">-</span>
                </div>

                <div class="h-[1px] bg-[#C8DFDB] w-full"></div>

                <div class="space-y-3.5">
                    <div class="space-y-0.5">
                        <span class="text-[12px] font-semibold text-[#49637A] block">Ditangani oleh</span>
                        <p id="opModalHandledBy" class="text-[15px] font-bold text-[#183654] leading-snug">
                            Menunggu Penugasan Regu, Dinas PUPR
                        </p>
                    </div>

                    <div class="space-y-0.5">
                        <span class="text-[12px] font-semibold text-[#49637A] block">Warga Pelapor</span>
                        <div class="flex items-center gap-2 flex-wrap text-[14px] font-medium text-[#2E4A66] leading-snug">
                            <span id="opModalCitizenName" class="font-semibold text-[#183654]">Nama Pelapor</span>
                            <span id="opModalAnonymousBadge" class="hidden text-[10px] font-bold px-1.5 py-0.5 rounded-[4px] bg-[#183654] text-white">Anonim</span>
                            <span class="text-[#C8DFDB]">&bull;</span>
                            <a id="opModalCitizenPhone" href="#" class="font-mono text-[12.5px] font-semibold text-[#047857] hover:underline">-</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. PROGRES PENANGANAN ADUAN (4-Step Connected Tracker) -->
            <div class="pt-1 space-y-3">
                <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">
                    PROGRES PENANGANAN ADUAN
                </span>
                <div id="opModalTimeline" class="relative">
                    <div class="hidden sm:block absolute top-[6px] left-[6px] right-[6px] h-[2.5px] bg-[#E6E2D8] rounded-full z-0" aria-hidden="true">
                        <div id="opProgressFill" class="h-full bg-[#3368A0] rounded-full transition-all duration-500" style="width: 0%;"></div>
                    </div>

                    <div class="flex flex-col sm:grid sm:grid-cols-4 sm:gap-x-3 relative z-10">
                        <div class="flex sm:flex-col items-stretch sm:items-start gap-3.5 sm:gap-2" data-step="1">
                            <div class="flex flex-col items-center shrink-0 sm:block">
                                <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#3368A0] ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block"></span>
                                <span data-mobile-connector="1" class="sm:hidden w-[2.5px] flex-1 min-h-[22px] bg-[#E6E2D8] my-1 rounded-full"></span>
                            </div>
                            <div class="flex-1 pb-3.5 sm:pb-0 flex items-baseline justify-between sm:block gap-2">
                                <span class="step-label block text-[13px] sm:text-[12.5px] font-bold text-[#183654] leading-tight">Dilaporkan</span>
                                <span class="step-sub block text-[11.5px] sm:text-[11px] text-[#49637A] sm:mt-0.5 shrink-0">Tercatat</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-stretch sm:items-start gap-3.5 sm:gap-2" data-step="2">
                            <div class="flex flex-col items-center shrink-0 sm:block">
                                <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#C8DFDB] ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block"></span>
                                <span data-mobile-connector="2" class="sm:hidden w-[2.5px] flex-1 min-h-[22px] bg-[#E6E2D8] my-1 rounded-full"></span>
                            </div>
                            <div class="flex-1 pb-3.5 sm:pb-0 flex items-baseline justify-between sm:block gap-2">
                                <span class="step-label block text-[13px] sm:text-[12.5px] font-medium text-[#49637A] leading-tight">Diverifikasi</span>
                                <span class="step-sub block text-[11.5px] sm:text-[11px] text-[#49637A] sm:mt-0.5 shrink-0">Operator PUPR</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-stretch sm:items-start gap-3.5 sm:gap-2" data-step="3">
                            <div class="flex flex-col items-center shrink-0 sm:block">
                                <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#C8DFDB] ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block"></span>
                                <span data-mobile-connector="3" class="sm:hidden w-[2.5px] flex-1 min-h-[22px] bg-[#E6E2D8] my-1 rounded-full"></span>
                            </div>
                            <div class="flex-1 pb-3.5 sm:pb-0 flex items-baseline justify-between sm:block gap-2">
                                <span class="step-label block text-[13px] sm:text-[12.5px] font-medium text-[#49637A] leading-tight">Dikerjakan Regu</span>
                                <span class="step-sub block text-[11.5px] sm:text-[11px] text-[#49637A] sm:mt-0.5 shrink-0">Personil Lapangan</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-stretch sm:items-end sm:text-right gap-3.5 sm:gap-2" data-step="4">
                            <div class="flex flex-col items-center shrink-0 sm:block">
                                <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#C8DFDB] ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block"></span>
                            </div>
                            <div class="flex-1 flex items-baseline justify-between sm:block gap-2">
                                <span class="step-label block text-[13px] sm:text-[12.5px] font-medium text-[#49637A] leading-tight">Selesai Validasi</span>
                                <span class="step-sub block text-[11.5px] sm:text-[11px] text-[#49637A] sm:mt-0.5 shrink-0">Uji Mutu</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Detail Internal: Regu Penanganan Lapangan -->
            <div id="opModalOfficerCard" class="hidden p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                    <div class="min-w-0">
                        <span class="text-[10.5px] text-[#49637A] font-bold uppercase tracking-wider block">Koordinasi Regu Lapangan</span>
                        <h4 id="opModalTeamName" class="font-outfit font-bold text-[14px] text-[#183654] break-words leading-snug">
                            Regu Aspal 01 - Lasusua
                        </h4>
                        <span id="opModalOfficerDept" class="text-[11.5px] font-medium text-[#49637A] block break-words mt-0.5">
                            Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </span>
                    </div>
                    <div id="opModalDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                        <span class="text-[10.5px] text-[#49637A] font-medium sm:block">Batas Waktu:</span>
                        <span id="opModalOfficerDeadline" class="text-[11.5px] font-bold text-[#3368A0] bg-[#EAF2FA] px-2.5 py-0.5 rounded-[6px] inline-block sm:mt-0.5">-</span>
                    </div>
                </div>

                <div class="p-2.5 rounded-[8px] bg-white border border-[#E6E2D8] flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="text-[10px] text-[#49637A] font-bold block leading-none">Pengawas Lapangan:</span>
                        <span id="opModalTeamLeader" class="font-bold text-[#183654] break-words block mt-0.5">Nama Pengawas Lapangan</span>
                    </div>
                    <a id="opModalTeamPhone" href="#" class="px-2.5 py-1 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white font-bold font-mono text-xs flex items-center gap-1.5 transition shrink-0">
                        <i data-lucide="phone-call" class="w-3 h-3"></i>
                        <span id="opModalTeamPhoneText">-</span>
                    </a>
                </div>

                <span id="opModalOfficerName" class="hidden"></span>
                <span id="opModalOfficerPhone" class="hidden"></span>

                <div id="opModalInstructionRow" class="hidden text-xs text-[#49637A] flex items-start gap-1.5 pt-1.5 border-t border-[#E6E2D8]">
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#3368A0] shrink-0 mt-0.5"></i>
                    <span>Instruksi: <span id="opModalOfficerInstruction" class="text-[#183654] font-medium italic">Lakukan perbaikan</span></span>
                </div>
            </div>

            <!-- 5. Detail Kerusakan Ruas Panjang (Major) -->
            <div id="opModalMajorRoadBox" class="hidden bg-[#F2EFE7] border-l-[4px] border-l-[#3368A0] rounded-[8px] p-4 space-y-2 text-xs">
                <div class="flex items-center justify-between font-bold text-[#183654]">
                    <span>Detail Kerusakan Ruas Jalan</span>
                    <span id="opModalRoadLengthBadge" class="text-[10px] text-white bg-[#3368A0] px-2.5 py-0.5 rounded-full font-bold">≥ 500 Meter</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10px] text-[#49637A] block font-semibold">Estimasi Panjang:</span>
                        <span id="opModalRoadLength" class="font-bold text-[#183654]">-</span>
                    </div>
                    <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10px] text-[#49637A] block font-semibold">Kondisi:</span>
                        <span id="opModalRoadCondition" class="font-bold text-[#183654]">-</span>
                    </div>
                </div>
                <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8] font-mono text-[11px] text-[#2E4A66] space-y-0.5">
                    <div><span class="font-bold text-[#3368A0]">Awal:</span> <span id="opModalStartCoords">-</span></div>
                    <div><span class="font-bold text-[#183654]">Akhir:</span> <span id="opModalEndCoords">-</span></div>
                </div>
            </div>

            <!-- 6. Deskripsi Lengkap -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">Deskripsi Kondisi Kerusakan</span>
                <div id="opModalDescription" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] text-[13px] text-[#2E4A66] leading-relaxed whitespace-pre-line font-sans">
                    Deskripsi lengkap...
                </div>
            </div>

            <!-- 7. Hasil Pemeriksaan AI (Standar SDI PUPR) -->
            <div id="opModalAiBox" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] space-y-2.5 text-xs">
                <div class="flex items-center gap-1.5 font-bold text-[#183654]">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                    <span>Hasil Pemeriksaan AI</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10.5px] text-[#49637A] block font-semibold">Kategori Kerusakan:</span>
                        <span id="opModalAiType" class="font-bold text-[#183654] block mt-0.5">-</span>
                    </div>
                    <div class="p-3 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10.5px] text-[#49637A] block font-semibold">Tingkat Prioritas (SDI PUPR):</span>
                        <span id="opModalAiPriority" class="font-bold text-[#183654] block mt-0.5">-</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Clean Warm Cream Footer Bar (1:1 Landing Page) -->
        <div class="px-5 py-4 sm:px-8 bg-[#F2EFE7] flex items-center justify-end gap-3 shrink-0">
            <div class="flex items-center gap-3 w-full sm:w-auto shrink-0">
                <button type="button" onclick="const c = (document.getElementById('opModalCoords')?.textContent || '').trim(); if(c && c !== '-') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                    class="flex-1 sm:flex-initial sm:w-[144px] h-[44px] sm:h-[42px] rounded-[8px] bg-white hover:bg-[#E6E2D8] text-[#183654] font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                    Buka di Peta
                </button>
                <button type="button" onclick="closeOperatorModal()"
                    class="flex-1 sm:flex-initial sm:w-[118px] h-[44px] sm:h-[42px] rounded-[8px] bg-[#3368A0] hover:bg-[#275485] text-white font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>

    </div>
</div>

<!-- MODAL VERIFIKASI & DISPOSISI PENUGASAN PETUGAS (Desain 760px Clean & Konsisten SI-APPIK V2) -->
<div id="dispatchModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/65 flex items-end sm:items-center justify-center p-3.5 sm:p-5 overscroll-contain">
    <div class="bg-white w-full sm:max-w-[760px] rounded-[24px] shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden flex flex-col max-h-[88vh] sm:max-h-[90vh]">

        <!-- Drag Handle Khusus Mobile -->
        <div class="sm:hidden flex justify-center pt-3 pb-1 bg-white shrink-0">
            <span class="w-11 h-1 rounded-full bg-[#CBD5E1]"></span>
        </div>

        <!-- Header Modal Verifikasi -->
        <div class="px-4 sm:px-7 py-3.5 sm:py-5 border-b border-[#E2E8F0] flex items-center justify-between bg-white gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                </div>
                <h3 class="font-outfit font-bold text-base sm:text-lg text-[#0F172A] truncate">Penugasan</h3>
            </div>
            <button type="button" onclick="closeDispatchModal()" class="w-8 h-8 sm:w-9 sm:h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" title="Tutup" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Scrollable Modal Body -->
        <div class="px-5 py-4 sm:px-7 sm:py-5 overflow-y-auto space-y-4 flex-1 overscroll-contain bg-white">
            
            <!-- Ringkasan Laporan (Kode di atas Judul, Badge Rapi) -->
            <div class="p-3 sm:p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5">
                <div class="flex items-start gap-3">
                    <div class="relative w-14 h-14 rounded-xl overflow-hidden border border-[#E2E8F0] bg-white shrink-0">
                        <img id="dispatchModalPhoto" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Foto Kerusakan" class="w-full h-full object-cover"
                             onerror="this.classList.add('hidden'); document.getElementById('dispatchModalNoPhoto')?.classList.remove('hidden');">
                        <div id="dispatchModalNoPhoto" class="hidden w-full h-full flex flex-col items-center justify-center text-slate-400 text-[9px] p-1 text-center bg-slate-100">
                            <i data-lucide="image-off" class="w-3.5 h-3.5 text-slate-300"></i>
                            <span>Kosong</span>
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <span id="dispatchModalCode" class="text-[11px] font-mono font-bold text-[#2563EB]">#ADU-0000</span>
                            <span id="dispatchModalStatusBadge" class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                DIVERIFIKASI
                            </span>
                        </div>
                        <h4 id="dispatchModalTitle" class="font-outfit font-bold text-sm text-slate-900 leading-snug line-clamp-2">
                            Judul Aduan
                        </h4>
                        <p id="dispatchModalAddress" class="text-[11px] text-slate-500 truncate mt-0.5">
                            Alamat lokasi
                        </p>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                        <span id="dispatchModalTypeBadge" class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 whitespace-nowrap">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-600 shrink-0"></span>
                            <span>Kerusakan Titik</span>
                        </span>
                        <span id="dispatchModalCategoryBadge" class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white text-slate-700 border border-[#E2E8F0] inline-flex items-center whitespace-nowrap">
                            Kategori
                        </span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-600">
                        <span id="dispatchModalCitizen" class="font-semibold text-slate-700 truncate max-w-[140px]">Pelapor</span>
                        <span class="text-slate-300">•</span>
                        <button type="button" onclick="openOperatorModalFromDispatch()" class="font-bold text-[#2563EB] hover:underline inline-flex items-center gap-0.5 cursor-pointer shrink-0">
                            <span>Lihat Foto</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Form Disposisi Resmi -->
            <form id="dispatchForm" method="POST" action="" class="space-y-3.5">
                @csrf
                
                <!-- 0. Kewenangan Ruas Jalan (Otomatis oleh AI & Terkunci) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kewenangan Ruas Jalan</label>
                    <div class="relative">
                        <select id="dispatchAuthoritySelect" name="authority" onchange="updateDispatchActionLabel()"
                            class="w-full text-xs rounded-xl border border-slate-200 py-2 pl-3 pr-8 bg-slate-100/70 text-slate-600 font-semibold pointer-events-none appearance-none cursor-not-allowed">
                            <option value="KABUPATEN" selected>Jalan Kabupaten - ditangani PUPR Kabupaten</option>
                            <option value="PROVINSI">Jalan Provinsi - teruskan ke Dinas Bina Marga Provinsi</option>
                            <option value="NASIONAL">Jalan Nasional - teruskan ke BPJN</option>
                            <option value="DESA">Jalan Desa - teruskan ke Pemerintah Desa</option>
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">Ditentukan otomatis oleh AI saat laporan masuk. Bila bukan kewenangan kabupaten, laporan diteruskan dan tidak masuk antrean regu.</p>
                </div>

                <!-- 1. Dinas Teknis -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Dinas Teknis
                    </label>
                    <div class="relative">
                        <select id="dispatchDepartmentSelect" name="department_id" required 
                            class="w-full text-xs rounded-xl border border-slate-200 py-2 pl-3 pr-8 bg-slate-100/70 text-slate-600 font-semibold pointer-events-none appearance-none cursor-not-allowed">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ str_contains(strtolower($dept->name), 'pekerjaan umum') ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                </div>

                <!-- 2. Regu Pelaksana -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Regu Pelaksana <span class="text-red-500">*</span>
                    </label>

                    @if(($dispatchMode ?? 'HYBRID') === 'SELF_CLAIM_ONLY')
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-2">
                            <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0"></i>
                            <span>Tugas dibuka untuk klaim mandiri regu lapangan di aplikasi mobile.</span>
                        </div>
                        <input type="hidden" name="team_id" value="">
                    @else
                        <select id="dispatchTeamSelect" name="team_id" {{ ($dispatchMode ?? 'HYBRID') === 'OPERATOR_ONLY' ? 'required' : '' }}
                            class="w-full text-xs rounded-xl border border-slate-300 py-2.5 px-3 bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB]">
                            @if(($dispatchMode ?? 'HYBRID') !== 'OPERATOR_ONLY')
                                <option value="">Terbuka (Klaim Mandiri Regu)</option>
                            @else
                                <option value="" disabled selected>Pilih regu pelaksana...</option>
                            @endif
                            @foreach($teams as $tm)
                                <option value="{{ $tm->id }}">
                                    [{{ $tm->code }}] {{ $tm->name }} ({{ $tm->leader?->name ?? 'Tanpa Ketua' }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <!-- 3. Batas Waktu (SLA) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs font-bold text-slate-700 mb-1.5">
                        <span>Batas Waktu (SLA) <span class="text-red-500">*</span></span>
                        <span id="dispatchDeadlinePreview" class="text-[10.5px] font-bold text-[#2563EB] bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                            Target: 3 Hari
                        </span>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5 sm:gap-2">
                        <label class="flex items-center justify-center py-2 px-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center transition has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#2563EB] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="1" class="sr-only" onchange="updateDispatchSlaPreview(1, '1 Hari')">
                            <span class="text-[11px] sm:text-xs font-bold">1 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2 px-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center transition has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#2563EB] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="3" checked class="sr-only" onchange="updateDispatchSlaPreview(3, '3 Hari')">
                            <span class="text-[11px] sm:text-xs font-bold">3 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2 px-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center transition has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#2563EB] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="5" class="sr-only" onchange="updateDispatchSlaPreview(5, '5 Hari')">
                            <span class="text-[11px] sm:text-xs font-bold">5 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2 px-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center transition has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#2563EB] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="7" class="sr-only" onchange="updateDispatchSlaPreview(7, '7 Hari')">
                            <span class="text-[11px] sm:text-xs font-bold">7 Hari</span>
                        </label>
                    </div>
                </div>

                <!-- 4. Instruksi Penanganan -->
                <div>
                    <div class="flex items-center justify-between gap-2 text-xs font-bold text-slate-700 mb-1.5">
                        <span>Instruksi Petugas <span class="text-red-500">*</span></span>
                        <select id="dispatchTemplateSelect" onchange="applyDispatchTemplate(this.value)" 
                            class="text-[11px] rounded-lg border border-slate-200 py-1 px-2 bg-slate-50 text-slate-600 font-medium focus:ring-1 focus:ring-[#2563EB] cursor-pointer max-w-[165px] sm:max-w-none truncate">
                            <option value="Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis">Standar SOP</option>
                            <option value="Lakukan survei, pengukuran dimensi kerusakan, dan asesmen teknis di lokasi">Survei &amp; Asesmen</option>
                            <option value="Lakukan tindakan darurat dan pengamanan area secepatnya">Tindakan Darurat</option>
                            <option value="Lakukan pembersihan saluran, normalisasi aliran, dan perbaikan rutin">Normalisasi Rutin</option>
                        </select>
                    </div>

                    <textarea id="dispatchInstructionInput" name="instruction" rows="2" required
                        class="w-full text-xs rounded-xl border border-slate-200 py-2 px-3 bg-white text-slate-800 font-medium focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB] leading-relaxed"
                        placeholder="Tulis instruksi singkat untuk regu...">Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis</textarea>
                </div>

                <!-- Footer Tombol Aksi Modal Verifikasi -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <button type="button" onclick="rejectFromDispatchModal()" 
                        class="py-2.5 px-3 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer shrink-0">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                        <span class="sm:hidden">Tolak</span>
                        <span class="hidden sm:inline">Tolak Laporan</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeDispatchModal()" class="py-2.5 px-3 sm:px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                            Tutup
                        </button>
                        <button type="submit" id="dispatchSubmitBtn"
                            class="py-2.5 px-3.5 sm:px-5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] active:scale-[0.99] text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            <span class="sm:hidden">Verifikasi</span>
                            <span class="hidden sm:inline">Konfirmasi &amp; Verifikasi</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>
</div>

<!-- MODAL TEMPATKAN / UBAH PENUGASAN REGU (TAB DITUGASKAN) -->
<div id="operatorAssignTeamModal" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/75 transition-opacity duration-150">
    <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col animate-in fade-in zoom-in-95">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <div class="flex items-center gap-2">
                <span id="assignTeamCode" class="px-2.5 py-1 rounded-lg bg-[#2563EB]/10 text-[#2563EB] font-bold text-xs font-mono">
                    #ADU-0000
                </span>
                <span class="font-outfit font-extrabold text-sm text-slate-900">
                    Tempatkan Regu Lapangan
                </span>
            </div>
            <button type="button" onclick="closeAssignTeamModal()" class="w-8 h-8 rounded-full bg-slate-200/70 hover:bg-slate-300 text-slate-700 flex items-center justify-center transition cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="assignTeamForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Laporan</label>
                <div id="assignTeamTitle" class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-200 line-clamp-2 font-medium">
                    -
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                    Pilih Regu Lapangan Pelaksana <span class="text-red-500">*</span>
                </label>
                <select id="assignTeamSelect" name="team_id" required
                    class="w-full text-xs sm:text-sm rounded-xl border border-slate-300 py-2.5 px-3 bg-white text-slate-800 font-semibold focus:ring-2 focus:ring-[#2563EB]/20 focus:border-[#2563EB]">
                    <option value="" disabled selected>Pilih Regu Lapangan...</option>
                    @if(($dispatchMode ?? 'HYBRID') === 'HYBRID')
                        <option value="">-- Buka Terbuka untuk Klaim Mandiri --</option>
                    @endif
                    @foreach($teams as $tm)
                        <option value="{{ $tm->id }}">
                            [{{ $tm->code }}] {{ $tm->name }} ({{ $tm->members->count() }} Personil - Pengawas Lapangan: {{ $tm->leader?->name ?? 'Belum ada' }}) - Wilayah: {{ $tm->district ?? $tm->coverage_area ?? 'Kecamatan Terkait' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Instruksi Khusus untuk Regu</label>
                <textarea id="assignTeamInstruction" name="instruction" rows="2"
                    class="w-full text-xs rounded-xl border border-slate-300 p-2.5 focus:ring-2 focus:ring-[#2563EB]/20 focus:border-[#2563EB]"
                    placeholder="Instruksi pengerjaan perbaikan fisik di lapangan..."></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Tenggat Waktu Pengerjaan (SLA)</label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center text-xs font-bold text-slate-700 has-[:checked]:border-[#2563EB] has-[:checked]:bg-blue-50 has-[:checked]:text-[#2563EB]">
                        <input type="radio" name="deadline_days" value="1" class="sr-only">
                        <span>1 Hari</span>
                    </label>
                    <label class="flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center text-xs font-bold text-slate-700 has-[:checked]:border-[#2563EB] has-[:checked]:bg-blue-50 has-[:checked]:text-[#2563EB]">
                        <input type="radio" name="deadline_days" value="3" checked class="sr-only">
                        <span>3 Hari (SOP)</span>
                    </label>
                    <label class="flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer text-center text-xs font-bold text-slate-700 has-[:checked]:border-[#2563EB] has-[:checked]:bg-blue-50 has-[:checked]:text-[#2563EB]">
                        <input type="radio" name="deadline_days" value="7" class="sr-only">
                        <span>7 Hari</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeAssignTeamModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs flex items-center gap-1.5 shadow-md shadow-blue-600/20 transition cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Tetapkan Regu</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form Tolak Cepat (Hoax) -->
<form id="quickRejectForm" method="POST" action="" class="hidden">
    @csrf
    <input type="hidden" name="reason" value="Laporan tidak memenuhi kriteria kelayakan atau bukti lapangan tidak sesuai.">
</form>

<!-- MODAL KONFIRMASI TOLAK LAPORAN (CLEAN, ELEGAN & SNAP-RESPONSE) -->
<div id="rejectConfirmModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 flex items-center justify-center p-4">
    <div class="card-white rounded-3xl p-6 sm:p-7 bg-white border border-slate-200 shadow-2xl max-w-md w-full space-y-5 relative">
        <!-- Tombol Tutup Silang -->
        <button type="button" onclick="closeRejectModal()" class="absolute top-4 right-4 p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>

        <!-- Header Modal & Ikon -->
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 border border-red-100 flex items-center justify-center shrink-0 shadow-2xs">
                <i data-lucide="shield-alert" class="w-6 h-6"></i>
            </div>
            <div class="space-y-1 pr-6">
                <h3 class="font-outfit font-extrabold text-base text-slate-900 leading-snug">
                    Tolak Laporan Pengaduan
                </h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Pengaduan akan ditandai sebagai ditolak karena tidak memenuhi syarat kelayakan dan proses penugasan ke dinas terkait akan dihentikan.
                </p>
            </div>
        </div>

        <!-- Detail Kode Aduan & Alasan -->
        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 font-medium">Nomor Aduan:</span>
                <span id="rejectModalCode" class="font-bold text-red-600 bg-red-50 px-2.5 py-0.5 rounded-lg border border-red-200 font-mono text-xs">
                    #ADU-0007
                </span>
            </div>
            <div class="pt-2 border-t border-slate-200">
                <label for="rejectModalReasonInput" class="block font-semibold text-slate-700 mb-1 text-[11px]">
                    Alasan Penolakan Kedinasan:
                </label>
                <input type="text" id="rejectModalReasonInput" value="Laporan tidak memenuhi kriteria kelayakan atau bukti lapangan tidak sesuai." 
                    class="w-full text-xs rounded-xl border border-slate-200 py-2 px-3 bg-white focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500 text-slate-800">
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end gap-2.5 pt-1">
            <button type="button" onclick="closeRejectModal()" 
                class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs transition">
                Batalkan
            </button>
            <button type="button" id="confirmRejectBtn" onclick="executeRejectComplaint()" 
                class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                <i data-lucide="shield-x" class="w-4 h-4"></i>
                <span>Tolak Laporan</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI MINTA REVISI PEKERJAAN LAPANGAN -->
<div id="revisionConfirmModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 flex items-center justify-center p-4">
    <div class="card-white rounded-3xl p-6 sm:p-7 bg-white border border-slate-200 shadow-2xl max-w-md w-full space-y-5 relative">
        <!-- Tombol Tutup Silang -->
        <button type="button" onclick="closeRevisionModal()" class="absolute top-4 right-4 p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>

        <!-- Header Modal & Ikon -->
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0 shadow-2xs">
                <i data-lucide="rotate-ccw" class="w-6 h-6"></i>
            </div>
            <div class="space-y-1 pr-6">
                <h3 class="font-outfit font-extrabold text-base text-slate-900 leading-snug">
                    Instruksi Revisi Lapangan
                </h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Kirimkan instruksi perbaikan kepada pengawas lapangan untuk menyempurnakan hasil pekerjaan fisik.
                </p>
            </div>
        </div>

        <!-- Detail Kode Aduan & Catatan Revisi -->
        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 font-medium">Nomor Aduan:</span>
                <span id="revisionModalCode" class="font-bold text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-lg border border-amber-200 font-mono text-xs">
                    #ADU-0001
                </span>
            </div>
            <div class="pt-2 border-t border-slate-200">
                <label for="revisionModalNotesInput" class="block font-semibold text-slate-700 mb-1 text-[11px]">
                    Catatan Arahan Perbaikan:
                </label>
                <input type="text" id="revisionModalNotesInput" value="Pekerjaan fisik belum rata dan perlu perapihan ulang di lokasi." 
                    class="w-full text-xs rounded-xl border border-slate-200 py-2 px-3 bg-white focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 text-slate-800">
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end gap-2.5 pt-1">
            <button type="button" onclick="closeRevisionModal()" 
                class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs transition">
                Batalkan
            </button>
            <button type="button" onclick="executeRevision()" 
                class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span>Kirim Permintaan Revisi</span>
            </button>
        </div>
    </div>
</div>

<style>
    /* Sembunyikan scrollbar browser yang kaku di navigasi tab */
    .no-scrollbar::-webkit-scrollbar {
        display: none !important;
    }
    .no-scrollbar {
        -ms-overflow-style: none !important;
        scrollbar-width: none !important;
    }
</style>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Data seluruh aduan dari semua tab agar modal detail berfungsi instan di mana pun
    @php
        // Sertakan aduan yang siap ditugaskan; tanpa ini modal Tugaskan/Detail di tab
        // pertama tidak menemukan datanya dan tombolnya tampak mati.
        $allComplaints = $pendingVerification
            ->concat($readyToDispatch ?? collect())
            ->concat($dispatched)->concat($inProgress)->concat($waitingValidation)->concat($completed)
            ->unique('id');
        $operatorComplaintsJson = $allComplaints->map(function($c) {
            $citizenPhotos = $c->photos->filter(function($p) {
                return $p->type !== 'resolution_after';
            })->map(fn($p) => $p->url ?? asset('storage/' . $p->storage_key))->values();

            $officerPhotos = $c->photos->filter(function($p) {
                return $p->type === 'resolution_after';
            })->map(fn($p) => $p->url ?? asset('storage/' . $p->storage_key))->values();

            $firstPhoto = $citizenPhotos->first() ?? ($c->photos->first() ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) : null);
            $completionPhoto = $officerPhotos->last() ?? null;

            $disp = $c->latestDisposition;
            $team = $disp?->team ?? $disp?->assignee?->teams?->first();
            $leader = $team?->leader ?? ($disp?->assignee && $disp->assignee->role === 'PETUGAS' ? $disp->assignee : null);

            return [
                'id' => $c->id,
                'public_code' => $c->public_code,
                'title' => $c->title,
                'status' => $c->status,
                'authority' => $c->authority ?? 'KABUPATEN',
                'category_name' => $c->category?->name ?? 'Infrastruktur',
                'category_id' => $c->category_id,
                'created_at_human' => $c->created_at->diffForHumans(),
                'created_at_full' => $c->created_at->format('d M Y, H:i') . ' WIB',
                'citizen_name' => $c->citizen?->name ?? $c->user?->name ?? 'Warga Terdaftar',
                'citizen_phone' => $c->citizen?->phone ?? $c->user?->phone ?? '-',
                'is_anonymous' => (bool)$c->is_anonymous,
                'team_id' => $team?->id,
                'team_code' => $team?->code,
                'team_name' => $team?->name,
                'team_leader_name' => $leader?->name ?? ($team ? 'Koordinator Regu' : null),
                'team_leader_phone' => $leader?->phone ?? ($disp?->assignee?->phone ?? null),
                'officer_name' => $disp?->assignee?->name ?? null,
                'officer_phone' => $disp?->assignee?->phone ?? null,
                'department_name' => $disp?->department?->name ?? 'Dinas PUPR',
                'deadline' => $disp?->deadline ? \Illuminate\Support\Carbon::parse($disp->deadline)->locale('id')->isoFormat('D MMM Y') : null,
                'instruction' => $disp?->instruction ?? null,
                'address' => $c->address,
                'latitude' => $c->latitude,
                'longitude' => $c->longitude,
                'description' => $c->description ?: 'Tidak ada keterangan tambahan dari pelapor.',
                'priority_level' => $c->priority_level ?? 'MEDIUM',
                'severity_level' => $c->severity_level,
                'severity_text'  => $c->severity_text,
                'priority_score' => $c->priority_score ?? 50,
                'ai_damage_type' => $c->ai_damage_type,
                'ai_category' => $c->ai_category,
                'ai_repair_estimate' => $c->ai_repair_estimate,
                'ai_confidence' => round(($c->ai_confidence ?? 0.9) * 100),
                'photo_url' => $firstPhoto,
                'completion_photo_url' => $completionPhoto,
                'citizen_photos' => $citizenPhotos->all(),
                'officer_photos' => $officerPhotos->all(),
                'damage_type' => $c->damage_type,
                'damage_type_label' => $c->damage_type_label,
                'road_length' => $c->road_length,
                'road_condition' => $c->road_condition,
                'end_latitude' => $c->end_latitude,
                'end_longitude' => $c->end_longitude,
                'route_coordinates' => $c->route_coordinates,
                'photos_list' => $c->photos->map(fn($p) => $p->url ?? asset('storage/' . $p->storage_key))->values(),
            ];
        })->values();
    @endphp

    const operatorComplaints = @json($operatorComplaintsJson);
    let operatorMapInitialized = false;

    // FUNGSI PINDAH TAB INSTAN (0ms Tanpa Loading / Reload)
    function switchTab(tabId) {
        // 1. Sembunyikan semua tab panel
        document.querySelectorAll('.tab-panel').forEach(panel => {
            panel.classList.add('hidden');
        });

        // 2. Munculkan tab panel yang dituju
        const activePanel = document.getElementById('tabPanel-' + tabId);
        if (activePanel) {
            activePanel.classList.remove('hidden');
        }

        // 3. Update styling tombol tab seragam desain Admin
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-[#2563EB]', 'text-white', 'border-[#2563EB]');
            btn.classList.add('bg-white', 'text-[#0F172A]', 'border-[#E2E8F0]', 'hover:bg-[#F8FAFC]');
            const badge = btn.querySelector('.tab-badge');
            if (badge) {
                badge.className = 'tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200';
            }
            const sub = btn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-blue-100');
                sub.classList.add('text-[#475569]');
            }
        });

        const activeBtn = document.getElementById('tabBtn-' + tabId);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-[#0F172A]', 'border-[#E2E8F0]', 'hover:bg-[#F8FAFC]');
            activeBtn.classList.add('bg-[#2563EB]', 'text-white', 'border-[#2563EB]');
            const activeBadge = activeBtn.querySelector('.tab-badge');
            if (activeBadge) {
                activeBadge.className = 'tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-white text-[#2563EB]';
            }
            const activeSub = activeBtn.querySelector('.tab-sub');
            if (activeSub) {
                activeSub.classList.remove('text-[#475569]');
                activeSub.classList.add('text-blue-100');
            }
        }

        // 4. Update parameter URL tanpa refresh browser
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState(null, '', url.toString());

        // 5. Update teks judul dan deskripsi di atas tombol tab
        const tabMeta = {
            'verify': {
                title: 'Verifikasi & Telaah Kelayakan Pengaduan Masuk',
                subtitle: 'Pemeriksaan keabsahan data dan kelayakan laporan sebelum penerbitan penugasan teknis'
            },
            'dispatched': {
                title: 'Daftar Pengaduan Telah Ditugaskan ke Petugas',
                subtitle: 'Laporan yang telah diverifikasi dan diterbitkan instruksi penugasan, menunggu dimulainya pengerjaan fisik di lapangan'
            },
            'ready': {
                title: 'Penugasan (Verifikasi Otomatis AI)',
                subtitle: 'Laporan yang sudah lolos verifikasi AI. Operator hanya menugaskan regu atau menolak bila lokasi di luar wewenang.'
            },
            'inprogress': {
                title: 'Pemantauan Pelaksanaan Penanganan Lapangan',
                subtitle: 'Pengawasan progres fisik penanganan dan kepatuhan batas waktu Service Level Agreement (SLA)'
            },
            'validation': {
                title: 'Validasi Hasil Pengerjaan (AI & Lokasi)',
                subtitle: 'Pemeriksaan kesesuaian foto perbaikan AI, titik lokasi, dan radius 50 meter'
            },
            'archive': {
                title: 'Arsip Resmi Pengaduan & Rekam Jejak Pelayanan',
                subtitle: 'Dokumentasi permanen laporan yang telah tuntas ditangani demi akuntabilitas dan transparansi publik'
            },
            'regions-gis': {
                title: 'Peta Wilayah GIS & Sebaran 15 Kecamatan',
                subtitle: 'Pantau sebaran spasial aduan infrastruktur di 15 kecamatan Kabupaten'
            },
            'monitoring': {
                title: 'Laporan Kinerja & Evaluasi Penanganan',
                subtitle: 'Analisis evaluasi indeks respon Organisasi Perangkat Daerah (OPD) dan pelaporan resmi'
            }
        };

        if (tabMeta[tabId]) {
            const titleEl = document.getElementById('operatorSectionTitle');
            const subtitleEl = document.getElementById('operatorSectionSubtitle');
            if (titleEl) titleEl.innerText = tabMeta[tabId].title;
            if (subtitleEl) subtitleEl.innerText = tabMeta[tabId].subtitle;
        }

        // Simpan active tab untuk keperluan filter
        window.currentActiveTab = tabId;

        // Toggle filter bar & unified card: tampilkan di verify, dispatched, inprogress, validation, dan archive (sembunyikan hanya di monitoring)
        const unifiedCard = document.getElementById('operatorUnifiedCard');
        const filterBar = document.getElementById('operatorFilterBar');
        const paginationBar = document.getElementById('operatorPaginationBar');
        const isListTab = ['ready', 'verify', 'dispatched', 'inprogress', 'validation', 'archive'].includes(tabId);
        if (unifiedCard) unifiedCard.classList.toggle('hidden', !isListTab);
        if (filterBar) filterBar.classList.toggle('hidden', !isListTab);
        if (paginationBar) paginationBar.classList.toggle('hidden', !isListTab);
        const opTabTitles = { ready: 'Daftar Penugasan', verify: 'Antrean Verifikasi', dispatched: 'Daftar Ditugaskan', inprogress: 'Sedang Dikerjakan', validation: 'Daftar Validasi', archive: 'Arsip Aduan' };
        const opTitleEl = document.getElementById('operatorUnifiedTitle');
        if (opTitleEl && opTabTitles[tabId]) opTitleEl.textContent = opTabTitles[tabId];
        if (typeof operatorPaginationState !== 'undefined') operatorPaginationState.page = 1;

        // Toggle filter status khusus tab arsip (Selesai vs Ditolak)
        const archiveStatusContainer = document.getElementById('filterArchiveStatusContainer');
        if (archiveStatusContainer) {
            if (tabId === 'archive') {
                archiveStatusContainer.classList.remove('hidden');
                archiveStatusContainer.classList.add('flex');
            } else {
                archiveStatusContainer.classList.add('hidden');
                archiveStatusContainer.classList.remove('flex');
            }
        }

        // Terapkan filter langsung ke tab yang sedang aktif
        applyFilters();

        // 6. Inisialisasi atau redraw peta spasial jika tab regions-gis dibuka
        if (tabId === 'regions-gis') {
            setTimeout(() => {
                if (!operatorMapInitialized) {
                    initOperatorMap();
                } else if (window.opMap) {
                    window.opMap.invalidateSize();
                }
                initExecutiveMonitoringCharts();
            }, 80);
        }

        // Refresh Lucide icons jika ada
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // Fokus Wilayah Kecamatan di Peta Operator
    function focusDistrictOnOperatorMap(lat, lon, name) {
        if (window.opMap && !isNaN(lat) && !isNaN(lon)) {
            window.opMap.flyTo([lat, lon], 13, { duration: 1.2 });
            const mapCard = document.getElementById('operatorMap');
            if (mapCard) {
                mapCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    // Inisialisasi Peta Spasial Kabupaten (Leaflet & GeoJSON Resmi)
    function initOperatorMap() {
        const mapEl = document.getElementById('operatorMap');
        if (!mapEl || window.opMap) return;

        try {
            window.opMap = L.map('operatorMap', { scrollWheelZoom: true }).setView([-3.50601, 120.88780], 12);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap | GIS Kabupaten'
            }).addTo(window.opMap);

            // Jaringan jalan OSM beserta perkiraan kewenangan (nasional/provinsi/kabupaten).
            if (typeof attachRoadsLayer === 'function') attachRoadsLayer(window.opMap);

            // Batas Administratif Resmi Wilayah Kabupaten (OpenStreetMap GeoJSON Polygon)
            fetch('{{ asset("geojson/kolaka_utara.geojson") }}')
                .then(res => res.json())
                .then(geoJsonData => {
                    L.geoJSON(geoJsonData, {
                        interactive: false,
                        style: {
                            color: "#2563EB",
                            weight: 2.5,
                            dashArray: '6, 6',
                            fillColor: "#3B82F6",
                            fillOpacity: 0.08
                        }
                    }).addTo(window.opMap);
                })
                .catch(err => console.log('Gagal memuat polygon batas Kabupaten:', err));

            window.__roleMarkerLayers = window.__roleMarkerLayers || {};
            if (!window.__roleMarkerLayers['operator']) {
                window.__roleMarkerLayers['operator'] = L.featureGroup().addTo(window.opMap);
            }
            const points = @json($mapPoints ?? []);
            window.operatorComplaintsList = points;
            if (points && points.length > 0) {
                const bounds = [];
                points.forEach(p => {
                    const lat = parseFloat(p.latitude);
                    const lng = parseFloat(p.longitude);
                    if (!isNaN(lat) && !isNaN(lng)) {
                        let color = '#EF4444';
                        let statusText = 'VERIFIKASI';
                        let statusBg = '#FEF2F2';
                        let statusColor = '#991B1B';
                        let statusBorder = '#FECACA';
                        let iconSvg = `
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        `;

                        if (p.status === 'COMPLETED' || p.status === 'CLOSED') {
                            color = '#10B981';
                            statusText = 'SELESAI';
                            statusBg = '#ECFDF5';
                            statusColor = '#065F46';
                            statusBorder = '#A7F3D0';
                            iconSvg = `
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            `;
                        } else if (p.status === 'REJECTED') {
                            color = '#DC2626';
                            statusText = 'DITOLAK';
                            statusBg = '#FEF2F2';
                            statusColor = '#991B1B';
                            statusBorder = '#FECACA';
                            iconSvg = `
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            `;
                        } else if (p.status === 'IN_PROGRESS' || p.status === 'REVISION_REQUIRED') {
                            color = '#F59E0B';
                            statusText = 'DIKERJAKAN';
                            statusBg = '#FEF3C7';
                            statusColor = '#92400E';
                            statusBorder = '#FDE68A';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                </svg>
                            `;
                        } else if (p.status === 'DISPATCHED') {
                            color = '#2563EB';
                            statusText = 'DITUGASKAN';
                            statusBg = '#EEF2FF';
                            statusColor = '#2563EB';
                            statusBorder = '#C7D2FE';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="22" y1="2" x2="11" y2="13"/>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                </svg>
                            `;
                        } else if (p.status === 'WAITING_VERIFICATION') {
                            color = '#F59E0B';
                            statusText = 'DIPROSES';
                            statusBg = '#FEF3C7';
                            statusColor = '#92400E';
                            statusBorder = '#FDE68A';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                </svg>
                            `;
                        }

                        // Circular Badge Pin Marker Persis Gambar 5
                        const customPinIcon = L.divIcon({
                            className: 'custom-pin',
                            html: `
                                <div style="
                                    background-color: ${color};
                                    width: 26px;
                                    height: 26px;
                                    border-radius: 50%;
                                    border: 2.5px solid #FFFFFF;
                                    box-shadow: 0 4px 10px rgba(0,0,0,0.35);
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    cursor: pointer;
                                    transition: transform 0.15s ease;
                                " onmouseover="this.style.transform='scale(1.25)'" onmouseout="this.style.transform='scale(1)'">
                                    ${iconSvg}
                                </div>
                            `,
                            iconSize: [26, 26],
                            iconAnchor: [13, 13]
                        });

                        const marker = L.marker([lat, lng], { icon: customPinIcon });
                        if (window.__roleMarkerLayers && window.__roleMarkerLayers['operator']) {
                            window.__roleMarkerLayers['operator'].addLayer(marker);
                        } else {
                            marker.addTo(window.opMap);
                        }

                        // Render Polyline untuk Kerusakan Ruas Panjang / Parah (Major)
                        if (p.damage_type === 'major' && p.end_latitude && p.end_longitude) {
                            let lineCoords = [[lat, lng], [p.end_latitude, p.end_longitude]];
                            if (Array.isArray(p.route_coordinates) && p.route_coordinates.length > 1) {
                                lineCoords = p.route_coordinates;
                            }
                            const polyline = L.polyline(lineCoords, {
                                color: color,
                                weight: 6,
                                opacity: 0.85,
                                dashArray: '6, 8',
                                lineCap: 'round'
                            });
                            if (window.__roleMarkerLayers && window.__roleMarkerLayers['operator']) {
                                window.__roleMarkerLayers['operator'].addLayer(polyline);
                            } else {
                                polyline.addTo(window.opMap);
                            }

                            polyline.bindTooltip(`Ruas Jalan: ${p.road_length || 'Panjang'} • ${statusText}`, {
                                direction: 'top',
                                className: 'custom-map-tooltip'
                            });

                            bounds.push([p.end_latitude, p.end_longitude]);
                        }

                        const badgeSolidBg = p.status === 'DISPATCHED' ? '#2563EB' : (color || '#2563EB');
                        const officerSub = p.team_name ? `Personil Lapangan · ${p.team_name}` : `Pelapor · ${p.reporter_name || 'Warga'}`;
                        const popupHtml = `
                            <div style="width:100%;background:#FFFFFF;border-top:3.5px solid #2563EB;border-radius:10px;overflow:hidden;font-family:'Inter','Outfit',system-ui,sans-serif;box-sizing:border-box;padding:16px 18px 14px 18px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                                    <span style="font-size:12px;font-weight:700;color:#475569;font-family:monospace;">#${p.public_code}</span>
                                    <span style="font-size:11px;font-weight:700;background:${badgeSolidBg};color:#FFFFFF;padding:3px 10px;border-radius:5px;white-space:nowrap;">${statusText}</span>
                                </div>
                                <h4 style="font-size:14.5px;font-weight:800;color:#0F172A;line-height:1.35;margin:0 0 7px 0;font-family:'Outfit',system-ui,sans-serif;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    ${p.title}
                                </h4>
                                <p style="font-size:12px;color:#475569;line-height:1.45;margin:0 0 12px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    ${p.address}
                                </p>
                                <div style="border-top:1px solid #E2E8F0;padding-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                    <span style="font-size:11.5px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${officerSub}</span>
                                    <button type="button" onclick="openOperatorModal(${p.id})" style="background:none;border:none;padding:0;color:#2563EB;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
                                </div>
                            </div>
                        `;

                        marker.bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
                        bounds.push([lat, lng]);
                    }
                });

                if (bounds.length > 0) {
                    window.opMap.fitBounds(bounds, { padding: [30, 30] });
                }
            }
            operatorMapInitialized = true;
        } catch (e) {
            console.error('Error initializing Leaflet map:', e);
        }
    }

    // Live Auto-Update & Sound Alert untuk Peta Operator
    let lastKnownComplaintId = null;
    let liveSyncInterval = null;

    function startOperatorLiveSync() {
        if (liveSyncInterval) clearInterval(liveSyncInterval);

        if (window.operatorComplaintsList && window.operatorComplaintsList.length > 0) {
            lastKnownComplaintId = Math.max(...window.operatorComplaintsList.map(c => c.id || 0));
        }

        liveSyncInterval = setInterval(async () => {
            try {
                const res = await fetch('/api/v1/dashboard/live-check');
                if (!res.ok) return;
                const json = await res.json();
                const data = json.data;
                if (!data) return;

                if (lastKnownComplaintId !== null && data.latest_id && data.latest_id > lastKnownComplaintId) {
                    lastKnownComplaintId = data.latest_id;
                    playNotificationBeep();
                    showOperatorLiveToast(data.latest_code, data.latest_title);
                    refreshOperatorMapPoints();
                } else if (lastKnownComplaintId === null && data.latest_id) {
                    lastKnownComplaintId = data.latest_id;
                }
            } catch (_) {}
        }, 10000);
    }

    function playNotificationBeep() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.setValueAtTime(880.00, ctx.currentTime + 0.12);

            gain.gain.setValueAtTime(0.18, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start();
            osc.stop(ctx.currentTime + 0.35);
        } catch (_) {}
    }

    function showOperatorLiveToast(code, title) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-6 right-6 z-[999999] max-w-sm p-4 rounded-2xl bg-[#0F172A] text-white shadow-2xl border border-blue-500/40 flex items-start gap-3 animate-bounce';
        toast.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="bell-ring" class="w-4 h-4 text-white"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-mono font-bold text-blue-400">#${code || 'ADUAN'}</span>
                    <span class="text-[10px] text-slate-400">Baru Saja</span>
                </div>
                <p class="text-xs font-bold text-white truncate mt-0.5">${title || 'Aduan Baru Masuk dari Warga'}</p>
                <span class="text-[10px] text-emerald-400 font-medium block">Peta diperbarui otomatis</span>
            </div>
        `;
        document.body.appendChild(toast);
        if (window.lucide) lucide.createIcons({ root: toast });
        setTimeout(() => toast.remove(), 6000);
    }

    async function refreshOperatorMapPoints() {
        if (!window.opMap) return;
        try {
            const res = await fetch('/api/v1/dashboard/map');
            if (!res.ok) return;
            const json = await res.json();
            const newPoints = json.data || [];
            if (!Array.isArray(newPoints)) return;

            window.mapPoints = newPoints;
            window.operatorComplaintsList = newPoints;

            if (window.__roleMarkerLayers && window.__roleMarkerLayers['operator']) {
                window.__roleMarkerLayers['operator'].clearLayers();
            }

            // Re-render markers with new data
            newPoints.forEach(p => {
                const lat = parseFloat(p.latitude);
                const lng = parseFloat(p.longitude);
                if (!isNaN(lat) && !isNaN(lng)) {
                    let color = (p.status === 'COMPLETED' || p.status === 'CLOSED') ? '#10B981' : (p.status === 'DISPATCHED' ? '#2563EB' : '#F59E0B');
                    const pinIcon = L.divIcon({
                        className: 'custom-pin',
                        html: `<div style="background-color:${color};width:26px;height:26px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,0.35);"></div>`,
                        iconSize: [26, 26],
                        iconAnchor: [13, 13]
                    });
                    const m = L.marker([lat, lng], { icon: pinIcon });
                    if (window.__roleMarkerLayers && window.__roleMarkerLayers['operator']) {
                        window.__roleMarkerLayers['operator'].addLayer(m);
                    }
                }
            });

            if (window.__roleIsHeatmap && window.__roleIsHeatmap['operator']) {
                window.__roleIsHeatmap['operator'] = false;
                if (typeof toggleRoleHeatmap === 'function') {
                    toggleRoleHeatmap('operator');
                }
            }
        } catch (_) {}
    }

    // Auto-inisialisasi saat halaman pertama dibuka
    document.addEventListener('DOMContentLoaded', function() {
        const currentTab = '{{ $activeTab }}';
        window.currentActiveTab = currentTab;
        switchTab(currentTab);
        if (currentTab === 'regions-gis') {
            setTimeout(() => { initOperatorMap(); }, 150);
        }
        if (currentTab === 'monitoring') {
            setTimeout(() => { initExecutiveMonitoringCharts(); }, 150);
        }
        startOperatorLiveSync();
    });

    let _opCitizenPhotos = [];
    let _opCitizenPhotoIdx = 0;
    let _opOfficerPhotos = [];
    let _opOfficerPhotoIdx = 0;

    function updateOpCitizenPhotoView() {
        const img = document.getElementById('opModalCitizenPhoto');
        const prevBtn = document.getElementById('opPhotoPrevBtn');
        const nextBtn = document.getElementById('opPhotoNextBtn');
        const counter = document.getElementById('opPhotoCounter');
        const label = document.getElementById('opModalCitizenPhotoLabel');
        if (!_opCitizenPhotos.length) return;
        if (img) img.src = _opCitizenPhotos[_opCitizenPhotoIdx];
        if (label) label.innerText = 'Kondisi Dilaporkan';
        const multi = _opCitizenPhotos.length > 1;
        if (prevBtn) { prevBtn.classList.toggle('hidden', !multi); prevBtn.classList.toggle('inline-flex', multi); }
        if (nextBtn) { nextBtn.classList.toggle('hidden', !multi); nextBtn.classList.toggle('inline-flex', multi); }
        if (counter) {
            counter.classList.toggle('hidden', !multi);
            counter.innerText = `${_opCitizenPhotoIdx + 1}/${_opCitizenPhotos.length}`;
        }
    }

    function stepOpCitizenPhoto(delta) {
        if (_opCitizenPhotos.length <= 1) return;
        _opCitizenPhotoIdx = (_opCitizenPhotoIdx + delta + _opCitizenPhotos.length) % _opCitizenPhotos.length;
        updateOpCitizenPhotoView();
    }

    function updateOpOfficerPhotoView() {
        const img = document.getElementById('opModalOfficerPhoto');
        const prevBtn = document.getElementById('opOfficerPhotoPrevBtn');
        const nextBtn = document.getElementById('opOfficerPhotoNextBtn');
        const counter = document.getElementById('opOfficerPhotoCounter');
        if (!_opOfficerPhotos.length) return;
        if (img) img.src = _opOfficerPhotos[_opOfficerPhotoIdx];
        const multi = _opOfficerPhotos.length > 1;
        if (prevBtn) { prevBtn.classList.toggle('hidden', !multi); prevBtn.classList.toggle('inline-flex', multi); }
        if (nextBtn) { nextBtn.classList.toggle('hidden', !multi); nextBtn.classList.toggle('inline-flex', multi); }
        if (counter) {
            counter.classList.toggle('hidden', !multi);
            counter.innerText = `${_opOfficerPhotoIdx + 1}/${_opOfficerPhotos.length}`;
        }
    }

    function stepOpOfficerPhoto(delta) {
        if (_opOfficerPhotos.length <= 1) return;
        _opOfficerPhotoIdx = (_opOfficerPhotoIdx + delta + _opOfficerPhotos.length) % _opOfficerPhotos.length;
        updateOpOfficerPhotoView();
    }

    function renderOpModalProgress(status, createdAtLabel) {
        const timeline = document.getElementById('opModalTimeline');
        if (!timeline) return;
        const statusUpper = String(status || '').toUpperCase();
        const isRejected = statusUpper === 'REJECTED' || statusUpper === 'CANCELLED';
        const isCompleted = statusUpper === 'COMPLETED' || statusUpper === 'CLOSED';
        let activeStep = 1;
        if (isCompleted) activeStep = 4;
        else if (['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(statusUpper)) activeStep = 3;
        else if (['VERIFIED', 'DISPATCHED'].includes(statusUpper)) activeStep = 2;
        else if (isRejected) activeStep = 2;

        const fill = document.getElementById('opProgressFill');
        if (fill) {
            const pct = isCompleted ? 100 : (activeStep === 3 ? 66.6 : (activeStep === 2 ? 33.3 : 0));
            fill.style.width = pct + '%';
            fill.className = `h-full rounded-full transition-all duration-500 ${isRejected ? 'bg-[#C9483B]' : 'bg-[#3368A0]'}`;
        }

        const step1Sub = timeline.querySelector('[data-step="1"] .step-sub');
        if (step1Sub && createdAtLabel) {
            step1Sub.innerText = String(createdAtLabel).split(',')[0] || 'Tercatat';
        }
        const step4Label = timeline.querySelector('[data-step="4"] .step-label');
        const step4Sub = timeline.querySelector('[data-step="4"] .step-sub');
        if (step4Label) step4Label.innerText = isRejected ? (statusUpper === 'CANCELLED' ? 'Dibatalkan' : 'Ditolak') : 'Selesai Validasi';
        if (step4Sub) step4Sub.innerText = isRejected ? 'Tidak Diproses' : 'Uji Mutu';

        timeline.querySelectorAll('[data-step]').forEach(el => {
            const stepNum = parseInt(el.dataset.step, 10);
            const dot = el.querySelector('.step-dot');
            const label = el.querySelector('.step-label');
            const reached = stepNum <= activeStep;
            const isFinalDone = isCompleted && stepNum === 4;

            if (dot) {
                dot.className = 'step-dot w-3.5 h-3.5 rounded-full ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block ' + (
                    isRejected && stepNum === 2 ? 'bg-[#C9483B]' : (isFinalDone ? 'bg-[#047857]' : (reached ? 'bg-[#3368A0]' : 'bg-[#C8DFDB]'))
                );
            }
            if (label) {
                label.className = 'step-label block text-[13px] sm:text-[12.5px] leading-tight ' + (
                    isFinalDone ? 'font-bold text-[#047857]' : (reached ? 'font-bold text-[#183654]' : 'font-medium text-[#49637A]')
                );
            }
            const mConn = el.querySelector('[data-mobile-connector]');
            if (mConn) {
                mConn.className = 'sm:hidden w-[2.5px] flex-1 min-h-[22px] my-1 rounded-full ' + (
                    stepNum < activeStep ? (isRejected ? 'bg-[#C9483B]' : 'bg-[#3368A0]') : 'bg-[#E6E2D8]'
                );
            }
        });
    }

    function openOperatorModal(id) {
        const item = operatorComplaints.find(c => c.id === id);
        if (!item) return;

        document.getElementById('opModalCode').innerText = '#' + item.public_code;

        const typeBadge = document.getElementById('opModalTypeBadge');
        if (typeBadge) {
            typeBadge.innerText = item.damage_type === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik';
        }

        // Solid Status Pill 1:1 Landing Page Blue & Cream V2
        const statusBadge = document.getElementById('opModalStatusBadge');
        let statusLabel = item.status;
        let statusClass = 'bg-[#3368A0] text-white';

        if (item.status === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusClass = 'bg-[#C9483B] text-white';
        } else if (item.status === 'CANCELLED') {
            statusLabel = 'Dibatalkan';
            statusClass = 'bg-[#64748B] text-white';
        } else if (item.status === 'COMPLETED' || item.status === 'CLOSED') {
            statusLabel = 'Selesai';
            statusClass = 'bg-[#047857] text-white';
        } else if (item.status === 'WAITING_VERIFICATION') {
            statusLabel = 'Validasi';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'IN_PROGRESS') {
            statusLabel = 'Dikerjakan';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusClass = 'bg-[#3368A0] text-white';
        } else if (item.status === 'SUBMITTED') {
            statusLabel = 'Verifikasi';
            statusClass = 'bg-[#C9483B] text-white';
        } else if (item.status === 'REVISION_REQUIRED') {
            statusLabel = 'Revisi';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'VERIFIED') {
            statusLabel = 'Terverifikasi';
            statusClass = 'bg-[#3368A0] text-white';
        }

        statusBadge.innerText = statusLabel;
        statusBadge.className = `shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold leading-none whitespace-nowrap ${statusClass}`;
        document.getElementById('opModalCategoryBadge').innerText = item.category_name;
        document.getElementById('opModalDate').innerText = item.created_at_full;
        document.getElementById('opModalTitle').innerText = item.title;
        document.getElementById('opModalCoords').innerText = (item.latitude && item.longitude) ? `${item.latitude}, ${item.longitude}` : 'Tidak tercatat';
        document.getElementById('opModalDescription').innerText = item.description;

        // Ringkasan "Ditangani oleh" pada Warm Cream Info Block
        const handledByEl = document.getElementById('opModalHandledBy');
        if (handledByEl) {
            const deptShort = (item.department_name || 'Dinas PUPR').replace('Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)', 'Dinas PUPR');
            handledByEl.innerText = item.team_name ? `${item.team_name}, ${deptShort}` : `Menunggu Penugasan Regu, ${deptShort}`;
        }

        // Progres 4-Step
        renderOpModalProgress(item.status, item.created_at_full);

        // Uraian Wilayah Administrasi 4-Kotak
        function parseAdministrativeAddress(rawAddress) {
            let road = 'Jalan / Area Kerusakan';
            let village = 'Desa Wilayah';
            let district = 'Kecamatan Terkait';
            let regency = 'Kabupaten';
            if (!rawAddress) return { road, village, district, regency };
            const parts = rawAddress.split(',').map(s => s.trim());
            parts.forEach(p => {
                if (p.toLowerCase().startsWith('desa') || p.toLowerCase().startsWith('kel.')) village = p;
                else if (p.toLowerCase().startsWith('kec.')) district = p;
                else if (p.toLowerCase().startsWith('kab.')) regency = p;
                else if (!p.toLowerCase().includes('sulawesi') && !p.toLowerCase().includes('indonesia')) road = p;
            });
            return { road, village, district, regency };
        }
        const adm = parseAdministrativeAddress(item.address);
        const roadEl = document.getElementById('opModalRoad');
        const villageEl = document.getElementById('opModalVillage');
        const districtEl = document.getElementById('opModalDistrict');
        const regencyEl = document.getElementById('opModalRegency');
        if (roadEl) roadEl.innerText = adm.road;
        if (villageEl) villageEl.innerText = adm.village;
        if (districtEl) districtEl.innerText = adm.district;
        if (regencyEl) regencyEl.innerText = adm.regency;

        // Alamat Lengkap & Titik GPS Bersih
        const fullAddressEl = document.getElementById('opModalFullAddress');
        if (fullAddressEl) fullAddressEl.innerText = item.address || 'Alamat lokasi tidak tersedia';

        // Identitas Pelapor & Nomor Telepon
        const citizenNameEl = document.getElementById('opModalCitizenName');
        const citizenPhoneEl = document.getElementById('opModalCitizenPhone');
        const anonBadge = document.getElementById('opModalAnonymousBadge');
        if (citizenNameEl) citizenNameEl.innerText = item.citizen_name || 'Warga Terdaftar';
        if (citizenPhoneEl) {
            citizenPhoneEl.innerText = item.citizen_phone || '-';
            if (item.citizen_phone && item.citizen_phone !== '-') {
                citizenPhoneEl.href = 'tel:' + item.citizen_phone;
            } else {
                citizenPhoneEl.removeAttribute('href');
            }
        }
        if (anonBadge) {
            if (item.is_anonymous) anonBadge.classList.remove('hidden');
            else anonBadge.classList.add('hidden');
        }

        // Regu Penanganan Lapangan (Sesuai Permintaan: Menampilkan Regu, Ketua Regu, & Nomor HP)
        const officerCard = document.getElementById('opModalOfficerCard');
        const teamNameEl = document.getElementById('opModalTeamName');
        const officerDeptEl = document.getElementById('opModalOfficerDept');
        const teamLeaderEl = document.getElementById('opModalTeamLeader');
        const teamPhoneLink = document.getElementById('opModalTeamPhone');
        const teamPhoneText = document.getElementById('opModalTeamPhoneText');

        if (officerCard) {
            const isHandled = ['IN_PROGRESS', 'DISPATCHED', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);
            const hasDisposition = item.team_name || item.officer_name || item.department_name || item.instruction;
            if (isHandled && hasDisposition) {
                officerCard.classList.remove('hidden');

                // Tampilkan Nama Regu & Dinas
                const teamDisplayName = item.team_name 
                    ? (item.team_code ? `[${item.team_code}] ${item.team_name}` : item.team_name)
                    : (item.officer_name ? `Regu Petugas (${item.officer_name})` : 'Klaim Mandiri (Terbuka)');

                if (teamNameEl) teamNameEl.innerText = teamDisplayName;
                if (officerDeptEl) officerDeptEl.innerText = item.department_name || 'Dinas Terkait (PUPR / PRKP)';

                // Ketua Regu & Nomor Telepon (hanya tampil setelah diambil/dikerjakan)
                const showOfficerIdentity = ['IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);
                const leaderName = item.team_leader_name || item.officer_name || 'Pengawas Lapangan';
                const leaderPhone = item.team_leader_phone || item.officer_phone || '-';

                if (teamLeaderEl) {
                    teamLeaderEl.innerText = showOfficerIdentity ? leaderName : 'Menunggu Konfirmasi Regu';
                }

                if (teamPhoneLink && teamPhoneText) {
                    if (showOfficerIdentity && leaderPhone && leaderPhone !== '-') {
                        teamPhoneText.innerText = leaderPhone;
                        teamPhoneLink.href = 'tel:' + leaderPhone;
                        teamPhoneLink.classList.remove('hidden');
                    } else {
                        teamPhoneText.innerText = '-';
                        teamPhoneLink.removeAttribute('href');
                        if (!showOfficerIdentity) {
                            teamPhoneLink.classList.add('hidden');
                        } else {
                            teamPhoneLink.classList.remove('hidden');
                        }
                    }
                }

                // Legacy fallback elements
                const officerNameEl = document.getElementById('opModalOfficerName');
                if (officerNameEl) officerNameEl.innerText = leaderName;
                const officerPhoneEl = document.getElementById('opModalOfficerPhone');
                if (officerPhoneEl) officerPhoneEl.innerText = leaderPhone;

                const deadlineBox = document.getElementById('opModalDeadlineBox');
                if (deadlineBox) {
                    if (item.deadline) {
                        deadlineBox.classList.remove('hidden');
                        document.getElementById('opModalOfficerDeadline').innerText = item.deadline;
                    } else {
                        deadlineBox.classList.add('hidden');
                    }
                }
                const instructionRow = document.getElementById('opModalInstructionRow');
                if (instructionRow) {
                    if (item.instruction) {
                        instructionRow.classList.remove('hidden');
                        document.getElementById('opModalOfficerInstruction').innerText = item.instruction;
                    } else {
                        instructionRow.classList.add('hidden');
                    }
                }
            } else {
                officerCard.classList.add('hidden');
            }
        }

        // 1. Foto Kondisi Dilaporkan (Kiri — Carousel Panah Dalam Kotak)
        const citizenPhotoSection = document.getElementById('opModalCitizenPhotoSection');
        _opCitizenPhotos = item.citizen_photos && item.citizen_photos.length > 0
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);
        _opCitizenPhotoIdx = 0;

        if (_opCitizenPhotos.length > 0) {
            updateOpCitizenPhotoView();
            if (citizenPhotoSection) citizenPhotoSection.classList.remove('hidden');
        } else {
            if (citizenPhotoSection) citizenPhotoSection.classList.add('hidden');
        }

        // 2. Foto Hasil Perbaikan (Kanan — Ukuran 1:1 Sama + Carousel Panah Dalam Kotak)
        const officerPhotoSection = document.getElementById('opModalOfficerPhotoSection');
        const officerPhotoImg = document.getElementById('opModalOfficerPhoto');
        const officerPlaceholder = document.getElementById('opModalOfficerPlaceholder');
        const opBox = document.getElementById('opModalOfficerBox');
        const opPill = document.getElementById('opModalOfficerPill');
        const opPrev = document.getElementById('opOfficerPhotoPrevBtn');
        const opNext = document.getElementById('opOfficerPhotoNextBtn');
        const opCnt = document.getElementById('opOfficerPhotoCounter');

        _opOfficerPhotos = item.officer_photos && item.officer_photos.length > 0
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : []);
        _opOfficerPhotoIdx = Math.max(0, _opOfficerPhotos.length - 1);

        if (officerPhotoSection) officerPhotoSection.classList.remove('hidden');
        if (_opOfficerPhotos.length > 0) {
            if (officerPhotoImg) officerPhotoImg.classList.remove('hidden');
            if (officerPlaceholder) officerPlaceholder.classList.add('hidden');
            if (opBox) opBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#183654] relative flex items-center justify-center group';
            if (opPill) {
                opPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                opPill.innerHTML = '<span>&#10003;</span><span id="opModalOfficerPhotoLabel">Hasil Perbaikan</span>';
            }
            updateOpOfficerPhotoView();
        } else {
            if (officerPhotoImg) officerPhotoImg.classList.add('hidden');
            if (officerPlaceholder) officerPlaceholder.classList.remove('hidden');
            if (opPrev) { opPrev.classList.add('hidden'); opPrev.classList.remove('inline-flex'); }
            if (opNext) { opNext.classList.add('hidden'); opNext.classList.remove('inline-flex'); }
            if (opCnt) opCnt.classList.add('hidden');

            const statusUpper = String(item.status || '').toUpperCase();

            if (statusUpper === 'CANCELLED') {
                if (opBox) opBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group';
                if (officerPlaceholder) {
                    officerPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    officerPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#64748B]"></i><span id="opModalOfficerPlaceholderText" class="text-xs font-bold text-[#183654] leading-tight">Laporan Dibatalkan</span>';
                }
                if (opPill) {
                    opPill.className = 'absolute bottom-3 left-3 bg-[#64748B] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] pointer-events-none';
                    opPill.innerHTML = '<span id="opModalOfficerPhotoLabel">Laporan Dibatalkan</span>';
                }
            } else if (statusUpper === 'REJECTED') {
                if (opBox) opBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#FEF2F2] relative flex items-center justify-center group';
                if (officerPlaceholder) {
                    officerPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#FEF2F2] text-[#C9483B]';
                    officerPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#C9483B]"></i><span id="opModalOfficerPlaceholderText" class="text-xs font-bold text-[#991B1B] leading-tight">Laporan Ditolak</span>';
                }
                if (opPill) {
                    opPill.className = 'absolute bottom-3 left-3 bg-[#C9483B] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] pointer-events-none';
                    opPill.innerHTML = '<span id="opModalOfficerPhotoLabel">Laporan Ditolak</span>';
                }
            } else {
                if (opBox) opBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group';
                if (officerPlaceholder) {
                    officerPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    officerPlaceholder.innerHTML = '<i data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i><span id="opModalOfficerPlaceholderText" class="text-xs font-bold text-[#183654] leading-tight">Menunggu Dokumentasi Perbaikan</span>';
                }
                if (opPill) {
                    opPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                    opPill.innerHTML = '<span>&#10003;</span><span id="opModalOfficerPhotoLabel">Hasil Perbaikan</span>';
                }
            }
        }
        if (window.lucide) window.lucide.createIcons();

        // Ruas Panjang Box
        const majorBox = document.getElementById('opModalMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                // Sembunyikan badge panjang di pojok kanan judul
                const rlBadge = document.getElementById('opModalRoadLengthBadge');
                if (rlBadge) rlBadge.classList.add('hidden');
                // Bersihkan road_length dari satuan duplikat lalu tampilkan
                const rlClean = (item.road_length || '').toString().replace(/\s*(meter|m)\s*$/i, '').trim();
                const rlEl = document.getElementById('opModalRoadLength');
                if (rlEl) {
                    rlEl.innerText = rlClean ? rlClean + ' Meter' : '\u2265 500 Meter';
                    const rlRow = rlEl.closest('div.p-2');
                    if (rlRow) rlRow.classList.remove('hidden');
                }
                document.getElementById('opModalRoadCondition').innerText = item.road_condition || 'Jalan Tanah / Rusak';
                document.getElementById('opModalStartCoords').innerText = `${item.latitude}, ${item.longitude}`;
                document.getElementById('opModalEndCoords').innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // Hasil Pemeriksaan AI (berdasarkan hasil triase AI & standar SDI PUPR)
        const aiBox = document.getElementById('opModalAiBox');
        if (aiBox) {
            aiBox.classList.remove('hidden');
            const sevRaw = Number(item.severity_level || 0);
            const sevStr = String(item.severity_text || '').toUpperCase();
            let sdiLevel = 1;
            if (sevRaw >= 3 || sevStr.includes('BERAT') || sevStr.includes('PARAH')) sdiLevel = 3;
            else if (sevRaw === 2 || sevStr.includes('SEDANG')) sdiLevel = 2;
            else sdiLevel = 1;

            const bentukLabel = item.damage_type === 'major' ? 'Ruas Panjang' : 'Kerusakan Titik';
            const kategoriKerusakan = sdiLevel === 3
                ? `Rusak Berat (${bentukLabel})`
                : (sdiLevel === 2 ? `Rusak Sedang (${bentukLabel})` : `Rusak Ringan (${bentukLabel})`);
            const prioritasSdi = sdiLevel === 3
                ? 'Prioritas Tinggi (SDI > 150)'
                : (sdiLevel === 2 ? 'Prioritas Sedang (SDI 100-150)' : 'Prioritas Rendah (SDI 50-100)');

            document.getElementById('opModalAiType').innerText = kategoriKerusakan;
            document.getElementById('opModalAiPriority').innerText = prioritasSdi;
        }

        window.currentDetailComplaintId = id;

        const modal = document.getElementById('operatorDetailModal');
        const scrollBox = modal.querySelector('.overflow-y-auto');
        if (scrollBox) scrollBox.scrollTop = 0;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        if (window.lucide) {
            lucide.createIcons({ root: modal });
        }
    }

    function closeOperatorModal() {
        const modal = document.getElementById('operatorDetailModal');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    // ==========================================
    // LOGIKA MODAL DISPOSISI & PENUGASAN PETUGAS
    // ==========================================
    let currentDispatchComplaintId = null;

    function updateDispatchActionLabel() {
        const sel = document.getElementById('dispatchAuthoritySelect');
        const btn = document.getElementById('dispatchSubmitBtn');
        if (!sel || !btn) return;
        const teruskan = sel.value !== 'KABUPATEN';
        btn.querySelectorAll('span').forEach(sp => {
            sp.innerText = teruskan ? 'Teruskan' : (sp.classList.contains('sm:hidden') ? 'Verifikasi' : 'Konfirmasi & Verifikasi');
        });
        btn.classList.toggle('bg-amber-600', teruskan);
        btn.classList.toggle('hover:bg-amber-700', teruskan);
        btn.classList.toggle('bg-[#2563EB]', !teruskan);
        btn.classList.toggle('hover:bg-[#1D4ED8]', !teruskan);
    }

    function openDispatchModal(id) {
        const item = operatorComplaints.find(c => c.id === id);
        if (!item) return;

        const authSel = document.getElementById('dispatchAuthoritySelect');
        if (authSel) {
            authSel.value = (item.authority && ['KABUPATEN', 'PROVINSI', 'NASIONAL', 'DESA'].includes(item.authority)) ? item.authority : 'KABUPATEN';
            updateDispatchActionLabel();
        }

        currentDispatchComplaintId = id;
        
        // 1. Set action form URL
        const form = document.getElementById('dispatchForm');
        if (form) {
            form.action = `/operator/complaints/${id}/verify-dispatch`;
        }

        // 2. Set Kode & Badges
        const codeEl = document.getElementById('dispatchModalCode');
        if (codeEl) codeEl.innerText = '#' + item.public_code;

        const typeBadge = document.getElementById('dispatchModalTypeBadge');
        if (typeBadge) {
            typeBadge.className = 'shrink-0 px-2.5 py-1 rounded-md text-xs font-semibold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1.5 whitespace-nowrap';
            typeBadge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-red-600 shrink-0"></span><span>${item.damage_type === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik'}</span>`;
        }

        const catBadge = document.getElementById('dispatchModalCategoryBadge');
        if (catBadge) catBadge.innerText = item.category_name || 'Infrastruktur';

        // 3. Set Info Ringkasan Aduan
        const titleEl = document.getElementById('dispatchModalTitle');
        if (titleEl) titleEl.innerText = item.title;

        const addrEl = document.getElementById('dispatchModalAddress');
        if (addrEl) addrEl.innerText = item.address;

        const citizenEl = document.getElementById('dispatchModalCitizen');
        if (citizenEl) {
            const phone = item.citizen_phone && item.citizen_phone !== '-' ? ` • ${item.citizen_phone}` : '';
            citizenEl.innerText = (item.citizen_name || 'Warga Terdaftar') + phone;
        }

        // 4. Foto Ringkasan
        const photoEl = document.getElementById('dispatchModalPhoto');
        const noPhotoEl = document.getElementById('dispatchModalNoPhoto');
        if (item.photo_url) {
            if (photoEl) {
                photoEl.src = item.photo_url;
                photoEl.classList.remove('hidden');
            }
            if (noPhotoEl) noPhotoEl.classList.add('hidden');
        } else {
            if (photoEl) photoEl.classList.add('hidden');
            if (noPhotoEl) noPhotoEl.classList.remove('hidden');
        }

        // 5. Reset Radio Batas Waktu & Preview Tanggal Target
        const defaultRadio = document.querySelector('input[name="deadline_days"][value="3"]');
        if (defaultRadio) {
            defaultRadio.checked = true;
        }
        updateDispatchSlaPreview(3, '3 Hari');

        // 6. Reset Template Instruksi
        const instructionInput = document.getElementById('dispatchInstructionInput');
        const templateSelect = document.getElementById('dispatchTemplateSelect');
        if (instructionInput) {
            instructionInput.value = 'Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis';
        }
        if (templateSelect) {
            templateSelect.selectedIndex = 0;
        }


        // 8. Buka Modal
        const modal = document.getElementById('dispatchModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (window.lucide) {
                lucide.createIcons({ root: modal });
            }
        }
    }

    function closeDispatchModal() {
        const modal = document.getElementById('dispatchModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }


    // Kalkulasi Live Tanggal Target Selesai (SLA)
    function updateDispatchSlaPreview(days, label) {
        const previewEl = document.getElementById('dispatchDeadlinePreview');
        if (!previewEl) return;
        
        const targetDate = new Date();
        targetDate.setDate(targetDate.getDate() + parseInt(days));
        
        const options = { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' };
        const dateStr = targetDate.toLocaleDateString('id-ID', options);
        
        previewEl.innerText = `Target Selesai: ${dateStr} (${label})`;
    }

    // Terapkan Template Cepat ke Textarea Instruksi
    function applyDispatchTemplate(templateText) {
        const instructionInput = document.getElementById('dispatchInstructionInput');
        if (instructionInput && templateText) {
            instructionInput.value = templateText;
            instructionInput.focus();
        }
    }

    // Navigasi Antar-Modal
    function openOperatorModalFromDispatch() {
        if (currentDispatchComplaintId) {
            closeDispatchModal();
            openOperatorModal(currentDispatchComplaintId);
        }
    }

    function openDispatchModalFromDetail() {
        if (window.currentDetailComplaintId) {
            closeOperatorModal();
            openDispatchModal(window.currentDetailComplaintId);
        }
    }

    function rejectFromDetailModal() {
        if (window.currentDetailComplaintId) {
            const item = operatorComplaints.find(c => c.id === window.currentDetailComplaintId);
            if (item) {
                closeOperatorModal();
                confirmRejectComplaint(item.id, item.public_code);
            }
        }
    }

    function rejectFromDispatchModal() {
        if (currentDispatchComplaintId) {
            const item = operatorComplaints.find(c => c.id === currentDispatchComplaintId);
            if (item) {
                closeDispatchModal();
                confirmRejectComplaint(item.id, item.public_code);
            }
        }
    }

    // ==========================================
    // LOGIKA MODAL TEMPATKAN / UBAH PENUGASAN REGU (TAB DITUGASKAN)
    // ==========================================
    function openAssignTeamModal(complaintId, publicCode, title, currentTeamId, currentInstruction) {
        const modal = document.getElementById('operatorAssignTeamModal');
        const form = document.getElementById('assignTeamForm');
        const codeEl = document.getElementById('assignTeamCode');
        const titleEl = document.getElementById('assignTeamTitle');
        const selectEl = document.getElementById('assignTeamSelect');
        const instrEl = document.getElementById('assignTeamInstruction');

        if (form) form.action = `/operator/complaints/${complaintId}/assign-team`;
        if (codeEl) codeEl.innerText = '#' + publicCode;
        if (titleEl) titleEl.innerText = title || '-';
        if (selectEl) selectEl.value = currentTeamId || '';
        if (instrEl) instrEl.value = currentInstruction || 'Lakukan perbaikan fisik infrastruktur di lokasi sesuai SOP teknis.';

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            if (window.lucide) lucide.createIcons({ root: modal });
        }
    }

    function closeAssignTeamModal() {
        const modal = document.getElementById('operatorAssignTeamModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    // Tutup modal jika klik di luar area dialog atau tombol Escape
    window.addEventListener('click', function(e) {
        const modal = document.getElementById('operatorDetailModal');
        if (e.target === modal) {
            closeOperatorModal();
        }
        const dispatchModal = document.getElementById('dispatchModal');
        if (e.target === dispatchModal) {
            closeDispatchModal();
        }
        const assignModal = document.getElementById('operatorAssignTeamModal');
        if (e.target === assignModal) {
            closeAssignTeamModal();
        }
        const rejectModal = document.getElementById('rejectConfirmModal');
        if (e.target === rejectModal) {
            closeRejectModal();
        }
        const revisionModal = document.getElementById('revisionConfirmModal');
        if (e.target === revisionModal) {
            closeRevisionModal();
        }
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeOperatorModal();
            closeDispatchModal();
            closeAssignTeamModal();
            closeRejectModal();
            closeRevisionModal();
        }
    });

    // Filter Kategori & Pencarian Real-time untuk Semua Tab (Verifikasi, Dikerjakan, Arsip)
    function setOperatorLayout(mode) {
        const tabs = ['verify', 'ready', 'dispatched', 'inprogress', 'validation', 'archive'];
        tabs.forEach(tab => {
            const tableWrap = document.getElementById(`operatorTableWrap-${tab}`);
            const cardsEl = document.getElementById(`${tab}CardsContainer`);
            if (tableWrap) tableWrap.classList.toggle('hidden', mode !== 'list');
            if (cardsEl) cardsEl.classList.toggle('hidden', mode !== 'grid');
        });
        const listBtn = document.getElementById('opLayoutBtn-list');
        const gridBtn = document.getElementById('opLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-2.5 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'list' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
            gridBtn.className = `px-2.5 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'grid' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
        }
    }

    const operatorPaginationState = { page: 1, size: 10 };

    function changeOperatorPageSize(size) {
        operatorPaginationState.size = parseInt(size, 10) || 10;
        operatorPaginationState.page = 1;
        applyFilters(false);
    }

    function goOperatorPage(page) {
        operatorPaginationState.page = page;
        applyFilters(false);
    }

    function renderOperatorPagination(matchedCards, matchedRows = []) {
        const total = Math.max(matchedCards.length, matchedRows.length);
        const size = operatorPaginationState.size;
        const totalPages = Math.max(1, Math.ceil(total / size));
        if (operatorPaginationState.page > totalPages) operatorPaginationState.page = totalPages;
        if (operatorPaginationState.page < 1) operatorPaginationState.page = 1;

        const startIdx = (operatorPaginationState.page - 1) * size;
        const endIdx = Math.min(startIdx + size, total);

        matchedCards.forEach((card, idx) => {
            card.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });
        matchedRows.forEach((row, idx) => {
            row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });

        const infoEl = document.getElementById('operatorPageInfo');
        if (infoEl) {
            infoEl.innerHTML = total === 0
                ? '<span class="hidden sm:inline">Menampilkan </span>0 dari 0 laporan'
                : `<span class="hidden sm:inline">Menampilkan </span>${startIdx + 1}–${endIdx} dari ${total} laporan`;
        }

        const controlsEl = document.getElementById('operatorPageControls');
        if (!controlsEl) return;
        if (total === 0) {
            controlsEl.innerHTML = '';
            return;
        }

        const btnBase = 'px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer';
        const btnIdle = `${btnBase} bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-slate-100`;
        const btnActive = `${btnBase} bg-[#2563EB] border-[#2563EB] text-white`;
        const btnDisabled = 'px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-slate-100 text-slate-400 text-xs font-semibold cursor-not-allowed';

        let html = operatorPaginationState.page > 1
            ? `<button type="button" class="${btnIdle}" onclick="goOperatorPage(${operatorPaginationState.page - 1})">Sebelumnya</button>`
            : `<button type="button" class="${btnDisabled}" disabled>Sebelumnya</button>`;

        for (let p = 1; p <= totalPages; p++) {
            if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - operatorPaginationState.page) > 1) {
                if (p === 3 || p === totalPages - 2) html += `<span class="px-1.5 text-[#475569]">…</span>`;
                continue;
            }
            html += `<button type="button" class="${p === operatorPaginationState.page ? btnActive : btnIdle}" onclick="goOperatorPage(${p})">${p}</button>`;
        }

        html += operatorPaginationState.page < totalPages
            ? `<button type="button" class="${btnIdle}" onclick="goOperatorPage(${operatorPaginationState.page + 1})">Berikutnya</button>`
            : `<button type="button" class="${btnDisabled}" disabled>Berikutnya</button>`;

        controlsEl.innerHTML = html;
    }

    function applyFilters(resetPage = true) {
        if (resetPage) operatorPaginationState.page = 1;
        const searchInput = document.getElementById('filterSearchInput');
        const categorySelect = document.getElementById('filterCategorySelect');
        const damageTypeSelect = document.getElementById('filterDamageTypeSelect');
        if (!searchInput || !categorySelect) return;

        const query = searchInput.value.toLowerCase().trim();
        const catId = categorySelect.value;
        const damageTypeVal = damageTypeSelect ? damageTypeSelect.value : 'ALL';
        const currentTab = window.currentActiveTab || '{{ $activeTab }}';

        const archiveStatusSelect = document.getElementById('filterArchiveStatusSelect');
        const archiveStatusVal = archiveStatusSelect ? archiveStatusSelect.value : 'ALL';

        const resetBtn = document.getElementById('operatorResetBtn');
        if (resetBtn) {
            const hasActiveFilter = (query !== '' || catId !== 'ALL' || damageTypeVal !== 'ALL' || (currentTab === 'archive' && archiveStatusVal !== 'ALL'));
            resetBtn.classList.toggle('hidden', !hasActiveFilter);
        }

        let selector = '.complaint-verify-card';
        let rowSelector = '.operator-verify-row';
        if (currentTab === 'dispatched') {
            selector = '.complaint-dispatched-card';
            rowSelector = '.operator-dispatched-row';
        } else if (currentTab === 'ready') {
            selector = '.complaint-ready-card';
            rowSelector = '.operator-ready-row';
        } else if (currentTab === 'inprogress') {
            selector = '.complaint-inprogress-card';
            rowSelector = '.operator-inprogress-row';
        } else if (currentTab === 'validation') {
            selector = '.complaint-validation-card';
            rowSelector = '.operator-validation-row';
        } else if (currentTab === 'archive') {
            selector = '.complaint-archive-card';
            rowSelector = '.operator-archive-row';
        }

        const cards = document.querySelectorAll(selector);
        const rows = document.querySelectorAll(rowSelector);
        const matchedCards = [];
        const matchedRows = [];

        const matchesItem = (el) => {
            const itemCat = el.getAttribute('data-category');
            const itemDamageType = el.getAttribute('data-damage-type') || 'minor';
            const itemSearch = el.getAttribute('data-search') || '';
            const itemStatus = el.getAttribute('data-status') || '';

            const matchCat = (catId === 'ALL' || itemCat === catId);
            const matchDamageType = (damageTypeVal === 'ALL' || itemDamageType === damageTypeVal);
            const matchQuery = (!query || itemSearch.includes(query));

            let matchStatus = true;
            if (currentTab === 'archive' && archiveStatusVal !== 'ALL') {
                if (archiveStatusVal === 'COMPLETED') {
                    matchStatus = (itemStatus === 'COMPLETED' || itemStatus === 'CLOSED');
                } else {
                    matchStatus = (itemStatus === archiveStatusVal);
                }
            }
            return matchCat && matchDamageType && matchQuery && matchStatus;
        };

        cards.forEach(card => {
            if (matchesItem(card)) {
                card.classList.remove('hidden');
                matchedCards.push(card);
            } else {
                card.classList.add('hidden');
                card.style.display = 'none';
            }
        });

        rows.forEach(row => {
            if (matchesItem(row)) {
                row.classList.remove('hidden');
                matchedRows.push(row);
            } else {
                row.classList.add('hidden');
                row.style.display = 'none';
            }
        });

        const visibleCount = Math.max(matchedCards.length, matchedRows.length);
        const countBadge = document.getElementById('filterCountBadge');
        if (countBadge) {
            countBadge.innerText = `${visibleCount} Laporan`;
        }

        // Update notifikasi filter kosong sesuai tab aktif
        const allTabs = ['verify', 'ready', 'dispatched', 'inprogress', 'validation', 'archive'];
        allTabs.forEach(tab => {
            const noticeId = tab === 'verify' ? 'emptyFilterNotice' : `emptyFilterNotice-${tab}`;
            const el = document.getElementById(noticeId);
            if (el) {
                if (tab === currentTab && visibleCount === 0 && (cards.length > 0 || rows.length > 0)) {
                    el.classList.remove('hidden');
                } else {
                    el.classList.add('hidden');
                }
            }
        });

        renderOperatorPagination(matchedCards, matchedRows);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (window.innerWidth < 768) {
            setOperatorLayout('grid');
        }
        applyFilters(true);
    });

    function resetFilters() {
        const searchInput = document.getElementById('filterSearchInput');
        const catSelect = document.getElementById('filterCategorySelect');
        const damageTypeSelect = document.getElementById('filterDamageTypeSelect');
        const archiveSelect = document.getElementById('filterArchiveStatusSelect');

        if (searchInput) searchInput.value = '';
        if (catSelect) catSelect.value = 'ALL';
        if (damageTypeSelect) damageTypeSelect.value = 'ALL';
        if (archiveSelect) archiveSelect.value = 'ALL';

        applyFilters();
    }

    // Modal Konfirmasi Tolak Laporan (Elegan, Cepat & Tanpa Lag)
    let currentRejectId = null;

    function confirmRejectComplaint(id, code) {
        currentRejectId = id;
        const codeEl = document.getElementById('rejectModalCode');
        if (codeEl) codeEl.innerText = '#' + code;
        const reasonInput = document.getElementById('rejectModalReasonInput');
        if (reasonInput) reasonInput.value = 'Laporan tidak memenuhi kriteria kelayakan atau bukti lapangan tidak sesuai.';

        const modal = document.getElementById('rejectConfirmModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (window.lucide) lucide.createIcons({ root: modal });
        }
    }

    function closeRejectModal() {
        const modal = document.getElementById('rejectConfirmModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
        currentRejectId = null;
    }

    function executeRejectComplaint() {
        if (!currentRejectId) return;
        const form = document.getElementById('quickRejectForm');
        const reasonInput = document.getElementById('rejectModalReasonInput');
        if (form) {
            form.action = `/operator/complaints/${currentRejectId}/reject`;
            const hiddenReason = form.querySelector('input[name="reason"]');
            if (hiddenReason && reasonInput) {
                hiddenReason.value = reasonInput.value;
            }
            form.submit();
        }
    }

    // Modal Konfirmasi Minta Revisi Pengawas Lapangan
    let currentRevisionForm = null;

    function openRevisionModal(formElement, code) {
        currentRevisionForm = formElement;
        const codeEl = document.getElementById('revisionModalCode');
        if (codeEl) codeEl.innerText = '#' + code;
        const notesInput = document.getElementById('revisionModalNotesInput');
        if (notesInput) notesInput.value = 'Pekerjaan fisik belum rata dan perlu perapihan ulang di lokasi.';

        const modal = document.getElementById('revisionConfirmModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (window.lucide) lucide.createIcons({ root: modal });
        }
    }

    function closeRevisionModal() {
        const modal = document.getElementById('revisionConfirmModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
        currentRevisionForm = null;
    }

    function executeRevision() {
        if (!currentRevisionForm) return;
        const notesInput = document.getElementById('revisionModalNotesInput');
        const hiddenNotes = currentRevisionForm.querySelector('input[name="notes"]');
        if (hiddenNotes && notesInput) {
            hiddenNotes.value = notesInput.value;
        }
        currentRevisionForm.submit();
    }
</script>

{{-- Inklusi Script JS Monitoring Eksekutif & Pelaporan Resmi --}}
@include('partials.executive_monitoring_reporting_js')

{{-- Lapisan jaringan jalan OSM (klasifikasi kewenangan perkiraan) --}}
@include('partials.roads_layer_js')
@endsection
