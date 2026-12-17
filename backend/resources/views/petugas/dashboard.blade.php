@extends('layouts.app')

@php
    $fieldPosLabel = (auth()->user()?->isPetugas() || auth()->user()?->isPengawas())
        ? auth()->user()->fieldPositionLabel()
        : 'Personil Lapangan';
@endphp
@section('title', 'Pusat Kendali ' . $fieldPosLabel . ' - Sistem Pengaduan')
@section('header_title', 'Pusat Kendali ' . $fieldPosLabel)
@section('header_badge', 'Penugasan Lapangan')

@section('content')
<div class="py-5 space-y-5">

    @if(isset($myTeam) && $myTeam)
        <!-- KARTU IDENTITAS REGU LAPANGAN (Clean Structured Editorial Strip — Selaras KPI Deck) -->
        <div class="rounded-[16px] bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-[#F1F5F9]">
                <!-- Identitas Regu -->
                <div class="lg:col-span-5 px-5 sm:px-6 py-4 flex flex-col justify-center min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#061B44] text-white font-mono text-[10.5px] font-semibold tracking-wide">
                            {{ $myTeam->code }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11px] font-semibold">
                            {{ $myTeam->leader_id === auth()->id() ? 'Koordinator Regu' : 'Personil Lapangan' }}
                        </span>
                    </div>
                    <h3 class="font-outfit font-bold text-[17px] sm:text-[18px] text-[#0F172A] tracking-[-0.015em] leading-snug truncate mt-1.5">
                        {{ $myTeam->name }}
                    </h3>
                </div>

                <!-- Metadata Terstruktur (Wilayah, Koordinator, Anggota) -->
                <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-3 divide-x divide-[#F1F5F9]">
                    <div class="px-5 py-4 flex flex-col justify-center min-w-0">
                        <span class="text-[11px] font-medium text-[#64748B] leading-tight">Wilayah Tugas</span>
                        <span class="font-outfit font-semibold text-[14px] text-[#0F172A] truncate mt-1" title="{{ $myTeam->district ?? $myTeam->coverage_area ?? 'Semua Wilayah' }}">
                            {{ $myTeam->district ?? $myTeam->coverage_area ?? 'Semua Wilayah' }}
                        </span>
                    </div>
                    <div class="px-5 py-4 flex flex-col justify-center min-w-0">
                        <span class="text-[11px] font-medium text-[#64748B] leading-tight">Koordinator Regu</span>
                        <span class="font-outfit font-semibold text-[14px] text-[#0F172A] truncate mt-1" title="{{ $myTeam->leader?->name ?? '-' }}">
                            {{ $myTeam->leader?->name ?? '-' }}
                        </span>
                    </div>
                    <div class="col-span-2 sm:col-span-1 border-t sm:border-t-0 border-[#F1F5F9] px-5 py-4 flex flex-col justify-center min-w-0">
                        <span class="text-[11px] font-medium text-[#64748B] leading-tight">Personil Aktif</span>
                        <span class="font-outfit font-semibold text-[14px] text-[#1E4FA8] tabular-nums mt-1">
                            {{ $myTeam->members->count() }} Anggota
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Ringkasan KPI Personil Lapangan -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    <!-- Navigasi Tab Petugas (Dipindahkan ke Sidebar Accordion) -->
    <div class="hidden grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 sm:gap-2.5 w-full">
        <button type="button" onclick="switchPetugasTab('spatial')" id="petugasTabBtn-spatial"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border-0 transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-[#1E4FA8] text-white">
            <i data-lucide="map" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Peta Tugas</span>
            </div>
        </button>

        <button type="button" onclick="switchPetugasTab('assigned')" id="petugasTabBtn-assigned"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border-0 transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#475569] hover:bg-[#F1F5F9]">
            <i data-lucide="send" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Penugasan</span>
            </div>
            <span class="tab-badge px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-[#EEF3FA] text-[#1E4FA8]">{{ $dispatchedTasks->count() }}</span>
        </button>

        <button type="button" onclick="switchPetugasTab('tasks')" id="petugasTabBtn-tasks"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border-0 transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#475569] hover:bg-[#F1F5F9]">
            <i data-lucide="hard-hat" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Dikerjakan</span>
            </div>
            <span class="tab-badge px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-[#EEF3FA] text-[#1E4FA8]">{{ $inProgressTasks->count() }}</span>
        </button>

        <button type="button" onclick="switchPetugasTab('history')" id="petugasTabBtn-history"
            class="petugas-tab-btn col-span-2 sm:col-span-1 text-left p-2.5 sm:p-3 rounded-xl border-0 transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#475569] hover:bg-[#F1F5F9]">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Tugas Selesai</span>
            </div>
            <span class="tab-badge px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-[#EEF3FA] text-[#1E4FA8]">{{ $completedTasks->count() }}</span>
        </button>
    </div>

    <!-- Tab 1: Peta Tugas -->
    <div id="petugasTabContent-spatial" class="space-y-5">
        @include('partials.role_split_gis', [
            'mapId' => 'petugasMap',
            'prefix' => 'petugas',
            'focusFn' => 'focusDistrictOnPetugasMap',
            'mapTitle' => 'Peta Spasial 15 Kecamatan',
            'districtStats' => $districtStats
        ])
    </div>

    <!-- Wadah Kartu Terpadu Daftar Tugas Lapangan (1:1 Super Admin Daftar Aduan) -->
    <div id="petugasUnifiedCard" class="hidden rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-5">
    <!-- Filter Bar 1 Baris Rapi (1:1 Super Admin) -->
    <div id="petugasFilterContainer" class="hidden">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 shrink-0">
                <h3 id="petugasSectionTitle" class="font-outfit font-bold text-[18px] text-[#0F172A] tracking-[-0.015em]">Penugasan Lapangan</h3>
                <span id="petugasSectionCountBadge" class="px-3 py-1 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11.5px] font-semibold">{{ $dispatchedTasks->count() }} Tugas</span>
            </div>

            <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-1 min-w-0 xl:justify-end">
                <div class="relative flex-1 min-w-[180px] xl:max-w-[230px]">
                    <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" id="petugasSearchInput" oninput="applyPetugasFilters()"
                        placeholder="Cari kode, judul, pelapor..."
                        class="w-full h-[38px] pl-10 pr-4 text-[12.5px] text-[#0F172A] placeholder:text-[#94A3B8] rounded-full border-0 bg-[#F1F5F9] focus:bg-[#EEF3FA] focus:outline-none transition-colors">
                </div>

                <select id="petugasCategorySelect" onchange="applyPetugasFilters()"
                    class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors shrink-0 cursor-pointer">
                    <option value="ALL">Kategori: Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select id="petugasDamageTypeSelect" onchange="applyPetugasFilters()"
                    class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 text-[#0F172A] focus:outline-none focus:bg-[#EEF3FA] transition-colors shrink-0 cursor-pointer">
                    <option value="ALL">Tipe: Semua</option>
                    <option value="minor">Titik</option>
                    <option value="major">Ruas</option>
                </select>

                <button type="button" id="petugasResetBtn" onclick="resetPetugasFilters()"
                    class="hidden h-[38px] px-3.5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 font-semibold text-[12px] transition-colors items-center gap-1.5 shrink-0 cursor-pointer outline-none focus:outline-none">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>

                <!-- Toggle Tata Letak Daftar / Petak (1:1 Super Admin) -->
                <div class="inline-flex items-center p-1 rounded-full bg-[#F1F5F9] shrink-0 gap-1" role="group" aria-label="Tata letak tugas">
                    <button type="button" id="petugasLayoutBtn-list" onclick="setPetugasLayout('list')"
                        class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        <span>Daftar</span>
                    </button>
                    <button type="button" id="petugasLayoutBtn-grid" onclick="setPetugasLayout('grid')"
                        class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                        <span>Petak</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 2: Penugasan Baru Masuk -->
    <div id="petugasTabContent-assigned" class="hidden space-y-4">
        @if($dispatchedTasks->isEmpty())
            <div class="rounded-[14px] p-12 text-center space-y-2 bg-[#F8FAFC]">
                <div class="w-10 h-10 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                    <i data-lucide="check" class="w-5 h-5"></i>
                </div>
                <h4 class="font-semibold text-sm text-[#0F172A]">Belum Ada Penugasan Baru</h4>
                <p class="text-xs text-[#64748B]">Seluruh tugas yang ditugaskan telah dimulai ke tahap pengerjaan.</p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-assigned', 'rowClass' => 'petugas-assigned-row', 'items' => $dispatchedTasks, 'mode' => 'petugas-assigned', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($dispatchedTasks as $t)
                    @php
                        $disp = $t->latestDisposition;
                        $firstPhoto = $t->photos->firstWhere('type', 'evidence_before') ?? $t->photos->first();
                        $firstPhotoUrl = $firstPhoto ? ($firstPhoto->url ?? asset('storage/' . ltrim((string) $firstPhoto->storage_key, '/'))) : null;
                        $teamDisplay = $disp?->team?->name ?? $disp?->assignee?->name ?? 'Belum diambil';
                        $reporterName = $t->citizen?->name ?? $t->user?->name ?? 'Warga';
                        $categoryName = $t->category?->name ?? 'Infrastruktur';
                        $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($t->address ?? 'Kabupaten'));
                    @endphp
                    <div onclick="openPetugasDetailModal({{ $t->id }})"
                        class="petugas-task-card rounded-[16px] bg-[#F8FAFC] hover:bg-[#EEF3FA]/55 border-0 overflow-hidden flex flex-col justify-between cursor-pointer transition-colors"
                        data-search="{{ strtolower($t->public_code . ' ' . $t->title . ' ' . ($t->address ?? '') . ' ' . ($t->description ?? '') . ' ' . $reporterName) }}"
                        data-category="{{ $t->category_id }}"
                        data-damage-type="{{ $t->damage_type ?? 'minor' }}">

                        <div>
                            <div class="relative h-[132px] w-full bg-[#061B44] overflow-hidden">
                                @if($firstPhotoUrl)
                                    <img src="{{ $firstPhotoUrl }}" alt="{{ $t->title }}" loading="lazy" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-[#061B44]/18"></div>
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-white/50 gap-1 text-[11px]">
                                        <i data-lucide="image-off" class="w-5 h-5"></i>
                                        <span>Tanpa Foto</span>
                                    </div>
                                @endif

                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none bg-[#1E40AF] text-white">
                                    Ditugaskan
                                </span>

                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#061B44]/85 text-white font-mono text-[10px] font-semibold leading-none">
                                    #{{ $t->public_code }}
                                </span>
                            </div>

                            <div class="p-4 space-y-1.5">
                                <h4 class="font-outfit font-bold text-[14px] text-[#0F172A] leading-snug line-clamp-1" title="{{ $t->title }}">
                                    {{ $t->title }}
                                </h4>
                                <p class="text-[11.5px] text-[#64748B] truncate" title="{{ $cleanAddr }}">
                                    {{ $cleanAddr }}
                                </p>
                                <p class="text-[11px] text-[#64748B] truncate">
                                    {{ $categoryName }} &middot; {{ $reporterName }}
                                </p>
                                <p class="text-[11.5px] font-medium text-[#334155] truncate pt-0.5">
                                    Regu: <span class="{{ $teamDisplay === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#0F172A] font-semibold' }}">{{ $teamDisplay }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-3 border-t border-[#E2E8F0]/70 flex items-center gap-2" onclick="event.stopPropagation()">
                            <button type="button" onclick="openPetugasDetailModal({{ $t->id }})"
                                class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                                <span>Lihat Detail</span>
                            </button>
                            @if(!auth()->user()?->hasFullAdminAccess())
                                <form method="POST" action="{{ route('petugas.complaints.start', $t->id) }}" class="flex-1">
                                    @csrf
                                    <button type="submit" class="w-full h-[34px] px-3 rounded-full bg-[#061B44] hover:bg-[#0F2C63] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                        <span>Mulai Kerja</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Tab 3: Pengerjaan Fisik Sedang Berjalan -->
    <div id="petugasTabContent-tasks" class="hidden space-y-4">
        @if($inProgressTasks->isEmpty())
            <div class="rounded-[14px] p-12 text-center space-y-2 bg-[#F8FAFC]">
                <div class="w-10 h-10 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                    <i data-lucide="hard-hat" class="w-5 h-5"></i>
                </div>
                <h4 class="font-semibold text-sm text-[#0F172A]">Tidak Ada Pekerjaan Aktif</h4>
                <p class="text-xs text-[#64748B]">Silakan buka tab Penugasan lalu tekan Mulai Kerja untuk memulai penanganan tugas.</p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-tasks', 'rowClass' => 'petugas-tasks-row', 'items' => $inProgressTasks, 'mode' => 'petugas-tasks', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($inProgressTasks as $t)
                    @php
                        $disp = $t->latestDisposition;
                        $tStatus = strtoupper((string) ($t->status?->value ?? $t->status));
                        $pStatusBadge = match($tStatus) {
                            'WAITING_VERIFICATION' => ['Validasi', 'bg-[#C2410C] text-white'],
                            'REVISION_REQUIRED' => ['Revisi', 'bg-[#C2410C] text-white'],
                            'DISPATCHED' => ['Ditugaskan', 'bg-[#1E40AF] text-white'],
                            'COMPLETED', 'CLOSED' => ['Selesai', 'bg-[#047857] text-white'],
                            default => ['Diproses', 'bg-[#C2410C] text-white'],
                        };
                        $beforePhoto = $t->photos->firstWhere('type', 'evidence_before') ?? $t->photos->first();
                        $afterPhoto = $t->photos->firstWhere('type', 'resolution_after');
                        $displayPhoto = $tStatus === 'WAITING_VERIFICATION' && $afterPhoto ? $afterPhoto : $beforePhoto;
                        $firstPhotoUrl = $displayPhoto ? ($displayPhoto->url ?? asset('storage/' . ltrim((string) $displayPhoto->storage_key, '/'))) : null;
                        $teamDisplay = $disp?->team?->name ?? $disp?->assignee?->name ?? 'Belum diambil';
                        $reporterName = $t->citizen?->name ?? $t->user?->name ?? 'Warga';
                        $categoryName = $t->category?->name ?? 'Infrastruktur';
                        $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($t->address ?? 'Kabupaten'));
                    @endphp
                    <div onclick="openPetugasDetailModal({{ $t->id }})"
                        class="petugas-task-card rounded-[16px] bg-[#F8FAFC] hover:bg-[#EEF3FA]/55 border-0 overflow-hidden flex flex-col justify-between cursor-pointer transition-colors"
                        data-search="{{ strtolower($t->public_code . ' ' . $t->title . ' ' . ($t->address ?? '') . ' ' . ($t->description ?? '') . ' ' . $reporterName) }}"
                        data-category="{{ $t->category_id }}"
                        data-damage-type="{{ $t->damage_type ?? 'minor' }}">

                        <div>
                            <div class="relative h-[132px] w-full bg-[#061B44] overflow-hidden">
                                @if($firstPhotoUrl)
                                    <img src="{{ $firstPhotoUrl }}" alt="{{ $t->title }}" loading="lazy" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-[#061B44]/18"></div>
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-white/50 gap-1 text-[11px]">
                                        <i data-lucide="image-off" class="w-5 h-5"></i>
                                        <span>Tanpa Foto</span>
                                    </div>
                                @endif

                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none {{ $pStatusBadge[1] }}">
                                    {{ $pStatusBadge[0] }}
                                </span>

                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#061B44]/85 text-white font-mono text-[10px] font-semibold leading-none">
                                    #{{ $t->public_code }}
                                </span>
                            </div>

                            <div class="p-4 space-y-1.5">
                                <h4 class="font-outfit font-bold text-[14px] text-[#0F172A] leading-snug line-clamp-1" title="{{ $t->title }}">
                                    {{ $t->title }}
                                </h4>
                                <p class="text-[11.5px] text-[#64748B] truncate" title="{{ $cleanAddr }}">
                                    {{ $cleanAddr }}
                                </p>
                                <p class="text-[11px] text-[#64748B] truncate">
                                    {{ $categoryName }} &middot; {{ $reporterName }}
                                </p>
                                <p class="text-[11.5px] font-medium text-[#334155] truncate pt-0.5">
                                    Regu: <span class="{{ $teamDisplay === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#0F172A] font-semibold' }}">{{ $teamDisplay }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-3 border-t border-[#E2E8F0]/70 flex items-center gap-2" onclick="event.stopPropagation()">
                            <button type="button" onclick="openPetugasDetailModal({{ $t->id }})"
                                class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                                <span>Lihat Detail</span>
                            </button>
                            @if(!auth()->user()?->hasFullAdminAccess())
                                <button type="button" onclick="openPetugasFinishModal({{ $t->id }}, '{{ $t->public_code }}', '{{ addslashes($t->title) }}')"
                                    class="flex-1 h-[34px] px-3 rounded-full bg-[#061B44] hover:bg-[#0F2C63] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                    <span>Kirim Bukti</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Tab 4: Riwayat Tugas Selesai -->
    <div id="petugasTabContent-history" class="hidden space-y-4">
        @if($completedTasks->isEmpty())
            <div class="rounded-[14px] p-12 text-center text-[#64748B] text-xs bg-[#F8FAFC]">
                Belum ada tugas yang selesai diperiksa AI.
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-history', 'rowClass' => 'petugas-history-row', 'items' => $completedTasks, 'mode' => 'petugas-history', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($completedTasks as $c)
                    @php
                        $beforePhoto = $c->photos->firstWhere('type', 'evidence_before') ?? $c->photos->first();
                        $afterPhoto = $c->photos->firstWhere('type', 'resolution_after');
                        $displayPhotoObj = $afterPhoto ?? $beforePhoto;
                        $displayPhoto = $displayPhotoObj ? ($displayPhotoObj->url ?? asset('storage/' . ltrim((string) $displayPhotoObj->storage_key, '/'))) : null;
                        $teamDisplay = $c->latestDisposition?->team?->name ?? $c->latestDisposition?->assignee?->name ?? 'Belum diambil';
                        $reporterName = $c->citizen?->name ?? $c->user?->name ?? 'Warga';
                        $categoryName = $c->category?->name ?? 'Infrastruktur';
                        $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
                    @endphp
                    <div onclick="openPetugasDetailModal({{ $c->id }})"
                        class="petugas-task-card rounded-[16px] bg-[#F8FAFC] hover:bg-[#EEF3FA]/55 border-0 overflow-hidden flex flex-col justify-between cursor-pointer transition-colors"
                        data-search="{{ strtolower($c->public_code . ' ' . $reporterName . ' ' . $c->title . ' ' . ($c->address ?? '')) }}"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}">

                        <div>
                            <div class="relative h-[132px] w-full bg-[#061B44] overflow-hidden">
                                @if($displayPhoto)
                                    <img src="{{ $displayPhoto }}" alt="{{ $c->title }}" loading="lazy" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-[#061B44]/18"></div>
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-white/50 gap-1 text-[11px]">
                                        <i data-lucide="image-off" class="w-5 h-5"></i>
                                        <span>Tanpa Foto</span>
                                    </div>
                                @endif

                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none bg-[#047857] text-white">
                                    Selesai
                                </span>

                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#061B44]/85 text-white font-mono text-[10px] font-semibold leading-none">
                                    #{{ $c->public_code }}
                                </span>
                            </div>

                            <div class="p-4 space-y-1.5">
                                <h4 class="font-outfit font-bold text-[14px] text-[#0F172A] leading-snug line-clamp-1" title="{{ $c->title }}">
                                    {{ $c->title }}
                                </h4>
                                <p class="text-[11.5px] text-[#64748B] truncate" title="{{ $cleanAddr }}">
                                    {{ $cleanAddr }}
                                </p>
                                <p class="text-[11px] text-[#64748B] truncate">
                                    {{ $categoryName }} &middot; {{ $reporterName }}
                                </p>
                                <p class="text-[11.5px] font-medium text-[#334155] truncate pt-0.5">
                                    Regu: <span class="{{ $teamDisplay === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#0F172A] font-semibold' }}">{{ $teamDisplay }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-3 border-t border-[#E2E8F0]/70 flex items-center gap-2" onclick="event.stopPropagation()">
                            <button type="button" onclick="openPetugasDetailModal({{ $c->id }})"
                                class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                                <span>Lihat Detail</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Pagination Bar Personil Lapangan (1:1 Super Admin) -->
    <div id="petugasPaginationBar" class="hidden pt-2 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
        <select id="petugasPageSizeSelect" onchange="changePetugasPageSize(this.value)" aria-label="Jumlah tugas per halaman" class="hidden">
            <option value="10" selected>10 tugas</option>
        </select>
        <span id="petugasPageInfo" class="font-medium text-[#64748B]">Menampilkan 0–0 dari 0 tugas</span>
        <div id="petugasPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
    </div>
    </div>

</div>

<script>
    let activePetugasTab = 'spatial';
    let petugasMapInstance = null;

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            const pLat = document.getElementById('petugasProfileLat');
            const pLon = document.getElementById('petugasProfileLon');
            if (pLat) pLat.value = pos.coords.latitude;
            if (pLon) pLon.value = pos.coords.longitude;
        }, function() {}, { timeout: 6000, maximumAge: 300000 });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const urlTab = new URLSearchParams(window.location.search).get('tab');
        if (urlTab && ['spatial', 'assigned', 'tasks', 'history'].includes(urlTab)) {
            switchPetugasTab(urlTab);
        }
    });

    function switchPetugasTab(tabName) {
        activePetugasTab = tabName;
        if (typeof window.syncSidebarSubItemActive === 'function') {
            window.syncSidebarSubItemActive('petugas', tabName);
        }

        // 1. Update button tabs style seragam desain Admin
        document.querySelectorAll('.petugas-tab-btn').forEach(btn => {
            btn.classList.remove('bg-[#1E4FA8]', 'text-white');
            btn.classList.add('bg-white', 'text-[#475569]', 'hover:bg-[#F1F5F9]');
            const badge = btn.querySelector('.tab-badge');
            if (badge) badge.className = 'tab-badge px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-[#EEF3FA] text-[#1E4FA8]';
            const sub = btn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-white/80');
                sub.classList.add('text-[#64748B]');
            }
        });

        const activeBtn = document.getElementById('petugasTabBtn-' + tabName);
        if (activeBtn) {
            activeBtn.classList.remove('bg-white', 'text-[#475569]', 'hover:bg-[#F1F5F9]');
            activeBtn.classList.add('bg-[#1E4FA8]', 'text-white');
            const badge = activeBtn.querySelector('.tab-badge');
            if (badge) badge.className = 'tab-badge px-2 py-0.5 rounded-full text-[10px] font-semibold shrink-0 bg-white/20 text-white';
            const sub = activeBtn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-[#64748B]');
                sub.classList.add('text-white/80');
            }
        }

        // 2. Hide all contents
        const panels = ['spatial', 'assigned', 'tasks', 'history'];
        panels.forEach(p => {
            const el = document.getElementById('petugasTabContent-' + p);
            if (el) el.classList.add('hidden');
        });

        // 3. Show active content
        const targetContent = document.getElementById('petugasTabContent-' + tabName);
        if (targetContent) {
            targetContent.classList.remove('hidden');
        }

        // Toggle visibility Unified Card, Filter Bar & Pagination Bar
        const unifiedCard = document.getElementById('petugasUnifiedCard');
        const filterContainer = document.getElementById('petugasFilterContainer');
        const paginationBar = document.getElementById('petugasPaginationBar');
        const hideListContainer = (tabName === 'spatial');
        if (unifiedCard) unifiedCard.classList.toggle('hidden', hideListContainer);
        if (filterContainer) filterContainer.classList.toggle('hidden', hideListContainer);
        if (paginationBar) paginationBar.classList.toggle('hidden', hideListContainer);

        const petugasTabMeta = {
            spatial: { badge: 'Peta Tugas', title: 'Peta Tugas' },
            assigned: { badge: 'Penugasan', title: 'Penugasan Lapangan' },
            tasks: { badge: 'Dikerjakan', title: 'Sedang Dikerjakan' },
            history: { badge: 'Tugas Selesai', title: 'Riwayat Tugas Selesai' }
        };
        const meta = petugasTabMeta[tabName] || petugasTabMeta.assigned;
        const headerBadge = document.getElementById('topHeaderBadgePill');
        if (headerBadge) headerBadge.textContent = meta.badge;
        const sectionTitle = document.getElementById('petugasSectionTitle');
        if (sectionTitle) sectionTitle.textContent = meta.title;

        if (typeof petugasPaginationState !== 'undefined') petugasPaginationState.page = 1;
        applyPetugasFilters(false);

        // 4. Invalidate map size if spatial tab
        if (tabName === 'spatial') {
            setTimeout(() => {
                if (!petugasMapInstance) {
                    initPetugasMap();
                } else {
                    petugasMapInstance.invalidateSize();
                }
            }, 80);
        }

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // Filter Real-time Kartu Tugas Petugas (Search, Kategori, Tipe Laporan)
    function setPetugasLayout(mode) {
        const tabs = ['assigned', 'tasks', 'history'];
        tabs.forEach(tab => {
            const tableWrap = document.getElementById(`petugasTableWrap-${tab}`);
            if (tableWrap) tableWrap.classList.toggle('hidden', mode !== 'list');
        });
        document.querySelectorAll('.petugas-task-grid').forEach(el => {
            el.classList.toggle('hidden', mode !== 'grid');
        });
        const listBtn = document.getElementById('petugasLayoutBtn-list');
        const gridBtn = document.getElementById('petugasLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ${mode === 'list' ? 'bg-[#1E4FA8] text-white font-semibold' : 'text-[#475569] hover:text-[#0F172A] font-medium'}`;
            gridBtn.className = `h-[30px] px-3.5 rounded-full text-[12px] flex items-center gap-1.5 transition-colors cursor-pointer ${mode === 'grid' ? 'bg-[#1E4FA8] text-white font-semibold' : 'text-[#475569] hover:text-[#0F172A] font-medium'}`;
        }
    }

    const petugasPaginationState = { page: 1, size: 10 };

    function changePetugasPageSize(size) {
        petugasPaginationState.size = parseInt(size, 10) || 10;
        petugasPaginationState.page = 1;
        applyPetugasFilters(false);
    }

    function goPetugasPage(page) {
        petugasPaginationState.page = page;
        applyPetugasFilters(false);
    }

    function applyPetugasFilters(resetPage = true) {
        if (resetPage) petugasPaginationState.page = 1;
        const query = (document.getElementById('petugasSearchInput')?.value || '').toLowerCase().trim();
        const categoryVal = document.getElementById('petugasCategorySelect')?.value || 'ALL';
        const damageTypeVal = document.getElementById('petugasDamageTypeSelect')?.value || 'ALL';

        const resetBtn = document.getElementById('petugasResetBtn');
        if (resetBtn) {
            const hasActiveFilter = (query !== '' || categoryVal !== 'ALL' || damageTypeVal !== 'ALL');
            resetBtn.classList.toggle('hidden', !hasActiveFilter);
            resetBtn.classList.toggle('inline-flex', hasActiveFilter);
        }

        const activePanel = document.getElementById('petugasTabContent-' + activePetugasTab);
        const cards = activePanel ? activePanel.querySelectorAll('.petugas-task-card') : document.querySelectorAll('.petugas-task-card');
        const rows = activePanel ? activePanel.querySelectorAll(`.petugas-${activePetugasTab}-row`) : document.querySelectorAll(`.petugas-${activePetugasTab}-row`);
        const matchedCards = [];
        const matchedRows = [];

        const matchesItem = (el) => {
            const searchData = el.getAttribute('data-search') || '';
            const category = el.getAttribute('data-category') || '';
            const damageType = el.getAttribute('data-damage-type') || 'minor';

            const matchQuery = !query || searchData.includes(query);
            const matchCategory = (categoryVal === 'ALL') || (category === categoryVal);
            const matchDamageType = (damageTypeVal === 'ALL') || (damageType === damageTypeVal);
            return matchQuery && matchCategory && matchDamageType;
        };

        cards.forEach(card => {
            if (matchesItem(card)) {
                matchedCards.push(card);
            } else {
                card.style.display = 'none';
            }
        });

        rows.forEach(row => {
            if (matchesItem(row)) {
                matchedRows.push(row);
            } else {
                row.style.display = 'none';
            }
        });

        const total = Math.max(matchedCards.length, matchedRows.length);
        const countBadgeEl = document.getElementById('petugasSectionCountBadge');
        if (countBadgeEl) countBadgeEl.textContent = `${total} Tugas`;
        const size = petugasPaginationState.size;
        const totalPages = Math.max(1, Math.ceil(total / size));
        if (petugasPaginationState.page > totalPages) petugasPaginationState.page = totalPages;
        if (petugasPaginationState.page < 1) petugasPaginationState.page = 1;

        const startIdx = (petugasPaginationState.page - 1) * size;
        const endIdx = Math.min(startIdx + size, total);

        matchedCards.forEach((card, idx) => {
            card.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });
        matchedRows.forEach((row, idx) => {
            row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });

        const infoEl = document.getElementById('petugasPageInfo');
        if (infoEl) {
            infoEl.innerHTML = total === 0
                ? '<span class="hidden sm:inline">Menampilkan </span>0 dari 0 tugas'
                : `<span class="hidden sm:inline">Menampilkan </span>${startIdx + 1}–${endIdx} dari ${total} tugas`;
        }

        const controlsEl = document.getElementById('petugasPageControls');
        if (controlsEl) {
            if (total === 0 || totalPages <= 1) {
                controlsEl.innerHTML = '';
            } else {
                const btnBase = 'h-8 min-w-[32px] px-3 rounded-full border-0 text-[12px] font-semibold transition-colors cursor-pointer inline-flex items-center justify-center';
                const btnIdle = `${btnBase} bg-[#F1F5F9] text-[#334155] hover:bg-[#E2E8F0]`;
                const btnActive = `${btnBase} bg-[#1E4FA8] text-white font-semibold`;
                const btnDisabled = 'h-8 px-3 rounded-full border-0 bg-[#F8FAFC] text-[#94A3B8] text-[12px] font-medium cursor-not-allowed inline-flex items-center justify-center';

                let html = petugasPaginationState.page > 1
                    ? `<button type="button" class="${btnIdle}" onclick="goPetugasPage(${petugasPaginationState.page - 1})">Sebelumnya</button>`
                    : `<button type="button" class="${btnDisabled}" disabled>Sebelumnya</button>`;

                for (let p = 1; p <= totalPages; p++) {
                    if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - petugasPaginationState.page) > 1) {
                        if (p === 3 || p === totalPages - 2) html += `<span class="px-1.5 text-[#475569]">…</span>`;
                        continue;
                    }
                    html += `<button type="button" class="${p === petugasPaginationState.page ? btnActive : btnIdle}" onclick="goPetugasPage(${p})">${p}</button>`;
                }

                html += petugasPaginationState.page < totalPages
                    ? `<button type="button" class="${btnIdle}" onclick="goPetugasPage(${petugasPaginationState.page + 1})">Berikutnya</button>`
                    : `<button type="button" class="${btnDisabled}" disabled>Berikutnya</button>`;

                controlsEl.innerHTML = html;
            }
        }
    }

    function resetPetugasFilters() {
        const searchInput = document.getElementById('petugasSearchInput');
        const catSelect = document.getElementById('petugasCategorySelect');
        const damageTypeSelect = document.getElementById('petugasDamageTypeSelect');

        if (searchInput) searchInput.value = '';
        if (catSelect) { catSelect.value = 'ALL'; catSelect.dispatchEvent(new Event('change')); }
        if (damageTypeSelect) { damageTypeSelect.value = 'ALL'; damageTypeSelect.dispatchEvent(new Event('change')); }

        applyPetugasFilters();
    }

    function focusDistrictOnPetugasMap(lat, lng, districtName) {
        if (!petugasMapInstance) initPetugasMap();
        if (petugasMapInstance) {
            petugasMapInstance.flyTo([lat, lng], 13, { duration: 0.7 });
            const mapEl = document.getElementById('petugasMap');
            if (mapEl) mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // Inisialisasi Peta Spasial Kabupaten (Leaflet & GeoJSON Resmi)
    function initPetugasMap() {
        const mapEl = document.getElementById('petugasMap');
        if (!mapEl || petugasMapInstance) return;

        try {
            petugasMapInstance = L.map('petugasMap', { scrollWheelZoom: true }).setView([-3.5020, 120.8850], 13);
            window.petugasMap = petugasMapInstance;
            window.__roleMarkerLayers = window.__roleMarkerLayers || {};
            window.__roleMarkerLayers['petugas'] = L.featureGroup().addTo(petugasMapInstance);
            window.petugasComplaintsList = @json($mapPoints ?? []);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap | GIS Kabupaten'
            }).addTo(petugasMapInstance);

            // Jaringan jalan OSM beserta perkiraan kewenangan (nasional/provinsi/kabupaten).
            if (typeof attachRoadsLayer === 'function') attachRoadsLayer(petugasMapInstance);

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
                    }).addTo(petugasMapInstance);
                })
                .catch(err => console.log('Gagal memuat polygon batas Kabupaten:', err));

            const points = @json($mapPoints ?? []);
            if (points && points.length > 0) {
                const bounds = [];
                points.forEach(p => {
                    const lat = parseFloat(p.latitude);
                    const lng = parseFloat(p.longitude);
                    if (!isNaN(lat) && !isNaN(lng)) {
                        let color = '#A16207';
                        let statusText = 'TERVERIFIKASI';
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
                            iconSvg = `
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            `;
                        } else if (p.status === 'REJECTED') {
                            color = '#991B1B';
                            statusText = 'DITOLAK';
                            iconSvg = `
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                            `;
                        } else if (p.status === 'IN_PROGRESS' || p.status === 'REVISION_REQUIRED') {
                            color = '#C2410C';
                            statusText = p.status === 'REVISION_REQUIRED' ? 'REVISI' : 'DIPROSES';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                </svg>
                            `;
                        } else if (p.status === 'DISPATCHED') {
                            color = '#1E40AF';
                            statusText = 'DITUGASKAN';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="22" y1="2" x2="11" y2="13"/>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                </svg>
                            `;
                        } else if (p.status === 'WAITING_VERIFICATION') {
                            color = '#C2410C';
                            statusText = 'VALIDASI';
                            iconSvg = `
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                                </svg>
                            `;
                        }

                        // Circular Badge Pin Marker Persis Sama dengan Bupati (Gambar 4)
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
                        if (window.__roleMarkerLayers && window.__roleMarkerLayers['petugas']) {
                            window.__roleMarkerLayers['petugas'].addLayer(marker);
                        } else {
                            marker.addTo(petugasMapInstance);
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
                            if (window.__roleMarkerLayers && window.__roleMarkerLayers['petugas']) {
                                window.__roleMarkerLayers['petugas'].addLayer(polyline);
                            } else {
                                polyline.addTo(petugasMapInstance);
                            }

                            polyline.bindTooltip(`Ruas Jalan: ${p.road_length || 'Panjang'} • ${statusText}`, {
                                direction: 'top',
                                className: 'custom-map-tooltip'
                            });

                            bounds.push([p.end_latitude, p.end_longitude]);
                        }

                        const badgeSolidBg = color || '#A16207';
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
                                    <button type="button" onclick="openPetugasDetailModal(${p.id})" style="background:none;border:none;padding:0;color:#1E4FA8;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
                                </div>
                            </div>
                        `;

                        marker.bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
                        bounds.push([lat, lng]);
                    }
                });

                if (bounds.length > 0) {
                    petugasMapInstance.fitBounds(bounds, { padding: [35, 35] });
                }
            }
        } catch (e) {
            console.error('Error initializing Leaflet map for Petugas:', e);
        }
    }

    // Data Detail Seluruh Tugas untuk Modal Pop-up Cepat Petugas (Zero Lag)
    const petugasComplaintsMap = @json($complaintsDetailMap ?? []);

    let _pmCitizenPhotos = [];
    let _pmCitizenPhotoIdx = 0;
    let _pmOfficerPhotos = [];
    let _pmOfficerPhotoIdx = 0;

    function updatePmCitizenPhotoView() {
        const img = document.getElementById('pmPhotoBefore');
        const prevBtn = document.getElementById('pmPhotoPrevBtn');
        const nextBtn = document.getElementById('pmPhotoNextBtn');
        const counter = document.getElementById('pmPhotoCounter');
        const label = document.getElementById('pmPhotoBeforeLabel');
        if (!_pmCitizenPhotos.length) return;
        if (img) img.src = _pmCitizenPhotos[_pmCitizenPhotoIdx];
        if (label) label.innerText = 'Kondisi Awal';
        const multi = _pmCitizenPhotos.length > 1;
        if (prevBtn) { prevBtn.classList.toggle('hidden', !multi); prevBtn.classList.toggle('inline-flex', multi); }
        if (nextBtn) { nextBtn.classList.toggle('hidden', !multi); nextBtn.classList.toggle('inline-flex', multi); }
        if (counter) {
            counter.classList.toggle('hidden', !multi);
            counter.innerText = `${_pmCitizenPhotoIdx + 1}/${_pmCitizenPhotos.length}`;
        }
    }

    function stepPmCitizenPhoto(delta) {
        if (_pmCitizenPhotos.length <= 1) return;
        _pmCitizenPhotoIdx = (_pmCitizenPhotoIdx + delta + _pmCitizenPhotos.length) % _pmCitizenPhotos.length;
        updatePmCitizenPhotoView();
    }

    function updatePmOfficerPhotoView() {
        const img = document.getElementById('pmPhotoAfter');
        const prevBtn = document.getElementById('pmOfficerPhotoPrevBtn');
        const nextBtn = document.getElementById('pmOfficerPhotoNextBtn');
        const counter = document.getElementById('pmOfficerPhotoCounter');
        if (!_pmOfficerPhotos.length) return;
        if (img) img.src = _pmOfficerPhotos[_pmOfficerPhotoIdx];
        const multi = _pmOfficerPhotos.length > 1;
        if (prevBtn) { prevBtn.classList.toggle('hidden', !multi); prevBtn.classList.toggle('inline-flex', multi); }
        if (nextBtn) { nextBtn.classList.toggle('hidden', !multi); nextBtn.classList.toggle('inline-flex', multi); }
        if (counter) {
            counter.classList.toggle('hidden', !multi);
            counter.innerText = `${_pmOfficerPhotoIdx + 1}/${_pmOfficerPhotos.length}`;
        }
    }

    function stepPmOfficerPhoto(delta) {
        if (_pmOfficerPhotos.length <= 1) return;
        _pmOfficerPhotoIdx = (_pmOfficerPhotoIdx + delta + _pmOfficerPhotos.length) % _pmOfficerPhotos.length;
        updatePmOfficerPhotoView();
    }

    function renderPmModalProgress(status, createdAtLabel) {
        const timeline = document.getElementById('pmModalTimeline');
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

        const hintEl = document.getElementById('pmModalProgressHint');
        if (hintEl) hintEl.textContent = hint;

        const fill = document.getElementById('pmProgressFill');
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

    function openPetugasDetailModal(complaintId) {
        const item = petugasComplaintsMap[complaintId];
        if (!item) return;

        // 1. Code, Category, Status, Damage Type (1:1 Landing Page)
        document.getElementById('pmCode').innerText = '#' + item.public_code;
        document.getElementById('pmCategory').innerText = item.category_name;

        const typeBadge = document.getElementById('pmType');
        if (typeBadge) {
            typeBadge.innerText = item.damage_type === 'major' ? 'Kerusakan Ruas' : 'Kerusakan Titik';
        }

        const stUp = String(item.status || '').toUpperCase();
        let statusLabel = 'Terverifikasi';
        let statusClass = 'bg-[#A16207] text-white';
        if (stUp === 'COMPLETED' || stUp === 'CLOSED') {
            statusLabel = 'Selesai';
            statusClass = 'bg-[#047857] text-white';
        } else if (stUp === 'IN_PROGRESS') {
            statusLabel = 'Diproses';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (stUp === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusClass = 'bg-[#1E40AF] text-white';
        } else if (stUp === 'WAITING_VERIFICATION') {
            statusLabel = 'Validasi';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (stUp === 'REVISION_REQUIRED') {
            statusLabel = 'Revisi';
            statusClass = 'bg-[#C2410C] text-white';
        } else if (stUp === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusClass = 'bg-[#991B1B] text-white';
        } else if (stUp === 'CANCELLED') {
            statusLabel = 'Dibatalkan';
            statusClass = 'bg-[#64748B] text-white';
        } else if (stUp === 'SUBMITTED' || stUp === 'VERIFIED') {
            statusLabel = 'Terverifikasi';
            statusClass = 'bg-[#A16207] text-white';
        } else if (stUp === 'REFERRED') {
            statusLabel = 'Diteruskan';
            statusClass = 'bg-[#061B44] text-white';
        }

        const stEl = document.getElementById('pmStatus');
        stEl.innerText = statusLabel;
        stEl.className = `shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold leading-none whitespace-nowrap ${statusClass}`;

        // Ringkasan "Unit Penanganan" & Progres 4-Step
        const handledByEl = document.getElementById('pmHandledBy');
        if (handledByEl) {
            const deptShort = (item.department_name || 'Dinas PUPR').replace('Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)', 'Dinas PUPR');
            const teamLabel = item.team_name || item.assignee_name || 'Regu Lapangan PUPR';
            handledByEl.innerText = `${teamLabel}, ${deptShort}`;
        }
        renderPmModalProgress(item.status, item.created_at_formatted || item.created_at_human);

        // 2. Smart Adaptive Photo Stage (1:1 Landing Page — 1 Wide Photo if Before-Only, 2 Side-by-Side if Before & After)
        const photoGrid = document.getElementById('pmModalPhotoGrid');
        const photoBeforeContainer = document.getElementById('pmPhotoBeforeContainer');
        const photoAfterContainer = document.getElementById('pmPhotoAfterContainer');

        _pmCitizenPhotos = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);
        _pmCitizenPhotoIdx = 0;

        _pmOfficerPhotos = (item.officer_photos && item.officer_photos.length > 0)
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : (item.photo_after_url ? [item.photo_after_url] : []));
        _pmOfficerPhotoIdx = Math.max(0, _pmOfficerPhotos.length - 1);

        const hasBefore = _pmCitizenPhotos.length > 0;
        const hasAfter = _pmOfficerPhotos.length > 0;

        if (photoGrid) {
            photoGrid.classList.toggle('hidden', !hasBefore && !hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-2', hasBefore && hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-1', !(hasBefore && hasAfter));
        }

        if (hasBefore) {
            updatePmCitizenPhotoView();
            if (photoBeforeContainer) photoBeforeContainer.classList.remove('hidden');
        } else if (photoBeforeContainer) {
            photoBeforeContainer.classList.add('hidden');
        }

        if (hasAfter) {
            updatePmOfficerPhotoView();
            if (photoAfterContainer) photoAfterContainer.classList.remove('hidden');
        } else if (photoAfterContainer) {
            photoAfterContainer.classList.add('hidden');
        }

        // 3. Reporter info
        document.getElementById('pmReporter').innerText = item.reporter_name;
        const phoneEl = document.getElementById('pmPhone');
        const phoneLink = document.getElementById('pmPhoneLink');
        if (phoneEl) phoneEl.innerText = item.reporter_phone || '-';
        if (phoneLink) {
            const cleanPhone = (item.reporter_phone || '').replace(/[^0-9]/g, '');
            if (cleanPhone && cleanPhone.length > 6) {
                const waNumber = cleanPhone.startsWith('0') ? '62' + cleanPhone.slice(1) : cleanPhone;
                phoneLink.href = 'https://wa.me/' + waNumber;
                phoneLink.classList.remove('hidden');
                phoneLink.classList.add('inline-flex');
            } else {
                phoneLink.classList.add('hidden');
                phoneLink.classList.remove('inline-flex');
            }
        }
        document.getElementById('pmCreated').innerText = ((item.created_at_formatted || item.created_at_human) || '-').split(',')[0];

        // 4. Content
        document.getElementById('pmTitle').innerText = item.title;
        document.getElementById('pmAddress').innerText = (item.address || 'Wilayah Kabupaten')
            .replace(/Kabupaten\s+Kolaka\s+Utara/gi, 'Kabupaten')
            .replace(/,\s*Sulawesi\s+Tenggara/gi, '')
            .trim();
        document.getElementById('pmCoords').innerText = item.latitude + ', ' + item.longitude;
        document.getElementById('pmDescription').innerText = item.description;

        // Major road strip (1:1 Landing Page)
        const majorBox = document.getElementById('pmMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                const rlClean = (item.road_length || '').toString().replace(/\s*(meter|m)\s*$/i, '').trim();
                document.getElementById('pmRoadLength').innerText = rlClean ? rlClean + ' Meter' : 'Belum diukur';
                document.getElementById('pmRoadCondition').innerText = item.road_condition || 'Rusak Parah / Berlubang';
                const sc = document.getElementById('pmStartCoords');
                const ec = document.getElementById('pmEndCoords');
                if (sc) sc.innerText = `${item.latitude}, ${item.longitude}`;
                if (ec) ec.innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // Regu Lapangan Pelaksana & Koordinator Regu
        const pmTeamNameEl = document.getElementById('pmTeamName');
        if (pmTeamNameEl) {
            pmTeamNameEl.innerText = item.team_name ? (item.team_code ? `[${item.team_code}] ${item.team_name}` : item.team_name) : (item.assignee_name || 'Regu Lapangan PUPR');
        }
        const pmOfficerDeptEl = document.getElementById('pmOfficerDept');
        if (pmOfficerDeptEl) {
            pmOfficerDeptEl.innerText = item.department_name || 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)';
        }
        const pmTeamLeaderEl = document.getElementById('pmTeamLeader');
        if (pmTeamLeaderEl) {
            pmTeamLeaderEl.innerText = item.team_leader || item.assignee_name || 'Koordinator Regu';
        }
        const pmTeamPhoneEl = document.getElementById('pmTeamPhone');
        const pmTeamPhoneTextEl = document.getElementById('pmTeamPhoneText');
        const teamPhone = item.team_leader_phone || item.assignee_phone || '';
        if (pmTeamPhoneTextEl) pmTeamPhoneTextEl.innerText = teamPhone || '-';
        if (pmTeamPhoneEl) {
            const cleanTeamPhone = (teamPhone || '').replace(/[^0-9]/g, '');
            if (cleanTeamPhone) pmTeamPhoneEl.href = `tel:${cleanTeamPhone}`;
            else pmTeamPhoneEl.removeAttribute('href');
        }

        // Deadline & Instructions
        document.getElementById('pmDeadline').innerText = item.deadline_human || '-';
        document.getElementById('pmInstruction').innerText = item.instruction || 'Lakukan perbaikan dan penanganan fisik sesuai SOP dinas teknis';
        if (document.getElementById('pmDepartment')) document.getElementById('pmDepartment').innerText = item.department_name || '';
        if (document.getElementById('pmAssignee')) document.getElementById('pmAssignee').innerText = item.assignee_name || '';

        // Action Buttons in Modal Footer (Left Side — disembunyikan untuk Super Admin / read-only monitoring)
        const actionContainer = document.getElementById('pmActionContainer');
        const isReadOnlyAdmin = {{ auth()->user()?->hasFullAdminAccess() ? 'true' : 'false' }};
        if (actionContainer) {
            if (isReadOnlyAdmin) {
                actionContainer.innerHTML = '';
            } else if (item.status === 'DISPATCHED') {
                actionContainer.innerHTML = `
                    <form method="POST" action="/petugas/complaints/${item.id}/start" class="w-full sm:w-auto">
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'}">
                        <button type="submit" class="w-full sm:w-auto h-[40px] px-5 rounded-full bg-[#047857] hover:bg-[#065F46] text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center gap-2 cursor-pointer border-0">
                            <i data-lucide="play" class="w-3.5 h-3.5"></i>
                            <span>Mulai Kerja</span>
                        </button>
                    </form>
                `;
            } else if (item.status === 'IN_PROGRESS' || item.status === 'REVISION_REQUIRED') {
                actionContainer.innerHTML = `
                    <button type="button" onclick="const cid = ${item.id}; closePetugasDetailModal(); openPetugasFinishModal(cid);" class="w-full sm:w-auto h-[40px] px-5 rounded-full bg-[#047857] hover:bg-[#065F46] text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center gap-2 cursor-pointer border-0">
                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                        <span>Unggah Bukti</span>
                    </button>
                `;
            } else {
                actionContainer.innerHTML = '';
            }
        }

        // Modal open (Zero Lag)
        const modalEl = document.getElementById('petugasDetailModal');
        const scrollBox = modalEl.querySelector('.overflow-y-auto');
        if (scrollBox) scrollBox.scrollTop = 0;
        modalEl.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        if (window.lucide) {
            lucide.createIcons({ root: modalEl });
        }
    }

    function closePetugasDetailModal() {
        const modalEl = document.getElementById('petugasDetailModal');
        if (modalEl) modalEl.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function openPetugasProfileModal() {
        const modal = document.getElementById('petugasProfileModal');
        const content = document.getElementById('petugasProfileModalContent');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
        if (window.lucide) lucide.createIcons({ root: modal });
    }

    function closePetugasProfileModal() {
        const modal = document.getElementById('petugasProfileModal');
        const content = document.getElementById('petugasProfileModalContent');
        if (modal && content) {
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // Radius foto pengerjaan: isi koordinat GPS perangkat saat modal dibuka.
    function petugasFillGeo() {
        const latEl = document.getElementById('finishLatitude');
        const lonEl = document.getElementById('finishLongitude');
        const statusEl = document.getElementById('finishGeoStatus');
        if (!latEl || !lonEl) return;

        if (!navigator.geolocation) {
            if (statusEl) statusEl.innerHTML = '<span>Perangkat tidak mendukung lokasi. Gunakan aplikasi mobile untuk mengirim bukti.</span>';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latEl.value = pos.coords.latitude.toFixed(6);
                lonEl.value = pos.coords.longitude.toFixed(6);
                if (statusEl) {
                    statusEl.innerHTML = '<span>Lokasi terdeteksi (akurasi &plusmn;' + Math.round(pos.coords.accuracy) + ' m). Foto wajib dalam radius lokasi aduan.</span>';
                }
            },
            () => {
                latEl.value = '';
                lonEl.value = '';
                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-red-600">Izin lokasi ditolak. Aktifkan lokasi perangkat lalu muat ulang halaman.</span>';
                }
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
        );
    }

    document.addEventListener('DOMContentLoaded', function () {
        const finishForm = document.getElementById('petugasFinishForm');
        if (!finishForm) return;

        finishForm.addEventListener('submit', function (e) {
            const lat = document.getElementById('finishLatitude');
            const lon = document.getElementById('finishLongitude');
            if (!lat || !lon || !lat.value || !lon.value) {
                e.preventDefault();
                alert('Lokasi belum terdeteksi. Aktifkan izin lokasi (GPS) pada perangkat, lalu kirim ulang bukti.');
            }
        });
    });

    function openPetugasFinishModal(id, code, title) {
        const item = (typeof petugasComplaintsMap !== 'undefined' && petugasComplaintsMap[id]) ? petugasComplaintsMap[id] : {};
        const form = document.getElementById('petugasFinishForm');
        if (form) {
            form.action = `/petugas/complaints/${id}/finish`;
            form.reset();
        }

        const finalCode = code || item.public_code || '';
        const finalTitle = title || item.title || '-';
        const reporterName = item.reporter_name || '-';
        const locationAddr = item.address || '-';
        const photoUrl = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos[0]
            : (item.photo_url || '');

        document.getElementById('finishModalCode').innerText = finalCode ? ('#' + finalCode) : '#-';
        document.getElementById('finishModalTitle').innerText = finalTitle;
        const reporterEl = document.getElementById('finishModalReporter');
        if (reporterEl) reporterEl.innerText = reporterName;
        const addrEl = document.getElementById('finishModalAddress');
        if (addrEl) addrEl.innerText = locationAddr;

        const imgEl = document.getElementById('finishModalPhoto');
        const fallbackEl = document.getElementById('finishModalPhotoFallback');
        if (imgEl && fallbackEl) {
            if (photoUrl) {
                imgEl.src = photoUrl;
                imgEl.classList.remove('hidden');
                fallbackEl.classList.add('hidden');
            } else {
                imgEl.src = '';
                imgEl.classList.add('hidden');
                fallbackEl.classList.remove('hidden');
            }
        }

        const modal = document.getElementById('petugasFinishModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            if (window.lucide) lucide.createIcons({ root: modal });
            petugasFillGeo();
        }
    }

    function closePetugasFinishModal() {
        const modal = document.getElementById('petugasFinishModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // Modal click outside & escape listeners
    window.addEventListener('click', function(e) {
        const detailModal = document.getElementById('petugasDetailModal');
        if (e.target === detailModal) {
            closePetugasDetailModal();
        }
        const finishModal = document.getElementById('petugasFinishModal');
        if (e.target === finishModal) {
            closePetugasFinishModal();
        }
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePetugasDetailModal();
            closePetugasProfileModal();
            closePetugasFinishModal();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        initPetugasMap();
        if (window.innerWidth < 768) {
            setPetugasLayout('grid');
        }
    });
</script>

@push('modals')
    <!-- MODAL DETAIL LENGKAP PENGADUAN PERSONIL LAPANGAN (1:1 Desain Modal Landing Page) -->
    <div id="petugasDetailModal" role="dialog" aria-modal="true" aria-labelledby="pmTitle"
        class="hidden fixed inset-0 z-[99999] bg-[#061B44]/62 backdrop-blur-[3px] flex items-end sm:items-center justify-center p-0 sm:p-6 overscroll-contain">
        <div class="bg-white w-full sm:max-w-[740px] rounded-t-[20px] sm:rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] max-h-[92vh] sm:max-h-[88vh] overflow-hidden flex flex-col relative">

            <!-- Subtle Mobile Handle -->
            <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
                <span class="w-10 h-1 rounded-full bg-[#E2E8F0]"></span>
            </div>

            <!-- Clean Top Header (1:1 Landing Page) -->
            <div class="px-5 pt-4 pb-3.5 sm:px-7 sm:pt-6 sm:pb-4 bg-white flex items-start justify-between gap-4 shrink-0">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="pmStatus" class="shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#C2410C] text-white leading-none whitespace-nowrap">
                            Diproses
                        </span>
                        <span id="pmCode" class="font-mono text-[12px] font-semibold text-[#475569] bg-[#F1F5F9] px-2.5 py-1 rounded-full leading-none">
                            #ADU-0001
                        </span>
                    </div>
                    <h3 id="pmTitle" class="font-outfit font-bold text-[19px] sm:text-[22px] text-[#0F172A] leading-snug tracking-[-0.015em]">
                        Judul Laporan
                    </h3>
                    <p class="text-[12.5px] text-[#64748B] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span id="pmCategory" class="font-medium text-[#334155]">Infrastruktur</span>
                        <span aria-hidden="true">&middot;</span>
                        <span id="pmType">Kerusakan Titik</span>
                        <span aria-hidden="true">&middot;</span>
                        <span id="pmCreated">03 Des 2026</span>
                    </p>
                </div>

                <button type="button" onclick="closePetugasDetailModal()" aria-label="Tutup Rincian Laporan"
                    class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.95] text-white border-0 inline-flex items-center justify-center transition-colors duration-200 cursor-pointer shrink-0 outline-none focus:outline-none">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <!-- Modal Body Scrollable (1:1 Landing Page Editorial Clean) -->
            <div class="px-5 pb-5 sm:px-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

                <!-- 1. Smart Adaptive Photo Stage -->
                <div id="pmModalPhotoGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div id="pmPhotoBeforeContainer" class="space-y-1.5">
                        <div class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                            <img id="pmPhotoBefore" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Kondisi Awal" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                            <button type="button" id="pmPhotoPrevBtn" onclick="event.stopPropagation(); stepPmCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                                class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="pmPhotoNextBtn" onclick="event.stopPropagation(); stepPmCitizenPhoto(1)" aria-label="Foto berikutnya"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                            <span id="pmPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                            <span class="absolute bottom-2.5 left-2.5 bg-[#061B44]/85 backdrop-blur-xs text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                                <span id="pmPhotoBeforeLabel">Kondisi Awal</span>
                            </span>
                        </div>
                    </div>

                    <div id="pmPhotoAfterContainer" class="hidden space-y-1.5">
                        <div id="pmPhotoAfterBox" class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                            <img id="pmPhotoAfter" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                            <button type="button" id="pmOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepPmOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                                class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="pmOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepPmOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                            <span id="pmOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                            <span id="pmPhotoAfterPill" class="absolute bottom-2.5 left-2.5 bg-[#047857]/95 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                                <span id="pmPhotoAfterLabel">Hasil Perbaikan</span>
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
                                <p id="pmAddress" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                    Alamat lokasi kerusakan...
                                </p>
                                <span id="pmCoords" class="hidden">-</span>
                            </div>
                        </div>

                        <div class="sm:col-span-5 flex items-start gap-3 sm:border-l sm:border-[#E2E8F0]/80 sm:pl-4">
                            <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="text-[11.5px] font-medium text-[#64748B] block">Unit Penanganan</span>
                                <p id="pmHandledBy" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                    Regu Lapangan PUPR, Dinas PUPR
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
                                    <span id="pmReporter" class="font-semibold text-[#0F172A]">Nama Pelapor</span>
                                    <span class="text-[#CBD5E1]">&middot;</span>
                                    <span id="pmPhone" class="font-mono text-[12px] font-semibold text-[#475569]">-</span>
                                </div>
                            </div>
                        </div>
                        <a id="pmPhoneLink" href="#" target="_blank" class="h-[30px] px-3 rounded-full bg-white hover:bg-[#EEF3FA] text-[#1E4FA8] font-semibold text-[11.5px] inline-flex items-center gap-1.5 transition-colors shrink-0">
                            <i data-lucide="phone" class="w-3 h-3"></i>
                            <span>Hubungi</span>
                        </a>
                    </div>
                </div>

                <!-- 3. Ruas Panjang Strip (1:1 Landing Page) -->
                <div id="pmMajorRoadBox" class="hidden bg-[#EEF3FA] rounded-[12px] px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#1E4FA8] shrink-0"></span>
                        <span class="text-[#475569]">Kondisi Ruas:</span>
                        <span id="pmRoadCondition" class="font-semibold text-[#0F172A]">-</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-[#475569]">Estimasi Panjang:</span>
                        <span id="pmRoadLength" class="font-bold text-[#1E4FA8]">-</span>
                    </div>
                    <span id="pmStartCoords" class="hidden">-</span>
                    <span id="pmEndCoords" class="hidden">-</span>
                </div>

                <!-- 4. Clean 4-Step Visual Progress Bar (1:1 Landing Page) -->
                <div class="pt-0.5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[12px] font-semibold text-[#0F172A]">Tahap Penanganan</span>
                        <span id="pmModalProgressHint" class="text-[11.5px] font-medium text-[#64748B]"></span>
                    </div>

                    <div id="pmModalTimeline" class="relative pt-1">
                        <div class="hidden sm:block absolute top-[11px] left-[10px] right-[10px] h-[2px] bg-[#E2E8F0] rounded-full z-0" aria-hidden="true">
                            <div id="pmProgressFill" class="h-full bg-[#1E4FA8] rounded-full transition-all duration-500" style="width: 0%;"></div>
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

                <!-- 5. Koordinasi Regu Lapangan -->
                <div id="pmOfficerCard" class="p-4 rounded-[14px] bg-[#EEF3FA]/70 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[11px] text-[#1E4FA8] font-semibold block">Koordinasi Regu Lapangan</span>
                            <h4 id="pmTeamName" class="font-outfit font-bold text-[14px] text-[#0F172A] break-words leading-snug mt-0.5">
                                Regu Lapangan PUPR
                            </h4>
                            <span id="pmOfficerDept" class="text-[11.5px] text-[#64748B] block break-words">
                                Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                            </span>
                        </div>
                        <div id="pmDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                            <span class="text-[11px] text-[#64748B] sm:block">Batas Waktu</span>
                            <span id="pmDeadline" class="text-[11.5px] font-semibold text-[#0F172A] bg-white px-2.5 py-0.5 rounded-full inline-block sm:mt-0.5">Segera</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-[10px] bg-white flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <span class="text-[10.5px] text-[#64748B] block leading-none">Koordinator Regu</span>
                            <span id="pmTeamLeader" class="font-semibold text-[#0F172A] break-words block mt-1">Nama Koordinator Regu</span>
                        </div>
                        <a id="pmTeamPhone" href="#" class="h-[30px] px-3 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white font-semibold font-mono text-[11.5px] inline-flex items-center gap-1.5 transition-colors shrink-0">
                            <i data-lucide="phone-call" class="w-3 h-3"></i>
                            <span id="pmTeamPhoneText">-</span>
                        </a>
                    </div>

                    <span id="pmDepartment" class="hidden"></span>
                    <span id="pmAssignee" class="hidden"></span>

                    <div id="pmInstructionRow" class="text-xs text-[#475569] flex items-start gap-2 pt-1">
                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#1E4FA8] shrink-0 mt-0.5"></i>
                        <span>Instruksi: <span id="pmInstruction" class="text-[#0F172A] font-medium">Lakukan perbaikan</span></span>
                    </div>
                </div>

                <!-- 6. Deskripsi Kondisi Kerusakan -->
                <div class="space-y-1.5">
                    <span class="text-[12px] font-semibold text-[#0F172A] block">Deskripsi Kerusakan</span>
                    <div id="pmDescription" class="p-4 rounded-[14px] bg-[#F8FAFC] text-[13px] text-[#334155] leading-relaxed whitespace-pre-line font-sans">
                        Deskripsi lengkap...
                    </div>
                </div>

            </div>

            <!-- Clean Minimal Footer (1:1 Landing Page) -->
            <div class="px-5 py-4 sm:px-7 bg-white border-t border-[#F1F5F9] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5 shrink-0">
                <div id="pmActionContainer" class="shrink-0"></div>
                <div class="flex items-center gap-2.5 w-full sm:w-auto shrink-0 sm:ml-auto">
                    <button type="button" onclick="const c = (document.getElementById('pmCoords')?.textContent || '').trim(); if(c && c !== '-') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                        class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
                        <span>Buka di Peta</span>
                    </button>
                    <button type="button" onclick="closePetugasDetailModal()"
                        class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white font-semibold text-[12.5px] border-0 inline-flex items-center justify-center leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                        Tutup
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL EDIT PROFIL PERSONIL LAPANGAN (1:1 Modal Super Admin) -->
    <div id="petugasProfileModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px] transition-opacity duration-200">
        <div class="bg-white rounded-[20px] max-w-md w-full border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden transform transition-all scale-95 opacity-0 duration-200" id="petugasProfileModalContent">
            <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
                <div class="min-w-0">
                    <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">
                        Profil {{ $fieldPosLabel }}
                    </h3>
                    <p class="text-[12px] text-[#64748B] mt-0.5 truncate">
                        Perbarui identitas diri, nomor kontak, &amp; kata sandi
                    </p>
                </div>
                <button type="button" onclick="closePetugasProfileModal()" aria-label="Tutup"
                    class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('petugas.profile.update') }}">
                @csrf
                <input type="hidden" name="latitude" id="petugasProfileLat" value="">
                <input type="hidden" name="longitude" id="petugasProfileLon" value="">
                <div class="p-6 space-y-4 bg-white">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ auth()->user()->name }}" required
                            class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Alamat Email</label>
                        <input type="email" name="email" value="{{ auth()->user()->email }}" required
                            class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">No. Handphone / WhatsApp</label>
                        <input type="text" name="phone" value="{{ auth()->user()->phone }}" placeholder="08xxxxxxxxxx"
                            class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    </div>

                    <div class="pt-3 border-t border-[#F1F5F9] space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">
                            Kata Sandi Baru <span class="text-[#64748B] font-normal">(Opsional)</span>
                        </label>
                        <input type="password" name="password" minlength="8" placeholder="Kosongkan bila tidak diubah"
                            class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" minlength="8" placeholder="Ketik ulang kata sandi baru..."
                            class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    </div>
                </div>

                <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closePetugasProfileModal()"
                        class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                        Batal
                    </button>
                    <button type="submit"
                        class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center cursor-pointer">
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KIRIM BUKTI PENYELESAIAN LAPANGAN (1:1 Modal Super Admin) -->
    <div id="petugasFinishModal" class="hidden fixed inset-0 z-[99999] overflow-y-auto bg-[#061B44]/60 backdrop-blur-[2px] flex items-center justify-center p-4 overscroll-contain">
        <div class="bg-white rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] max-w-lg w-full overflow-hidden flex flex-col relative">
            <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
                <div class="min-w-0">
                    <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Kirim Bukti Penyelesaian</h3>
                    <p class="text-[12px] text-[#64748B] mt-0.5 truncate">Unggah foto hasil perbaikan &amp; catatan teknis lapangan</p>
                </div>
                <button type="button" onclick="closePetugasFinishModal()" aria-label="Tutup"
                    class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="petugasFinishForm" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <div class="p-6 space-y-4 bg-white">
                    <div class="p-3.5 rounded-[12px] bg-[#F8FAFC] flex items-start gap-3.5">
                        <div class="w-20 h-20 rounded-[10px] overflow-hidden bg-[#F1F5F9] shrink-0 flex items-center justify-center">
                            <img id="finishModalPhoto" src="" alt="Foto Aduan" class="w-full h-full object-cover hidden">
                            <div id="finishModalPhotoFallback" class="text-[#94A3B8] flex items-center justify-center">
                                <i data-lucide="image" class="w-6 h-6"></i>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <span id="finishModalCode" class="text-[11px] font-mono font-semibold text-[#475569] block">#</span>
                            <h4 id="finishModalTitle" class="font-outfit font-bold text-[14px] text-[#0F172A] line-clamp-2 leading-snug">-</h4>
                            <div class="flex items-center gap-1.5 text-[11.5px] text-[#475569] pt-0.5">
                                <i data-lucide="user" class="w-3.5 h-3.5 text-[#64748B] shrink-0"></i>
                                <span id="finishModalReporter" class="font-medium truncate">-</span>
                            </div>
                            <div class="flex items-start gap-1.5 text-[11.5px] text-[#64748B]">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#64748B] shrink-0 mt-0.5"></i>
                                <span id="finishModalAddress" class="line-clamp-2 leading-snug">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Foto Hasil Perbaikan <span class="text-[#DC2626]">*</span></label>
                        <input type="file" name="photos[]" required accept="image/*" class="w-full text-[12.5px] text-[#475569] file:mr-2.5 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-[12px] file:font-semibold file:bg-[#1E4FA8] file:text-white hover:file:bg-[#163E8A] file:cursor-pointer border border-[#E2E8F0] rounded-[10px] p-1.5 bg-[#F8FAFC] focus:bg-white transition-colors">
                        <p class="text-[11px] text-[#64748B]">Unggah foto kondisi lapangan setelah selesai diperbaiki.</p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Catatan Teknis <span class="text-[#DC2626]">*</span></label>
                        <div class="flex flex-wrap gap-1.5 pb-1">
                            @foreach (['Sudah ditambal aspal', 'Sudah diganti baru', 'Sudah dibersihkan', 'Perbaikan sementara'] as $pilihanCatatan)
                                <button type="button" onclick="document.querySelector('textarea[name=note]').value = @js($pilihanCatatan)"
                                    class="px-3 py-1 rounded-full bg-[#F1F5F9] hover:bg-[#EEF3FA] text-[#334155] hover:text-[#1E4FA8] text-[11.5px] font-medium transition-colors cursor-pointer">{{ $pilihanCatatan }}</button>
                            @endforeach
                        </div>
                        <textarea name="note" rows="3" required placeholder="Contoh: Penambalan aspal selesai dan rata sesuai standar." class="w-full text-[13px] rounded-[10px] border border-[#E2E8F0] py-2.5 px-3.5 bg-[#F8FAFC] focus:bg-white text-[#0F172A] focus:outline-none focus:border-[#1E4FA8] leading-relaxed transition-colors"></textarea>
                    </div>
                    <input type="hidden" name="latitude" id="finishLatitude">
                    <input type="hidden" name="longitude" id="finishLongitude">
                    <div id="finishGeoStatus" class="flex items-start gap-1.5 text-[11.5px] text-[#64748B]">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#1E4FA8] shrink-0 mt-0.5"></i>
                        <span>Mendeteksi lokasi Anda. Foto wajib diambil dalam radius lokasi aduan.</span>
                    </div>
                </div>
                <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closePetugasFinishModal()" class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                        Batal
                    </button>
                    <button type="submit" class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center cursor-pointer">
                        <span>Kirim Bukti</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endpush

{{-- Lapisan jaringan jalan OSM (klasifikasi kewenangan perkiraan) --}}
@include('partials.roads_layer_js')
@endsection
