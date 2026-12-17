@extends('layouts.app')

@section('title', 'Portal Monitoring Kepala Dinas - Sistem Pengaduan')
@section('header_title', 'Portal Monitoring Kepala Dinas')
@section('header_badge', 'Pemantauan Eksekutif Pengaduan Infrastruktur')

@section('content')
@php
    $allowedTabs = ['executive', 'complaints', 'archive', 'reporting'];
    $initialTab = in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'executive';
    $statusStyleHelper = function (?string $rawStatus): array {
        $s = strtoupper((string) $rawStatus);
        return match (true) {
            in_array($s, ['COMPLETED', 'CLOSED'], true) => ['Selesai', 'bg-[#047857] text-white'],
            $s === 'WAITING_VERIFICATION' => ['Validasi', 'bg-[#C2410C] text-white'],
            $s === 'IN_PROGRESS' => ['Diproses', 'bg-[#C2410C] text-white'],
            $s === 'REVISION_REQUIRED' => ['Revisi', 'bg-[#C2410C] text-white'],
            $s === 'DISPATCHED' => ['Ditugaskan', 'bg-[#1E40AF] text-white'],
            in_array($s, ['VERIFIED', 'SUBMITTED'], true) => ['Terverifikasi', 'bg-[#A16207] text-white'],
            $s === 'REFERRED' => ['Diteruskan', 'bg-[#061B44] text-white'],
            $s === 'REJECTED' => ['Ditolak', 'bg-[#991B1B] text-white'],
            $s === 'CANCELLED' => ['Dibatalkan', 'bg-[#64748B] text-white'],
            default => ['Terverifikasi', 'bg-[#A16207] text-white'],
        };
    };
@endphp

