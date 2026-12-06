@extends('layouts.app')

@php
    $fieldPosLabel = (auth()->user()?->isPetugas() || auth()->user()?->isPengawas())
        ? auth()->user()->fieldPositionLabel()
        : 'Personil Lapangan';
@endphp
@section('title', 'Pusat Kendali ' . $fieldPosLabel . ' - Sistem Pengaduan')
@section('header_title', 'Pusat Kendali ' . $fieldPosLabel)

@section('content')
@php
    $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';
@endphp

<div class="py-4 sm:py-6 space-y-5">

    <!-- Header Pengawas Lapangan (Seragam Desain Admin) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
        <div>
            <h2 class="font-outfit font-bold text-lg sm:text-xl text-[#0F172A] leading-tight">
                Pusat Penugasan &amp; Pengerjaan Lapangan
            </h2>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3.5 py-2 rounded-lg bg-white text-[#0F172A] text-xs font-semibold border border-[#E2E8F0] flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-[#2563EB]"></i>
                <span class="live-wita-clock">{{ $todayStr }}</span>
            </span>
        </div>
    </div>

    @if(isset($myTeam) && $myTeam)
        <!-- BANNER IDENTITAS REGU LAPANGAN (Seragam Desain Bersih Website, Tanpa Warna Kuning) -->
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] flex items-center justify-center shrink-0">
                    <i data-lucide="shield" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-[#2563EB] text-white font-mono text-[10.5px] font-bold">
                            {{ $myTeam->code }}
                        </span>
                        <h3 class="font-outfit font-bold text-base sm:text-lg text-[#0F172A] leading-tight truncate">
                            {{ $myTeam->name }}
                        </h3>
                    </div>
                    <p class="text-xs text-[#475569] mt-1 flex items-center gap-2 flex-wrap">
                        <span>Wilayah: <strong class="text-[#0F172A]">{{ $myTeam->district ?? $myTeam->coverage_area ?? 'Wilayah belum diatur' }}</strong></span>
                        <span class="text-slate-300">•</span>
                        <span><strong class="text-[#0F172A]">{{ $myTeam->members->count() }}</strong> Personil</span>
                        <span class="text-slate-300">•</span>
                        <span>Pengawas Lapangan: <strong class="text-[#0F172A]">{{ $myTeam->leader?->name ?? '-' }}</strong></span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="px-3.5 py-1.5 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-xs font-bold text-[#2563EB]">
                    {{ $myTeam->leader_id === auth()->id() ? 'Pengawas Lapangan' : 'Personil Lapangan' }}
                </span>
            </div>
        </div>
    @endif

    <!-- Ringkasan KPI Pengawas Lapangan -->
    @include('partials.kpi_summary_strip', ['summary' => $summary])

    <!-- Navigasi Tab Petugas (Dipindahkan ke Sidebar Accordion) -->
    <div class="hidden grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 sm:gap-2.5 w-full">
        <!-- 1. Tab Peta Tugas -->
        <button type="button" onclick="switchPetugasTab('spatial')" id="petugasTabBtn-spatial"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-[#2563EB] text-white border-[#2563EB]">
            <i data-lucide="map" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Peta Tugas</span>
            </div>
        </button>

        <!-- 2. Tab Penugasan -->
        <button type="button" onclick="switchPetugasTab('assigned')" id="petugasTabBtn-assigned"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]">
            <i data-lucide="send" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Penugasan</span>
            </div>
            <span class="tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200">{{ $dispatchedTasks->count() }}</span>
        </button>

        <!-- 3. Tab Dikerjakan -->
        <button type="button" onclick="switchPetugasTab('tasks')" id="petugasTabBtn-tasks"
            class="petugas-tab-btn text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]">
            <i data-lucide="hard-hat" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Dikerjakan</span>
            </div>
            <span class="tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200">{{ $inProgressTasks->count() }}</span>
        </button>

        <!-- 5. Tab Tugas Selesai -->
        <button type="button" onclick="switchPetugasTab('history')" id="petugasTabBtn-history"
            class="petugas-tab-btn col-span-2 sm:col-span-1 text-left p-2.5 sm:p-3 rounded-xl border transition flex items-center gap-2 sm:gap-2.5 cursor-pointer bg-white text-[#0F172A] border-[#E2E8F0] hover:bg-[#F8FAFC]">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0 text-current"></i>
            <div class="min-w-0 flex-1">
                <span class="text-[11px] sm:text-xs font-bold block leading-tight">Tugas Selesai</span>
            </div>
            <span class="tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-blue-50 text-[#2563EB] border border-blue-200">{{ $completedTasks->count() }}</span>
        </button>
    </div>

    <!-- Tab 1: Peta Tugas (Di luar #petugasUnifiedCard agar tidak ikut tersembunyi) -->
    <div id="petugasTabContent-spatial" class="space-y-6">
        @include('partials.role_split_gis', [
            'mapId' => 'petugasMap',
            'prefix' => 'petugas',
            'focusFn' => 'focusDistrictOnPetugasMap',
            'mapTitle' => 'Peta Spasial 15 Kecamatan',
            'districtStats' => $districtStats
        ])
    </div>


    <!-- Wadah Kartu Terpadu Daftar Tugas Lapangan (Seragam Admin & Kepala Daerah) -->
    <div id="petugasUnifiedCard" class="hidden card-white rounded-2xl p-5 sm:p-6 bg-white border border-[#E2E8F0] shadow-xs space-y-4">
    <!-- Filter Pencarian dan Kategori (Seragam Daftar Pengguna & Daftar Aduan) -->
    <div id="petugasFilterContainer" class="hidden">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 shrink-0">
                <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                </div>
                <h3 class="font-outfit font-bold text-sm sm:text-base text-[#0F172A]">Daftar Tugas Lapangan</h3>
            </div>

            <div class="flex flex-wrap items-center gap-2 flex-1 xl:justify-end">
                <div class="relative flex-1 min-w-[160px] sm:max-w-xs">
                    <i data-lucide="search" class="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" id="petugasSearchInput" oninput="applyPetugasFilters()"
                        placeholder="Cari kode tugas, judul, atau lokasi..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                </div>

                <select id="petugasCategorySelect" onchange="applyPetugasFilters()"
                    class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition shrink-0">
                    <option value="ALL">Kategori: Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select id="petugasDamageTypeSelect" onchange="applyPetugasFilters()"
                    class="text-xs font-semibold rounded-xl border border-[#E2E8F0] py-2 px-3 bg-[#F8FAFC] text-[#334155] focus:outline-none focus:border-[#2563EB] focus:bg-white transition shrink-0">
                    <option value="ALL">Tipe: Semua</option>
                    <option value="minor">Titik</option>
                    <option value="major">Berat</option>
                </select>

                <button type="button" id="petugasResetBtn" onclick="resetPetugasFilters()"
                    class="hidden px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1 shrink-0 cursor-pointer">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>

                <!-- Toggle Tata Letak Daftar / Petak (Rata Kanan, Rapat dengan Filter) -->
                <div class="inline-flex items-center p-0.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] shrink-0" role="group" aria-label="Tata letak tugas">
                    <button type="button" id="petugasLayoutBtn-list" onclick="setPetugasLayout('list')"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#2563EB] text-white">
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        <span>Daftar</span>
                    </button>
                    <button type="button" id="petugasLayoutBtn-grid" onclick="setPetugasLayout('grid')"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#475569] hover:text-[#0F172A]">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                        <span>Petak</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 1: Peta Spasial Penanganan Fisik -->
    <!-- Tab 2: Penugasan Baru Masuk -->
    <div id="petugasTabContent-assigned" class="hidden space-y-4">
        @if($dispatchedTasks->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center space-y-2 bg-white border border-[#E2E8F0]">
                <div class="w-10 h-10 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center mx-auto">
                    <i data-lucide="check" class="w-5 h-5"></i>
                </div>
                <h4 class="font-bold text-sm text-slate-800">Belum Ada Penugasan Baru</h4>
                <p class="text-xs text-slate-400">Seluruh tugas yang ditugaskan telah dimulai ke tahap pengerjaan.</p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-assigned', 'rowClass' => 'petugas-assigned-row', 'items' => $dispatchedTasks, 'mode' => 'petugas-assigned', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($dispatchedTasks as $t)
                    @php
                        $disp = $t->latestDisposition;
                        $deadline = $disp?->deadline;
                        $isOverdue = $deadline && now()->greaterThan($deadline);
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openPetugasDetailModal({{ $t->id }}); }" class="petugas-task-card card-white rounded-2xl p-3.5 sm:p-4 flex flex-col justify-between space-y-3 bg-white border {{ $isOverdue ? 'border-red-300 shadow-md' : 'border-[#E2E8F0] shadow-xs' }} hover:shadow-md transition cursor-pointer md:cursor-default"
                        data-search="{{ strtolower($t->public_code . ' ' . $t->title . ' ' . $t->address . ' ' . $t->description) }}"
                        data-category="{{ $t->category_id }}"
                        data-damage-type="{{ $t->damage_type ?? 'minor' }}">
                        <div class="space-y-3">
                            <!-- 1. Header Card: 1 Baris Sejajar - Kode + Tipe + Kategori (Kiri) & Status Ditugaskan (Kanan) -->
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                        #{{ $t->public_code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        <span>{{ $t->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                    </span>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $t->category?->name ?? 'Infrastruktur' }}">
                                        {{ $t->category?->name ?? 'Infrastruktur' }}
                                    </span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#2563EB] border border-blue-200 shrink-0 whitespace-nowrap">
                                    ● DITUGASKAN
                                </span>
                            </div>

                            <!-- 2. Konten Utama: Foto di Kiri & Rincian di Kanan (Sejajar Sempurna Gaya Operator) -->
                            @php
                                $firstPhotoUrl = $t->photos->isNotEmpty() 
                                    ? ($t->photos->first()->url ?? asset('storage/' . $t->photos->first()->storage_key)) 
                                    : null;
                            @endphp
                            <div class="flex gap-4 items-stretch">
                                <div onclick="openPetugasDetailModal({{ $t->id }})" class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs cursor-pointer group hover:ring-2 hover:ring-[#2563EB] transition" title="Klik untuk lihat rincian foto">
                                    @if($firstPhotoUrl)
                                        <img src="{{ $firstPhotoUrl }}" alt="Foto Kerusakan" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                        @if($t->photos->count() > 1)
                                            <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                +{{ $t->photos->count() }}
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
                                        <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $t->title }}">
                                            {{ $t->title }}
                                        </h4>
                                    </div>

                                    <!-- Baris 2: Lokasi Fisik -->
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate font-medium" title="{{ $t->address }}">{{ $t->address }}</span>
                                    </div>

                                    <!-- Baris 3: Info Pelapor & No Telepon -->
                                    <div class="flex items-center gap-2 text-xs min-w-0">
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                            <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                            <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $t->citizen?->name ?? 'Warga' }}</span>
                                            @if($t->citizen?->phone)
                                                <span class="text-blue-300 shrink-0">•</span>
                                                <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $t->citizen->phone }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Baris 4: Tombol Detail Lengkap & Foto -->
                                    <div class="relative z-10 hidden md:block">
                                        <button type="button" onclick="openPetugasDetailModal({{ $t->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <span>Lihat Rincian Lengkap & Foto</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Target SLA Penugasan & Instruksi -->
                            <div class="pt-2 border-t border-slate-100">
                                <div class="p-2.5 rounded-xl {{ $isOverdue ? 'bg-red-50 border border-red-200 text-red-800' : 'bg-blue-50/50 border border-blue-100/90' }} flex items-center justify-between text-[10px]">
                                    <span class="flex items-center gap-1.5 {{ $isOverdue ? 'text-red-700 font-bold' : 'text-slate-600 font-medium' }}">
                                        <i data-lucide="{{ $isOverdue ? 'alert-triangle' : 'clock' }}" class="w-3 h-3 {{ $isOverdue ? 'text-red-600' : 'text-[#2563EB]' }} shrink-0"></i>
                                        <span>{{ $isOverdue ? 'PERINGATAN: MELEWATI BATAS WAKTU!' : 'Batas Waktu Penyelesaian:' }}</span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 {{ $isOverdue ? 'bg-red-100 text-red-800' : 'bg-blue-100/80 text-[#2563EB]' }}">
                                        {{ $deadline ? $deadline->diffForHumans() : '2 hari dari sekarang' }}
                                    </span>
                                </div>
                                @if($disp?->instruction)
                                    <div class="mt-1 text-[10.5px] text-slate-500 italic px-1 truncate">
                                        Instruksi: "{{ $disp->instruction }}"
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if(!auth()->user()?->hasFullAdminAccess())
                        <!-- Action Button Mulai Kerja Lapangan -->
                        <div onclick="event.stopPropagation();" class="pt-2 border-t border-slate-100 cursor-default">
                            <form method="POST" action="{{ route('petugas.complaints.start', $t->id) }}">
                                @csrf
                                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    <span>Mulai Kerja Lapangan</span>
                                </button>
                            </form>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Tab 3: Pengerjaan Fisik Sedang Berjalan -->
    <div id="petugasTabContent-tasks" class="hidden space-y-4">
        @if($inProgressTasks->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center space-y-2 bg-white border border-[#E2E8F0]">
                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <i data-lucide="hard-hat" class="w-5 h-5 text-[#2563EB]"></i>
                </div>
                <h4 class="font-bold text-sm text-slate-800">Tidak Ada Pekerjaan Aktif</h4>
                <p class="text-xs text-slate-400">Silakan buka tab "Penugasan" lalu tekan "Mulai Kerja Lapangan" untuk memulai penanganan tugas.</p>
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-tasks', 'rowClass' => 'petugas-tasks-row', 'items' => $inProgressTasks, 'mode' => 'petugas-tasks', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($inProgressTasks as $t)
                    @php
                        $disp = $t->latestDisposition;
                        $deadline = $disp?->deadline;
                        $isOverdue = $deadline && now()->greaterThan($deadline);
                        $isWorking = $t->status === 'IN_PROGRESS';
                        $isWaiting = $t->status === 'WAITING_VERIFICATION';
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openPetugasDetailModal({{ $t->id }}); }" class="petugas-task-card card-white rounded-2xl p-3.5 sm:p-4 flex flex-col justify-between space-y-3 bg-white border {{ $isOverdue ? 'border-red-300 shadow-md' : 'border-[#E2E8F0] shadow-xs' }} hover:shadow-md transition cursor-pointer md:cursor-default"
                        data-search="{{ strtolower($t->public_code . ' ' . $t->title . ' ' . $t->address . ' ' . $t->description) }}"
                        data-category="{{ $t->category_id }}"
                        data-damage-type="{{ $t->damage_type ?? 'minor' }}">
                        <div class="space-y-3">
                            <!-- 1. Header Badges -->
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 min-w-0">
                                <div class="flex items-center gap-1.5 min-w-0 flex-nowrap overflow-hidden">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold text-[11px] font-mono border border-[#E2E8F0] whitespace-nowrap shrink-0">
                                        #{{ $t->public_code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-red-50 text-red-700 border border-red-200/80 inline-flex items-center gap-1 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        <span>{{ $t->damage_type === 'major' ? 'Berat' : 'Titik' }}</span>
                                    </span>
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80 whitespace-nowrap truncate shrink-0 max-w-[170px]" title="{{ $t->category?->name ?? 'Infrastruktur' }}">
                                        {{ $t->category?->name ?? 'Infrastruktur' }}
                                    </span>
                                </div>
                                @php
                                    $pStatusBadgeClass = 'bg-amber-50 text-amber-700 border border-amber-300';
                                    $pStatusLabel = 'DIKERJAKAN';
                                    if ($t->status === 'WAITING_VERIFICATION') {
                                        $pStatusBadgeClass = 'bg-blue-50 text-[#2563EB] border border-blue-200';
                                        $pStatusLabel = 'DIPROSES';
                                    } elseif ($t->status === 'REVISION_REQUIRED') {
                                        $pStatusBadgeClass = 'bg-amber-50 text-amber-800 border border-amber-200';
                                        $pStatusLabel = 'PERLU REVISI';
                                    }
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $pStatusBadgeClass }} shrink-0 whitespace-nowrap">
                                    ● {{ $pStatusLabel }}
                                </span>
                            </div>

                            <!-- 2. Konten Utama: Foto di Kiri & Rincian di Kanan -->
                            @php
                                $firstPhotoUrl = $t->photos->isNotEmpty() 
                                    ? ($t->photos->first()->url ?? asset('storage/' . $t->photos->first()->storage_key)) 
                                    : null;
                            @endphp
                            <div class="flex gap-4 items-stretch">
                                <div onclick="openPetugasDetailModal({{ $t->id }})" class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs cursor-pointer group hover:ring-2 hover:ring-[#2563EB] transition" title="Klik untuk lihat rincian foto">
                                    @if($firstPhotoUrl)
                                        <img src="{{ $firstPhotoUrl }}" alt="Foto Kerusakan" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                        @if($t->photos->count() > 1)
                                            <span class="absolute bottom-1.5 right-1.5 bg-slate-900/80 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-lg flex items-center gap-0.5 shadow-xs">
                                                <i data-lucide="layers" class="w-2.5 h-2.5"></i>
                                                +{{ $t->photos->count() }}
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
                                        <h4 class="font-outfit font-extrabold text-sm sm:text-base text-slate-900 tracking-tight leading-snug truncate" title="{{ $t->title }}">
                                            {{ $t->title }}
                                        </h4>
                                    </div>

                                    <!-- Baris 2: Lokasi Fisik -->
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate font-medium" title="{{ $t->address }}">{{ $t->address }}</span>
                                    </div>

                                    <!-- Baris 3: Info Pelapor & No Telepon -->
                                    <div class="flex items-center gap-2 text-xs min-w-0">
                                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-blue-50/90 border border-blue-100/90 text-slate-700 min-w-0 max-w-full">
                                            <i data-lucide="user" class="w-3 h-3 text-[#2563EB] shrink-0"></i>
                                            <span class="font-semibold text-slate-800 text-[11px] truncate">{{ $t->citizen?->name ?? 'Warga' }}</span>
                                            @if($t->citizen?->phone)
                                                <span class="text-blue-300 shrink-0">•</span>
                                                <span class="font-mono text-slate-600 font-medium text-[10.5px] shrink-0">{{ $t->citizen->phone }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Baris 4: Tombol Detail Lengkap & Foto -->
                                    <div class="relative z-10 hidden md:block">
                                        <button type="button" onclick="openPetugasDetailModal({{ $t->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <span>Lihat Rincian Lengkap & Foto</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Batas Waktu Disposisi (Satu Baris Kompak Sesuai Gambar 2) -->
                            <div class="pt-2 border-t border-slate-100">
                                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-[10px]">
                                    <span class="text-slate-500 font-medium flex items-center gap-1.5">
                                        <i data-lucide="clock" class="w-3 h-3 text-slate-400 shrink-0"></i>
                                        <span>Batas Waktu Disposisi:</span>
                                    </span>
                                    <span class="font-bold text-slate-700 font-mono">
                                        {{ $deadline ? $deadline->translatedFormat('d M Y, H:i') : '-' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if(!auth()->user()?->hasFullAdminAccess())
                        <!-- Action Button: Buka Modal Unggah Bukti Penyelesaian -->
                        <div onclick="event.stopPropagation();" class="pt-2 border-t border-slate-100 cursor-default">
                            <button type="button" onclick="openPetugasFinishModal({{ $t->id }}, '{{ $t->public_code }}', '{{ addslashes($t->title) }}')"
                                class="w-full py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                <span>Kirim Bukti Selesai Lapangan</span>
                            </button>
                        </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Tab 5: Riwayat Tugas Selesai -->
    <div id="petugasTabContent-history" class="hidden space-y-4">
        @if($completedTasks->isEmpty())
            <div class="card-white rounded-2xl p-12 text-center text-slate-400 text-xs bg-white border border-[#E2E8F0]">
                Belum ada tugas yang selesai diperiksa AI.
            </div>
        @else
            @include('partials.role_complaints_table', ['wrapId' => 'petugasTableWrap-history', 'rowClass' => 'petugas-history-row', 'items' => $completedTasks, 'mode' => 'petugas-history', 'hidden' => false])
            <div class="petugas-task-grid hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($completedTasks as $c)
                    @php
                        $beforePhoto = $c->photos->where('type', 'evidence_before')->first() ?? $c->photos->first();
                        $afterPhoto = $c->photos->where('type', 'resolution_after')->first() ?? $c->photos->last();
                        $beforeUrl = $beforePhoto ? ($beforePhoto->url ?? asset('storage/' . $beforePhoto->storage_key)) : null;
                        $afterUrl = $afterPhoto && $afterPhoto->id !== ($beforePhoto?->id) ? ($afterPhoto->url ?? asset('storage/' . $afterPhoto->storage_key)) : null;
                        $displayPhoto = $afterUrl ?: $beforeUrl;
                        $archiveDeadline = $c->latestDisposition?->deadline 
                            ? \Carbon\Carbon::parse($c->latestDisposition->deadline) 
                            : \Carbon\Carbon::parse($c->created_at)->addDays($c->damage_type === 'major' ? 7 : 2);
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openPetugasDetailModal({{ $c->id }}); }" class="petugas-task-card card-white rounded-2xl p-4 sm:p-5 bg-white border border-slate-200/90 hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between space-y-3.5 cursor-pointer md:cursor-default"
                        data-search="{{ strtolower($c->public_code . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->title . ' ' . $c->address) }}"
                        data-category="{{ $c->category_id }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}">
                        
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

                            <!-- 2. Konten Utama: 1 Foto Bukti + Rincian (Sejajar Sempurna Gaya Tab Arsip) -->
                            <div class="flex gap-4 items-stretch">
                                <div onclick="openPetugasDetailModal({{ $c->id }})" class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden border border-slate-200/90 bg-slate-100 shrink-0 shadow-2xs cursor-pointer group hover:ring-2 hover:ring-[#2563EB] transition" title="Klik untuk lihat rincian foto">
                                    @if($displayPhoto)
                                        <img src="{{ $displayPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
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

                                    <!-- Baris 2: Lokasi Fisik -->
                                    <div class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#2563EB] shrink-0"></i>
                                        <span class="truncate font-medium" title="{{ $c->address }}">{{ $c->address }}</span>
                                    </div>

                                    <!-- Baris 3: Info Pelapor & No Telepon -->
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

                                    <!-- Baris 4: Tombol Detail Lengkap & Foto -->
                                    <div class="relative z-10 hidden md:block">
                                        <button type="button" onclick="openPetugasDetailModal({{ $c->id }})" class="text-xs font-bold text-[#2563EB] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                            <span>Lihat Rincian Lengkap & Foto</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Footer: Target SLA (Sama Persis Tab Arsip Operator) -->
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
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Pagination Bar Pengawas Lapangan (5 / 10 / 50 per halaman, default 10) -->
    <div id="petugasPaginationBar" class="hidden pt-3 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-3 text-[#475569]">
            <div class="flex items-center gap-2">
                <span class="font-medium">Tampilkan:</span>
                <select id="petugasPageSizeSelect" onchange="changePetugasPageSize(this.value)" aria-label="Jumlah tugas per halaman"
                    class="text-xs font-semibold rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] px-2.5 py-1.5 focus:outline-none focus:border-[#2563EB] cursor-pointer">
                    <option value="5">5 tugas</option>
                    <option value="10" selected>10 tugas</option>
                    <option value="50">50 tugas</option>
                </select>
            </div>
            <span id="petugasPageInfo" class="font-medium">Menampilkan 0 dari 0 tugas</span>
        </div>
        <div id="petugasPageControls" class="flex items-center gap-1 flex-wrap"></div>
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

        const activeBtn = document.getElementById('petugasTabBtn-' + tabName);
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
            listBtn.className = `px-2.5 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'list' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
            gridBtn.className = `px-2.5 py-1.5 rounded-md text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'grid' ? 'bg-[#2563EB] text-white' : 'text-[#475569] hover:text-[#0F172A]'}`;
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
            if (total === 0) {
                controlsEl.innerHTML = '';
            } else {
                const btnBase = 'px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer';
                const btnIdle = `${btnBase} bg-white border-[#E2E8F0] text-[#0F172A] hover:bg-slate-100`;
                const btnActive = `${btnBase} bg-[#2563EB] border-[#2563EB] text-white`;
                const btnDisabled = 'px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-slate-100 text-slate-400 text-xs font-semibold cursor-not-allowed';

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
        if (catSelect) catSelect.value = 'ALL';
        if (damageTypeSelect) damageTypeSelect.value = 'ALL';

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
                            color: "#2563EB",
                            weight: 2.5,
                            dashArray: '6, 6',
                            fillColor: "#3B82F6",
                            fillOpacity: 0.08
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
                                    <button type="button" onclick="openPetugasDetailModal(${p.id})" style="background:none;border:none;padding:0;color:#2563EB;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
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
        if (label) label.innerText = 'Kondisi Dilaporkan';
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
        const statusUpper = String(status || '').toUpperCase();
        const isRejected = statusUpper === 'REJECTED' || statusUpper === 'CANCELLED';
        const isCompleted = statusUpper === 'COMPLETED' || statusUpper === 'CLOSED';
        let activeStep = 1;
        if (isCompleted) activeStep = 4;
        else if (['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(statusUpper)) activeStep = 3;
        else if (['VERIFIED', 'DISPATCHED'].includes(statusUpper)) activeStep = 2;
        else if (isRejected) activeStep = 2;

        const fill = document.getElementById('pmProgressFill');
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

    function openPetugasDetailModal(complaintId) {
        const item = petugasComplaintsMap[complaintId];
        if (!item) return;

        // 1. Code, Category, Status, Damage Type (Solid Pill 1:1 Landing Page Blue & Cream V2)
        document.getElementById('pmCode').innerText = '#' + item.public_code;
        document.getElementById('pmCategory').innerText = item.category_name;

        const typeBadge = document.getElementById('pmType');
        if (typeBadge) {
            typeBadge.innerText = item.damage_type === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik';
        }

        let statusLabel = item.status;
        let statusClass = 'bg-[#3368A0] text-white';
        if (item.status === 'COMPLETED' || item.status === 'CLOSED') {
            statusLabel = 'Selesai';
            statusClass = 'bg-[#047857] text-white';
        } else if (item.status === 'IN_PROGRESS') {
            statusLabel = 'Dikerjakan';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusClass = 'bg-[#3368A0] text-white';
        } else if (item.status === 'WAITING_VERIFICATION') {
            statusLabel = 'Validasi';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'REVISION_REQUIRED') {
            statusLabel = 'Revisi';
            statusClass = 'bg-[#B45309] text-white';
        } else if (item.status === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusClass = 'bg-[#C9483B] text-white';
        } else if (item.status === 'CANCELLED') {
            statusLabel = 'Dibatalkan';
            statusClass = 'bg-[#64748B] text-white';
        } else if (item.status === 'SUBMITTED') {
            statusLabel = 'Verifikasi';
            statusClass = 'bg-[#C9483B] text-white';
        }

        const stEl = document.getElementById('pmStatus');
        stEl.innerText = statusLabel;
        stEl.className = `shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold leading-none whitespace-nowrap ${statusClass}`;

        // Ringkasan "Ditangani oleh" & Progres 4-Step
        const handledByEl = document.getElementById('pmHandledBy');
        if (handledByEl) {
            const deptShort = (item.department_name || 'Dinas PUPR').replace('Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)', 'Dinas PUPR');
            const teamLabel = item.team_name || item.assignee_name || 'Regu Lapangan PUPR';
            handledByEl.innerText = `${teamLabel}, ${deptShort}`;
        }
        renderPmModalProgress(item.status, item.created_at_formatted || item.created_at_human);

        // 2. Foto Kondisi Dilaporkan (Kiri — Panah Kiri/Kanan Dalam Kotak)
        const photoBeforeContainer = document.getElementById('pmPhotoBeforeContainer');
        _pmCitizenPhotos = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);
        _pmCitizenPhotoIdx = 0;

        if (_pmCitizenPhotos.length > 0) {
            updatePmCitizenPhotoView();
            if (photoBeforeContainer) photoBeforeContainer.classList.remove('hidden');
        } else {
            if (photoBeforeContainer) photoBeforeContainer.classList.add('hidden');
        }

        // 2b. Foto Hasil Perbaikan (Kanan — Ukuran 1:1 Sama + Panah Kiri/Kanan Dalam Kotak)
        const photoAfter = document.getElementById('pmPhotoAfter');
        const photoAfterContainer = document.getElementById('pmPhotoAfterContainer');
        const photoAfterPlaceholder = document.getElementById('pmPhotoAfterPlaceholder');
        const pmBox = document.getElementById('pmPhotoAfterBox');
        const pmPill = document.getElementById('pmPhotoAfterPill');
        const pmPrev = document.getElementById('pmOfficerPhotoPrevBtn');
        const pmNext = document.getElementById('pmOfficerPhotoNextBtn');
        const pmCnt = document.getElementById('pmOfficerPhotoCounter');

        _pmOfficerPhotos = (item.officer_photos && item.officer_photos.length > 0)
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : (item.photo_after_url ? [item.photo_after_url] : []));
        _pmOfficerPhotoIdx = Math.max(0, _pmOfficerPhotos.length - 1);

        if (photoAfterContainer) photoAfterContainer.classList.remove('hidden');
        if (_pmOfficerPhotos.length > 0) {
            if (photoAfter) photoAfter.classList.remove('hidden');
            if (photoAfterPlaceholder) photoAfterPlaceholder.classList.add('hidden');
            if (pmBox) pmBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#183654] relative flex items-center justify-center group';
            if (pmPill) {
                pmPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                pmPill.innerHTML = '<span>&#10003;</span><span id="pmPhotoAfterLabel">Hasil Perbaikan</span>';
            }
            updatePmOfficerPhotoView();
        } else {
            if (photoAfter) photoAfter.classList.add('hidden');
            if (photoAfterPlaceholder) photoAfterPlaceholder.classList.remove('hidden');
            if (pmPrev) { pmPrev.classList.add('hidden'); pmPrev.classList.remove('inline-flex'); }
            if (pmNext) { pmNext.classList.add('hidden'); pmNext.classList.remove('inline-flex'); }
            if (pmCnt) pmCnt.classList.add('hidden');
            if (pmBox) pmBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group';
            if (pmPill) {
                pmPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                pmPill.innerHTML = '<span>&#10003;</span><span id="pmPhotoAfterLabel">Hasil Perbaikan</span>';
            }
        }

        // 3. Reporter info
        document.getElementById('pmReporter').innerText = item.reporter_name;
        const phoneEl = document.getElementById('pmPhone');
        const phoneLink = document.getElementById('pmPhoneLink');
        if (phoneEl) phoneEl.innerText = item.reporter_phone;
        if (phoneLink) {
            const cleanPhone = (item.reporter_phone || '').replace(/[^0-9]/g, '');
            if (cleanPhone && cleanPhone.length > 6) {
                const waNumber = cleanPhone.startsWith('0') ? '62' + cleanPhone.slice(1) : cleanPhone;
                phoneLink.href = 'https://wa.me/' + waNumber;
                phoneLink.classList.remove('hidden');
            } else {
                phoneLink.classList.add('hidden');
            }
        }
        document.getElementById('pmCreated').innerText = item.created_at_formatted || item.created_at_human;

        // 4. Content
        document.getElementById('pmTitle').innerText = item.title;
        document.getElementById('pmAddress').innerText = item.address;
        document.getElementById('pmCoords').innerText = item.latitude + ', ' + item.longitude;
        document.getElementById('pmDescription').innerText = item.description;

        // Major road box
        const majorBox = document.getElementById('pmMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                const rlClean = (item.road_length || '').toString().replace(/\s*(meter|m)\s*$/i, '').trim();
                document.getElementById('pmRoadLength').innerText = rlClean ? rlClean + ' Meter' : '≥ 500 Meter';
                document.getElementById('pmRoadCondition').innerText = item.road_condition || 'Jalan Tanah / Rusak';
                document.getElementById('pmStartCoords').innerText = `${item.latitude}, ${item.longitude}`;
                document.getElementById('pmEndCoords').innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // Regu Lapangan Pelaksana & Koordinator Lapangan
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
            pmTeamLeaderEl.innerText = item.team_leader || item.assignee_name || 'Pengawas Lapangan';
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
        document.getElementById('pmDeadline').innerText = item.deadline_human;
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
                        <button type="submit" class="w-full sm:w-auto h-[44px] sm:h-[42px] px-5 rounded-[8px] bg-[#047857] hover:bg-[#065F46] text-white font-bold text-[13px] transition flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="play" class="w-4 h-4"></i>
                            <span>Mulai Kerja</span>
                        </button>
                    </form>
                `;
            } else if (item.status === 'IN_PROGRESS' || item.status === 'REVISION_REQUIRED') {
                actionContainer.innerHTML = `
                    <button type="button" onclick="const cid = ${item.id}; closePetugasDetailModal(); openPetugasFinishModal(cid);" class="w-full sm:w-auto h-[44px] sm:h-[42px] px-5 rounded-[8px] bg-[#047857] hover:bg-[#065F46] text-white font-bold text-[13px] transition flex items-center justify-center gap-2 cursor-pointer">
                        <i data-lucide="upload" class="w-4 h-4"></i>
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
    <!-- MODAL DETAIL LENGKAP PENGADUAN PERSONIL LAPANGAN (1:1 Konsisten Landing Page Blue & Cream V2) -->
    <div id="petugasDetailModal" class="hidden fixed inset-0 z-[99999] bg-[#183654]/65 backdrop-blur-[3px] flex items-end sm:items-center justify-center p-0 sm:p-6 overscroll-contain">
        <div class="bg-white w-full sm:max-w-[820px] rounded-t-[14px] sm:rounded-[12px] border-t-[4px] border-t-[#3368A0] shadow-[0_24px_64px_rgba(12,28,46,0.36)] max-h-[92vh] sm:max-h-[90vh] overflow-hidden flex flex-col relative">

            <!-- Subtle Mobile Bottom Sheet Drag Cue -->
            <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
                <span class="w-10 h-1 rounded-full bg-[#C8DFDB]"></span>
            </div>

            <!-- Modal Body Scrollable (1:1 Layout Landing Page Blue & Cream V2) -->
            <div class="px-5 pt-4 pb-5 sm:px-8 sm:pt-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

                <!-- Top Row: Solid Status Badge + Code & Date + Close Button -->
                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">
                        <span id="pmStatus" class="shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#B45309] text-white leading-none whitespace-nowrap">
                            Dikerjakan
                        </span>
                        <span class="text-[12.5px] sm:text-[13px] text-[#49637A] font-normal">
                            <span id="pmCode" class="font-semibold text-[#183654]">#ADU-0001</span>
                            <span class="mx-1.5">&bull;</span>
                            <span>Dilaporkan <span id="pmCreated">03 Des 2026</span></span>
                        </span>
                    </div>

                    <button type="button" onclick="closePetugasDetailModal()" aria-label="Tutup Rincian"
                        class="w-10 h-10 sm:w-9 sm:h-9 rounded-[8px] bg-[#F2EFE7] hover:bg-[#E6E2D8] text-[#183654] flex items-center justify-center transition cursor-pointer shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Title & Category • Damage Type Subtitle -->
                <div class="space-y-1">
                    <h3 id="pmTitle" class="font-outfit font-bold text-[20px] sm:text-[24px] text-[#183654] leading-tight">
                        Judul Laporan
                    </h3>
                    <p class="text-[13px] sm:text-[13.5px] text-[#49637A] flex items-center flex-wrap gap-1.5">
                        <span id="pmCategory">Infrastruktur</span>
                        <span>&bull;</span>
                        <span id="pmType">Kerusakan Titik</span>
                    </p>
                </div>

                <!-- 1. Side-by-Side Before & After Photos (1:1 Landing Page + Panah Kiri/Kanan Saat > 1 Foto) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div id="pmPhotoBeforeContainer">
                        <div class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#183654] relative flex items-center justify-center group">
                            <img id="pmPhotoBefore" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Kondisi Dilaporkan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                            <button type="button" id="pmPhotoPrevBtn" onclick="event.stopPropagation(); stepPmCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                                class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="pmPhotoNextBtn" onclick="event.stopPropagation(); stepPmCitizenPhoto(1)" aria-label="Foto berikutnya"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                            <span id="pmPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                            <div class="absolute bottom-3 left-3 bg-[#183654]/92 text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] pointer-events-none">
                                <span id="pmPhotoBeforeLabel">Kondisi Dilaporkan</span>
                            </div>
                        </div>
                    </div>

                    <div id="pmPhotoAfterContainer">
                        <div id="pmPhotoAfterBox" class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group">
                            <img id="pmPhotoAfter" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                            <button type="button" id="pmOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepPmOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                                class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            </button>
                            <button type="button" id="pmOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepPmOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                                class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </button>
                            <span id="pmOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                            <div id="pmPhotoAfterPlaceholder" class="hidden inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]">
                                <i data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i>
                                <span class="text-xs font-bold text-[#183654] leading-tight">Menunggu Dokumentasi Perbaikan</span>
                            </div>
                            <div id="pmPhotoAfterPill" class="absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none">
                                <span>&#10003;</span>
                                <span id="pmPhotoAfterLabel">Hasil Perbaikan</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Warm Cream #F2EFE7 Info Block (1:1 Landing Page) -->
                <div class="bg-[#F2EFE7] rounded-[8px] p-5 sm:px-6 sm:py-5 space-y-4">
                    <div class="space-y-1.5">
                        <span class="text-[12px] font-semibold text-[#49637A] block">Lokasi Kerusakan</span>
                        <p id="pmAddress" class="text-[15px] font-bold text-[#183654] leading-snug">
                            Alamat lokasi kerusakan...
                        </p>
                        <span id="pmCoords" class="hidden">-</span>
                    </div>

                    <div class="h-[1px] bg-[#C8DFDB] w-full"></div>

                    <div class="space-y-3.5">
                        <div class="space-y-0.5">
                            <span class="text-[12px] font-semibold text-[#49637A] block">Ditangani oleh</span>
                            <p id="pmHandledBy" class="text-[15px] font-bold text-[#183654] leading-snug">
                                Regu Lapangan PUPR, Dinas PUPR
                            </p>
                        </div>

                        <div class="space-y-0.5">
                            <span class="text-[12px] font-semibold text-[#49637A] block">Warga Pelapor</span>
                            <div class="flex items-center gap-2 flex-wrap text-[14px] font-medium text-[#2E4A66] leading-snug">
                                <span id="pmReporter" class="font-semibold text-[#183654]">Nama Pelapor</span>
                                <span class="text-[#C8DFDB]">&bull;</span>
                                <span id="pmPhone" class="font-mono text-[12.5px] font-semibold text-[#047857]">-</span>
                                <a id="pmPhoneLink" href="#" target="_blank" class="px-2 py-0.5 rounded-[6px] bg-white hover:bg-[#EAF2FA] text-[#3368A0] border border-[#E6E2D8] font-bold text-[11px] inline-flex items-center gap-1 transition">
                                    <i data-lucide="phone" class="w-3 h-3"></i>
                                    <span>Hubungi</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. PROGRES PENANGANAN ADUAN (4-Step Connected Tracker) -->
                <div class="pt-1 space-y-3">
                    <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">
                        PROGRES PENANGANAN ADUAN
                    </span>
                    <div id="pmModalTimeline" class="relative">
                        <div class="hidden sm:block absolute top-[6px] left-[6px] right-[6px] h-[2.5px] bg-[#E6E2D8] rounded-full z-0" aria-hidden="true">
                            <div id="pmProgressFill" class="h-full bg-[#3368A0] rounded-full transition-all duration-500" style="width: 0%;"></div>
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

                <!-- 4. Koordinasi Regu Lapangan -->
                <div id="pmOfficerCard" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                        <div class="min-w-0">
                            <span class="text-[10.5px] text-[#49637A] font-bold uppercase tracking-wider block">Koordinasi Regu Lapangan</span>
                            <h4 id="pmTeamName" class="font-outfit font-bold text-[14px] text-[#183654] break-words leading-snug">
                                Regu Lapangan PUPR
                            </h4>
                            <span id="pmOfficerDept" class="text-[11.5px] font-medium text-[#49637A] block break-words mt-0.5">
                                Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                            </span>
                        </div>
                        <div id="pmDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                            <span class="text-[10.5px] text-[#49637A] font-medium sm:block">Batas Waktu:</span>
                            <span id="pmDeadline" class="text-[11.5px] font-bold text-[#3368A0] bg-[#EAF2FA] px-2.5 py-0.5 rounded-[6px] inline-block sm:mt-0.5">Segera</span>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-[8px] bg-white border border-[#E6E2D8] flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <span class="text-[10px] text-[#49637A] font-bold block leading-none">Pengawas Lapangan:</span>
                            <span id="pmTeamLeader" class="font-bold text-[#183654] break-words block mt-0.5">Nama Pengawas Lapangan</span>
                        </div>
                        <a id="pmTeamPhone" href="#" class="px-2.5 py-1 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white font-bold font-mono text-xs flex items-center gap-1.5 transition shrink-0">
                            <i data-lucide="phone-call" class="w-3 h-3"></i>
                            <span id="pmTeamPhoneText">-</span>
                        </a>
                    </div>

                    <span id="pmDepartment" class="hidden"></span>
                    <span id="pmAssignee" class="hidden"></span>

                    <div id="pmInstructionRow" class="text-xs text-[#49637A] flex items-start gap-1.5 pt-1.5 border-t border-[#E6E2D8]">
                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#3368A0] shrink-0 mt-0.5"></i>
                        <span>Instruksi: <span id="pmInstruction" class="text-[#183654] font-medium italic">Lakukan perbaikan</span></span>
                    </div>
                </div>

                <!-- 5. Detail Kerusakan Ruas Panjang -->
                <div id="pmMajorRoadBox" class="hidden bg-[#F2EFE7] border-l-[4px] border-l-[#3368A0] rounded-[8px] p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between font-bold text-[#183654]">
                        <span>Detail Kerusakan Ruas Jalan</span>
                        <span class="text-[10px] text-white bg-[#3368A0] px-2.5 py-0.5 rounded-full font-bold">≥ 500 Meter</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8]">
                            <span class="text-[10px] text-[#49637A] block font-semibold">Estimasi Panjang Ruas:</span>
                            <span id="pmRoadLength" class="font-bold text-[#183654]">-</span>
                        </div>
                        <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8]">
                            <span class="text-[10px] text-[#49637A] block font-semibold">Kondisi Permukaan:</span>
                            <span id="pmRoadCondition" class="font-bold text-[#183654]">-</span>
                        </div>
                        <div class="p-2.5 rounded-[6px] bg-white border border-[#E6E2D8] col-span-2">
                            <span class="text-[10px] text-[#49637A] block font-semibold">Koordinat Titik Awal &amp; Akhir:</span>
                            <div class="font-mono text-[11px] text-[#2E4A66] flex flex-col gap-0.5 mt-1">
                                <div><span class="font-bold text-[#3368A0]">Titik Awal:</span> <span id="pmStartCoords">-</span></div>
                                <div><span class="font-bold text-[#183654]">Titik Akhir:</span> <span id="pmEndCoords">-</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. Deskripsi Lengkap -->
                <div class="space-y-1.5">
                    <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">Deskripsi Kondisi Kerusakan</span>
                    <div id="pmDescription" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] text-[13px] text-[#2E4A66] leading-relaxed whitespace-pre-line font-sans">
                        Deskripsi lengkap...
                    </div>
                </div>

            </div>

            <!-- Clean Warm Cream Footer Bar (1:1 Landing Page + Aksi Petugas Jika Ada) -->
            <div class="px-5 py-4 sm:px-8 bg-[#F2EFE7] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 shrink-0">
                <div id="pmActionContainer" class="shrink-0"></div>
                <div class="flex items-center gap-3 w-full sm:w-auto shrink-0 sm:ml-auto">
                    <button type="button" onclick="const c = (document.getElementById('pmCoords')?.textContent || '').trim(); if(c && c !== '-') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                        class="flex-1 sm:flex-initial sm:w-[144px] h-[44px] sm:h-[42px] rounded-[8px] bg-white hover:bg-[#E6E2D8] text-[#183654] font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                        Buka di Peta
                    </button>
                    <button type="button" onclick="closePetugasDetailModal()"
                        class="flex-1 sm:flex-initial sm:w-[118px] h-[44px] sm:h-[42px] rounded-[8px] bg-[#3368A0] hover:bg-[#275485] text-white font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL EDIT PROFIL PENGAWAS LAPANGAN -->
    <div id="petugasProfileModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden transform transition-all scale-95 opacity-0 duration-200" id="petugasProfileModalContent">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center font-bold">
                            <i data-lucide="user" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="font-outfit font-extrabold text-base text-slate-900">
                                Profil {{ $fieldPosLabel }}
                            </h3>
                            <p class="text-xs text-slate-400">
                                Perbarui identitas diri, nomor kontak, & kata sandi
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="closePetugasProfileModal()" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('petugas.profile.update') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="latitude" id="petugasProfileLat" value="">
                    <input type="hidden" name="longitude" id="petugasProfileLon" value="">
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ auth()->user()->name }}" required
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                            <input type="email" name="email" value="{{ auth()->user()->email }}" required
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Handphone / WhatsApp</label>
                            <input type="text" name="phone" value="{{ auth()->user()->phone }}" placeholder="08xxxxxxxxxx"
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>

                        <div class="pt-2 border-t border-slate-100">
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                Kata Sandi Baru <span class="text-slate-400 font-normal">(Kosongkan jika tidak diubah)</span>
                            </label>
                            <input type="password" name="password" minlength="8" placeholder="Minimal 8 karakter (huruf besar, kecil, angka)..."
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="password_confirmation" minlength="8" placeholder="Ketik ulang kata sandi baru..."
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" onclick="closePetugasProfileModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 shadow-md shadow-blue-600/20 cursor-pointer">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KIRIM BUKTI PENYELESAIAN LAPANGAN -->
    <div id="petugasFinishModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/65 flex items-center justify-center p-3 sm:p-5 overscroll-contain">
        <div class="card-white rounded-[24px] bg-white border border-[#E2E8F0] shadow-2xl max-w-lg w-full overflow-hidden flex flex-col relative">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-blue-100 flex items-center justify-center shrink-0">
                        <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-outfit font-bold text-base text-[#0F172A] truncate">Kirim Bukti Penyelesaian</h3>
                        <p class="text-[11px] text-[#64748B] truncate">Unggah foto hasil perbaikan &amp; catatan teknis lapangan</p>
                    </div>
                </div>
                <button type="button" onclick="closePetugasFinishModal()" class="w-9 h-9 rounded-[10px] bg-white hover:bg-slate-100 text-slate-500 border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <form id="petugasFinishForm" method="POST" action="" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-start gap-3.5">
                    <div class="w-20 h-20 rounded-xl overflow-hidden border border-[#E2E8F0] bg-slate-100 shrink-0 flex items-center justify-center">
                        <img id="finishModalPhoto" src="" alt="Foto Aduan" class="w-full h-full object-cover hidden">
                        <div id="finishModalPhotoFallback" class="text-slate-400 flex items-center justify-center">
                            <i data-lucide="image" class="w-6 h-6"></i>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <span id="finishModalCode" class="text-[11px] font-mono font-bold text-[#2563EB] block">#</span>
                        <h4 id="finishModalTitle" class="font-outfit font-bold text-sm text-[#0F172A] line-clamp-2 leading-snug">-</h4>
                        <div class="flex items-center gap-1.5 text-[11px] text-[#475569] pt-0.5">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-[#64748B] shrink-0"></i>
                            <span id="finishModalReporter" class="font-semibold truncate">-</span>
                        </div>
                        <div class="flex items-start gap-1.5 text-[11px] text-[#64748B]">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#64748B] shrink-0 mt-0.5"></i>
                            <span id="finishModalAddress" class="line-clamp-2 leading-snug">-</span>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#334155] mb-1.5">Foto Hasil Perbaikan <span class="text-red-500">*</span></label>
                    <input type="file" name="photos[]" required accept="image/*" class="w-full text-xs text-slate-600 file:mr-2.5 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#2563EB] file:text-white hover:file:bg-[#1D4ED8] file:cursor-pointer border border-[#E2E8F0] rounded-xl p-1.5 bg-[#F8FAFC] focus:bg-white transition">
                    <p class="text-[11px] text-[#64748B] mt-1">Unggah foto kondisi lapangan setelah selesai diperbaiki.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#334155] mb-1.5">Catatan Teknis <span class="text-red-500">*</span></label>
                    {{-- Pilihan cepat agar pengawas lapangan tidak perlu mengetik di lapangan. --}}
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        @foreach (['Sudah ditambal aspal', 'Sudah diganti baru', 'Sudah dibersihkan', 'Perbaikan sementara'] as $pilihanCatatan)
                            <button type="button" onclick="document.querySelector('textarea[name=note]').value = @js($pilihanCatatan)"
                                class="px-2.5 py-1.5 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] hover:bg-[#EFF6FF] hover:border-[#2563EB] text-[11px] font-semibold text-[#334155] transition">{{ $pilihanCatatan }}</button>
                        @endforeach
                    </div>
                    <textarea name="note" rows="3" required placeholder="Contoh: Penambalan aspal selesai dan rata sesuai standar." class="w-full text-xs rounded-xl border border-[#CBD5E1] py-2.5 px-3 bg-white text-[#0F172A] focus:ring-2 focus:ring-[#2563EB] focus:border-[#2563EB] leading-relaxed"></textarea>
                </div>
                <input type="hidden" name="latitude" id="finishLatitude">
                <input type="hidden" name="longitude" id="finishLongitude">
                <div id="finishGeoStatus" class="flex items-start gap-1.5 text-[11px] text-[#64748B]">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                    <span>Mendeteksi lokasi Anda. Foto wajib diambil dalam radius lokasi aduan.</span>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closePetugasFinishModal()" class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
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
