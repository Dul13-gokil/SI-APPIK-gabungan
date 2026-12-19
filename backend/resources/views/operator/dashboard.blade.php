@extends('layouts.app')

@section('title', 'Pusat Kendali Operator - Pengaduan Infrastruktur')
@section('header_title', 'Pusat Kendali Operator')
@section('header_badge'){{ match($activeTab ?? 'ready') {
    'ready' => 'Penugasan (Verifikasi Otomatis AI)',
    'verify' => 'Verifikasi & Telaah Aduan Masuk',
    'dispatched' => 'Monitoring Penugasan Regu Lapangan',
    'inprogress' => 'Pemantauan Pengerjaan Fisik Lapangan',
    'validation' => 'Uji Mutu & Verifikasi Hasil Perbaikan',
    'archive' => 'Riwayat Aduan Selesai & Ditolak',
    'regions-gis' => 'Peta Wilayah GIS',
    'monitoring' => 'Laporan Kinerja',
    default => 'Penugasan (Verifikasi Otomatis AI)',
} }}@endsection

@section('content')

<div class="py-5 space-y-5">

    @php
        $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';

        $tabMetaPhp = [
            'verify' => [
                'title' => 'Antrean Verifikasi',
                'badge' => 'Verifikasi & Telaah Aduan Masuk',
                'count' => $pendingVerification->count(),
            ],
            'dispatched' => [
                'title' => 'Daftar Aduan Ditugaskan',
                'badge' => 'Monitoring Penugasan Regu Lapangan',
                'count' => $dispatched->count(),
            ],
            'ready' => [
                'title' => 'Daftar Penugasan',
                'badge' => 'Penugasan (Verifikasi Otomatis AI)',
                'count' => $readyToDispatch->count(),
            ],
            'inprogress' => [
                'title' => 'Daftar Aduan Diproses',
                'badge' => 'Pemantauan Pengerjaan Fisik Lapangan',
                'count' => $inProgress->count(),
            ],
            'validation' => [
                'title' => 'Daftar Menunggu Validasi',
                'badge' => 'Uji Mutu & Verifikasi Hasil Perbaikan',
                'count' => $waitingValidation->count(),
            ],
            'archive' => [
                'title' => 'Daftar Arsip Aduan',
                'badge' => 'Riwayat Aduan Selesai & Ditolak',
                'count' => $completed->count(),
            ],
            'regions-gis' => [
                'title' => 'Peta Wilayah GIS',
                'badge' => 'Peta Wilayah GIS',
                'count' => 0,
            ],
            'monitoring' => [
                'title' => 'Laporan Kinerja',
                'badge' => 'Laporan Kinerja',
                'count' => 0,
            ],
        ];
        $currentTabMeta = $tabMetaPhp[$activeTab] ?? reset($tabMetaPhp);
    @endphp

    @if(!empty($aiDegraded))
        <div class="rounded-[14px] bg-[#FEF2F2] shadow-[0_4px_16px_rgba(153,27,27,0.08)] px-4 py-3.5 flex items-start gap-3">
            <i data-lucide="triangle-alert" class="w-4 h-4 text-[#DC2626] shrink-0 mt-0.5"></i>
            <div class="text-[12px] text-[#991B1B] leading-relaxed">
                <b>Klasifikasi AI sedang bermasalah.</b>
                Percobaan terakhir gagal pada {{ $aiFailureAt }}.
                Laporan baru tetap masuk sebagai &quot;Menunggu&quot; tanpa penilaian AI otomatis,
                sehingga perlu diverifikasi manual sampai layanan AI pulih.
            </div>
        </div>
    @endif

    <!-- Ringkasan Statistik Utama 6 KPI Cards -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    <!-- Wadah Kartu Terpadu Operator (1:1 Super Admin Daftar Aduan) -->
    <div id="operatorUnifiedCard" class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-5 {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
    <!-- Filter Bar 1 Baris Rapi (1:1 Super Admin) -->
    <div id="operatorFilterBar" class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
        <div class="flex items-center gap-2.5 shrink-0">
            <h3 id="operatorUnifiedTitle" class="font-outfit font-bold text-[18px] text-[#0F172A] tracking-[-0.015em]">
                {{ $currentTabMeta['title'] }}
            </h3>
            <span id="operatorSectionCountPill" class="px-3 py-1 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11.5px] font-semibold">
                {{ $currentTabMeta['count'] ?? 0 }} Aduan
            </span>
        </div>

        <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-1 min-w-0 xl:justify-end">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-[180px] xl:max-w-[230px]">
                <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" id="filterSearchInput" placeholder="Cari kode, judul, pelapor..."
                    class="w-full h-[38px] pl-10 pr-4 text-[12.5px] text-[#0F172A] placeholder:text-[#94A3B8] rounded-full border-0 bg-[#F1F5F9] focus:bg-[#EEF3FA] focus:outline-none transition-colors"
                    oninput="applyFilters()">
            </div>

            <select id="filterCategorySelect" onchange="applyFilters()"
                class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors shrink-0 cursor-pointer">
                <option value="ALL">Kategori: Semua</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>

            <select id="filterDamageTypeSelect" onchange="applyFilters()"
                class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors shrink-0 cursor-pointer">
                <option value="ALL">Tipe: Semua</option>
                <option value="minor">Titik</option>
                <option value="major">Ruas</option>
            </select>

            <!-- Dropdown Status Khusus Tab Arsip (Selesai vs Ditolak) -->
            <div id="filterArchiveStatusContainer" class="{{ $activeTab === 'archive' ? 'flex' : 'hidden' }} shrink-0">
                <select id="filterArchiveStatusSelect" onchange="applyFilters()"
                    class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors shrink-0 cursor-pointer">
                    <option value="ALL">Status: Semua</option>
                    <option value="COMPLETED">Selesai</option>
                    <option value="CANCELLED">Dibatalkan</option>
                    <option value="REJECTED">Ditolak</option>
                </select>
            </div>

            <!-- Tombol Reset Filter -->
            <button type="button" id="operatorResetBtn" onclick="resetFilters()"
                class="hidden h-[38px] px-3.5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 font-semibold text-[12px] transition-colors items-center gap-1.5 shrink-0 cursor-pointer outline-none focus:outline-none">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Reset</span>
            </button>

            <!-- Toggle Tata Letak Daftar / Petak -->
            <div class="inline-flex items-center p-1 rounded-full bg-[#F1F5F9] shrink-0 gap-1" role="group" aria-label="Tata letak aduan">
                <button type="button" id="opLayoutBtn-list" onclick="setOperatorLayout('list')"
                    class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" id="opLayoutBtn-grid" onclick="setOperatorLayout('grid')"
                    class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Petak</span>
                </button>
            </div>
        </div>
    </div>

    <!-- TAB 1: VERIFIKASI AWAL & DISPOSISI -->
    <div id="tabPanel-verify" class="tab-panel {{ $activeTab === 'verify' ? '' : 'hidden' }} space-y-4">

            @if($pendingVerification->isEmpty())
                <div class="rounded-[14px] p-12 text-center space-y-2 bg-[#F8FAFC]">
                    <div class="w-10 h-10 rounded-full bg-[#ECFDF5] text-[#047857] flex items-center justify-center mx-auto">
                        <i data-lucide="check" class="w-5 h-5"></i>
                    </div>
                    <h4 class="font-bold text-sm text-[#0F172A]">Semua Laporan Telah Terverifikasi!</h4>
                    <p class="text-xs text-[#64748B] max-w-sm mx-auto">Tidak ada antrean laporan baru yang menunggu verifikasi saat ini.</p>
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-verify', 'rowClass' => 'operator-verify-row', 'items' => $pendingVerification, 'mode' => 'operator-verify', 'hidden' => false])
                @include('partials.operator_complaint_cards', ['containerId' => 'verifyCardsContainer', 'items' => $pendingVerification, 'tabMode' => 'ready', 'cardClass' => 'complaint-verify-card'])

                <!-- Notifikasi Jika Filter Tidak Menemukan Hasil -->
                <div id="emptyFilterNotice" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                    Tidak ditemukan laporan yang cocok dengan kata kunci atau kategori filter yang dipilih.
                </div>
            @endif
    </div>

    <!-- TAB 1b: SIAP DITUGASKAN (SUDAH DIVERIFIKASI AI) -->
    <div id="tabPanel-ready" class="tab-panel {{ $activeTab === 'ready' ? '' : 'hidden' }} space-y-4">
        @if($readyToDispatch->isEmpty())
            <div class="rounded-[14px] p-12 text-center space-y-2 bg-[#F8FAFC]">
                <div class="w-10 h-10 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                </div>
                <h4 class="font-bold text-sm text-[#0F172A]">Belum ada laporan siap ditugaskan</h4>
                <p class="text-xs text-[#64748B] max-w-md mx-auto">
                    Laporan yang lolos verifikasi otomatis AI (keyakinan &ge; 80%) akan muncul di sini untuk ditugaskan ke regu lapangan.
                </p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-ready', 'rowClass' => 'operator-ready-row', 'items' => $readyToDispatch, 'mode' => 'operator-ready', 'hidden' => false])
            @include('partials.operator_complaint_cards', ['containerId' => 'readyCardsContainer', 'items' => $readyToDispatch, 'tabMode' => 'ready', 'cardClass' => 'complaint-ready-card'])
            <div id="emptyFilterNotice-ready" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                Tidak ditemukan laporan penugasan yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- TAB 2: LAPORAN DITUGASKAN (MENUNGGU PERSONIL LAPANGAN MULAI BEKERJA) -->
    <div id="tabPanel-dispatched" class="tab-panel {{ $activeTab === 'dispatched' ? '' : 'hidden' }} space-y-4">
        <div class="space-y-4">
            @if($dispatched->isEmpty())
                <div class="rounded-[14px] p-12 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                    Belum ada laporan yang berstatus ditugaskan.
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-dispatched', 'rowClass' => 'operator-dispatched-row', 'items' => $dispatched, 'mode' => 'operator-dispatched', 'dispatchMode' => $dispatchMode ?? 'HYBRID', 'hidden' => false])
                @include('partials.operator_complaint_cards', ['containerId' => 'dispatchedCardsContainer', 'items' => $dispatched, 'tabMode' => 'dispatched', 'cardClass' => 'complaint-dispatched-card'])
                <div id="emptyFilterNotice-dispatched" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                    Tidak ditemukan laporan penugasan yang cocok dengan filter yang dipilih.
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 3: SEDANG DIKERJAKAN FISIK DI LAPANGAN -->
    <div id="tabPanel-inprogress" class="tab-panel {{ $activeTab === 'inprogress' ? '' : 'hidden' }} space-y-4">
        <div class="space-y-4">
            @if($inProgress->isEmpty())
                <div class="rounded-[14px] p-12 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                    Belum ada tugas lapangan yang sedang berjalan.
                </div>
            @else
                @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-inprogress', 'rowClass' => 'operator-inprogress-row', 'items' => $inProgress, 'mode' => 'operator-inprogress', 'hidden' => false])
                @include('partials.operator_complaint_cards', ['containerId' => 'inprogressCardsContainer', 'items' => $inProgress, 'tabMode' => 'inprogress', 'cardClass' => 'complaint-inprogress-card'])
                <div id="emptyFilterNotice-inprogress" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                    Tidak ditemukan laporan pengerjaan fisik yang cocok dengan filter yang dipilih.
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 4: VALIDASI HASIL PENGERJAAN (AI + RADIUS LOKASI) -->
    <div id="tabPanel-validation" class="tab-panel {{ $activeTab === 'validation' ? '' : 'hidden' }} space-y-4">
        @if($waitingValidation->isEmpty())
            <div class="rounded-[14px] p-12 text-center space-y-2 bg-[#F8FAFC]">
                <div class="w-10 h-10 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <h4 class="font-bold text-sm text-[#0F172A]">Belum ada laporan menunggu validasi</h4>
                <p class="text-xs text-[#64748B] max-w-md mx-auto">
                    Laporan yang bukti perbaikannya memerlukan tinjauan validasi lokasi &amp; foto AI akan muncul di sini.
                </p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-validation', 'rowClass' => 'operator-validation-row', 'items' => $waitingValidation, 'mode' => 'operator-validation', 'hidden' => false])
            @include('partials.operator_complaint_cards', ['containerId' => 'validationCardsContainer', 'items' => $waitingValidation, 'tabMode' => 'validation', 'cardClass' => 'complaint-validation-card'])
            <div id="emptyFilterNotice-validation" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                Tidak ditemukan laporan validasi yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- TAB 5: ARSIP LAPORAN SELESAI & PERMANEN -->
    <div id="tabPanel-archive" class="tab-panel {{ $activeTab === 'archive' ? '' : 'hidden' }} space-y-4">
        @if($completed->isEmpty())
            <div class="rounded-[14px] p-12 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                Belum ada laporan yang selesai dan diarsipkan.
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'operatorTableWrap-archive', 'rowClass' => 'operator-archive-row', 'items' => $completed, 'mode' => 'operator-archive', 'hidden' => false])
            <!-- Grid Card Arsip 3 Kolom Rapi & Sejajar -->
            @include('partials.operator_complaint_cards', ['containerId' => 'archiveCardsContainer', 'items' => $completed, 'tabMode' => 'archive', 'cardClass' => 'complaint-archive-card'])
            <div id="emptyFilterNotice-archive" class="hidden rounded-[14px] p-8 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                Tidak ditemukan laporan arsip yang cocok dengan filter yang dipilih.
            </div>
        @endif
    </div>

    <!-- Pagination Bar Operator (1:1 Super Admin) -->
    <div id="operatorPaginationBar" class="pt-2 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px] {{ in_array($activeTab, ['monitoring', 'regions-gis']) ? 'hidden' : '' }}">
        <select id="operatorPageSizeSelect" onchange="changeOperatorPageSize(this.value)" aria-label="Jumlah laporan per halaman" class="hidden">
            <option value="10" selected>10 laporan</option>
        </select>
        <span id="operatorPageInfo" class="font-medium text-[#64748B]">Menampilkan 0–0 dari 0 laporan</span>
        <div id="operatorPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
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