<div class="py-5 space-y-5">

    <!-- 1. RINGKASAN KPI EKSEKUTIF -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    <!-- 2. NAVIGASI TAB EKSEKUTIF (Borderless Modern Royal Blue Pills) -->
    <div class="flex flex-wrap items-center gap-2 no-print" role="tablist" aria-label="Menu Monitoring Kepala Dinas">
        <button type="button" id="bupatiTabBtn-executive" onclick="switchBupatiTab('executive')"
            class="bupati-tab-btn h-[38px] px-4 rounded-full text-[12.5px] transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap {{ $initialTab === 'executive' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
            <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Peta Wilayah GIS</span>
        </button>

        <button type="button" id="bupatiTabBtn-complaints" onclick="switchBupatiTab('complaints')"
            class="bupati-tab-btn h-[38px] px-4 rounded-full text-[12.5px] transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap {{ $initialTab === 'complaints' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
            <i data-lucide="layers" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Daftar Aduan</span>
            <span class="bupati-tab-badge px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $initialTab === 'complaints' ? 'bg-white/20 text-white' : 'bg-[#EEF3FA] text-[#1E4FA8]' }}">{{ $allComplaints->count() }}</span>
        </button>

        <button type="button" id="bupatiTabBtn-archive" onclick="switchBupatiTab('archive')"
            class="bupati-tab-btn h-[38px] px-4 rounded-full text-[12.5px] transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap {{ $initialTab === 'archive' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
            <i data-lucide="archive" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Arsip Aduan</span>
            <span class="bupati-tab-badge px-2 py-0.5 rounded-full text-[10.5px] font-bold {{ $initialTab === 'archive' ? 'bg-white/20 text-white' : 'bg-[#EEF3FA] text-[#1E4FA8]' }}">{{ $archivedComplaints->count() }}</span>
        </button>

        <button type="button" id="bupatiTabBtn-reporting" onclick="switchBupatiTab('reporting')"
            class="bupati-tab-btn h-[38px] px-4 rounded-full text-[12.5px] transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap {{ $initialTab === 'reporting' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
            <i data-lucide="bar-chart-3" class="w-3.5 h-3.5 shrink-0"></i>
            <span>Laporan Kinerja</span>
        </button>
    </div>

    <!-- TAB 1: PETA WILAYAH GIS -->
    <div id="tabContent-executive" class="{{ $initialTab === 'executive' ? '' : 'hidden' }} space-y-5">
        @include('partials.role_split_gis', [
            'mapId' => 'bupatiMap',
            'prefix' => 'bupati',
            'focusFn' => 'focusDistrictOnMap',
            'mapTitle' => 'Peta Spasial Kabupaten',
            'districtStats' => $districtStats,
        ])
    </div>

    <!-- TAB 2: DAFTAR SELURUH PENGADUAN (1:1 Super Admin) -->
    <div id="tabContent-complaints" class="{{ $initialTab === 'complaints' ? '' : 'hidden' }} space-y-5">
        <div class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-5">
            <!-- Header & Filter Bar -->
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 shrink-0">
                    <h3 class="font-outfit font-bold text-[18px] text-[#0F172A] tracking-[-0.015em]">
                        Daftar Aduan
                    </h3>
                    <span class="px-3 py-1 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11.5px] font-semibold">
                        <span id="bupatiComplaintsCountPill">{{ $allComplaints->count() }}</span> Aduan
                    </span>
                </div>

                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-1 min-w-0 xl:justify-end">
                    <div class="relative flex-1 min-w-[180px] xl:max-w-[230px]">
                        <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="bupatiSearchInput" oninput="filterBupatiTable()" placeholder="Cari kode, judul, pelapor..."
                            class="w-full h-[38px] pl-10 pr-4 text-[12.5px] text-[#0F172A] placeholder:text-[#94A3B8] rounded-full border-0 bg-[#F1F5F9] focus:bg-[#EEF3FA] focus:outline-none transition-colors">
                    </div>

                    <select id="bupatiCategorySelect" onchange="filterBupatiTable()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Kategori: Semua</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select id="bupatiDamageTypeSelect" onchange="filterBupatiTable()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Tipe: Semua</option>
                        <option value="minor">Titik</option>
                        <option value="major">Ruas</option>
                    </select>

                    <select id="bupatiStatusSelect" onchange="filterBupatiTable()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Status: Semua</option>
                        <option value="SUBMITTED">Terverifikasi</option>
                        <option value="DISPATCHED">Ditugaskan</option>
                        <option value="IN_PROGRESS">Diproses</option>
                        <option value="COMPLETED">Selesai</option>
                        <option value="CANCELLED">Dibatalkan</option>
                        <option value="REJECTED">Ditolak</option>
                    </select>

                    <button type="button" id="bupatiResetBtn" onclick="resetBupatiFilters()"
                        class="hidden h-[38px] px-3.5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 font-semibold text-[12px] transition-colors flex items-center gap-1.5 shrink-0 cursor-pointer outline-none focus:outline-none">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset</span>
                    </button>

                    @if($allComplaints->isNotEmpty())
                    <div class="inline-flex items-center p-1 rounded-full bg-[#F1F5F9] shrink-0 gap-1" role="group" aria-label="Tata letak daftar aduan">
                        <button type="button" id="bupatiComplaintsLayoutBtn-list" onclick="setBupatiComplaintsLayout('list')"
                            class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                            <i data-lucide="list" class="w-3.5 h-3.5"></i>
                            <span>Daftar</span>
                        </button>
                        <button type="button" id="bupatiComplaintsLayoutBtn-grid" onclick="setBupatiComplaintsLayout('grid')"
                            class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                            <span>Petak</span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Tabel Daftar Aduan -->
            <div id="bupatiComplaintsTableWrap" class="overflow-hidden md:overflow-x-auto">
                <table class="block md:table w-full text-left text-xs text-[#334155]">
                    <thead class="hidden md:table-header-group text-[#64748B] font-semibold border-b border-[#F1F5F9] text-[11.5px]">
                        <tr>
                            <th class="py-3 pr-3 pl-2 w-32 whitespace-nowrap">Kode</th>
                            <th class="py-3 px-3">Judul &amp; Lokasi</th>
                            <th class="py-3 px-3 w-20 whitespace-nowrap">Tipe</th>
                            <th class="py-3 px-3 w-36 whitespace-nowrap">Kategori</th>
                            <th class="py-3 px-3 w-32 whitespace-nowrap">Pelapor</th>
                            <th class="py-3 px-3 w-28 text-center whitespace-nowrap">Status</th>
                            <th class="py-3 pl-3 pr-2 w-36 whitespace-nowrap">Regu</th>
                        </tr>
                    </thead>
                    <tbody id="bupatiTableBody" class="block md:table-row-group divide-y divide-[#F1F5F9]">
                        @forelse($allComplaints as $c)
                            @php
                                $firstPhoto = $c->photos->first();
                                $firstPhotoUrl = $firstPhoto ? ($firstPhoto->url ?? asset('storage/' . ltrim((string) $firstPhoto->storage_key, '/'))) : null;
                                [$statusLabel, $statusBadgeClass] = $statusStyleHelper($c->status);
                                $isMajorDmg = ($c->damage_type ?? 'minor') === 'major';
                                $reporterName = $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar';
                                $teamName = $c->latestDisposition?->team?->name
                                    ?? $c->latestDisposition?->assignee?->name
                                    ?? 'Belum diambil';
                                $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
                            @endphp
                            <tr onclick="openBupatiDetailModal({{ $c->id }})" class="bupati-complaint-row flex flex-row items-center justify-between md:table-row gap-2.5 px-3 py-3 md:p-0 w-full bg-white hover:bg-[#F8FAFC] transition-colors cursor-pointer"
                                data-search="{{ strtolower($c->public_code . ' ' . $c->title . ' ' . $reporterName . ' ' . $cleanAddr) }}"
                                data-category="{{ $c->category_id }}"
                                data-damage-type="{{ $isMajorDmg ? 'major' : 'minor' }}"
                                data-status="{{ strtoupper((string) $c->status) }}">
                                <td class="hidden md:table-cell py-3.5 pr-3 pl-2 font-mono font-semibold text-[#334155] text-[11.5px] whitespace-nowrap">
                                    <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})" class="hover:text-[#1E4FA8] text-left cursor-pointer">
                                        #{{ $c->public_code }}
                                    </button>
                                    <div class="text-[10.5px] text-[#94A3B8] font-sans font-normal mt-0.5">{{ $c->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="block md:table-cell p-0 md:py-3.5 md:px-3 flex-1 md:w-auto min-w-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="relative w-[44px] h-[44px] rounded-[10px] overflow-hidden bg-[#F1F5F9] shrink-0">
                                            @if($firstPhotoUrl)
                                                <img src="{{ $firstPhotoUrl }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-[#94A3B8]">
                                                    <i data-lucide="image" class="w-4 h-4"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                                <span class="font-mono font-semibold text-[#475569] text-[10.5px]">#{{ $c->public_code }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-semibold {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                            </div>
                                            <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})" class="font-semibold text-[#0F172A] hover:text-[#1E4FA8] text-[13px] truncate block text-left cursor-pointer max-w-full md:max-w-[260px] transition-colors" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </button>
                                            <div class="text-[11.5px] text-[#64748B] truncate max-w-full md:max-w-[270px] mt-0.5" title="{{ $cleanAddr }}">
                                                {{ $cleanAddr }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $isMajorDmg ? 'bg-[#EEF3FA] text-[#1E4FA8]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                                        {{ $isMajorDmg ? 'Ruas' : 'Titik' }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <span class="text-[#334155] text-[12px] font-medium truncate block max-w-[145px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                        {{ $c->category?->name ?? 'Infrastruktur' }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <div class="font-medium text-[#334155] text-[12px] truncate max-w-[130px]">{{ $reporterName }}</div>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none {{ $statusBadgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 pl-3 pr-2 text-[12px] whitespace-nowrap">
                                    <span class="truncate max-w-[155px] block {{ $teamName === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#334155] font-medium' }}" title="{{ $teamName }}">{{ $teamName }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-4 text-center">
                                    <p class="text-sm font-semibold text-[#0F172A]">Belum ada aduan masuk</p>
                                    <p class="text-xs text-[#64748B] mt-1">Laporan masyarakat akan tampil di sini secara otomatis.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Grid Kartu Daftar Aduan (Tata Letak Petak 1:1 Super Admin) -->
            <div id="bupatiComplaintsGridWrap" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($allComplaints as $c)
                    @php
                        $beforePhoto = $c->photos->firstWhere('type', 'evidence_before') ?? $c->photos->first();
                        $afterPhoto = $c->photos->firstWhere('type', 'resolution_after');
                        $cSt = strtoupper((string) $c->status);
                        $displayPhoto = in_array($cSt, ['COMPLETED', 'CLOSED', 'WAITING_VERIFICATION'], true) && $afterPhoto ? $afterPhoto : $beforePhoto;
                        $cPhoto = $displayPhoto ? ($displayPhoto->url ?? asset('storage/' . ltrim((string) $displayPhoto->storage_key, '/'))) : null;
                        [$cStLabel, $cStClass] = $statusStyleHelper($cSt);
                        $cIsMajor = ($c->damage_type ?? 'minor') === 'major';
                        $cReporter = $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar';
                        $cTeam = $c->latestDisposition?->team?->name ?? $c->latestDisposition?->assignee?->name ?? 'Belum diambil';
                        $cAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
                    @endphp
                    <div onclick="openBupatiDetailModal({{ $c->id }})" class="bupati-complaint-card rounded-[16px] bg-[#F8FAFC] hover:bg-white border-0 shadow-[0_4px_16px_rgba(15,23,42,0.04)] hover:shadow-[0_12px_28px_rgba(6,27,68,0.1)] transition-shadow overflow-hidden flex flex-col cursor-pointer group"
                        data-search="{{ strtolower($c->public_code . ' ' . $c->title . ' ' . $cReporter . ' ' . $cAddr) }}"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $cIsMajor ? 'major' : 'minor' }}"
                        data-status="{{ $cSt }}">
                        <div class="relative h-[132px] bg-[#061B44] overflow-hidden shrink-0">
                            @if($cPhoto)
                                <img src="{{ $cPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-white/40 gap-1">
                                    <i data-lucide="image" class="w-6 h-6"></i>
                                    <span class="text-[10px]">Tanpa Foto</span>
                                </div>
                            @endif
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-[#061B44]/85 text-white font-mono text-[10.5px] font-semibold">
                                #{{ $c->public_code }}
                            </span>
                            <span class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $cStClass }}">
                                {{ $cStLabel }}
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full font-semibold {{ $cIsMajor ? 'bg-[#EEF3FA] text-[#1E4FA8]' : 'bg-white text-[#475569]' }}">
                                        {{ $cIsMajor ? 'Ruas' : 'Titik' }}
                                    </span>
                                    <span class="text-[#64748B] truncate max-w-[170px]">{{ $c->category?->name ?? 'Infrastruktur' }}</span>
                                </div>
                                <h4 class="font-outfit font-bold text-[14.5px] text-[#0F172A] group-hover:text-[#1E4FA8] leading-snug line-clamp-2 transition-colors">
                                    {{ $c->title }}
                                </h4>
                                <p class="text-[11.5px] text-[#64748B] truncate">{{ $cAddr }}</p>
                            </div>

                            <div class="pt-3 border-t border-[#E2E8F0]/70 space-y-2.5">
                                <div class="text-[11px] flex items-center justify-between gap-2">
                                    <span class="font-medium text-[#334155] truncate">Regu: <strong class="{{ $cTeam === 'Belum diambil' ? 'text-[#94A3B8] font-medium' : 'text-[#0F172A] font-semibold' }}">{{ $cTeam }}</strong></span>
                                    <span class="text-[10.5px] text-[#94A3B8] shrink-0">{{ $c->created_at?->diffForHumans() }}</span>
                                </div>
                                <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})"
                                    class="w-full h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                                    <span>Lihat Detail</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="bupatiComplaintsEmptyMsg" class="hidden py-10 text-center text-xs text-[#64748B]">
                Tidak ada aduan yang cocok dengan pencarian atau filter.
            </div>

            <!-- Pagination Bar (1:1 Super Admin) -->
            <div id="bupatiPaginationBar" class="pt-3 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
                <span id="bupatiPageInfo" class="font-medium text-[#64748B]">Menampilkan 0–0 dari 0 laporan</span>
                <div id="bupatiPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>

    <!-- TAB 3: ARSIP ADUAN (1:1 Super Admin) -->
    <div id="tabContent-archive" class="{{ $initialTab === 'archive' ? '' : 'hidden' }} space-y-5">
        <div class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-5">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 shrink-0">
                    <h3 class="font-outfit font-bold text-[18px] text-[#0F172A] tracking-[-0.015em]">
                        Daftar Arsip Aduan
                    </h3>
                    <span class="px-3 py-1 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11.5px] font-semibold">
                        <span id="bupatiArchiveCountPill">{{ $archivedComplaints->count() }}</span> Aduan
                    </span>
                </div>

                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-1 min-w-0 xl:justify-end">
                    <div class="relative flex-1 min-w-[180px] xl:max-w-[230px]">
                        <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="bupatiArchiveSearchInput" oninput="filterBupatiArchive()" placeholder="Cari kode, judul, pelapor..."
                            class="w-full h-[38px] pl-10 pr-4 text-[12.5px] text-[#0F172A] placeholder:text-[#94A3B8] rounded-full border-0 bg-[#F1F5F9] focus:bg-[#EEF3FA] focus:outline-none transition-colors">
                    </div>

                    <select id="bupatiArchiveCategorySelect" onchange="filterBupatiArchive()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Kategori: Semua</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select id="bupatiArchiveDamageTypeSelect" onchange="filterBupatiArchive()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Tipe: Semua</option>
                        <option value="minor">Titik</option>
                        <option value="major">Ruas</option>
                    </select>

                    <select id="bupatiArchiveStatusSelect" onchange="filterBupatiArchive()"
                        class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors cursor-pointer">
                        <option value="ALL">Status: Semua</option>
                        <option value="COMPLETED">Selesai</option>
                        <option value="CANCELLED">Dibatalkan</option>
                        <option value="REJECTED">Ditolak</option>
                    </select>

                    <button type="button" id="bupatiArchiveResetBtn" onclick="resetBupatiArchiveFilters()"
                        class="hidden h-[38px] px-3.5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 font-semibold text-[12px] transition-colors flex items-center gap-1.5 shrink-0 cursor-pointer outline-none focus:outline-none">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset</span>
                    </button>

                    @if($archivedComplaints->isNotEmpty())
                    <div class="inline-flex items-center p-1 rounded-full bg-[#F1F5F9] shrink-0 gap-1" role="group" aria-label="Tata letak arsip aduan">
                        <button type="button" id="bupatiArchiveLayoutBtn-list" onclick="setBupatiArchiveLayout('list')"
                            class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                            <i data-lucide="list" class="w-3.5 h-3.5"></i>
                            <span>Daftar</span>
                        </button>
                        <button type="button" id="bupatiArchiveLayoutBtn-grid" onclick="setBupatiArchiveLayout('grid')"
                            class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                            <span>Petak</span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Tabel Arsip Aduan -->
            <div id="bupatiArchiveTableWrap" class="overflow-hidden md:overflow-x-auto">
                <table class="block md:table w-full text-left text-xs text-[#334155]">
                    <thead class="hidden md:table-header-group text-[#64748B] font-semibold border-b border-[#F1F5F9] text-[11.5px]">
                        <tr>
                            <th class="py-3 pr-3 pl-2 w-32 whitespace-nowrap">Kode</th>
                            <th class="py-3 px-3">Judul &amp; Lokasi</th>
                            <th class="py-3 px-3 w-20 whitespace-nowrap">Tipe</th>
                            <th class="py-3 px-3 w-36 whitespace-nowrap">Kategori</th>
                            <th class="py-3 px-3 w-32 whitespace-nowrap">Pelapor</th>
                            <th class="py-3 px-3 w-28 text-center whitespace-nowrap">Status</th>
                            <th class="py-3 pl-3 pr-2 w-36 whitespace-nowrap">Regu</th>
                        </tr>
                    </thead>
                    <tbody id="bupatiArchiveTableBody" class="block md:table-row-group divide-y divide-[#F1F5F9]">
                        @forelse($archivedComplaints as $c)
                            @php
                                $firstPhoto = $c->photos->firstWhere('type', 'resolution_after') ?? $c->photos->first();
                                $firstPhotoUrl = $firstPhoto ? ($firstPhoto->url ?? asset('storage/' . ltrim((string) $firstPhoto->storage_key, '/'))) : null;
                                [$statusLabel, $statusBadgeClass] = $statusStyleHelper($c->status);
                                $isMajorDmg = ($c->damage_type ?? 'minor') === 'major';
                                $reporterName = $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar';
                                $teamName = $c->latestDisposition?->team?->name ?? $c->latestDisposition?->assignee?->name ?? 'Belum diambil';
                                $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
                            @endphp
                            <tr onclick="openBupatiDetailModal({{ $c->id }})" class="bupati-archive-row flex flex-row items-center justify-between md:table-row gap-2.5 px-3 py-3 md:p-0 w-full bg-white hover:bg-[#F8FAFC] transition-colors cursor-pointer"
                                data-search="{{ strtolower($c->public_code . ' ' . $c->title . ' ' . $reporterName . ' ' . $cleanAddr) }}"
                                data-category="{{ $c->category_id }}"
                                data-damage-type="{{ $isMajorDmg ? 'major' : 'minor' }}"
                                data-status="{{ strtoupper((string) $c->status) }}">
                                <td class="hidden md:table-cell py-3.5 pr-3 pl-2 font-mono font-semibold text-[#334155] text-[11.5px] whitespace-nowrap">
                                    <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})" class="hover:text-[#1E4FA8] text-left cursor-pointer">
                                        #{{ $c->public_code }}
                                    </button>
                                    <div class="text-[10.5px] text-[#94A3B8] font-sans font-normal mt-0.5">{{ $c->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="block md:table-cell p-0 md:py-3.5 md:px-3 flex-1 md:w-auto min-w-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="relative w-[44px] h-[44px] rounded-[10px] overflow-hidden bg-[#F1F5F9] shrink-0">
                                            @if($firstPhotoUrl)
                                                <img src="{{ $firstPhotoUrl }}" alt="Foto Arsip" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-[#94A3B8]">
                                                    <i data-lucide="image" class="w-4 h-4"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                                <span class="font-mono font-semibold text-[#475569] text-[10.5px]">#{{ $c->public_code }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-semibold {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                            </div>
                                            <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})" class="font-semibold text-[#0F172A] hover:text-[#1E4FA8] text-[13px] truncate block text-left cursor-pointer max-w-full md:max-w-[260px] transition-colors" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </button>
                                            <div class="text-[11.5px] text-[#64748B] truncate max-w-full md:max-w-[270px] mt-0.5" title="{{ $cleanAddr }}">
                                                {{ $cleanAddr }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $isMajorDmg ? 'bg-[#EEF3FA] text-[#1E4FA8]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                                        {{ $isMajorDmg ? 'Ruas' : 'Titik' }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <span class="text-[#334155] text-[12px] font-medium truncate block max-w-[145px]">{{ $c->category?->name ?? 'Infrastruktur' }}</span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                                    <div class="font-medium text-[#334155] text-[12px] truncate max-w-[130px]">{{ $reporterName }}</div>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none {{ $statusBadgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 pl-3 pr-2 text-[12px] whitespace-nowrap">
                                    <span class="truncate max-w-[155px] block {{ $teamName === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#334155] font-medium' }}">{{ $teamName }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-4 text-center">
                                    <p class="text-sm font-semibold text-[#0F172A]">Belum ada arsip aduan</p>
                                    <p class="text-xs text-[#64748B] mt-1">Laporan yang telah selesai, ditolak, atau dibatalkan akan tersimpan di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Grid Kartu Arsip Aduan -->
            <div id="bupatiArchiveGridWrap" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($archivedComplaints as $c)
                    @php
                        $cPhotoObj = $c->photos->firstWhere('type', 'resolution_after') ?? $c->photos->first();
                        $cPhoto = $cPhotoObj ? ($cPhotoObj->url ?? asset('storage/' . ltrim((string) $cPhotoObj->storage_key, '/'))) : null;
                        $cSt = strtoupper((string) $c->status);
                        [$cStLabel, $cStClass] = $statusStyleHelper($cSt);
                        $cIsMajor = ($c->damage_type ?? 'minor') === 'major';
                        $cReporter = $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar';
                        $cTeam = $c->latestDisposition?->team?->name ?? $c->latestDisposition?->assignee?->name ?? 'Belum diambil';
                        $cAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
                    @endphp
                    <div onclick="openBupatiDetailModal({{ $c->id }})" class="bupati-archive-card rounded-[16px] bg-[#F8FAFC] hover:bg-white border-0 shadow-[0_4px_16px_rgba(15,23,42,0.04)] hover:shadow-[0_12px_28px_rgba(6,27,68,0.1)] transition-shadow overflow-hidden flex flex-col cursor-pointer group"
                        data-search="{{ strtolower($c->public_code . ' ' . $c->title . ' ' . $cReporter . ' ' . $cAddr) }}"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $cIsMajor ? 'major' : 'minor' }}"
                        data-status="{{ $cSt }}">
                        <div class="relative h-[132px] bg-[#061B44] overflow-hidden shrink-0">
                            @if($cPhoto)
                                <img src="{{ $cPhoto }}" alt="Foto Arsip" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-white/40 gap-1">
                                    <i data-lucide="image" class="w-6 h-6"></i>
                                    <span class="text-[10px]">Tanpa Foto</span>
                                </div>
                            @endif
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-[#061B44]/85 text-white font-mono text-[10.5px] font-semibold">
                                #{{ $c->public_code }}
                            </span>
                            <span class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $cStClass }}">
                                {{ $cStLabel }}
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full font-semibold {{ $cIsMajor ? 'bg-[#EEF3FA] text-[#1E4FA8]' : 'bg-white text-[#475569]' }}">
                                        {{ $cIsMajor ? 'Ruas' : 'Titik' }}
                                    </span>
                                    <span class="text-[#64748B] truncate max-w-[170px]">{{ $c->category?->name ?? 'Infrastruktur' }}</span>
                                </div>
                                <h4 class="font-outfit font-bold text-[14.5px] text-[#0F172A] group-hover:text-[#1E4FA8] leading-snug line-clamp-2 transition-colors">
                                    {{ $c->title }}
                                </h4>
                                <p class="text-[11.5px] text-[#64748B] truncate">{{ $cAddr }}</p>
                            </div>

                            <div class="pt-3 border-t border-[#E2E8F0]/70 space-y-2.5">
                                <div class="text-[11px] flex items-center justify-between gap-2">
                                    <span class="font-medium text-[#334155] truncate">Regu: <strong class="{{ $cTeam === 'Belum diambil' ? 'text-[#94A3B8] font-medium' : 'text-[#0F172A] font-semibold' }}">{{ $cTeam }}</strong></span>
                                    <span class="text-[10.5px] text-[#94A3B8] shrink-0">{{ $c->created_at?->diffForHumans() }}</span>
                                </div>
                                <button type="button" onclick="event.stopPropagation(); openBupatiDetailModal({{ $c->id }})"
                                    class="w-full h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                                    <span>Lihat Detail</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="bupatiArchiveEmptyMsg" class="hidden py-10 text-center text-xs text-[#64748B]">
                Tidak ada arsip aduan yang cocok dengan pencarian atau filter.
            </div>

            <div id="bupatiArchivePaginationBar" class="pt-3 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
                <span id="bupatiArchivePageInfo" class="font-medium text-[#64748B]">Menampilkan 0–0 dari 0 laporan</span>
                <div id="bupatiArchivePageControls" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>
    </div>

    <!-- TAB 4: LAPORAN KINERJA EKSEKUTIF -->
    <div id="tabContent-reporting" class="{{ $initialTab === 'reporting' ? '' : 'hidden' }} space-y-5">
        @include('partials.executive_monitoring_reporting')
    </div>

</div>

@push('modals')
    @include('partials.complaint_detail_modal', ['role' => 'bupati'])
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@include('partials.roads_layer_js')
<script>
    window.bupatiComplaintsMap = @json($complaintsDetailMap ?? []);
    window.mapPoints = @json($mapPoints ?? []);
    window.bupatiComplaintsList = window.mapPoints;

    let bupatiMapInstance = null;
    let bupatiActiveTab = @json($initialTab);
    let bupatiComplaintsLayout = 'list';
    let bupatiArchiveLayout = 'list';
    let bupatiCurrentPage = 1;
    let bupatiArchivePage = 1;
    const BUPATI_PER_PAGE = 10;

    const BUPATI_TAB_BADGES = {
        executive: 'Pemantauan Wilayah & Peta Geografis',
        complaints: 'Daftar Seluruh Pengaduan Infrastruktur',
        archive: 'Daftar Arsip Pengaduan Infrastruktur',
        reporting: 'Laporan Kinerja & Rekapitulasi Eksekutif',
    };

    function switchBupatiTab(tabName) {
        const tabs = ['executive', 'complaints', 'archive', 'reporting'];
        if (!tabs.includes(tabName)) tabName = 'executive';
        bupatiActiveTab = tabName;

        tabs.forEach(t => {
            const content = document.getElementById('tabContent-' + t);
            const btn = document.getElementById('bupatiTabBtn-' + t);
            if (content) content.classList.toggle('hidden', t !== tabName);
            if (btn) {
                const isActive = t === tabName;
                btn.className = 'bupati-tab-btn h-[38px] px-4 rounded-full text-[12.5px] transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap '
                    + (isActive
                        ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]'
                        : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]');
                const badge = btn.querySelector('.bupati-tab-badge');
                if (badge) {
                    badge.className = 'bupati-tab-badge px-2 py-0.5 rounded-full text-[10.5px] font-bold '
                        + (isActive ? 'bg-white/20 text-white' : 'bg-[#EEF3FA] text-[#1E4FA8]');
                }
            }
        });

        const topBadge = document.getElementById('topHeaderBadgePill');
        if (topBadge && BUPATI_TAB_BADGES[tabName]) {
            topBadge.textContent = BUPATI_TAB_BADGES[tabName];
        }

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        if (tabName === 'executive') {
            setTimeout(() => {
                initBupatiMap();
                if (bupatiMapInstance) bupatiMapInstance.invalidateSize();
            }, 100);
        } else if (tabName === 'reporting') {
            setTimeout(() => {
                if (typeof window.initExecutiveCharts === 'function') window.initExecutiveCharts();
            }, 120);
        }

        if (window.lucide) lucide.createIcons();
    }

    function getBupatiStatusStyle(status) {
        const s = String(status || '').toUpperCase();
        if (s === 'COMPLETED' || s === 'CLOSED') {
            return {
                color: '#047857',
                label: 'SELESAI',
                iconSvg: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`
            };
        }
        if (s === 'WAITING_VERIFICATION' || s === 'IN_PROGRESS' || s === 'REVISION_REQUIRED') {
            return {
                color: '#C2410C',
                label: 'DIPROSES',
                iconSvg: `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>`
            };
        }
        if (s === 'DISPATCHED') {
            return {
                color: '#1E40AF',
                label: 'DITUGASKAN',
                iconSvg: `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>`
            };
        }
        if (s === 'REJECTED') {
            return {
                color: '#991B1B',
                label: 'DITOLAK',
                iconSvg: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`
            };
        }
        if (s === 'CANCELLED') {
            return {
                color: '#64748B',
                label: 'DIBATALKAN',
                iconSvg: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`
            };
        }
        return {
            color: '#A16207',
            label: 'TERVERIFIKASI',
            iconSvg: `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`
        };
    }

    function initBupatiMap() {
        const mapEl = document.getElementById('bupatiMap');
        if (!mapEl || typeof L === 'undefined') return;
        if (bupatiMapInstance) {
            bupatiMapInstance.invalidateSize();
            return;
        }

        bupatiMapInstance = L.map('bupatiMap', { zoomControl: true }).setView([-3.5060, 120.8878], 10);
        window.bupatiMap = bupatiMapInstance;

        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &copy; CARTO',
        }).addTo(bupatiMapInstance);

        if (typeof window.renderKolakaUtaraRoads === 'function') {
            window.renderKolakaUtaraRoads(bupatiMapInstance);
        }

        const markerGroup = L.layerGroup().addTo(bupatiMapInstance);
        window.__roleMarkerLayers = window.__roleMarkerLayers || {};
        window.__roleMarkerLayers['bupati'] = markerGroup;

        (window.mapPoints || []).forEach(p => {
            const lat = parseFloat(p.latitude);
            const lng = parseFloat(p.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            const st = getBupatiStatusStyle(p.status);
            const isMajor = (p.damage_type || 'minor') === 'major';
            const cleanAddr = String(p.address || 'Kabupaten').replace(/Kabupaten\s+Kolaka\s+Utara/gi, 'Kabupaten');
            const officerSub = p.team_name ? `Personil Lapangan · ${String(p.team_name).replace(/</g, '&lt;')}` : `Pelapor · ${String(p.reporter_name || 'Warga').replace(/</g, '&lt;')}`;

            const popupHtml = `
                <div style="width:100%;background:#FFFFFF;border-radius:14px;overflow:hidden;font-family:'Plus Jakarta Sans',system-ui,sans-serif;box-sizing:border-box;padding:16px 18px 14px 18px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                        <span style="font-size:12px;font-weight:700;color:#475569;font-family:monospace;">#${String(p.public_code || '').replace(/</g, '&lt;')}</span>
                        <span style="font-size:11px;font-weight:700;letter-spacing:0.03em;text-transform:uppercase;line-height:1.15;background:${st.color};color:#FFFFFF;padding:4px 11px;border-radius:9999px;white-space:nowrap;display:inline-flex;align-items:center;">${st.label}</span>
                    </div>
                    <h4 style="font-size:14px;font-weight:700;color:#0F172A;line-height:1.35;margin:0 0 6px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${String(p.title || '').replace(/</g, '&lt;')}</h4>
                    <p style="font-size:12px;color:#64748B;line-height:1.45;margin:0 0 12px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${cleanAddr.replace(/</g, '&lt;')}</p>
                    <div style="border-top:1px solid #F1F5F9;padding-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                        <span style="font-size:11.5px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${officerSub}</span>
                        <button type="button" onclick="openBupatiDetailModal(${Number(p.id)})" style="background:none;border:none;padding:0;color:#1E4FA8;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
                    </div>
                </div>
            `;

            if (isMajor && Array.isArray(p.route_coordinates) && p.route_coordinates.length >= 2) {
                const poly = L.polyline(p.route_coordinates, { color: st.color, weight: 5, opacity: 0.9, dashArray: '6, 8' }).bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
                markerGroup.addLayer(poly);
            }

            const pinIcon = L.divIcon({
                className: 'custom-pin',
                html: `
                    <div style="
                        background-color: ${st.color};
                        width: 26px;
                        height: 26px;
                        border-radius: 50%;
                        border: 2.5px solid #FFFFFF;
                        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.35);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        cursor: pointer;
                        transition: transform 0.15s ease;
                    " onmouseover="this.style.transform='scale(1.22)'" onmouseout="this.style.transform='scale(1)'">
                        ${st.iconSvg}
                    </div>
                `,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -13]
            });

            const marker = L.marker([lat, lng], { icon: pinIcon }).bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
            markerGroup.addLayer(marker);
        });
    }

    function focusDistrictOnMap(lat, lng, districtName) {
        initBupatiMap();
        if (!bupatiMapInstance) return;
        const nLat = parseFloat(lat);
        const nLng = parseFloat(lng);
        if (isNaN(nLat) || isNaN(nLng)) return;
        bupatiMapInstance.flyTo([nLat, nLng], 13, { duration: 0.8 });
        L.popup()
            .setLatLng([nLat, nLng])
            .setContent(`<div style="font-family:'Outfit',sans-serif;font-weight:700;font-size:12.5px;color:#0F172A;">${String(districtName || '').replace(/</g, '&lt;')}</div>`)
            .openOn(bupatiMapInstance);
    }

    function renderBupatiPagination(controlsId, infoId, barId, total, currentPage, onPageChange) {
        const bar = document.getElementById(barId);
        const info = document.getElementById(infoId);
        const controls = document.getElementById(controlsId);
        if (!bar || !info || !controls) return;

        if (total === 0) {
            info.textContent = 'Menampilkan 0 laporan';
            controls.innerHTML = '';
            return;
        }

        const totalPages = Math.max(1, Math.ceil(total / BUPATI_PER_PAGE));
        const startIdx = (currentPage - 1) * BUPATI_PER_PAGE + 1;
        const endIdx = Math.min(currentPage * BUPATI_PER_PAGE, total);
        info.textContent = `Menampilkan ${startIdx}–${endIdx} dari ${total} laporan`;

        controls.innerHTML = '';
        if (totalPages <= 1) return;

        const addBtn = (label, page, active, disabled) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = label;
            btn.disabled = disabled;
            btn.className = active
                ? 'h-8 min-w-[32px] px-2.5 rounded-full bg-[#1E4FA8] text-white font-semibold text-xs border-0 cursor-pointer'
                : 'h-8 min-w-[32px] px-2.5 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] font-medium text-xs border-0 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors';
            if (!disabled) btn.onclick = () => onPageChange(page);
            controls.appendChild(btn);
        };

        addBtn('Sebelumnya', currentPage - 1, false, currentPage <= 1);
        for (let p = 1; p <= totalPages; p++) {
            addBtn(String(p), p, p === currentPage, false);
        }
        addBtn('Berikutnya', currentPage + 1, false, currentPage >= totalPages);
    }

    function matchesBupatiStatus(rowStatus, filterVal) {
        if (filterVal === 'ALL') return true;
        if (filterVal === 'SUBMITTED') return ['SUBMITTED', 'VERIFIED'].includes(rowStatus);
        if (filterVal === 'IN_PROGRESS') return ['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(rowStatus);
        if (filterVal === 'COMPLETED') return ['COMPLETED', 'CLOSED'].includes(rowStatus);
        return rowStatus === filterVal;
    }

    function setBupatiComplaintsLayout(mode) {
        bupatiComplaintsLayout = mode === 'grid' ? 'grid' : 'list';
        const tableWrap = document.getElementById('bupatiComplaintsTableWrap');
        const gridWrap = document.getElementById('bupatiComplaintsGridWrap');
        const listBtn = document.getElementById('bupatiComplaintsLayoutBtn-list');
        const gridBtn = document.getElementById('bupatiComplaintsLayoutBtn-grid');
        if (tableWrap) tableWrap.classList.toggle('hidden', bupatiComplaintsLayout !== 'list');
        if (gridWrap) gridWrap.classList.toggle('hidden', bupatiComplaintsLayout !== 'grid');
        if (listBtn) listBtn.className = 'h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ' + (bupatiComplaintsLayout === 'list' ? 'font-semibold bg-[#1E4FA8] text-white' : 'font-medium text-[#475569] hover:text-[#0F172A]');
        if (gridBtn) gridBtn.className = 'h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ' + (bupatiComplaintsLayout === 'grid' ? 'font-semibold bg-[#1E4FA8] text-white' : 'font-medium text-[#475569] hover:text-[#0F172A]');
        applyBupatiComplaintsPagination();
    }

    function filterBupatiTable() {
        bupatiCurrentPage = 1;
        applyBupatiComplaintsPagination();
    }

    function applyBupatiComplaintsPagination() {
        const q = (document.getElementById('bupatiSearchInput')?.value || '').toLowerCase().trim();
        const cat = document.getElementById('bupatiCategorySelect')?.value || 'ALL';
        const dmg = document.getElementById('bupatiDamageTypeSelect')?.value || 'ALL';
        const st = document.getElementById('bupatiStatusSelect')?.value || 'ALL';

        const resetBtn = document.getElementById('bupatiResetBtn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !q && cat === 'ALL' && dmg === 'ALL' && st === 'ALL');

        const rows = Array.from(document.querySelectorAll('.bupati-complaint-row'));
        const cards = Array.from(document.querySelectorAll('.bupati-complaint-card'));

        const matchingIndices = [];
        rows.forEach((row, idx) => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchCat = cat === 'ALL' || String(row.dataset.category) === String(cat);
            const matchDmg = dmg === 'ALL' || row.dataset.damageType === dmg;
            const matchSt = matchesBupatiStatus(row.dataset.status || '', st);
            if (matchQ && matchCat && matchDmg && matchSt) matchingIndices.push(idx);
        });

        const total = matchingIndices.length;
        const totalPages = Math.max(1, Math.ceil(total / BUPATI_PER_PAGE));
        if (bupatiCurrentPage > totalPages) bupatiCurrentPage = totalPages;

        const start = (bupatiCurrentPage - 1) * BUPATI_PER_PAGE;
        const pageSet = new Set(matchingIndices.slice(start, start + BUPATI_PER_PAGE));

        rows.forEach((row, idx) => row.classList.toggle('hidden', !pageSet.has(idx)));
        cards.forEach((card, idx) => card.classList.toggle('hidden', !pageSet.has(idx)));

        const pill = document.getElementById('bupatiComplaintsCountPill');
        if (pill) pill.textContent = String(total);

        const emptyMsg = document.getElementById('bupatiComplaintsEmptyMsg');
        if (emptyMsg) emptyMsg.classList.toggle('hidden', total > 0 || rows.length === 0);

        renderBupatiPagination('bupatiPageControls', 'bupatiPageInfo', 'bupatiPaginationBar', total, bupatiCurrentPage, (nextPage) => {
            bupatiCurrentPage = nextPage;
            applyBupatiComplaintsPagination();
        });
    }

    function resetBupatiFilters() {
        const search = document.getElementById('bupatiSearchInput');
        const cat = document.getElementById('bupatiCategorySelect');
        const dmg = document.getElementById('bupatiDamageTypeSelect');
        const st = document.getElementById('bupatiStatusSelect');
        if (search) search.value = '';
        [cat, dmg, st].forEach(sel => {
            if (sel) {
                sel.value = 'ALL';
                sel.dispatchEvent(new Event('change'));
            }
        });
        filterBupatiTable();
    }

    function setBupatiArchiveLayout(mode) {
        bupatiArchiveLayout = mode === 'grid' ? 'grid' : 'list';
        const tableWrap = document.getElementById('bupatiArchiveTableWrap');
        const gridWrap = document.getElementById('bupatiArchiveGridWrap');
        const listBtn = document.getElementById('bupatiArchiveLayoutBtn-list');
        const gridBtn = document.getElementById('bupatiArchiveLayoutBtn-grid');
        if (tableWrap) tableWrap.classList.toggle('hidden', bupatiArchiveLayout !== 'list');
        if (gridWrap) gridWrap.classList.toggle('hidden', bupatiArchiveLayout !== 'grid');
        if (listBtn) listBtn.className = 'h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ' + (bupatiArchiveLayout === 'list' ? 'font-semibold bg-[#1E4FA8] text-white' : 'font-medium text-[#475569] hover:text-[#0F172A]');
        if (gridBtn) gridBtn.className = 'h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ' + (bupatiArchiveLayout === 'grid' ? 'font-semibold bg-[#1E4FA8] text-white' : 'font-medium text-[#475569] hover:text-[#0F172A]');
        applyBupatiArchivePagination();
    }

    function filterBupatiArchive() {
        bupatiArchivePage = 1;
        applyBupatiArchivePagination();
    }

    function applyBupatiArchivePagination() {
        const q = (document.getElementById('bupatiArchiveSearchInput')?.value || '').toLowerCase().trim();
        const cat = document.getElementById('bupatiArchiveCategorySelect')?.value || 'ALL';
        const dmg = document.getElementById('bupatiArchiveDamageTypeSelect')?.value || 'ALL';
        const st = document.getElementById('bupatiArchiveStatusSelect')?.value || 'ALL';

        const resetBtn = document.getElementById('bupatiArchiveResetBtn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !q && cat === 'ALL' && dmg === 'ALL' && st === 'ALL');

        const rows = Array.from(document.querySelectorAll('.bupati-archive-row'));
        const cards = Array.from(document.querySelectorAll('.bupati-archive-card'));

        const matchingIndices = [];
        rows.forEach((row, idx) => {
            const matchQ = !q || (row.dataset.search || '').includes(q);
            const matchCat = cat === 'ALL' || String(row.dataset.category) === String(cat);
            const matchDmg = dmg === 'ALL' || row.dataset.damageType === dmg;
            const matchSt = matchesBupatiStatus(row.dataset.status || '', st);
            if (matchQ && matchCat && matchDmg && matchSt) matchingIndices.push(idx);
        });

        const total = matchingIndices.length;
        const totalPages = Math.max(1, Math.ceil(total / BUPATI_PER_PAGE));
        if (bupatiArchivePage > totalPages) bupatiArchivePage = totalPages;

        const start = (bupatiArchivePage - 1) * BUPATI_PER_PAGE;
        const pageSet = new Set(matchingIndices.slice(start, start + BUPATI_PER_PAGE));

        rows.forEach((row, idx) => row.classList.toggle('hidden', !pageSet.has(idx)));
        cards.forEach((card, idx) => card.classList.toggle('hidden', !pageSet.has(idx)));

        const pill = document.getElementById('bupatiArchiveCountPill');
        if (pill) pill.textContent = String(total);

        const emptyMsg = document.getElementById('bupatiArchiveEmptyMsg');
        if (emptyMsg) emptyMsg.classList.toggle('hidden', total > 0 || rows.length === 0);

        renderBupatiPagination('bupatiArchivePageControls', 'bupatiArchivePageInfo', 'bupatiArchivePaginationBar', total, bupatiArchivePage, (nextPage) => {
            bupatiArchivePage = nextPage;
            applyBupatiArchivePagination();
        });
    }

    function resetBupatiArchiveFilters() {
        const search = document.getElementById('bupatiArchiveSearchInput');
        const cat = document.getElementById('bupatiArchiveCategorySelect');
        const dmg = document.getElementById('bupatiArchiveDamageTypeSelect');
        const st = document.getElementById('bupatiArchiveStatusSelect');
        if (search) search.value = '';
        [cat, dmg, st].forEach(sel => {
            if (sel) {
                sel.value = 'ALL';
                sel.dispatchEvent(new Event('change'));
            }
        });
        filterBupatiArchive();
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyBupatiComplaintsPagination();
        applyBupatiArchivePagination();
        if (bupatiActiveTab === 'executive') {
            setTimeout(() => initBupatiMap(), 120);
        } else if (bupatiActiveTab === 'reporting') {
            setTimeout(() => {
                if (typeof window.initExecutiveCharts === 'function') window.initExecutiveCharts();
            }, 150);
        }
        if (window.lucide) lucide.createIcons();
    });
</script>

@include('partials.complaint_detail_modal_js')
@include('partials.executive_monitoring_reporting_js')
@endpush
@endsection
