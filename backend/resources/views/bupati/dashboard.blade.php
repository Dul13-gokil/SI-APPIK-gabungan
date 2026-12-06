@extends('layouts.app')

@section('title', 'Pusat Kendali Eksekutif Kepala Dinas - Sistem Pengaduan')
@section('header_title', 'Pusat Kendali Eksekutif Kepala Dinas')

@section('content')
@php
    $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';
@endphp

sdiv class="py-4 sm:py-6 space-y-5">

    s!-- 1. HEADER SECTION (Seragam Desain Admin) -->
    sdiv class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        sdiv>
            sh2 class="font-outfit font-bold text-lg sm:text-xl text-[#0F172A] leading-tight">
                Pemantauan Eksekutif Pengaduan Infrastruktur
            s/h2>
        s/div>
        sdiv class="flex items-center gap-2 shrink-0">
            sspan class="px-3.5 py-2 rounded-lg bg-white text-[#0F172A] text-xs font-semibold border border-[#E2E8F0] flex items-center gap-2">
                si data-lucide="clock" class="w-4 h-4 text-[#2563EB]">s/i>
                sspan class="live-wita-clock">{{ $todayStr }}s/span>
            s/span>
        s/div>
    s/div>

    s!-- 2. RINGKASAN KPI EKSEKUTIF -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    s!-- 3. MENU TAB EKSEKUTIF (DIPINDAHKAN KE SIDEBAR ACCORDION) -->
    sdiv class="hidden grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-2.5 w-full">
        s!-- 1. Tab Peta & Laporan -->
        sbutton type="button" onclick="switchBupatiTab('executive')" id="tabBtn-executive"
            class="bupati-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-[#2563EB] text-white border-[#2563EB]">
            si data-lucide="map" class="w-4 h-4 shrink-0 text-current">s/i>
            sdiv class="min-w-0 flex-1">
                sspan class="text-[11px] sm:text-xs font-bold block leading-tight">Peta &amp; Laporan Kinerjas/span>
            s/div>
        s/button>

        s!-- 2. Tab Daftar Aduan -->
        sbutton type="button" onclick="switchBupatiTab('complaints')" id="tabBtn-complaints"
            class="bupati-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]">
            si data-lucide="layers" class="w-4 h-4 shrink-0 text-current">s/i>
            sdiv class="min-w-0 flex-1">
                sspan class="text-[11px] sm:text-xs font-bold block leading-tight">Daftar Aduans/span>
            s/div>
            sspan class="tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200">{{ $allComplaints->count() }}s/span>
        s/button>

        s!-- 3. Tab Arsip Aduan -->
        sbutton type="button" onclick="switchBupatiTab('archive')" id="tabBtn-archive"
            class="bupati-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]">
            si data-lucide="archive" class="w-4 h-4 shrink-0 text-current">s/i>
            sdiv class="min-w-0 flex-1">
                sspan class="text-[11px] sm:text-xs font-bold block leading-tight">Arsip Aduans/span>
            s/div>
            sspan class="tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200">{{ $archivedComplaints->count() }}s/span>
        s/button>
    s/div>

    s!-- Tab 1: Peta Wilayah GIS -->
    sdiv id="tabContent-executive" class="space-y-6">
        s!-- PETA SEBARAN & DIREKTORI 15 KECAMATAN (SPLIT GIS V2) -->
        @include('partials.role_split_gis', [
            'mapId' => 'bupatiMap',
            'prefix' => 'bupati',
            'focusFn' => 'focusDistrictOnMap',
            'mapTitle' => 'Peta Spasial',
            'districtStats' => $districtStats
        ])
    s/div>

    s!-- Tab 4: Laporan Kinerja -->
    sdiv id="tabContent-reporting" class="hidden space-y-6">
        @include('partials.executive_monitoring_reporting')
    s/div>

    s!-- Tab 2: Daftar Seluruh Pengaduan -->
    sdiv id="tabContent-complaints" class="hidden space-y-4">
        sdiv class="card-white rounded-2xl p-5 sm:p-6 bg-white border border-[#E2E8F0] shadow-xs space-y-4">
            s!-- Header & Filter Bar Terpadu (Seragam Daftar Pengguna & Daftar Aduan) -->
            sdiv class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                sdiv class="flex items-center gap-2.5 shrink-0">
                    sdiv class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                        si data-lucide="layers" class="w-4 h-4">s/i>
                    s/div>
                    sh3 class="font-outfit font-bold text-sm sm:text-base text-[#0F172A]">Daftar Pengaduan Infrastrukturs/h3>
                s/div>

                sdiv class="flex flex-wrap items-center gap-2 flex-1 xl:justify-end">
                    sdiv class="relative flex-1 min-w-[160px] sm:max-w-xs">
                        si data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">s/i>
                        sinput type="text" id="bupatiSearchInput" oninput="filterBupatiTable()"
                            placeholder="Cari aduan, pelapor, atau alamat..."
                            class="w-full pl-9 pr-3 py-2 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] focus:bg-white transition">
                    s/div>

                    sselect id="bupatiCategorySelect" onchange="filterBupatiTable()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Kategori: Semuas/option>
                        @foreach($categories as $cat)
                            soption value="{{ $cat->id }}">{{ $cat->name }}s/option>
                        @endforeach
                    s/select>

                    sselect id="bupatiDamageTypeSelect" onchange="filterBupatiTable()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Tipe: Semuas/option>
                        soption value="minor">Titiks/option>
                        soption value="major">Berats/option>
                    s/select>

                    sselect id="bupatiStatusSelect" onchange="filterBupatiTable()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Status: Semuas/option>
                        soption value="SUBMITTED">Verifikasis/option>
                        soption value="DISPATCHED">Ditugaskans/option>
                        soption value="IN_PROGRESS">Dikerjakans/option>
                        soption value="COMPLETED">Selesais/option>
                        soption value="REJECTED">Ditolaks/option>
                    s/select>

                    sbutton type="button" id="bupatiResetBtn" onclick="resetBupatiFilters()"
                        class="hidden px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1 shrink-0 cursor-pointer">
                        si data-lucide="rotate-ccw" class="w-3.5 h-3.5">s/i>
                        sspan>Resets/span>
                    s/button>

                    s!-- Toggle Tata Letak Daftar / Petak (Rata Kanan) -->
                    sdiv class="inline-flex items-center p-0.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] shrink-0 ml-auto" role="group" aria-label="Tata letak semua pengaduan">
                        sbutton type="button" id="bupatiComplaintsLayoutBtn-list" onclick="setBupatiComplaintsLayout('list')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition cursor-pointer bg-[#2563EB] text-white">
                            si data-lucide="list" class="w-3.5 h-3.5">s/i>
                            sspan>Daftars/span>
                        s/button>
                        sbutton type="button" id="bupatiComplaintsLayoutBtn-grid" onclick="setBupatiComplaintsLayout('grid')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition cursor-pointer text-[#475569] hover:text-[#0F172A]">
                            si data-lucide="layout-grid" class="w-3.5 h-3.5">s/i>
                            sspan>Petaks/span>
                        s/button>
                    s/div>
                s/div>
            s/div>

            s!-- Table Pengaduan Terkini (Simetris, Rapih, Tanpa Scroll Horizontal) -->
            sdiv id="bupatiComplaintsTableWrap" class="rounded-xl border border-[#E2E8F0] overflow-hidden bg-white">
                stable class="block md:table w-full text-left text-xs text-slate-600">
                    sthead class="hidden md:table-header-group bg-slate-50 text-slate-700 font-bold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                        str>
                            sth class="py-3 px-3 w-28 whitespace-nowrap">Kode & Waktus/th>
                            sth class="py-3 px-3">Judul Aduan & Pelapors/th>
                            sth class="py-3 px-3 w-28 whitespace-nowrap">Kategoris/th>
                            sth class="py-3 px-3 w-24 whitespace-nowrap">Tipe Laporans/th>
                            sth class="py-3 px-3 w-24 text-center whitespace-nowrap">Statuss/th>
                            sth class="py-3 px-3 w-40 whitespace-nowrap">OPD & Petugass/th>
                        s/tr>
                    s/thead>
                    stbody id="bupatiTableBody" class="block md:table-row-group divide-y divide-slate-100 bg-white">
                        @forelse($allComplaints as $c)
                            @php
                                $firstPhoto = $c->photos->first();
                                $firstPhotoUrl = $firstPhoto ? ($firstPhoto->url ?? asset('storage/' . $firstPhoto->storage_key)) : null;
                                $statusBadgeClass = match($c->status) {
                                    'COMPLETED', 'CLOSED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'WAITING_VERIFICATION' => 'bg-amber-50 text-amber-700 border-amber-300',
                                    'IN_PROGRESS' => 'bg-amber-50 text-amber-700 border-amber-300',
                                    'DISPATCHED' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                                    'SUBMITTED' => 'bg-red-50 text-red-700 border-red-200',
                                    'REJECTED' => 'bg-red-50 text-red-700 border-red-200',
                                    'REVISION_REQUIRED' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default => 'bg-red-50 text-[#EF4444] border-red-200'
                                };
                                $statusLabel = match($c->status) {
                                    'COMPLETED', 'CLOSED' => 'SELESAI',
                                    'WAITING_VERIFICATION' => 'DIPROSES',
                                    'IN_PROGRESS' => 'DIKERJAKAN',
                                    'DISPATCHED' => 'DITUGASKAN',
                                    'SUBMITTED' => 'VERIFIKASI',
                                    'REJECTED' => 'DITOLAK',
                                    'REVISION_REQUIRED' => 'PERLU REVISI',
                                    default => 'VERIFIKASI'
                                };
                            @endphp
                            str onclick="openBupatiDetailModal({{ $c->id }})" class="bupati-complaint-row flex flex-col md:table-row gap-2 px-3.5 py-3 md:p-0 w-full hover:bg-slate-50/70 transition cursor-pointer"
                                data-code="{{ strtolower($c->public_code) }}"
                                data-title="{{ strtolower($c->title) }}"
                                data-reporter="{{ strtolower($c->user?->name ?? $c->citizen?->name ?? 'warga') }}"
                                data-address="{{ strtolower($c->address ?? '') }}"
                                data-category="{{ $c->category_id }}"
                                data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                                data-status="{{ $c->status }}">
                                std class="hidden md:table-cell py-2.5 px-3 align-middle whitespace-nowrap">
                                    sbutton type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})" class="font-mono font-bold text-[#0F172A] text-xs hover:underline text-left cursor-pointer">
                                        #{{ $c->public_code }}
                                    s/button>
                                    sdiv class="text-[10px] text-slate-400 font-sans mt-0.5">{{ $c->created_at?->diffForHumans() }}s/div>
                                s/td>
                                std class="block md:table-cell p-0 md:py-2.5 md:px-3 align-middle w-full md:w-auto min-w-0">
                                    sdiv class="flex items-center gap-2.5 min-w-0 group">
                                        sdiv class="relative w-11 h-11 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0 transition" title="Lihat Foto & Detail">
                                            @if($firstPhotoUrl)
                                                simg src="{{ $firstPhotoUrl }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                            @else
                                                sdiv class="w-full h-full flex items-center justify-center text-slate-300">
                                                    si data-lucide="image" class="w-4 h-4">s/i>
                                                s/div>
                                            @endif
                                        s/div>
                                        sdiv class="min-w-0 flex-1">
                                            sdiv class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                                sspan class="font-mono font-bold text-[#0F172A] text-[10px]">#{{ $c->public_code }}s/span>
                                                sspan class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border {{ $statusBadgeClass }}">{{ $statusLabel }}s/span>
                                            s/div>
                                            sdiv class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                                sspan class="font-bold text-slate-900 group-hover:text-[#2563EB] transition text-xs leading-snug truncate max-w-full md:max-w-[200px]" title="{{ $c->title }}">{{ $c->title }}s/span>
                                            s/div>
                                            sdiv class="text-[10.5px] text-slate-500 flex items-center gap-1 truncate max-w-full md:max-w-[240px]">
                                                si data-lucide="user" class="w-3 h-3 text-slate-400 shrink-0">s/i>
                                                sspan class="font-semibold text-slate-700 truncate">{{ $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar' }}s/span>
                                                sspan class="text-slate-300 shrink-0">•s/span>
                                                sspan class="truncate text-slate-400" title="{{ $c->address }}">{{ $c->address ?? 'Kabupaten' }}s/span>
                                            s/div>
                                        s/div>
                                    s/div>
                                s/td>
                                std class="hidden md:table-cell py-2.5 px-3 align-middle whitespace-nowrap">
                                    sspan class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[10.5px] whitespace-nowrap inline-block border border-slate-200/60 truncate max-w-[120px]" title="{{ $c->category?->name ?? 'Umum' }}">
                                        {{ $c->category?->name ?? 'Umum' }}
                                    s/span>
                                s/td>
                                std class="hidden md:table-cell py-2.5 px-3 align-middle whitespace-nowrap">
                                    @if($c->damage_type === 'major')
                                        sspan class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 whitespace-nowrap">
                                            sspan class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0">s/span>
                                            sspan>Berats/span>
                                        s/span>
                                    @else
                                        sspan class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 whitespace-nowrap">
                                            sspan class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0">s/span>
                                            sspan>Ringans/span>
                                        s/span>
                                    @endif
                                s/td>
                                std class="hidden md:table-cell py-2.5 px-3 text-center align-middle whitespace-nowrap">
                                    sspan class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $statusBadgeClass }} whitespace-nowrap">
                                        {{ $statusLabel }}
                                    s/span>
                                s/td>
                                std class="hidden md:table-cell py-2.5 px-3 align-middle">
                                    @if(in_array($c->status, ['IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED']) && ($c->latestDisposition?->department || $c->latestDisposition?->assignee))
                                        sdiv class="font-semibold text-slate-800 text-xs leading-snug truncate max-w-[160px]">{{ $c->latestDisposition?->department?->name ?? 'Dinas Teknis' }}s/div>
                                        sdiv class="text-[10.5px] text-slate-500 mt-0.5 flex items-center gap-1">
                                            si data-lucide="hard-hat" class="w-3 h-3 text-slate-400 shrink-0">s/i>
                                            sspan class="truncate max-w-[140px]">{{ $c->latestDisposition?->assignee?->name ?? 'Pengawas Lapangan' }}s/span>
                                        s/div>
                                    @else
                                        sspan class="text-[11px] text-slate-400 font-medium italic">Belum diambils/span>
                                    @endif
                                s/td>
                            s/tr>
                        @empty
                            str>
                                std colspan="6" class="py-8 text-center text-slate-400 text-xs">Belum ada data pengaduan masuk.s/td>
                            s/tr>
                        @endforelse
                        s!-- Empty Filter Row Notice -->
                        str id="bupatiEmptyFilterRow" class="hidden">
                            std colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                sdiv class="flex flex-col items-center justify-center gap-1">
                                    si data-lucide="filter-x" class="w-5 h-5 text-slate-300">s/i>
                                    sspan>Tidak ada laporan yang sesuai dengan filter pencarian.s/span>
                                s/div>
                            s/td>
                        s/tr>
                    s/tbody>
                s/table>
            s/div>

            s!-- Grid Kartu Semua Pengaduan (Tata Letak Petak) -->
            sdiv id="bupatiComplaintsGridWrap" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($allComplaints as $c)
                    @php
                        $cPhoto = $c->photos->first() ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) : null;
                        $cSt = $c->status?->value ?? $c->status;
                        $cStLabel = match($cSt) {
                            'COMPLETED', 'CLOSED' => 'SELESAI',
                            'WAITING_VERIFICATION' => 'DIPROSES',
                            'IN_PROGRESS' => 'DIKERJAKAN',
                            'DISPATCHED' => 'DITUGASKAN',
                            'REJECTED' => 'DITOLAK',
                            'REVISION_REQUIRED' => 'PERLU REVISI',
                            default => 'VERIFIKASI',
                        };
                        $cStClass = match($cSt) {
                            'COMPLETED', 'CLOSED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            'WAITING_VERIFICATION' => 'bg-amber-50 text-amber-700 border-amber-300',
                            'IN_PROGRESS', 'REVISION_REQUIRED' => 'bg-amber-50 text-amber-800 border-amber-300',
                            'DISPATCHED' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                            default => 'bg-red-50 text-red-700 border-red-200',
                        };
                    @endphp
                    sdiv onclick="if (window.innerWidth s 768) { openBupatiDetailModal({{ $c->id }}); }" class="bupati-complaint-card rounded-xl border border-[#E2E8F0] bg-white p-4 space-y-3 hover:border-[#2563EB] transition cursor-pointer md:cursor-default"
                        data-code="{{ strtolower($c->public_code) }}"
                        data-title="{{ strtolower($c->title) }}"
                        data-reporter="{{ strtolower($c->citizen?->name ?? '') }}"
                        data-address="{{ strtolower($c->address) }}"
                        data-status="{{ $cSt }}"
                        data-category="{{ $c->category_id ?? '' }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}">
                        sdiv class="flex items-center justify-between gap-2 flex-wrap">
                            sdiv class="flex items-center gap-1.5 flex-wrap">
                                sspan class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-mono text-[11px] font-semibold border border-[#E2E8F0]">#{{ $c->public_code }}s/span>
                                sspan class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">{{ ($c->damage_type ?? 'minor') === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik' }}s/span>
                                sspan class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-[#0F172A] border border-[#E2E8F0]">{{ $c->category?->name ?? 'Infrastruktur' }}s/span>
                            s/div>
                            sspan class="px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $cStClass }}">{{ $cStLabel }}s/span>
                        s/div>
                        sdiv class="flex gap-3 items-start">
                            sdiv onclick="openBupatiDetailModal({{ $c->id }})" class="w-20 h-20 rounded-xl overflow-hidden border border-[#E2E8F0] bg-slate-100 shrink-0 cursor-pointer">
                                @if($cPhoto)
                                    simg src="{{ $cPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                @else
                                    sdiv class="w-full h-full flex items-center justify-center text-slate-400 text-[10px]">Tanpa Fotos/div>
                                @endif
                            s/div>
                            sdiv class="min-w-0 flex-1 space-y-1">
                                sh4 class="font-outfit font-bold text-sm text-[#0F172A] truncate" title="{{ $c->title }}">{{ $c->title }}s/h4>
                                sp class="text-xs text-[#475569] truncate">{{ $c->address }}s/p>
                                sp class="text-[11px] text-[#475569]">Pelapor: sstrong class="text-[#0F172A]">{{ $c->citizen?->name ?? 'Warga' }}s/strong> • {{ $c->created_at?->diffForHumans() }}s/p>
                                sbutton type="button" onclick="openBupatiDetailModal({{ $c->id }})" class="hidden md:inline-flex text-xs font-bold text-[#2563EB] hover:underline items-center gap-1 cursor-pointer pt-0.5">
                                    sspan>Lihat Rincian Lengkap & Fotos/span>
                                    si data-lucide="arrow-right" class="w-3 h-3">s/i>
                                s/button>
                            s/div>
                        s/div>
                    s/div>
                @empty
                    sdiv class="col-span-full py-8 text-center text-[#475569] text-xs">Belum ada data pengaduan masuk.s/div>
                @endforelse
                sdiv id="bupatiEmptyFilterGrid" class="hidden col-span-full py-8 text-center text-[#475569] text-xs">
                    Tidak ada laporan yang sesuai dengan filter pencarian.
                s/div>
            s/div>

            s!-- Pagination Bar Semua Pengaduan (5 / 10 / 50 per halaman, default 10) -->
            sdiv id="bupatiComplaintsPaginationBar" class="pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                sdiv class="flex flex-wrap items-center gap-3 text-[#475569]">
                    sdiv class="flex items-center gap-2">
                        sspan class="font-medium">Tampilkan:s/span>
                        sselect id="bupatiComplaintsPageSizeSelect" onchange="changeBupatiComplaintsPageSize(this.value)" aria-label="Jumlah laporan per halaman"
                            class="text-xs font-semibold rounded-lg border border-[#E2E8F0] bg-white text-[#0F172A] px-2.5 py-1.5 focus:outline-none focus:border-[#2563EB] cursor-pointer">
                            soption value="5">5 laporans/option>
                            soption value="10" selected>10 laporans/option>
                            soption value="50">50 laporans/option>
                        s/select>
                    s/div>
                    sspan id="bupatiComplaintsPageInfo" class="font-medium">Menampilkan 0 dari 0 laporans/span>
                s/div>
                sdiv id="bupatiComplaintsPageControls" class="flex items-center gap-1 flex-wrap">s/div>
            s/div>
        s/div>
    s/div>

    s!-- Tab 3: Arsip Laporan -->
    sdiv id="tabContent-archive" class="hidden space-y-4">
        sdiv class="card-white rounded-2xl p-5 sm:p-6 bg-white border border-[#E2E8F0] shadow-xs space-y-4">
            s!-- Header & Filter Bar Terpadu (Seragam Daftar Pengguna & Daftar Aduan) -->
            sdiv class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                sdiv class="flex items-center gap-2.5 shrink-0">
                    sdiv class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                        si data-lucide="archive" class="w-4 h-4">s/i>
                    s/div>
                    sh3 class="font-outfit font-bold text-sm sm:text-base text-[#0F172A]">Arsip Aduan Infrastrukturs/h3>
                s/div>

                sdiv class="flex flex-wrap items-center gap-2 flex-1 xl:justify-end">
                    sdiv class="relative flex-1 min-w-[160px] sm:max-w-xs">
                        si data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">s/i>
                        sinput type="text" id="bupatiArchiveSearchInput" oninput="filterBupatiArchive()"
                            placeholder="Cari arsip aduan, kode, atau pelapor..."
                            class="w-full pl-9 pr-3 py-2 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] focus:bg-white transition">
                    s/div>

                    sselect id="bupatiArchiveCategorySelect" onchange="filterBupatiArchive()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Kategori: Semuas/option>
                        @foreach($categories as $cat)
                            soption value="{{ $cat->id }}">{{ $cat->name }}s/option>
                        @endforeach
                    s/select>

                    sselect id="bupatiArchiveDamageTypeSelect" onchange="filterBupatiArchive()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Tipe: Semuas/option>
                        soption value="minor">Titiks/option>
                        soption value="major">Berats/option>
                    s/select>

                    sselect id="bupatiArchiveStatusSelect" onchange="filterBupatiArchive()" 
                        class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition">
                        soption value="ALL">Status: Semuas/option>
                        soption value="COMPLETED">Selesais/option>
                        soption value="CANCELLED">Dibatalkans/option>
                        soption value="REJECTED">Ditolaks/option>
                    s/select>

                    sbutton type="button" id="bupatiArchiveResetBtn" onclick="resetBupatiArchiveFilters()"
                        class="hidden px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1 shrink-0 cursor-pointer">
                        si data-lucide="rotate-ccw" class="w-3.5 h-3.5">s/i>
                        sspan>Resets/span>
                    s/button>

                    s!-- Toggle Tata Letak Daftar / Petak (Rata Kanan) -->
                    sdiv class="inline-flex items-center p-0.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] shrink-0 ml-auto" role="group" aria-label="Tata letak arsip">
                        sbutton type="button" id="bupatiArchiveLayoutBtn-list" onclick="setBupatiArchiveLayout('list')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition cursor-pointer bg-[#2563EB] text-white">
                            si data-lucide="list" class="w-3.5 h-3.5">s/i>
                            sspan>Daftars/span>
                        s/button>
                        sbutton type="button" id="bupatiArchiveLayoutBtn-grid" onclick="setBupatiArchiveLayout('grid')"
                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1 transition cursor-pointer text-[#475569] hover:text-[#0F172A]">
                            si data-lucide="layout-grid" class="w-3.5 h-3.5">s/i>
                            sspan>Petaks/span>
                        s/button>
                    s/div>
                s/div>
            s/div>

            @if($archivedComplaints->isEmpty())
                sdiv class="py-12 text-center text-slate-400 text-xs">
                    Belum ada arsip laporan yang tuntas atau ditolak saat ini.
                s/div>
            @else
                s!-- Tabel Arsip Laporan (Tata Letak Daftar Seragam Admin) -->
                sdiv id="bupatiArchiveTableWrap" class="rounded-xl border border-[#E2E8F0] overflow-hidden md:overflow-x-auto bg-white">
                    stable class="block md:table w-full text-left text-xs text-slate-600">
                        sthead class="hidden md:table-header-group bg-[#F8FAFC] text-[#475569] font-bold border-b border-[#E2E8F0] uppercase tracking-wider text-[11px]">
                            str>
                                sth class="py-3 px-3 w-28 whitespace-nowrap">Kodes/th>
                                sth class="py-3 px-3">Judul &amp; Lokasis/th>
                                sth class="py-3 px-3 w-24 whitespace-nowrap">Tipes/th>
                                sth class="py-3 px-3 w-32 whitespace-nowrap">Kategoris/th>
                                sth class="py-3 px-3 w-32 whitespace-nowrap">Pelapors/th>
                                sth class="py-3 px-3 w-24 text-center whitespace-nowrap">Statuss/th>
                            s/tr>
                        s/thead>
                        stbody class="block md:table-row-group divide-y divide-[#E2E8F0]">
                            @foreach($archivedComplaints as $ac)
                                @php
                                    $acPhoto = $ac->photos->first() ? ($ac->photos->first()->url ?? asset('storage/' . $ac->photos->first()->storage_key)) : null;
                                    $acSt = $ac->status?->value ?? $ac->status;
                                    $acIsRejected = ($acSt === 'REJECTED');
                                    $acIsCancelled = ($acSt === 'CANCELLED');
                                @endphp
                                str onclick="openBupatiDetailModal({{ $ac->id }})" class="bupati-archive-row flex flex-col md:table-row gap-2 px-3.5 py-3 md:p-0 w-full hover:bg-slate-50/80 transition cursor-pointer"
                                    data-code="{{ strtolower($ac->public_code) }}"
                                    data-title="{{ strtolower($ac->title) }}"
                                    data-address="{{ strtolower($ac->address) }}"
                                    data-citizen="{{ strtolower($ac->citizen?->name ?? '') }}"
                                    data-category="{{ $ac->category_id ?? '' }}"
                                    data-damage-type="{{ $ac->damage_type ?? 'minor' }}"
                                    data-status="{{ $acSt }}">
                                    std class="hidden md:table-cell py-3 px-3 align-middle whitespace-nowrap">
                                        sbutton type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $ac->id }})" class="font-mono font-bold text-[#0F172A] hover:underline cursor-pointer">#{{ $ac->public_code }}s/button>
                                        sspan class="block text-[10px] text-[#475569]">{{ $ac->created_at?->diffForHumans() }}s/span>
                                    s/td>
                                    std class="block md:table-cell p-0 md:py-3 md:px-3 align-middle w-full md:w-auto min-w-0">
                                        sdiv class="flex items-center gap-2.5 min-w-0 group">
                                            sdiv class="w-10 h-10 rounded-lg overflow-hidden border border-[#E2E8F0] bg-slate-100 shrink-0">
                                                @if($acPhoto)
                                                    simg src="{{ $acPhoto }}" alt="Foto" class="w-full h-full object-cover">
                                                @else
                                                    sdiv class="w-full h-full flex items-center justify-center text-slate-400 text-[9px]">-s/div>
                                                @endif
                                            s/div>
                                            sdiv class="min-w-0 flex-1">
                                                sdiv class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                                    sspan class="font-mono font-bold text-[#0F172A] text-[10px]">#{{ $ac->public_code }}s/span>
                                                    @if($acIsRejected)
                                                        sspan class="px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-red-50 text-red-700 border border-red-200">DITOLAKs/span>
                                                    @elseif($acIsCancelled)
                                                        sspan class="px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200">DIBATALKANs/span>
                                                    @else
                                                        sspan class="px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">SELESAIs/span>
                                                    @endif
                                                s/div>
                                                sbutton type="button" onclick="openBupatiDetailModal({{ $ac->id }})" class="font-bold text-[#0F172A] hover:text-[#2563EB] truncate block w-full md:max-w-[260px] text-left cursor-pointer">{{ $ac->title }}s/button>
                                                sspan class="text-[11px] text-[#475569] truncate block w-full md:max-w-[260px]">{{ $ac->address }}s/span>
                                            s/div>
                                        s/div>
                                    s/td>
                                    std class="hidden md:table-cell py-3 px-3 align-middle whitespace-nowrap">
                                        sspan class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">{{ ($ac->damage_type ?? 'minor') === 'major' ? 'Berat' : 'Titik' }}s/span>
                                    s/td>
                                    std class="hidden md:table-cell py-3 px-3 align-middle whitespace-nowrap">
                                        sspan class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-[#0F172A] border border-[#E2E8F0]">{{ $ac->category?->name ?? 'Infrastruktur' }}s/span>
                                    s/td>
                                    std class="hidden md:table-cell py-3 px-3 align-middle font-semibold text-[#0F172A] whitespace-nowrap">{{ $ac->citizen?->name ?? 'Warga' }}s/td>
                                    std class="hidden md:table-cell py-3 px-3 align-middle text-center whitespace-nowrap">
                                        @if($acIsRejected)
                                            sspan class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">DITOLAKs/span>
                                        @elseif($acIsCancelled)
                                            sspan class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">DIBATALKANs/span>
                                        @else
                                            sspan class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">SELESAIs/span>
                                        @endif
                                    s/td>
                                s/tr>
                            @endforeach
                        s/tbody>
                    s/table>
                s/div>

                s!-- Grid Kartu Arsip (Tata Letak Petak) -->
                sdiv id="bupatiArchiveGridContainer" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($archivedComplaints as $ac)
                        @php
                            $isRejected = ($ac->status === 'REJECTED');
                            $beforePhoto = $ac->photos->where('type', 'evidence_before')->first() ?? $ac->photos->first();
                            $afterPhoto = $ac->photos->where('type', 'resolution_after')->first() ?? $ac->photos->last();
                            $beforeUrl = $beforePhoto ? ($beforePhoto->url ?? asset('storage/' . $beforePhoto->storage_key)) : null;
                            $afterUrl = $afterPhoto && $afterPhoto->id !== ($beforePhoto?->id) ? ($afterPhoto->url ?? asset('storage/' . $afterPhoto->storage_key)) : null;
                            $displayPhoto = $afterUrl ?: $beforeUrl;
                        @endphp
                        sdiv onclick="if (window.innerWidth s 768) { openBupatiDetailModal({{ $ac->id }}); }" class="bupati-archive-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                            data-code="{{ strtolower($ac->public_code) }}"
                            data-title="{{ strtolower($ac->title) }}"
                            data-address="{{ strtolower($ac->address ?? '') }}"
                            data-citizen="{{ strtolower($ac->citizen?->name ?? ($ac->user?->name ?? '')) }}"
                            data-category="{{ $ac->category_id }}"
                            data-damage-type="{{ $ac->damage_type ?? 'minor' }}"
                            data-status="{{ $ac->status }}">
                            
                            sdiv class="space-y-3">
                                s!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Status + Kategori (Kiri) & Waktu (Kanan) -->
                                sdiv class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                    sdiv class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                        sspan class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                            #{{ $ac->public_code }}
                                        s/span>
                                        sspan class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                            sspan class="w-1.5 h-1.5 rounded-full bg-red-500">s/span>
                                            sspan>{{ $ac->damage_type === 'major' ? 'Berat' : 'Titik' }}s/span>
                                        s/span>
                                        @if($isRejected)
                                            sspan class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold whitespace-nowrap shrink-0">
                                                DITOLAK
                                            s/span>
                                        @elseif($ac->status === 'CANCELLED')
                                            sspan class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-bold whitespace-nowrap shrink-0">
                                                DIBATALKAN
                                            s/span>
                                        @endif
                                        sspan class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $ac->category?->name ?? 'Infrastruktur' }}">
                                            {{ $ac->category?->name ?? 'Infrastruktur' }}
                                        s/span>
                                    s/div>
                                    sspan class="text-[11px] text-slate-400 font-medium whitespace-nowrap flex items-center gap-1 shrink-0">
                                        si data-lucide="clock" class="w-3 h-3 text-slate-300">s/i>
                                        sspan>{{ $ac->created_at->diffForHumans() }}s/span>
                                    s/span>
                                s/div>

                                s!-- 2. Konten Utama: 1 Foto Bukti + Rincian (Sejajar Sempurna Sesuai Gambar 2) -->
                                sdiv class="flex gap-4 items-stretch">
                                    sdiv class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs">
                                        @if($displayPhoto)
                                            simg src="{{ $displayPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                            @if($afterUrl)
                                                sspan class="absolute bottom-1.5 left-1.5 bg-emerald-800/90 text-white text-[9px] font-bold px-1.5 py-0.5 rounded shadow-xs">
                                                    Hasil Selesai
                                                s/span>
                                            @endif
                                        @else
                                            sdiv class="w-full h-full flex flex-col items-center justify-center text-slate-400 text-[10px] gap-1 p-2 text-center bg-slate-50">
                                                si data-lucide="image-off" class="w-5 h-5 text-slate-300">s/i>
                                                sspan>Tanpa Fotos/span>
                                            s/div>
                                        @endif
                                    s/div>

                                    s!-- Rincian Informasi Aduan: Sejajar Sempurna dengan Foto -->
                                    sdiv class="flex-1 min-w-0 flex flex-col justify-between py-0.5">
                                        s!-- Baris 1: Judul Laporan -->
                                        sdiv class="flex items-center justify-between gap-2 min-w-0">
                                            sh4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $ac->title }}">
                                                {{ $ac->title }}
                                            s/h4>
                                        s/div>

                                        s!-- Baris 2: Lokasi Fisik (1 Baris Rapi) -->
                                        sdiv class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                            si data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0">s/i>
                                            sspan class="truncate font-medium" title="{{ $ac->address }}">{{ $ac->address ?? 'Kabupaten' }}s/span>
                                        s/div>

                                        s!-- Baris 3: Info Pelapor & No Telepon (1 Baris Rapi) -->
                                        sdiv class="flex items-center gap-2 text-xs min-w-0">
                                            sdiv class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                                si data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0">s/i>
                                                sspan class="font-semibold text-slate-800 text-[11px] truncate">{{ $ac->citizen?->name ?? ($ac->user?->name ?? 'Warga') }}s/span>
                                                @if($ac->citizen?->phone ?? $ac->user?->phone)
                                                    sspan class="text-blue-300 shrink-0">•s/span>
                                                    sspan class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $ac->citizen?->phone ?? $ac->user?->phone }}s/span>
                                                @endif
                                            s/div>
                                        s/div>

                                        s!-- Baris 4: Tombol Detail Lengkap & Foto (1 Baris Rapi) -->
                                        sdiv class="relative z-10 hidden md:block">
                                            sbutton type="button" onclick="openBupatiDetailModal({{ $ac->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                                sspan>Lihat Rincian Lengkap & Fotos/span>
                                                si data-lucide="arrow-right" class="w-3.5 h-3.5">s/i>
                                            s/button>
                                        s/div>
                                    s/div>
                                s/div>
                            s/div>

                            s!-- 3. Footer: Status Arsip / Target SLA -->
                            @if($isRejected)
                                sdiv class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                                    sspan class="text-red-600 text-xs font-medium flex items-center gap-1">
                                        si data-lucide="x-circle" class="w-3.5 h-3.5">s/i>
                                        sspan>Laporan Ditolaks/span>
                                    s/span>
                                    sbutton type="button" onclick="openBupatiDetailModal({{ $ac->id }})" 
                                        class="py-1 px-3 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1 cursor-pointer" 
                                        title="Lihat Detail Lengkap">
                                        sspan>Rincians/span>
                                        si data-lucide="chevron-right" class="w-3 h-3">s/i>
                                    s/button>
                                s/div>
                            @else
                                @php
                                    $archiveDeadline = $ac->latestDisposition?->deadline 
                                        ? \Carbon\Carbon::parse($ac->latestDisposition->deadline) 
                                        : \Carbon\Carbon::parse($ac->created_at)->addDays($ac->damage_type === 'major' ? 7 : 2);
                                @endphp
                                sdiv class="pt-2 border-t border-slate-100">
                                    sdiv class="p-2.5 rounded-xl bg-blue-50/50 border border-blue-100/90 flex items-center justify-between text-[10px]">
                                        sspan class="flex items-center gap-1.5 text-slate-600 font-medium">
                                            si data-lucide="clock" class="w-3 h-3 text-[#2563EB] shrink-0">s/i>
                                            sspan>Target: sstrong class="text-slate-900 font-semibold">{{ $archiveDeadline->locale('id')->isoFormat('D MMM Y') }}s/strong>s/span>
                                        s/span>
                                        sspan class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 bg-blue-100/80 text-[#2563EB]">
                                            {{ $archiveDeadline->diffForHumans() }}
                                        s/span>
                                    s/div>
                                s/div>
                            @endif
                        s/div>
                    @endforeach
                s/div>

                s!-- Notifikasi Filter Kosong Tab Arsip -->
                sdiv id="bupatiArchiveEmptyNotice" class="hidden card-white rounded-2xl p-8 text-center text-slate-400 text-xs bg-white border border-slate-200">
                    Tidak ditemukan laporan arsip yang cocok dengan filter yang dipilih.
                s/div>

                s!-- Pagination Bar Arsip Laporan (5 / 10 / 50 per halaman, default 10) -->
                sdiv id="bupatiArchivePaginationBar" class="pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    sdiv class="flex flex-wrap items-center gap-3 text-[#475569]">
                        sdiv class="flex items-center gap-2">
                            sspan class="font-medium">Tampilkan:s/span>
                            sselect id="bupatiArchivePageSizeSelect" onchange="changeBupatiArchivePageSize(this.value)" aria-label="Jumlah arsip per halaman"
                                class="text-xs font-semibold rounded-lg border border-[#E2E8F0] bg-white text-[#0F172A] px-2.5 py-1.5 focus:outline-none focus:border-[#2563EB] cursor-pointer">
                                soption value="5">5 laporans/option>
                                soption value="10" selected>10 laporans/option>
                                soption value="50">50 laporans/option>
                            s/select>
                        s/div>
                        sspan id="bupatiArchivePageInfo" class="font-medium">Menampilkan 0 dari 0 laporans/span>
                    s/div>
                    sdiv id="bupatiArchivePageControls" class="flex items-center gap-1 flex-wrap">s/div>
                s/div>
            @endif
        s/div>
    s/div>

s/div>

s!-- Modal Detail Pengaduan Eksekutif -->
@push('modals')
@include('partials.complaint_detail_modal', ['role' => 'bupati'])
@endpush


@push('scripts')
s!-- Chart.js CDN -->
sscript src="https://cdn.jsdelivr.net/npm/chart.js">s/script>

sscript>
    const bupatiPoints = @json($mapPoints ?? []);
    let bupatiMapInstance = null;
    let bupatiActiveFilter = 'ALL';

    document.addEventListener('DOMContentLoaded', function() {
        initBupatiMap();
        initExecutiveMonitoringCharts();
        if (window.innerWidth s 768) {
            setBupatiLayout('grid');
            setBupatiArchiveLayout('grid');
        }
        filterBupatiTable(true);
        filterBupatiArchive(true);
    });

    // Switch Sub Menu Tab Navigation (Gambar 2)
    document.addEventListener('DOMContentLoaded', function() {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab && ['executive', 'complaints', 'archive', 'reporting'].includes(urlTab)) {
            switchBupatiTab(urlTab);
        }
    });

    function switchBupatiTab(tabName) {
        document.querySelectorAll('.bupati-tab-btn').forEach(btn => {
            btn.classList.remove('bg-[#2563EB]', 'text-white', 'border-[#2563EB]');
            btn.classList.add('bg-white', 'text-[#0F172A]', 'border-[#E2E8F0]', 'hover:bg-[#F8FAFC]');
            const badge = btn.querySelector('.tab-badge');
            if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200';
            const sub = btn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-blue-100');
                sub.classList.add('text-[#475569]');
            }
        });

        const activeBtn = document.getElementById('tabBtn-' + tabName);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-[#0F172A]', 'border-[#E2E8F0]', 'hover:bg-[#F8FAFC]');
            activeBtn.classList.add('bg-[#2563EB]', 'text-white', 'border-[#2563EB]');
            const badge = activeBtn.querySelector('.tab-badge');
            if (badge) badge.className = 'tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-white text-[#2563EB]';
            const sub = activeBtn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-[#475569]');
                sub.classList.add('text-blue-100');
            }
        }

        document.getElementById('tabContent-executive').classList.add('hidden');
        document.getElementById('tabContent-complaints').classList.add('hidden');
        document.getElementById('tabContent-archive').classList.add('hidden');
        const repEl = document.getElementById('tabContent-reporting');
        if (repEl) repEl.classList.add('hidden');

        document.getElementById('tabContent-' + tabName).classList.remove('hidden');

        if (typeof window.syncSidebarSubItemActive === 'function') {
            window.syncSidebarSubItemActive('bupati', tabName);
        }

        if (tabName === 'executive' && bupatiMapInstance) {
            setTimeout(() => {
                bupatiMapInstance.invalidateSize();
            }, 100);
        }
    }

    // Fungsi Fokus Wilayah Kecamatan di Peta Eksekutif
    function focusDistrictOnMap(lat, lon, name) {
        if (bupatiMapInstance && !isNaN(lat) && !isNaN(lon)) {
            bupatiMapInstance.flyTo([lat, lon], 13, { duration: 1.2 });
            const mapCard = document.getElementById('bupatiMap');
            if (mapCard) {
                mapCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    // Inisialisasi Peta Leaflet Eksekutif (Kabupaten)
    function initBupatiMap() {
        const mapEl = document.getElementById('bupatiMap');
        if (!mapEl) return;

        bupatiMapInstance = L.map('bupatiMap', { scrollWheelZoom: true }).setView([-3.50601, 120.88780], 12);
        window.bupatiMap = bupatiMapInstance;
        window.__roleMarkerLayers = window.__roleMarkerLayers || {};
        window.__roleMarkerLayers['bupati'] = L.featureGroup().addTo(bupatiMapInstance);
        window.bupatiComplaintsList = bupatiPoints;
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap | GIS Kabupaten'
        }).addTo(bupatiMapInstance);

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
                }).addTo(bupatiMapInstance);
            })
            .catch(err => console.log('Gagal memuat polygon batas Kabupaten:', err));

        if (bupatiPoints && bupatiPoints.length > 0) {
            const bounds = [];
            bupatiPoints.forEach(p => {
                const lat = parseFloat(p.latitude);
                const lng = parseFloat(p.longitude);
                if (!isNaN(lat) && !isNaN(lng)) {
                    let color = '#EF4444';
                    let statusText = 'VERIFIKASI';
                    let statusBg = '#FEF2F2';
                    let statusColor = '#991B1B';
                    let statusBorder = '#FECACA';
                    let iconSvg = `
                        ssvg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            scircle cx="12" cy="12" r="10"/>
                            sline x1="12" y1="8" x2="12" y2="12"/>
                            sline x1="12" y1="16" x2="12.01" y2="16"/>
                        s/svg>
                    `;

                    if (p.status === 'COMPLETED' || p.status === 'CLOSED') {
                        color = '#10B981';
                        statusText = 'SELESAI';
                        statusBg = '#ECFDF5';
                        statusColor = '#065F46';
                        statusBorder = '#A7F3D0';
                        iconSvg = `
                            ssvg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                spolyline points="20 6 9 17 4 12"/>
                            s/svg>
                        `;
                    } else if (p.status === 'REJECTED') {
                        color = '#DC2626';
                        statusText = 'DITOLAK';
                        statusBg = '#FEF2F2';
                        statusColor = '#991B1B';
                        statusBorder = '#FECACA';
                        iconSvg = `
                            ssvg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                sline x1="18" y1="6" x2="6" y2="18"/>
                                sline x1="6" y1="6" x2="18" y2="18"/>
                            s/svg>
                        `;
                    } else if (p.status === 'IN_PROGRESS' || p.status === 'REVISION_REQUIRED') {
                        color = '#F59E0B';
                        statusText = 'DIKERJAKAN';
                        statusBg = '#FEF3C7';
                        statusColor = '#92400E';
                        statusBorder = '#FDE68A';
                        iconSvg = `
                            ssvg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                spath d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                            s/svg>
                        `;
                    } else if (p.status === 'DISPATCHED') {
                        color = '#2563EB';
                        statusText = 'DITUGASKAN';
                        statusBg = '#EEF2FF';
                        statusColor = '#2563EB';
                        statusBorder = '#C7D2FE';
                        iconSvg = `
                            ssvg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                sline x1="22" y1="2" x2="11" y2="13"/>
                                spolygon points="22 2 15 22 11 13 2 9 22 2"/>
                            s/svg>
                        `;
                    } else if (p.status === 'WAITING_VERIFICATION') {
                        color = '#F59E0B';
                        statusText = 'DIPROSES';
                        statusBg = '#FEF3C7';
                        statusColor = '#92400E';
                        statusBorder = '#FDE68A';
                        iconSvg = `
                            ssvg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                spath d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                            s/svg>
                        `;
                    }

                    // Circular Badge Pin Marker Persis Gambar 5
                    const customPinIcon = L.divIcon({
                        className: 'custom-pin',
                        html: `
                            sdiv style="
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
                            s/div>
                        `,
                        iconSize: [26, 26],
                        iconAnchor: [13, 13]
                    });

                    const marker = L.marker([lat, lng], { icon: customPinIcon });
                    if (window.__roleMarkerLayers && window.__roleMarkerLayers['bupati']) {
                        window.__roleMarkerLayers['bupati'].addLayer(marker);
                    } else {
                        marker.addTo(bupatiMapInstance);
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
                        if (window.__roleMarkerLayers && window.__roleMarkerLayers['bupati']) {
                            window.__roleMarkerLayers['bupati'].addLayer(polyline);
                        } else {
                            polyline.addTo(bupatiMapInstance);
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
                        sdiv style="width:100%;background:#FFFFFF;border-top:3.5px solid #2563EB;border-radius:10px;overflow:hidden;font-family:'Inter','Outfit',system-ui,sans-serif;box-sizing:border-box;padding:16px 18px 14px 18px;">
                            sdiv style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                                sspan style="font-size:12px;font-weight:700;color:#475569;font-family:monospace;">#${p.public_code}s/span>
                                sspan style="font-size:11px;font-weight:700;background:${badgeSolidBg};color:#FFFFFF;padding:3px 10px;border-radius:5px;white-space:nowrap;">${statusText}s/span>
                            s/div>
                            sh4 style="font-size:14.5px;font-weight:800;color:#0F172A;line-height:1.35;margin:0 0 7px 0;font-family:'Outfit',system-ui,sans-serif;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                ${p.title}
                            s/h4>
                            sp style="font-size:12px;color:#475569;line-height:1.45;margin:0 0 12px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                ${p.address}
                            s/p>
                            sdiv style="border-top:1px solid #E2E8F0;padding-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                sspan style="font-size:11.5px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${officerSub}s/span>
                                sbutton type="button" onclick="openBupatiDetailModal(${p.id})" style="background:none;border:none;padding:0;color:#2563EB;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;s/button>
                            s/div>
                        s/div>
                    `;

                    marker.bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
                    bounds.push([lat, lng]);
                }
            });

            if (bounds.length > 0) {
                bupatiMapInstance.fitBounds(bounds, { padding: [35, 35] });
            }
        }
    }



    // Filter & Pencarian Tabel Bupati (Sesuai Gambar 5)
    function setBupatiComplaintsLayout(mode) {
        const tableWrap = document.getElementById('bupatiComplaintsTableWrap');
        const gridWrap = document.getElementById('bupatiComplaintsGridWrap');
        if (tableWrap && gridWrap) {
            tableWrap.classList.toggle('hidden', mode === 'grid');
            gridWrap.classList.toggle('hidden', mode !== 'grid');
        }
        const listBtn = document.getElementById('bupatiComplaintsLayoutBtn-list');
        const gridBtn = document.getElementById('bupatiComplaintsLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-2.5 py-1 rounded-md text-xs font-semibold flex items-center gap-1 transition cursor-pointer ${mode === 'list' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
            gridBtn.className = `px-2.5 py-1 rounded-md text-xs font-semibold flex items-center gap-1 transition cursor-pointer ${mode === 'grid' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
        }
    }

    function setBupatiArchiveLayout(mode) {
        const tableWrap = document.getElementById('bupatiArchiveTableWrap');
        const gridWrap = document.getElementById('bupatiArchiveGridContainer');
        if (tableWrap && gridWrap) {
            tableWrap.classList.toggle('hidden', mode === 'grid');
            gridWrap.classList.toggle('hidden', mode !== 'grid');
        }
        const listBtn = document.getElementById('bupatiArchiveLayoutBtn-list');
        const gridBtn = document.getElementById('bupatiArchiveLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-2.5 py-1 rounded-md text-xs font-semibold flex items-center gap-1 transition cursor-pointer ${mode === 'list' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
            gridBtn.className = `px-2.5 py-1 rounded-md text-xs font-semibold flex items-center gap-1 transition cursor-pointer ${mode === 'grid' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
        }
    }

    const bupatiPaginationState = {
        complaints: { page: 1, size: 10 },
        archive: { page: 1, size: 10 }
    };

    function renderBupatiPagination(key, matchedPrimary, matchedSecondary, infoId, controlsId, onPageChange) {
        const state = bupatiPaginationState[key];
        const total = matchedPrimary.length;
        const size = state.size;
        const totalPages = Math.max(1, Math.ceil(total / size));
        if (state.page > totalPages) state.page = totalPages;
        if (state.page s 1) state.page = 1;

        const startIdx = (state.page - 1) * size;
        const endIdx = Math.min(startIdx + size, total);

        matchedPrimary.forEach((el, idx) => {
            el.style.display = (idx >= startIdx && idx s endIdx) ? '' : 'none';
        });
        if (matchedSecondary && matchedSecondary.length) {
            matchedSecondary.forEach((el, idx) => {
                el.style.display = (idx >= startIdx && idx s endIdx) ? '' : 'none';
            });
        }

        const infoEl = document.getElementById(infoId);
        if (infoEl) {
            infoEl.innerHTML = total === 0
                ? 'sspan class="hidden sm:inline">Menampilkan s/span>0 dari 0 laporan'
                : `sspan class="hidden sm:inline">Menampilkan s/span>${startIdx + 1}–${endIdx} dari ${total} laporan`;
        }

        const controlsEl = document.getElementById(controlsId);
        if (!controlsEl) return;
        if (total === 0) {
            controlsEl.innerHTML = '';
            return;
        }

        const btnBase = 'px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer';
        const btnIdle = `${btnBase} bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-slate-100`;
        const btnActive = `${btnBase} bg-[#2563EB] border-[#2563EB] text-white`;
        const btnDisabled = 'px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-slate-100 text-slate-400 text-xs font-semibold cursor-not-allowed';

        let html = state.page > 1
            ? `sbutton type="button" class="${btnIdle}" onclick="${onPageChange}(${state.page - 1})">Sebelumnyas/button>`
            : `sbutton type="button" class="${btnDisabled}" disabled>Sebelumnyas/button>`;

        for (let p = 1; p s= totalPages; p++) {
            if (totalPages > 7 && p > 2 && p s totalPages - 1 && Math.abs(p - state.page) > 1) {
                if (p === 3 || p === totalPages - 2) html += `sspan class="px-1.5 text-[#475569]">…s/span>`;
                continue;
            }
            html += `sbutton type="button" class="${p === state.page ? btnActive : btnIdle}" onclick="${onPageChange}(${p})">${p}s/button>`;
        }

        html += state.page s totalPages
            ? `sbutton type="button" class="${btnIdle}" onclick="${onPageChange}(${state.page + 1})">Berikutnyas/button>`
            : `sbutton type="button" class="${btnDisabled}" disabled>Berikutnyas/button>`;

        controlsEl.innerHTML = html;
    }

    function changeBupatiComplaintsPageSize(size) {
        bupatiPaginationState.complaints.size = parseInt(size, 10) || 10;
        bupatiPaginationState.complaints.page = 1;
        filterBupatiTable(false);
    }

    function goBupatiComplaintsPage(page) {
        bupatiPaginationState.complaints.page = page;
        filterBupatiTable(false);
    }

    function changeBupatiArchivePageSize(size) {
        bupatiPaginationState.archive.size = parseInt(size, 10) || 10;
        bupatiPaginationState.archive.page = 1;
        filterBupatiArchive(false);
    }

    function goBupatiArchivePage(page) {
        bupatiPaginationState.archive.page = page;
        filterBupatiArchive(false);
    }

    function filterBupatiTable(resetPage = true) {
        if (resetPage) bupatiPaginationState.complaints.page = 1;
        const query = (document.getElementById('bupatiSearchInput')?.value || '').toLowerCase().trim();
        const selectedCategory = document.getElementById('bupatiCategorySelect')?.value || 'ALL';
        const selectedDamageType = document.getElementById('bupatiDamageTypeSelect')?.value || 'ALL';
        const selectedStatus = document.getElementById('bupatiStatusSelect')?.value || 'ALL';
        const rows = document.querySelectorAll('.bupati-complaint-row');
        const cards = document.querySelectorAll('.bupati-complaint-card');

        const matchedRows = [];
        const matchedCards = [];
        const matchesElement = (el) => {
            const code = el.getAttribute('data-code') || '';
            const title = el.getAttribute('data-title') || '';
            const reporter = el.getAttribute('data-reporter') || '';
            const address = el.getAttribute('data-address') || '';
            const status = el.getAttribute('data-status') || '';
            const categoryId = el.getAttribute('data-category') || '';
            const damageType = el.getAttribute('data-damage-type') || 'minor';

            const matchQuery = !query || code.includes(query) || title.includes(query) || reporter.includes(query) || address.includes(query);
            const matchCategory = (selectedCategory === 'ALL' || categoryId === selectedCategory);
            const matchDamageType = (selectedDamageType === 'ALL' || damageType === selectedDamageType);
            
            let matchStatus = true;
            if (selectedStatus !== 'ALL') {
                if (selectedStatus === 'IN_PROGRESS') {
                    matchStatus = (status === 'IN_PROGRESS');
                } else if (selectedStatus === 'DISPATCHED') {
                    matchStatus = (status === 'DISPATCHED');
                } else if (selectedStatus === 'COMPLETED') {
                    matchStatus = (status === 'COMPLETED' || status === 'CLOSED');
                } else if (selectedStatus === 'SUBMITTED') {
                    matchStatus = (status === 'SUBMITTED' || status === 'VERIFIED');
                } else {
                    matchStatus = (status === selectedStatus);
                }
            }
            return (matchQuery && matchCategory && matchDamageType && matchStatus);
        };

        rows.forEach((row, idx) => {
            if (matchesElement(row)) {
                matchedRows.push(row);
                if (cards[idx]) matchedCards.push(cards[idx]);
            } else {
                row.style.display = 'none';
                if (cards[idx]) cards[idx].style.display = 'none';
            }
        });

        const visibleCount = matchedRows.length;
        const countBadge = document.getElementById('bupatiCountBadge');
        if (countBadge) {
            countBadge.innerText = visibleCount + ' Laporan';
        }

        const emptyRow = document.getElementById('bupatiEmptyFilterRow');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleCount > 0);
        }
        const emptyGrid = document.getElementById('bupatiEmptyFilterGrid');
        if (emptyGrid) {
            emptyGrid.classList.toggle('hidden', visibleCount > 0);
        }

        const hasActiveFilter = (query !== '' || selectedCategory !== 'ALL' || selectedDamageType !== 'ALL' || selectedStatus !== 'ALL');
        const resetBtn = document.getElementById('bupatiResetBtn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !hasActiveFilter);

        renderBupatiPagination('complaints', matchedRows, matchedCards, 'bupatiComplaintsPageInfo', 'bupatiComplaintsPageControls', 'goBupatiComplaintsPage');
    }

    // Filter & Pencarian Arsip Bupati (Sesuai Gambar 2)
    function filterBupatiArchive(resetPage = true) {
        if (resetPage) bupatiPaginationState.archive.page = 1;
        const query = (document.getElementById('bupatiArchiveSearchInput')?.value || '').toLowerCase().trim();
        const selectedCategory = document.getElementById('bupatiArchiveCategorySelect')?.value || 'ALL';
        const selectedDamageType = document.getElementById('bupatiArchiveDamageTypeSelect')?.value || 'ALL';
        const selectedStatus = document.getElementById('bupatiArchiveStatusSelect')?.value || 'ALL';
        const cards = document.querySelectorAll('.bupati-archive-card');
        const rows = document.querySelectorAll('.bupati-archive-row');

        const matchedCards = [];
        const matchedRows = [];
        cards.forEach((card, idx) => {
            const code = card.getAttribute('data-code') || '';
            const title = card.getAttribute('data-title') || '';
            const address = card.getAttribute('data-address') || '';
            const citizen = card.getAttribute('data-citizen') || '';
            const category = card.getAttribute('data-category') || '';
            const damageType = card.getAttribute('data-damage-type') || 'minor';
            const status = card.getAttribute('data-status') || '';

            const matchQuery = !query || code.includes(query) || title.includes(query) || address.includes(query) || citizen.includes(query);
            const matchCategory = (selectedCategory === 'ALL' || category === selectedCategory);
            const matchDamageType = (selectedDamageType === 'ALL' || damageType === selectedDamageType);
            
            let matchStatus = true;
            if (selectedStatus !== 'ALL') {
                if (selectedStatus === 'COMPLETED') {
                    matchStatus = (status === 'COMPLETED' || status === 'CLOSED');
                } else {
                    matchStatus = (status === selectedStatus);
                }
            }

            if (matchQuery && matchCategory && matchDamageType && matchStatus) {
                matchedCards.push(card);
                if (rows[idx]) matchedRows.push(rows[idx]);
            } else {
                card.style.display = 'none';
                if (rows[idx]) rows[idx].style.display = 'none';
            }
        });

        const visibleCount = matchedCards.length;
        const countBadge = document.getElementById('bupatiArchiveCountBadge');
        if (countBadge) {
            countBadge.innerText = visibleCount + ' Laporan';
        }
        const emptyNotice = document.getElementById('bupatiArchiveEmptyNotice');
        if (emptyNotice) {
            emptyNotice.classList.toggle('hidden', visibleCount > 0);
        }

        const hasActiveFilter = (query !== '' || selectedCategory !== 'ALL' || selectedDamageType !== 'ALL' || selectedStatus !== 'ALL');
        const archiveResetBtn = document.getElementById('bupatiArchiveResetBtn');
        if (archiveResetBtn) archiveResetBtn.classList.toggle('hidden', !hasActiveFilter);

        renderBupatiPagination('archive', matchedCards, matchedRows, 'bupatiArchivePageInfo', 'bupatiArchivePageControls', 'goBupatiArchivePage');
    }

    function resetBupatiFilters() {
        const q = document.getElementById('bupatiSearchInput');
        const cat = document.getElementById('bupatiCategorySelect');
        const dt = document.getElementById('bupatiDamageTypeSelect');
        const st = document.getElementById('bupatiStatusSelect');
        if (q) q.value = '';
        if (cat) cat.value = 'ALL';
        if (dt) dt.value = 'ALL';
        if (st) st.value = 'ALL';
        filterBupatiTable();
    }

    function resetBupatiArchiveFilters() {
        const q = document.getElementById('bupatiArchiveSearchInput');
        const cat = document.getElementById('bupatiArchiveCategorySelect');
        const dt = document.getElementById('bupatiArchiveDamageTypeSelect');
        const st = document.getElementById('bupatiArchiveStatusSelect');
        if (q) q.value = '';
        if (cat) cat.value = 'ALL';
        if (dt) dt.value = 'ALL';
        if (st) st.value = 'ALL';
        filterBupatiArchive();
    }

    // Inisialisasi Data Pengaduan Bupati untuk Modal Terpusat
    window.bupatiComplaintsMap = @json($complaintsDetailMap ?? []);

    function openBupatiDetailModal(complaintId) {
        if (window.openSharedDetailModal) {
            window.openSharedDetailModal(complaintId, 'bupati');
        }
    }

    function closeBupatiDetailModal() {
        if (window.closeSharedDetailModal) {
            window.closeSharedDetailModal('bupati');
        }
    }

    function _legacy_openBupatiDetailModal(complaintId) {
        const item = bupatiComplaintsMap[complaintId];
        if (!item) return;

        // 1. Kode & Kategori
        document.getElementById('bmCode').innerText = '#' + item.public_code;
        document.getElementById('bmCategory').innerText = item.category_name || 'Infrastruktur';
        
        // 2. Status Badge Harmonized
        let statusBadge = item.status;
        let statusBg = 'bg-slate-100 text-slate-700 border-slate-200';
        if (item.status === 'COMPLETED' || item.status === 'CLOSED') {
            statusBadge = 'SELESAI';
            statusBg = 'bg-emerald-50 text-[#10B981] border-emerald-200';
        } else if (item.status === 'WAITING_VERIFICATION') {
            statusBadge = 'DIPROSES';
            statusBg = 'bg-amber-50 text-amber-700 border-amber-300';
        } else if (item.status === 'IN_PROGRESS') {
            statusBadge = 'DIKERJAKAN';
            statusBg = 'bg-amber-50 text-amber-700 border-amber-300';
        } else if (item.status === 'DISPATCHED') {
            statusBadge = 'DITUGASKAN';
            statusBg = 'bg-blue-50 text-[#2563EB] border-blue-200';
        } else if (item.status === 'REJECTED') {
            statusBadge = 'DITOLAK';
            statusBg = 'bg-red-50 text-[#DC2626] border-red-200';
        } else {
            statusBadge = 'VERIFIKASI';
            statusBg = 'bg-red-50 text-[#EF4444] border-red-200';
        }

        const stEl = document.getElementById('bmStatus');
        stEl.innerText = statusBadge;
        stEl.className = `shrink-0 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-xs font-bold border whitespace-nowrap ${statusBg}`;

        // 3. Tipe Kerusakan Badge (Merah Konsisten)
        const typeBadge = document.getElementById('bmType');
        if (typeBadge) {
            typeBadge.className = 'shrink-0 px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-full text-[10.5px] sm:text-xs font-bold bg-red-50 text-red-700 border border-red-200 inline-flex items-center gap-1 sm:gap-1.5 whitespace-nowrap';
            typeBadge.innerHTML = `sspan class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0">s/span>sspan>${item.damage_type === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik'}s/span>`;
        }

        // 4. Judul, Tanggal, & Koordinat
        document.getElementById('bmTitle').innerText = item.title || 'Laporan Pengaduan';
        document.getElementById('bmCreated').innerText = item.created_at_full || item.created_at_formatted || '-';
        document.getElementById('bmCoords').innerText = (item.latitude && item.longitude) ? `${item.latitude}, ${item.longitude}` : 'Tidak tercatat';
        document.getElementById('bmDescription').innerText = item.description || 'Tidak ada keterangan tambahan.';

        // 5. Uraian Wilayah Administrasi 4-Kotak
        const adm = parseAdministrativeAddress(item.address);
        const bmRoadEl = document.getElementById('bmRoad');
        const bmVillageEl = document.getElementById('bmVillage');
        const bmDistrictEl = document.getElementById('bmDistrict');
        const bmRegencyEl = document.getElementById('bmRegency');
        if (bmRoadEl) bmRoadEl.innerText = adm.road;
        if (bmVillageEl) bmVillageEl.innerText = adm.village;
        if (bmDistrictEl) bmDistrictEl.innerText = adm.district;
        if (bmRegencyEl) bmRegencyEl.innerText = adm.regency;

        const addressEl = document.getElementById('bmAddress');
        if (addressEl) addressEl.innerText = item.address || 'Alamat lokasi tidak tercatat';

        // 6. Identitas Pelapor Aduan
        const citizenNameEl = document.getElementById('bmReporter');
        const citizenPhoneEl = document.getElementById('bmPhone');
        const citizenName = item.citizen_name || item.reporter_name || 'Warga Terdaftar';
        const citizenPhone = item.citizen_phone || item.reporter_phone || '-';
        if (citizenNameEl) citizenNameEl.innerText = citizenName;
        if (citizenPhoneEl) {
            citizenPhoneEl.innerText = citizenPhone;
            if (citizenPhone && citizenPhone !== '-') {
                citizenPhoneEl.href = 'tel:' + citizenPhone;
            } else {
                citizenPhoneEl.removeAttribute('href');
            }
        }

        // 7. Regu Penanganan Lapangan (Sesuai Permintaan: Menampilkan Regu, Ketua Regu, & Nomor HP)
        const officerCard = document.getElementById('bmOfficerCard');
        const teamNameEl = document.getElementById('bmTeamName');
        const officerDeptEl = document.getElementById('bmOfficerDept');
        const teamLeaderEl = document.getElementById('bmTeamLeader');
        const teamPhoneLink = document.getElementById('bmTeamPhone');
        const teamPhoneText = document.getElementById('bmTeamPhoneText');

        if (officerCard) {
            const isHandled = ['IN_PROGRESS', 'DISPATCHED', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);
            const hasDisposition = item.team_name || item.officer_name || item.assignee_name || item.department_name || item.instruction;
            if (isHandled && hasDisposition) {
                officerCard.classList.remove('hidden');

                // Tampilkan Nama Regu & Dinas
                const teamDisplayName = item.team_name 
                    ? (item.team_code ? `[${item.team_code}] ${item.team_name}` : item.team_name)
                    : (item.officer_name ? `Regu Petugas (${item.officer_name})` : 'Klaim Mandiri (Terbuka)');

                if (teamNameEl) teamNameEl.innerText = teamDisplayName;
                if (officerDeptEl) officerDeptEl.innerText = item.department_name || 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)';

                // Ketua Regu & Nomor Telepon
                const showOfficerIdentity = ['IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);
                const leaderName = item.team_leader || item.officer_name || item.assignee_name || 'Pengawas Lapangan';
                const leaderPhone = item.team_leader_phone || item.officer_phone || item.assignee_phone || '-';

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
                const assigneeEl = document.getElementById('bmAssignee');
                if (assigneeEl) assigneeEl.innerText = leaderName;
                const deptEl = document.getElementById('bmDepartment');
                if (deptEl) deptEl.innerText = item.department_name || 'Dinas Terkait';
                const officerPhoneEl = document.getElementById('bmOfficerPhone');
                if (officerPhoneEl) officerPhoneEl.innerText = leaderPhone;

                const deadlineBox = document.getElementById('bmDeadlineBox');
                if (deadlineBox) {
                    if (item.deadline) {
                        deadlineBox.classList.remove('hidden');
                        document.getElementById('bmDeadline').innerText = item.deadline;
                    } else {
                        deadlineBox.classList.add('hidden');
                    }
                }
                const instructionRow = document.getElementById('bmInstructionRow');
                if (instructionRow) {
                    if (item.instruction && item.instruction !== '-') {
                        instructionRow.classList.remove('hidden');
                        document.getElementById('bmInstruction').innerText = item.instruction;
                    } else {
                        instructionRow.classList.add('hidden');
                    }
                }
            } else {
                officerCard.classList.add('hidden');
            }
        }

        // 8. Foto Bukti Kerusakan Awal (Warga) & Galeri
        const photoBefore = document.getElementById('bmPhotoBefore');
        const photoBeforeContainer = document.getElementById('bmPhotoBeforeContainer');
        const gallery = document.getElementById('bmPhotoGallery');
        const photoLabel = document.getElementById('bmPhotoBeforeLabel');

        const citizenPhotos = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);

        if (citizenPhotos.length > 0) {
            photoBefore.src = citizenPhotos[0];
            photoBeforeContainer.classList.remove('hidden');
            if (photoLabel) photoLabel.innerText = 'Foto Bukti Kerusakan Jalan';
        } else {
            photoBeforeContainer.classList.add('hidden');
        }

        if (gallery) {
            gallery.innerHTML = '';
            if (citizenPhotos.length > 1) {
                gallery.classList.remove('hidden');
                citizenPhotos.forEach((url, idx) => {
                    const thumb = document.createElement('img');
                    thumb.src = url;
                    thumb.className = `w-14 h-14 rounded-xl object-cover cursor-pointer border-2 transition ${idx === 0 ? 'border-[#2563EB] ring-2 ring-blue-200' : 'border-slate-200 opacity-70 hover:opacity-100'}`;
                    thumb.onclick = () => {
                        photoBefore.src = url;
                        if (photoLabel) photoLabel.innerText = `Foto Bukti Kerusakan ${idx + 1} dari ${citizenPhotos.length}`;
                        gallery.querySelectorAll('img').forEach(img => {
                            img.className = 'w-14 h-14 rounded-xl object-cover cursor-pointer border-2 border-slate-200 opacity-70 hover:opacity-100 transition';
                        });
                        thumb.className = 'w-14 h-14 rounded-xl object-cover cursor-pointer border-2 border-[#2563EB] ring-2 ring-blue-200 transition';
                    };
                    gallery.appendChild(thumb);
                });
            } else {
                gallery.classList.add('hidden');
            }
        }

        // 8b. Foto Bukti Penanganan Pengawas Lapangan & Galeri
        const photoAfter = document.getElementById('bmPhotoAfter');
        const photoAfterContainer = document.getElementById('bmPhotoAfterContainer');
        const officerGallery = document.getElementById('bmPhotoOfficerGallery');
        const photoAfterLabel = document.getElementById('bmPhotoAfterLabel');

        const officerPhotos = (item.officer_photos && item.officer_photos.length > 0)
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : (item.photo_after_url ? [item.photo_after_url] : []));

        if (officerPhotos.length > 0) {
            photoAfter.src = officerPhotos[officerPhotos.length - 1];
            photoAfterContainer.classList.remove('hidden');
            if (photoAfterLabel) photoAfterLabel.innerText = 'Foto Bukti Penyelesaian Fisik';
        } else {
            photoAfterContainer.classList.add('hidden');
        }

        if (officerGallery) {
            officerGallery.innerHTML = '';
            if (officerPhotos.length > 1) {
                officerGallery.classList.remove('hidden');
                const lastIdx = officerPhotos.length - 1;
                officerPhotos.forEach((url, idx) => {
                    const thumb = document.createElement('img');
                    thumb.src = url;
                    thumb.className = `w-14 h-14 rounded-xl object-cover cursor-pointer border-2 transition ${idx === lastIdx ? 'border-emerald-600 ring-2 ring-emerald-200' : 'border-slate-200 opacity-70 hover:opacity-100'}`;
                    thumb.onclick = () => {
                        photoAfter.src = url;
                        if (photoAfterLabel) photoAfterLabel.innerText = `Foto Hasil Petugas ${idx + 1} dari ${officerPhotos.length}`;
                        officerGallery.querySelectorAll('img').forEach(img => {
                            img.className = 'w-14 h-14 rounded-xl object-cover cursor-pointer border-2 border-slate-200 opacity-70 hover:opacity-100 transition';
                        });
                        thumb.className = 'w-14 h-14 rounded-xl object-cover cursor-pointer border-2 border-emerald-600 ring-2 ring-emerald-200 transition';
                    };
                    officerGallery.appendChild(thumb);
                });
            } else {
                officerGallery.classList.add('hidden');
            }
        }

        // 9. Ruas Panjang Box
        const majorBox = document.getElementById('bmMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                document.getElementById('bmRoadLength').innerText = item.road_length || '≥ 500 Meter';
                document.getElementById('bmRoadCondition').innerText = item.road_condition || 'Jalan Tanah / Rusak';
                document.getElementById('bmStartCoords').innerText = `${item.latitude}, ${item.longitude}`;
                document.getElementById('bmEndCoords').innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // Tampilkan Modal (Zero Lag)
        const modalEl = document.getElementById('bupatiDetailModal');
        const scrollBox = modalEl.querySelector('.overflow-y-auto');
        if (scrollBox) scrollBox.scrollTop = 0;
        modalEl.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        if (window.lucide) {
            lucide.createIcons({ root: modalEl });
        }
    }

    function closeBupatiDetailModal() {
        const modalEl = document.getElementById('bupatiDetailModal');
        if (modalEl) modalEl.classList.add('hidden');
        document.body.style.overflow = '';
    }

    // Close on click outside or Escape
    window.addEventListener('click', function(e) {
        const modalEl = document.getElementById('bupatiDetailModal');
        if (e.target === modalEl) {
            closeBupatiDetailModal();
        }
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeBupatiDetailModal();
        }
    });
s/script>

{{-- Script JS Modal Detail Pengaduan Terpusat --}}
@include('partials.complaint_detail_modal_js')

{{-- Script JS Monitoring Eksekutif & Pelaporan Resmi --}}
@include('partials.executive_monitoring_reporting_js')
@endpush
@endsection