<!-- Pop-up Modal Detail Lengkap Operator (1:1 Desain Modal Landing Page) -->
<div id="operatorDetailModal" role="dialog" aria-modal="true" aria-labelledby="opModalTitle"
    class="fixed inset-0 z-[99999] hidden flex items-end sm:items-center justify-center p-0 sm:p-6 bg-[#061B44]/62 backdrop-blur-[3px] overscroll-contain">
    <div class="bg-white w-full sm:max-w-[740px] rounded-t-[20px] sm:rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden flex flex-col max-h-[92vh] sm:max-h-[88vh]">

        <!-- Subtle Mobile Handle -->
        <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#E2E8F0]"></span>
        </div>

        <!-- Clean Top Header (1:1 Landing Page) -->
        <div class="px-5 pt-4 pb-3.5 sm:px-7 sm:pt-6 sm:pb-4 bg-white flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="opModalStatusBadge" class="shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#047857] text-white leading-none">
                        Selesai
                    </span>
                    <span id="opModalCode" class="font-mono text-[12px] font-semibold text-[#475569] bg-[#F1F5F9] px-2.5 py-1 rounded-full leading-none">
                        #ADU-0000
                    </span>
                </div>
                <h3 id="opModalTitle" class="font-outfit font-bold text-[19px] sm:text-[22px] text-[#0F172A] leading-snug tracking-[-0.015em]">
                    Judul Laporan
                </h3>
                <p class="text-[12.5px] text-[#64748B] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span id="opModalCategoryBadge" class="font-medium text-[#334155]">Infrastruktur</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="opModalTypeBadge">Kerusakan Titik</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="opModalDate">01 Jan 2026</span>
                </p>
            </div>

            <button type="button" onclick="closeOperatorModal()" aria-label="Tutup Rincian Laporan"
                class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.95] text-white border-0 inline-flex items-center justify-center transition-colors duration-200 cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Scrollable Body (1:1 Landing Page Editorial Clean) -->
        <div class="px-5 pb-5 sm:px-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

            <!-- 1. Smart Adaptive Photo Stage (1 Wide Photo if Before-Only, 2 Side-by-Side if Before & After) -->
            <div id="opModalPhotoGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div id="opModalCitizenPhotoSection" class="space-y-1.5">
                    <div class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="opModalCitizenPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                            alt="Kondisi Awal" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="opPhotoPrevBtn" onclick="event.stopPropagation(); stepOpCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="opPhotoNextBtn" onclick="event.stopPropagation(); stepOpCitizenPhoto(1)" aria-label="Foto berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="opPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                        <span class="absolute bottom-2.5 left-2.5 bg-[#061B44]/85 backdrop-blur-xs text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            <span id="opModalCitizenPhotoLabel">Kondisi Awal</span>
                        </span>
                    </div>
                </div>

                <div id="opModalOfficerPhotoSection" class="hidden space-y-1.5">
                    <div id="opModalOfficerBox" class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="opModalOfficerPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                            alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="opOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepOpOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="opOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepOpOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="opOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                        <span id="opModalOfficerPill" class="absolute bottom-2.5 left-2.5 bg-[#047857]/95 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            <span id="opModalOfficerPhotoLabel">Hasil Perbaikan</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 2. Essential Info Strip (1:1 Landing Page Circular Icons Soft Surface + Pelapor Bar) -->
            <div class="bg-[#F8FAFC] rounded-[14px] p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    <div class="sm:col-span-7 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11.5px] font-medium text-[#64748B] block">Lokasi Kerusakan</span>
                            <p id="opModalFullAddress" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                Alamat lokasi kerusakan...
                            </p>
                            <span id="opModalRoad" class="hidden"></span>
                            <span id="opModalVillage" class="hidden"></span>
                            <span id="opModalDistrict" class="hidden"></span>
                            <span id="opModalRegency" class="hidden"></span>
                            <span id="opModalCoords" class="hidden">-</span>
                        </div>
                    </div>

                    <div class="sm:col-span-5 flex items-start gap-3 sm:border-l sm:border-[#E2E8F0]/80 sm:pl-4">
                        <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11.5px] font-medium text-[#64748B] block">Unit Penanganan</span>
                            <p id="opModalHandledBy" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                Menunggu Penugasan Regu, Dinas PUPR
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pt-3.5 border-t border-[#E2E8F0]/80 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11.5px] font-medium text-[#64748B] block">Warga Pelapor</span>
                            <div class="flex items-center gap-2 flex-wrap text-[13px] leading-snug mt-0.5">
                                <span id="opModalCitizenName" class="font-semibold text-[#0F172A]">Nama Pelapor</span>
                                <span id="opModalAnonymousBadge" class="hidden text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#334155] text-white">Anonim</span>
                            </div>
                        </div>
                    </div>
                    <a id="opModalCitizenPhone" href="#" class="h-[30px] px-3 rounded-full bg-white hover:bg-[#EEF3FA] text-[#1E4FA8] font-semibold font-mono text-[12px] inline-flex items-center transition-colors shrink-0">-</a>
                </div>
            </div>

            <!-- 3. Ruas Panjang Strip (1:1 Landing Page — Only Shown for Major Road Reports) -->
            <div id="opModalMajorRoadBox" class="hidden bg-[#EEF3FA] rounded-[12px] px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#1E4FA8] shrink-0"></span>
                    <span class="text-[#475569]">Kondisi Ruas:</span>
                    <span id="opModalRoadCondition" class="font-semibold text-[#0F172A]">-</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[#475569]">Estimasi Panjang:</span>
                    <span id="opModalRoadLength" class="font-bold text-[#1E4FA8]">-</span>
                </div>
                <span id="opModalRoadLengthBadge" class="hidden"></span>
                <span id="opModalStartCoords" class="hidden">-</span>
                <span id="opModalEndCoords" class="hidden">-</span>
            </div>

            <!-- 4. Clean 4-Step Visual Progress Bar (1:1 Landing Page) -->
            <div class="pt-0.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] font-semibold text-[#0F172A]">Tahap Penanganan</span>
                    <span id="opModalProgressHint" class="text-[11.5px] font-medium text-[#64748B]"></span>
                </div>

                <div id="opModalTimeline" class="relative pt-1">
                    <div class="hidden sm:block absolute top-[11px] left-[10px] right-[10px] h-[2px] bg-[#E2E8F0] rounded-full z-0" aria-hidden="true">
                        <div id="opProgressFill" class="h-full bg-[#1E4FA8] rounded-full transition-all duration-500" style="width: 0%;"></div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 relative z-10">
                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="1">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#1E4FA8] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-semibold text-[#0F172A] leading-tight">Diterima</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Tercatat</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="2">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-medium text-[#64748B] leading-tight">Ditugaskan</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Operator PUPR</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="3">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-medium text-[#64748B] leading-tight">Diproses</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Personil Lapangan</span>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end sm:text-right gap-2.5 sm:gap-2" data-step="4">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-medium text-[#64748B] leading-tight">Selesai</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Tervalidasi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Koordinasi Regu Lapangan (Ditampilkan Hanya Saat Sudah Ditugaskan) -->
            <div id="opModalOfficerCard" class="hidden p-4 rounded-[14px] bg-[#EEF3FA]/70 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[11px] text-[#1E4FA8] font-semibold block">Koordinasi Regu Lapangan</span>
                        <h4 id="opModalTeamName" class="font-outfit font-bold text-[14px] text-[#0F172A] break-words leading-snug mt-0.5">
                            Regu Lapangan PUPR
                        </h4>
                        <span id="opModalOfficerDept" class="text-[11.5px] text-[#64748B] block break-words">
                            Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </span>
                    </div>
                    <div id="opModalDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                        <span class="text-[11px] text-[#64748B] sm:block">Batas Waktu</span>
                        <span id="opModalOfficerDeadline" class="text-[11.5px] font-semibold text-[#0F172A] bg-white px-2.5 py-0.5 rounded-full inline-block sm:mt-0.5">-</span>
                    </div>
                </div>

                <div class="p-3 rounded-[10px] bg-white flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="text-[10.5px] text-[#64748B] block leading-none">Koordinator Regu</span>
                        <span id="opModalTeamLeader" class="font-semibold text-[#0F172A] break-words block mt-1">Nama Koordinator Regu</span>
                    </div>
                    <a id="opModalTeamPhone" href="#" class="h-[30px] px-3 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white font-semibold font-mono text-[11.5px] inline-flex items-center gap-1.5 transition-colors shrink-0">
                        <i data-lucide="phone-call" class="w-3 h-3"></i>
                        <span id="opModalTeamPhoneText">-</span>
                    </a>
                </div>

                <span id="opModalOfficerName" class="hidden"></span>
                <span id="opModalOfficerPhone" class="hidden"></span>

                <div id="opModalInstructionRow" class="hidden text-xs text-[#475569] flex items-start gap-2 pt-1">
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#1E4FA8] shrink-0 mt-0.5"></i>
                    <span>Instruksi: <span id="opModalOfficerInstruction" class="text-[#0F172A] font-medium">Lakukan perbaikan</span></span>
                </div>
            </div>

            <!-- 6. Deskripsi Kondisi Kerusakan -->
            <div class="space-y-1.5">
                <span class="text-[12px] font-semibold text-[#0F172A] block">Deskripsi Kerusakan</span>
                <div id="opModalDescription" class="p-4 rounded-[14px] bg-[#F8FAFC] text-[13px] text-[#334155] leading-relaxed whitespace-pre-line font-sans">
                    Deskripsi lengkap...
                </div>
            </div>

        </div>

        <!-- Clean Minimal Footer (1:1 Landing Page) -->
        <div class="px-5 py-4 sm:px-7 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" onclick="const c = (document.getElementById('opModalCoords')?.textContent || '').trim(); if(c && c !== '-' && c !== 'Tidak tercatat') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
                <span>Buka di Peta</span>
            </button>
            <button type="button" onclick="closeOperatorModal()"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white font-semibold text-[12.5px] border-0 inline-flex items-center justify-center leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                Tutup
            </button>
        </div>

    </div>
</div>

<!-- MODAL VERIFIKASI & DISPOSISI PENUGASAN PETUGAS (1:1 Modal Super Admin) -->
<div id="dispatchModal" class="hidden fixed inset-0 z-[99999] overflow-y-auto bg-[#061B44]/60 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-3.5 sm:p-5 overscroll-contain">
    <div class="bg-white w-full sm:max-w-[740px] rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden flex flex-col max-h-[88vh] sm:max-h-[90vh]">

        <!-- Drag Handle Khusus Mobile -->
        <div class="sm:hidden flex justify-center pt-3 pb-1 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#E2E8F0]"></span>
        </div>

        <!-- Header Modal Verifikasi -->
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between bg-white gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Penugasan Regu Lapangan</h3>
                <p class="text-[12px] text-[#64748B] truncate mt-0.5">Verifikasi aduan dan tentukan regu pelaksana serta SLA</p>
            </div>
            <button type="button" onclick="closeDispatchModal()" class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0" title="Tutup" aria-label="Tutup">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Scrollable Modal Body -->
        <form id="dispatchForm" method="POST" action="" class="flex flex-col flex-1 min-h-0">
            @csrf
            <div class="p-6 overflow-y-auto space-y-4 flex-1 overscroll-contain bg-white">
                <!-- Ringkasan Laporan -->
                <div class="p-4 rounded-[14px] bg-[#F8FAFC] space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="relative w-14 h-14 rounded-[10px] overflow-hidden bg-white shrink-0">
                            <img id="dispatchModalPhoto" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Foto Kerusakan" class="w-full h-full object-cover"
                                 onerror="this.classList.add('hidden'); document.getElementById('dispatchModalNoPhoto')?.classList.remove('hidden');">
                            <div id="dispatchModalNoPhoto" class="hidden w-full h-full flex flex-col items-center justify-center text-[#94A3B8] text-[9px] p-1 text-center bg-[#F1F5F9]">
                                <i data-lucide="image-off" class="w-3.5 h-3.5 text-[#94A3B8]"></i>
                                <span>Kosong</span>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                <span id="dispatchModalCode" class="text-[11.5px] font-mono font-semibold text-[#334155]">#ADU-0000</span>
                                <span id="dispatchModalStatusBadge" class="shrink-0 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-[#A16207] text-white whitespace-nowrap">
                                    Terverifikasi
                                </span>
                            </div>
                            <h4 id="dispatchModalTitle" class="font-outfit font-bold text-[14.5px] text-[#0F172A] leading-snug line-clamp-2">
                                Judul Aduan
                            </h4>
                            <p id="dispatchModalAddress" class="text-[11.5px] text-[#64748B] truncate mt-0.5">
                                Alamat lokasi
                            </p>
                        </div>
                    </div>
                    <div class="pt-2.5 border-t border-[#E2E8F0]/70 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span id="dispatchModalTypeBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center gap-1 whitespace-nowrap">
                                <span>Kerusakan Titik</span>
                            </span>
                            <span id="dispatchModalCategoryBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-white text-[#334155] inline-flex items-center whitespace-nowrap">
                                Kategori
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-[11.5px] text-[#64748B]">
                            <span id="dispatchModalCitizen" class="font-semibold text-[#0F172A] truncate max-w-[140px]">Pelapor</span>
                            <span class="text-[#CBD5E1]">&bull;</span>
                            <button type="button" onclick="openOperatorModalFromDispatch()" class="font-semibold text-[#1E4FA8] hover:underline inline-flex items-center gap-0.5 cursor-pointer shrink-0">
                                <span>Lihat Foto</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 0. Kewenangan Ruas Jalan -->
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Kewenangan Ruas Jalan</label>
                    <div class="relative">
                        <select id="dispatchAuthoritySelect" name="authority" onchange="updateDispatchActionLabel()"
                            class="w-full h-[42px] text-[13px] rounded-[10px] border border-[#E2E8F0] pl-3.5 pr-9 bg-[#F1F5F9] text-[#475569] font-medium pointer-events-none appearance-none cursor-not-allowed">
                            <option value="KABUPATEN" selected>Jalan Kabupaten - ditangani PUPR Kabupaten</option>
                            <option value="PROVINSI">Jalan Provinsi - teruskan ke Dinas Bina Marga Provinsi</option>
                            <option value="NASIONAL">Jalan Nasional - teruskan ke BPJN</option>
                            <option value="DESA">Jalan Desa - teruskan ke Pemerintah Desa</option>
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#64748B] pointer-events-none">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                    <p class="text-[11px] text-[#64748B]">Ditentukan otomatis oleh AI saat laporan masuk. Bila bukan kewenangan kabupaten, laporan diteruskan dan tidak masuk antrean regu.</p>
                </div>

                <!-- 1. Dinas Teknis -->
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Dinas Teknis</label>
                    <div class="relative">
                        <select id="dispatchDepartmentSelect" name="department_id" required
                            class="w-full h-[42px] text-[13px] rounded-[10px] border border-[#E2E8F0] pl-3.5 pr-9 bg-[#F1F5F9] text-[#475569] font-medium pointer-events-none appearance-none cursor-not-allowed">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ str_contains(strtolower($dept->name), 'pekerjaan umum') ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#64748B] pointer-events-none">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                </div>

                <!-- 2. Regu Pelaksana -->
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">
                        Regu Pelaksana <span class="text-[#DC2626]">*</span>
                    </label>

                    @if(in_array(($dispatchMode ?? 'HYBRID'), ['CLAIM', 'SELF_CLAIM_ONLY'], true))
                        <div class="p-3.5 rounded-[12px] bg-[#EEF3FA] text-[#1E4FA8] text-[12.5px] flex items-center gap-2 font-medium">
                            <i data-lucide="info" class="w-4 h-4 shrink-0"></i>
                            <span>Tugas dibuka untuk klaim mandiri regu lapangan di aplikasi mobile.</span>
                        </div>
                        <input type="hidden" name="team_id" value="">
                    @else
                        <select id="dispatchTeamSelect" name="team_id" {{ ($dispatchMode ?? 'HYBRID') === 'OPERATOR_ONLY' ? 'required' : '' }}
                            class="w-full h-[42px] text-[13px] rounded-[10px] border border-[#E2E8F0] px-3.5 bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] text-[#0F172A] font-medium focus:outline-none transition-colors">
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
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-1.5 text-[12px] font-semibold text-[#0F172A]">
                        <span>Batas Waktu (SLA) <span class="text-[#DC2626]">*</span></span>
                        <span id="dispatchDeadlinePreview" class="text-[11px] font-semibold text-[#1E4FA8] bg-[#EEF3FA] px-2.5 py-0.5 rounded-full">
                            Target: 3 Hari
                        </span>
                    </div>

                    <div class="grid grid-cols-4 gap-2">
                        <label class="flex items-center justify-center py-2.5 px-2 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] cursor-pointer text-center transition has-[:checked]:bg-[#1E4FA8] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="1" class="sr-only" onchange="updateDispatchSlaPreview(1, '1 Hari')">
                            <span class="text-[12px] font-semibold">1 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2.5 px-2 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] cursor-pointer text-center transition has-[:checked]:bg-[#1E4FA8] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="3" checked class="sr-only" onchange="updateDispatchSlaPreview(3, '3 Hari')">
                            <span class="text-[12px] font-semibold">3 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2.5 px-2 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] cursor-pointer text-center transition has-[:checked]:bg-[#1E4FA8] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="5" class="sr-only" onchange="updateDispatchSlaPreview(5, '5 Hari')">
                            <span class="text-[12px] font-semibold">5 Hari</span>
                        </label>
                        <label class="flex items-center justify-center py-2.5 px-2 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] cursor-pointer text-center transition has-[:checked]:bg-[#1E4FA8] has-[:checked]:text-white">
                            <input type="radio" name="deadline_days" value="7" class="sr-only" onchange="updateDispatchSlaPreview(7, '7 Hari')">
                            <span class="text-[12px] font-semibold">7 Hari</span>
                        </label>
                    </div>
                </div>

                <!-- 4. Instruksi Penanganan -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2 text-[12px] font-semibold text-[#0F172A]">
                        <span>Instruksi Personil <span class="text-[#DC2626]">*</span></span>
                        <select id="dispatchTemplateSelect" onchange="applyDispatchTemplate(this.value)"
                            class="h-[32px] text-[11.5px] rounded-full border-0 px-3 bg-[#F1F5F9] text-[#334155] font-medium focus:outline-none cursor-pointer max-w-[175px] sm:max-w-none truncate">
                            <option value="Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis">Standar SOP</option>
                            <option value="Lakukan survei, pengukuran dimensi kerusakan, dan asesmen teknis di lokasi">Survei &amp; Asesmen</option>
                            <option value="Lakukan tindakan darurat dan pengamanan area secepatnya">Tindakan Darurat</option>
                            <option value="Lakukan pembersihan saluran, normalisasi aliran, dan perbaikan rutin">Normalisasi Rutin</option>
                        </select>
                    </div>

                    <textarea id="dispatchInstructionInput" name="instruction" rows="2" required
                        class="w-full text-[13px] rounded-[10px] border border-[#E2E8F0] py-2.5 px-3.5 bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] text-[#0F172A] font-medium focus:outline-none leading-relaxed transition-colors"
                        placeholder="Tulis instruksi singkat untuk regu...">Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis</textarea>
                </div>
            </div>

            <!-- Footer Tombol Aksi Modal Verifikasi -->
            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-between gap-2 shrink-0">
                <button type="button" onclick="rejectFromDispatchModal()"
                    class="h-[40px] px-4 rounded-full bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white border-0 font-semibold text-[12.5px] transition-colors inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                    <span class="sm:hidden">Tolak</span>
                    <span class="hidden sm:inline">Tolak Laporan</span>
                </button>

                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="closeDispatchModal()" class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                        Batal
                    </button>
                    <button type="submit" id="dispatchSubmitBtn"
                        class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="sm:hidden">Verifikasi</span>
                        <span class="hidden sm:inline">Konfirmasi &amp; Tugaskan</span>
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>

<!-- MODAL TEMPATKAN / UBAH PENUGASAN REGU (TAB DITUGASKAN — Ringkas & 1:1 Modal Super Admin) -->
<div id="operatorAssignTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px] transition-opacity duration-150">
    <div class="bg-white w-full max-w-lg rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden flex flex-col">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Tempatkan Regu Lapangan</h3>
                    <span id="assignTeamCode" class="px-2.5 py-0.5 rounded-full bg-[#EEF3FA] text-[#1E4FA8] font-semibold text-[11px] font-mono shrink-0">
                        #ADU-0000
                    </span>
                </div>
                <p class="text-[12px] text-[#64748B] truncate mt-0.5">Pilih atau perbarui regu lapangan pelaksana tugas</p>
            </div>
            <button type="button" onclick="closeAssignTeamModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <form id="assignTeamForm" method="POST" action="">
            @csrf
            <div class="p-6 space-y-4 bg-white">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Judul Laporan</label>
                    <div id="assignTeamTitle" class="text-[13px] text-[#334155] bg-[#F8FAFC] p-3.5 rounded-[10px] border border-[#E2E8F0] line-clamp-2 font-medium">
                        -
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">
                        Pilih Regu Lapangan Pelaksana <span class="text-[#DC2626]">*</span>
                    </label>
                    <select id="assignTeamSelect" name="team_id" required
                        class="w-full h-[42px] text-[13px] font-medium rounded-[10px] border border-[#E2E8F0] px-3.5 bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] text-[#0F172A] focus:outline-none transition-colors">
                        <option value="" disabled selected>Pilih Regu Lapangan...</option>
                        @if(($dispatchMode ?? 'HYBRID') === 'HYBRID')
                            <option value="">-- Buka Terbuka untuk Klaim Mandiri --</option>
                        @endif
                        @foreach($teams as $tm)
                            <option value="{{ $tm->id }}">
                                [{{ $tm->code }}] {{ $tm->name }} ({{ $tm->members->count() }} Personil - Koordinator: {{ $tm->leader?->name ?? 'Belum ada' }}) - Wilayah: {{ $tm->district ?? $tm->coverage_area ?? 'Kecamatan Terkait' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeAssignTeamModal()"
                    class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                    Batal
                </button>
                <button type="submit"
                    class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center transition-colors cursor-pointer">
                    <span>Tetapkan Regu</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form Tolak Cepat -->
<form id="quickRejectForm" method="POST" action="" class="hidden">
    @csrf
    <input type="hidden" name="reason" value="Laporan tidak memenuhi kriteria kelayakan atau bukti lapangan tidak sesuai.">
</form>

<!-- MODAL KONFIRMASI TOLAK LAPORAN (1:1 Modal Super Admin) -->
<div id="rejectConfirmModal" class="hidden fixed inset-0 z-[99999] overflow-y-auto bg-[#061B44]/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="bg-white rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] max-w-md w-full overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Tolak Laporan Pengaduan</h3>
                <p class="text-[12px] text-[#64748B] truncate mt-0.5">Hentikan proses penugasan ke regu lapangan</p>
            </div>
            <button type="button" onclick="closeRejectModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="p-6 space-y-4 bg-white">
            <p class="text-[13px] text-[#475569] leading-relaxed">
                Pengaduan akan ditandai sebagai ditolak karena tidak memenuhi syarat kelayakan dan proses penugasan ke dinas terkait akan dihentikan.
            </p>

            <div class="p-4 bg-[#F8FAFC] rounded-[12px] space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[#64748B] font-medium">Nomor Aduan</span>
                    <span id="rejectModalCode" class="font-semibold text-[#DC2626] bg-[#FEF2F2] px-2.5 py-0.5 rounded-full font-mono text-[11px]">
                        #ADU-0007
                    </span>
                </div>
                <div class="pt-2.5 border-t border-[#E2E8F0]/70 space-y-1.5">
                    <label for="rejectModalReasonInput" class="block font-semibold text-[#0F172A] text-[12px]">
                        Alasan Penolakan Kedinasan
                    </label>
                    <input type="text" id="rejectModalReasonInput" value="Laporan tidak memenuhi kriteria kelayakan atau bukti lapangan tidak sesuai."
                        class="w-full h-[42px] text-[13px] rounded-[10px] border border-[#E2E8F0] px-3.5 bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeRejectModal()"
                class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                Batal
            </button>
            <button type="button" id="confirmRejectBtn" onclick="executeRejectComplaint()"
                class="h-[40px] px-5 rounded-full bg-[#DC2626] hover:bg-[#B91C1C] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center cursor-pointer">
                <span>Tolak Laporan</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI MINTA REVISI PEKERJAAN LAPANGAN (1:1 Modal Super Admin) -->
<div id="revisionConfirmModal" class="hidden fixed inset-0 z-[99999] overflow-y-auto bg-[#061B44]/60 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="bg-white rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] max-w-md w-full overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Instruksi Revisi Lapangan</h3>
                <p class="text-[12px] text-[#64748B] truncate mt-0.5">Minta penyempurnaan hasil pekerjaan fisik regu</p>
            </div>
            <button type="button" onclick="closeRevisionModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="p-6 space-y-4 bg-white">
            <p class="text-[13px] text-[#475569] leading-relaxed">
                Kirimkan instruksi perbaikan kepada personil lapangan untuk menyempurnakan hasil pekerjaan fisik.
            </p>

            <div class="p-4 bg-[#F8FAFC] rounded-[12px] space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[#64748B] font-medium">Nomor Aduan</span>
                    <span id="revisionModalCode" class="font-semibold text-[#1E4FA8] bg-[#EEF3FA] px-2.5 py-0.5 rounded-full font-mono text-[11px]">
                        #ADU-0001
                    </span>
                </div>
                <div class="pt-2.5 border-t border-[#E2E8F0]/70 space-y-1.5">
                    <label for="revisionModalNotesInput" class="block font-semibold text-[#0F172A] text-[12px]">
                        Catatan Arahan Perbaikan
                    </label>
                    <input type="text" id="revisionModalNotesInput" value="Pekerjaan fisik belum rata dan perlu perapihan ulang di lokasi."
                        class="w-full h-[42px] text-[13px] rounded-[10px] border border-[#E2E8F0] px-3.5 bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeRevisionModal()"
                class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                Batal
            </button>
            <button type="button" onclick="executeRevision()"
                class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center cursor-pointer">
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

        // 3. Update styling tombol tab
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('bg-[#1E4FA8]', 'text-white', 'text-[#0F172A]');
            btn.classList.add('bg-white', 'text-[#475569]', 'hover:bg-[#F1F5F9]');
            const badge = btn.querySelector('.tab-badge');
            if (badge) {
                badge.className = 'tab-badge px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 bg-[#EEF3FA] text-[#1E4FA8]';
            }
            const sub = btn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-white/80');
                sub.classList.add('text-[#64748B]');
            }
        });

        const activeBtn = document.getElementById('tabBtn-' + tabId);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-[#475569]', 'hover:bg-[#F1F5F9]');
            activeBtn.classList.add('bg-[#1E4FA8]', 'text-white');
            const activeBadge = activeBtn.querySelector('.tab-badge');
            if (activeBadge) {
                activeBadge.className = 'tab-badge px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 bg-white/20 text-white';
            }
            const activeSub = activeBtn.querySelector('.tab-sub');
            if (activeSub) {
                activeSub.classList.remove('text-[#64748B]');
                activeSub.classList.add('text-white/80');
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
        const opTabTitles = { ready: 'Daftar Penugasan', verify: 'Antrean Verifikasi', dispatched: 'Daftar Aduan Ditugaskan', inprogress: 'Daftar Aduan Diproses', validation: 'Daftar Menunggu Validasi', archive: 'Daftar Arsip Aduan' };
        const opHeaderBadges = { ready: 'Penugasan (Verifikasi Otomatis AI)', verify: 'Verifikasi & Telaah Aduan Masuk', dispatched: 'Monitoring Penugasan Regu Lapangan', inprogress: 'Pemantauan Pengerjaan Fisik Lapangan', validation: 'Uji Mutu & Verifikasi Hasil Perbaikan', archive: 'Riwayat Aduan Selesai & Ditolak', 'regions-gis': 'Peta Wilayah GIS', monitoring: 'Laporan Kinerja' };
        const opTabCounts = { ready: {{ $readyToDispatch->count() }}, verify: {{ $pendingVerification->count() }}, dispatched: {{ $dispatched->count() }}, inprogress: {{ $inProgress->count() }}, validation: {{ $waitingValidation->count() }}, archive: {{ $completed->count() }} };
        const opTitleEl = document.getElementById('operatorUnifiedTitle');
        if (opTitleEl && opTabTitles[tabId]) opTitleEl.textContent = opTabTitles[tabId];
        const headerBadgeEl = document.getElementById('topHeaderBadgePill');
        if (headerBadgeEl && opHeaderBadges[tabId]) headerBadgeEl.textContent = opHeaderBadges[tabId];
        const opCountPill = document.getElementById('operatorSectionCountPill');
        if (opCountPill) {
            if (isListTab && typeof opTabCounts[tabId] !== 'undefined') {
                opCountPill.textContent = opTabCounts[tabId] + ' Aduan';
                opCountPill.classList.remove('hidden');
            } else {
                opCountPill.classList.add('hidden');
            }
        }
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
                            color: "#1E4FA8",
                            weight: 2.5,
                            dashArray: '6, 6',
                            fillColor: "#1E4FA8",
                            fillOpacity: 0.06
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
                        let color = '#A16207';
                        let statusText = 'TERVERIFIKASI';
                        let statusBg = '#FEF3C7';
                        let statusColor = '#A16207';
                        let statusBorder = '#FDE68A';
                        let iconSvg = `
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        `;

                        if (p.status === 'COMPLETED' || p.status === 'CLOSED') {
                            color = '#047857';
                            statusText = 'SELESAI';
                            statusBg = '#ECFDF5';
                            statusColor = '#047857';
                            statusBorder = '#A7F3D0';
                            iconSvg = `
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            `;
                        } else if (p.status === 'REJECTED') {
                            color = '#991B1B';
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
                            color = '#C2410C';
                            statusText = 'DIPROSES';
                            statusBg = '#FFF7ED';
                            statusColor = '#C2410C';
                            statusBorder = '#FED7AA';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                </svg>
                            `;
                        } else if (p.status === 'DISPATCHED') {
                            color = '#1E40AF';
                            statusText = 'DITUGASKAN';
                            statusBg = '#EEF3FA';
                            statusColor = '#1E40AF';
                            statusBorder = '#C7D2FE';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="22" y1="2" x2="11" y2="13"/>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                </svg>
                            `;
                        } else if (p.status === 'WAITING_VERIFICATION') {
                            color = '#C2410C';
                            statusText = 'DIPROSES';
                            statusBg = '#FFF7ED';
                            statusColor = '#C2410C';
                            statusBorder = '#FED7AA';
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

                        const badgeSolidBg = color || '#1E4FA8';
                        const officerSub = p.team_name ? `Personil Lapangan · ${p.team_name}` : `Pelapor · ${p.reporter_name || 'Warga'}`;
                        const popupHtml = `
                            <div style="width:100%;background:#FFFFFF;border-radius:14px;overflow:hidden;font-family:'Plus Jakarta Sans',system-ui,sans-serif;box-sizing:border-box;padding:16px 18px 14px 18px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                                    <span style="font-size:12px;font-weight:700;color:#475569;font-family:monospace;">#${p.public_code}</span>
                                    <span style="font-size:11px;font-weight:700;letter-spacing:0.03em;text-transform:uppercase;line-height:1.15;background:${badgeSolidBg};color:#FFFFFF;padding:4px 11px;border-radius:9999px;white-space:nowrap;display:inline-flex;align-items:center;">${statusText}</span>
                                </div>
                                <h4 style="font-size:14px;font-weight:700;color:#0F172A;line-height:1.35;margin:0 0 6px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    ${p.title}
                                </h4>
                                <p style="font-size:12px;color:#64748B;line-height:1.45;margin:0 0 12px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    ${p.address}
                                </p>
                                <div style="border-top:1px solid #F1F5F9;padding-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                    <span style="font-size:11.5px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${officerSub}</span>
                                    <button type="button" onclick="openOperatorModal(${p.id})" style="background:none;border:none;padding:0;color:#1E4FA8;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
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
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        let stack = document.getElementById('globalToastStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'globalToastStack';
            stack.setAttribute('aria-live', 'polite');
            stack.setAttribute('aria-atomic', 'false');
            stack.className = 'fixed bottom-5 right-5 z-[999999] flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none';
            document.body.appendChild(stack);
        }

        const toast = document.createElement('div');
        toast.className = 'global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#1E4FA8] rounded-[12px] px-4 py-3 transition-all duration-300 opacity-0 translate-y-2';
        toast.setAttribute('role', 'status');
        toast.innerHTML = `
            <div class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center shrink-0">
                <i data-lucide="bell-ring" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Laporan Baru #${esc(code || 'ADUAN')}</p>
                <p class="text-[11.5px] text-[#475569] mt-0.5 leading-snug">${esc(title || 'Aduan baru masuk dari warga. Peta diperbarui otomatis.')}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast')?.remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer transition-colors" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        `;
        stack.appendChild(toast);
        if (window.lucide) lucide.createIcons({ root: toast });
        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-y-2');
            toast.classList.add('opacity-100', 'translate-y-0');
        });
        setTimeout(() => {
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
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
                    let color = (p.status === 'COMPLETED' || p.status === 'CLOSED') ? '#047857' : (p.status === 'DISPATCHED' ? '#1E40AF' : (p.status === 'REJECTED' ? '#991B1B' : (['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(p.status) ? '#C2410C' : '#A16207')));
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
        if (label) label.innerText = 'Kondisi Awal';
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
        const s = String(status || '').toUpperCase();
        let activeStep = 1;
        let isDone = false;
        let hint = 'Menunggu penugasan regu';

        if (s === 'DISPATCHED') {
            activeStep = 2;
            hint = 'Regu telah ditugaskan';
        } else if (s === 'IN_PROGRESS' || s === 'WAITING_VERIFICATION' || s === 'REVISION_REQUIRED') {
            activeStep = 3;
            hint = s === 'WAITING_VERIFICATION' ? 'Tahap validasi mutu' : 'Sedang dikerjakan di lokasi';
        } else if (s === 'COMPLETED' || s === 'CLOSED') {
            activeStep = 4;
            isDone = true;
            hint = 'Penanganan tuntas';
        } else if (s === 'REJECTED') {
            activeStep = 1;
            hint = 'Tidak memenuhi kriteria';
        } else if (s === 'CANCELLED') {
            activeStep = 1;
            hint = 'Laporan dibatalkan';
        }

        const hintEl = document.getElementById('opModalProgressHint');
        if (hintEl) hintEl.textContent = hint;

        const fill = document.getElementById('opProgressFill');
        if (fill) {
            const widths = { 1: '0%', 2: '33.33%', 3: '66.66%', 4: '100%' };
            fill.style.width = widths[activeStep] || '0%';
            fill.style.backgroundColor = isDone ? '#047857' : '#1E4FA8';
        }

        timeline.querySelectorAll('[data-step]').forEach(el => {
            const stepNum = parseInt(el.dataset.step, 10);
            const dot = el.querySelector('.step-dot');
            const label = el.querySelector('.step-label');
            const sub = el.querySelector('.step-sub');
            const reached = stepNum <= activeStep;

            if (stepNum === 1 && sub && createdAtLabel) {
                sub.textContent = String(createdAtLabel).split(',')[0] || 'Tercatat';
            }
            if (dot) {
                dot.className = `step-dot w-3.5 h-3.5 rounded-full ${reached ? (isDone ? 'bg-[#047857]' : 'bg-[#1E4FA8]') : 'bg-[#E2E8F0]'} ring-[3px] ring-white transition-colors duration-300 shrink-0 block`;
            }
            if (label) {
                label.className = `step-label block text-[12.5px] leading-tight ${reached ? ((isDone && stepNum === 4) ? 'font-semibold text-[#047857]' : 'font-semibold text-[#0F172A]') : 'font-medium text-[#64748B]'}`;
            }
        });
    }

    function openOperatorModal(id) {
        const item = operatorComplaints.find(c => c.id === id);
        if (!item) return;

        document.getElementById('opModalCode').innerText = '#' + item.public_code;

        const typeBadge = document.getElementById('opModalTypeBadge');
        if (typeBadge) {
            typeBadge.innerText = item.damage_type === 'major' ? 'Kerusakan Ruas' : 'Kerusakan Titik';
        }

        // Solid Status Pill (Unified Palette)
        const statusBadge = document.getElementById('opModalStatusBadge');
        let statusLabel = item.status;
        let statusClass = 'bg-[#A16207] text-white';

        if (item.status === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusClass = 'bg-[#991B1B] text-white';
        } else if (item.status === 'CANCELLED') {
            statusLabel = 'Dibatalkan';
            statusClass = 'bg-[#64748B] text-white';
        } else if (item.status === 'COMPLETED' || item.status === 'CLOSED') {
            statusLabel = 'Selesai';
            statusClass = 'bg-[#047857] text-white';
        } else if (item.status === 'WAITING_VERIFICATION') {
            statusLabel = 'Validasi';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (item.status === 'IN_PROGRESS') {
            statusLabel = 'Dikerjakan';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (item.status === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusClass = 'bg-[#1E40AF] text-white';
        } else if (item.status === 'SUBMITTED' || item.status === 'VERIFIED') {
            statusLabel = 'Terverifikasi';
            statusClass = 'bg-[#A16207] text-white';
        } else if (item.status === 'REVISION_REQUIRED') {
            statusLabel = 'Revisi';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (item.status === 'REFERRED') {
            statusLabel = 'Diteruskan';
            statusClass = 'bg-[#334155] text-white';
        }

        statusBadge.innerText = statusLabel;
        statusBadge.className = `shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold leading-none whitespace-nowrap ${statusClass}`;
        document.getElementById('opModalCategoryBadge').innerText = item.category_name;
        document.getElementById('opModalDate').innerText = (item.created_at_full || '-').split(',')[0];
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
        if (fullAddressEl) {
            fullAddressEl.innerText = (item.address || 'Alamat lokasi tidak tersedia')
                .replace(/Kabupaten\s+Kolaka\s+Utara/gi, 'Kabupaten')
                .replace(/,\s*Sulawesi\s+Tenggara/gi, '')
                .trim();
        }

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
                const leaderName = item.team_leader_name || item.officer_name || 'Koordinator Regu';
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

        // 1 & 2. Smart Adaptive Photo Stage (1:1 Landing Page — 1 Wide Photo if Before-Only, 2 Side-by-Side if Before & After)
        const photoGrid = document.getElementById('opModalPhotoGrid');
        const citizenPhotoSection = document.getElementById('opModalCitizenPhotoSection');
        _opCitizenPhotos = item.citizen_photos && item.citizen_photos.length > 0
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);
        _opCitizenPhotoIdx = 0;

        const officerPhotoSection = document.getElementById('opModalOfficerPhotoSection');
        _opOfficerPhotos = item.officer_photos && item.officer_photos.length > 0
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : []);
        _opOfficerPhotoIdx = Math.max(0, _opOfficerPhotos.length - 1);

        const hasBefore = _opCitizenPhotos.length > 0;
        const hasAfter = _opOfficerPhotos.length > 0;

        if (photoGrid) {
            photoGrid.classList.toggle('hidden', !hasBefore && !hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-2', hasBefore && hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-1', !(hasBefore && hasAfter));
        }

        if (hasBefore) {
            updateOpCitizenPhotoView();
            if (citizenPhotoSection) citizenPhotoSection.classList.remove('hidden');
        } else if (citizenPhotoSection) {
            citizenPhotoSection.classList.add('hidden');
        }

        if (hasAfter) {
            updateOpOfficerPhotoView();
            if (officerPhotoSection) officerPhotoSection.classList.remove('hidden');
        } else if (officerPhotoSection) {
            officerPhotoSection.classList.add('hidden');
        }
        if (window.lucide) window.lucide.createIcons();

        // Ruas Panjang Strip (1:1 Landing Page)
        const majorBox = document.getElementById('opModalMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                const rlClean = (item.road_length || '').toString().replace(/\s*(meter|m)\s*$/i, '').trim();
                const rlEl = document.getElementById('opModalRoadLength');
                if (rlEl) rlEl.innerText = rlClean ? rlClean + ' Meter' : 'Belum diukur';
                document.getElementById('opModalRoadCondition').innerText = item.road_condition || 'Rusak Parah / Berlubang';
                const sc = document.getElementById('opModalStartCoords');
                const ec = document.getElementById('opModalEndCoords');
                if (sc) sc.innerText = `${item.latitude}, ${item.longitude}`;
                if (ec) ec.innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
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
            sp.innerText = teruskan ? 'Teruskan' : (sp.classList.contains('sm:hidden') ? 'Tugaskan' : 'Konfirmasi & Tugaskan');
        });
        btn.classList.toggle('bg-[#C2410C]', teruskan);
        btn.classList.toggle('hover:bg-[#9A3412]', teruskan);
        btn.classList.toggle('bg-[#1E4FA8]', !teruskan);
        btn.classList.toggle('hover:bg-[#173F88]', !teruskan);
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
            typeBadge.className = 'shrink-0 px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center gap-1 whitespace-nowrap';
            typeBadge.innerHTML = `<span>${item.damage_type === 'major' ? 'Kerusakan Ruas' : 'Kerusakan Titik'}</span>`;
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
        if (selectEl) {
            selectEl.value = currentTeamId || '';
            selectEl.dispatchEvent(new Event('change'));
        }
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

    // Filter Kategori & Pencarian Real-time untuk Semua Tab (Verifikasi, Penugasan, Ditugaskan, Dikerjakan, Validasi, Arsip)
    function setOperatorLayout(mode) {
        try { localStorage.setItem('siappik_operator_layout', mode); } catch (e) {}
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
            listBtn.className = `h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ${mode === 'list' ? 'bg-[#1E4FA8] text-white font-semibold' : 'text-[#475569] hover:text-[#0F172A] font-medium'}`;
            gridBtn.className = `h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ${mode === 'grid' ? 'bg-[#1E4FA8] text-white font-semibold' : 'text-[#475569] hover:text-[#0F172A] font-medium'}`;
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
        if (total === 0 || totalPages <= 1) {
            controlsEl.innerHTML = '';
            return;
        }

        const btnBase = 'h-8 min-w-[32px] px-3 rounded-full border-0 text-[12px] font-semibold transition-colors cursor-pointer inline-flex items-center justify-center';
        const btnIdle = `${btnBase} bg-[#F1F5F9] text-[#334155] hover:bg-[#E2E8F0]`;
        const btnActive = `${btnBase} bg-[#1E4FA8] text-white font-semibold`;
        const btnDisabled = 'h-8 px-3 rounded-full border-0 bg-[#F8FAFC] text-[#94A3B8] text-[12px] font-medium cursor-not-allowed inline-flex items-center justify-center';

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
            resetBtn.classList.toggle('inline-flex', hasActiveFilter);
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
        const savedOpLayout = (()=>{ try { return localStorage.getItem('siappik_operator_layout'); } catch(e) { return null; } })();
        if (window.innerWidth < 768) {
            setOperatorLayout('grid');
        } else if (savedOpLayout === 'grid' || savedOpLayout === 'list') {
            setOperatorLayout(savedOpLayout);
        }
        applyFilters(true);
    });

    function resetFilters() {
        const searchInput = document.getElementById('filterSearchInput');
        const catSelect = document.getElementById('filterCategorySelect');
        const damageTypeSelect = document.getElementById('filterDamageTypeSelect');
        const archiveSelect = document.getElementById('filterArchiveStatusSelect');

        if (searchInput) searchInput.value = '';
        if (catSelect) { catSelect.value = 'ALL'; catSelect.dispatchEvent(new Event('change')); }
        if (damageTypeSelect) { damageTypeSelect.value = 'ALL'; damageTypeSelect.dispatchEvent(new Event('change')); }
        if (archiveSelect) { archiveSelect.value = 'ALL'; archiveSelect.dispatchEvent(new Event('change')); }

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

    // Modal Konfirmasi Minta Revisi Personil Lapangan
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
