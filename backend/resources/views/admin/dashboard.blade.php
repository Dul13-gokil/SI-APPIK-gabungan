@extends('layouts.app')

@section('title', in_array(strtoupper((string) (auth()->user()?->role?->value ?? auth()->user()?->role)), ['SUPERADMIN', 'ADMIN'], true) ? 'Pusat Kendali Super Admin - Sistem Pengaduan' : 'Portal Monitoring Kepala Dinas - Sistem Pengaduan')
@section('header_title', in_array(strtoupper((string) (auth()->user()?->role?->value ?? auth()->user()?->role)), ['SUPERADMIN', 'ADMIN'], true) ? 'Pusat Kendali Super Admin' : 'Portal Monitoring Kepala Dinas')
@section('header_badge', match($activeTab ?? 'complaints-list') {
    'users-management', 'users-list' => 'Kelola Akun & Daftar Pengguna',
    'complaints-list' => 'Daftar Seluruh Pengaduan Infrastruktur',
    'regions-gis' => 'Pengelolaan Wilayah & Batas Geografis',
    'teams-management' => 'Pengelolaan Regu Lapangan & Penugasan',
    'reporting' => 'Laporan Kinerja & Rekapitulasi Eksekutif',
    default => 'Kelola Akun & Daftar Pengguna',
})

@section('content')
@php
    $canManageAdmin = in_array(strtoupper((string) (auth()->user()?->role?->value ?? auth()->user()?->role)), ['SUPERADMIN', 'ADMIN'], true);
    $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';
    $tabMeta = [
        'users-management' => [
            'title' => 'Kelola Akun & Daftar Pengguna',
            'subtitle' => 'Daftarkan akun baru; perbarui nama, email, nomor HP, dan kata sandi lewat tombol pada daftar pengguna.',
        ],
        'users-list' => [
            'title' => 'Kelola Akun & Daftar Pengguna',
            'subtitle' => 'Daftarkan akun baru; perbarui nama, email, nomor HP, dan kata sandi lewat tombol pada daftar pengguna.',
        ],
        'complaints-list' => [
            'title' => 'Daftar Seluruh Pengaduan Infrastruktur',
            'subtitle' => 'Pantau seluruh laporan masyarakat lintas status, lokasi, dan perkembangan penanganan regu.',
        ],
        'regions-gis' => [
            'title' => 'Pengelolaan Wilayah & Batas Geografis',
            'subtitle' => 'Atur batas wilayah administratif, koordinat 15 kecamatan, dan cakupan lokasi laporan.',
        ],
        'teams-management' => [
            'title' => 'Pengelolaan Regu Lapangan & Penugasan',
            'subtitle' => 'Kelola regu kerja lapangan, koordinator regu, dan mekanisme pembagian tugas.',
        ],
        'reporting' => [
            'title' => 'Laporan Kinerja & Rekapitulasi Eksekutif',
            'subtitle' => 'Ringkasan capaian penanganan aduan, sebaran kategori kerusakan, dan cetak laporan resmi.',
        ],

    ];
    $currentMeta = $tabMeta[$activeTab] ?? $tabMeta['complaints-list'];
@endphp

<div class="pt-6 pb-4 space-y-5">

    <!-- 1. HEADER SECTION (Disembunyikan di desktop karena sudah terintegrasi 1:1 di Top Header Bar FigCraft) -->
    <div class="sm:hidden flex flex-col gap-2">
        <h2 id="adminSectionTitle" class="font-outfit font-bold text-[18px] text-[#183654] tracking-tight leading-tight">
            {{ $currentMeta['title'] }}
        </h2>
        <p id="adminSectionSubtitle" class="hidden text-xs text-[#49637A]">
            {{ $currentMeta['subtitle'] }}
        </p>
    </div>

    @php
        $totalUsersCount = $users->count();
        $staffUsersCount = $users->filter(fn ($u) => in_array(strtoupper((string) ($u->role?->value ?? $u->role)), ['SUPERADMIN', 'ADMIN', 'OPERATOR', 'KEPALA_DAERAH', 'BUPATI', 'DINAS', 'MONITORING'], true))->count();
        $fieldUsersCount = $users->filter(fn ($u) => in_array(strtoupper((string) ($u->role?->value ?? $u->role)), ['PETUGAS', 'PENGAWAS'], true))->count();
        $citizenUsersCount = $users->filter(fn ($u) => strtoupper((string) ($u->role?->value ?? $u->role)) === 'WARGA')->count();
        $activeTeamsCount = isset($teams) ? $teams->count() : 0;

        // Urutan baku role: Admin -> Kepala Dinas -> Operator -> Pengawas Lapangan -> Personil Lapangan -> Monitoring -> Warga
        $sortedUsers = $users->sortBy(function ($u) {
            $r = strtoupper((string) ($u->role?->value ?? $u->role));
            $rank = match(true) {
                in_array($r, ['SUPERADMIN', 'ADMIN'], true) => 1,
                in_array($r, ['KEPALA_DAERAH', 'BUPATI', 'DINAS'], true) => 2,
                $r === 'OPERATOR' => 3,
                $r === 'PENGAWAS' || ($r === 'PETUGAS' && $u->leadsTeam()) => 4,
                $r === 'PETUGAS' => 5,
                $r === 'MONITORING' => 6,
                default => 7,
            };
            return sprintf('%02d_%s', $rank, strtolower((string) $u->name));
        })->values();
    @endphp

    <!-- Tab Panel 1: Manajemen Akun (SI-APPIK E-Gov Blue & Cream V2 — 1:1 FigCraft) -->
    <div id="tabPanel-users-management" class="admin-tab-panel {{ in_array($activeTab, ['users-management', 'users-list']) ? '' : 'hidden' }} space-y-5">
        <!-- 4 Kartu KPI Ringkas (Blue & Cream V2) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-[10px] bg-white border border-[#E6E2D8] shadow-[0_6px_18px_rgba(24,54,84,0.05)] px-5 py-4 space-y-1.5">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-[#49637A]">Total Pengguna</span>
                <div class="font-outfit font-bold text-[30px] leading-none text-[#183654]">{{ str_pad((string) $totalUsersCount, 2, '0', STR_PAD_LEFT) }}</div>
                <p class="text-[11.5px] text-[#49637A]">Seluruh akun terdaftar di sistem</p>
            </div>
            <div class="rounded-[10px] bg-white border border-[#E6E2D8] shadow-[0_6px_18px_rgba(24,54,84,0.05)] px-5 py-4 space-y-1.5">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-[#3368A0]">Admin &amp; Operator</span>
                <div class="font-outfit font-bold text-[30px] leading-none text-[#183654]">{{ str_pad((string) $staffUsersCount, 2, '0', STR_PAD_LEFT) }}</div>
                <p class="text-[11.5px] text-[#49637A]">Pengelola portal &amp; verifikasi PUPR</p>
            </div>
            <div class="rounded-[10px] bg-white border border-[#E6E2D8] shadow-[0_6px_18px_rgba(24,54,84,0.05)] px-5 py-4 space-y-1.5">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-[#B45309]">Pengawas &amp; Regu</span>
                <div class="font-outfit font-bold text-[30px] leading-none text-[#183654]">{{ str_pad((string) $fieldUsersCount, 2, '0', STR_PAD_LEFT) }}</div>
                <p class="text-[11.5px] text-[#49637A]">{{ $activeTeamsCount }} regu lapangan aktif bekerja</p>
            </div>
            <div class="rounded-[10px] bg-white border border-[#E6E2D8] shadow-[0_6px_18px_rgba(24,54,84,0.05)] px-5 py-4 space-y-1.5">
                <span class="block text-[11px] font-bold uppercase tracking-wider text-[#047857]">Warga Terdaftar</span>
                <div class="font-outfit font-bold text-[30px] leading-none text-[#047857]">{{ str_pad((string) $citizenUsersCount, 2, '0', STR_PAD_LEFT) }}</div>
                <p class="text-[11.5px] text-[#49637A]">Pelapor aktif aplikasi mobile</p>
            </div>
        </div>

        <!-- Card: Tambah Akun Baru (Top 3px #3368A0 Accent Bar, Warm Cream Inputs) -->
        <div class="rounded-[12px] bg-white border border-[#E6E2D8] border-t-[3px] border-t-[#3368A0] shadow-[0_8px_24px_rgba(24,54,84,0.06)] overflow-hidden">
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-[8px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h3 class="font-outfit font-bold text-[16px] text-[#183654] leading-tight">
                                Tambah Akun Baru
                            </h3>
                            <p class="text-[11.5px] text-[#49637A] mt-0.5">
                                Daftarkan akun Operator PUPR, Pengawas Lapangan, Kepala Dinas, atau Monitoring
                            </p>
                        </div>
                    </div>
                    <span class="self-start sm:self-auto px-3 py-1.5 rounded-[6px] bg-[#F2EFE7] text-[11.5px] font-medium text-[#49637A] shrink-0">
                        Sandi awal default: <code class="font-mono font-bold text-[#183654]">password</code>
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <input type="text" name="name" required placeholder="Nama Lengkap"
                            class="w-full h-[42px] text-[12.5px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#F2EFE7] hover:bg-[#EAE5D9] focus:bg-white focus:outline-none focus:border-[#3368A0] transition">
                        <select name="role" required class="egov-select w-full h-[42px] text-[12.5px] font-medium text-[#183654] rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#F2EFE7] hover:bg-[#EAE5D9] focus:bg-white focus:outline-none focus:border-[#3368A0] transition">
                            <option value="OPERATOR">Operator PUPR</option>
                            <option value="PENGAWAS">Pengawas Lapangan</option>
                            <option value="DINAS">Kepala Dinas (akses admin, tanpa log &amp; pengaturan)</option>
                            <option value="MONITORING">Monitoring (layar pantau, wajib login)</option>
                            <option value="KEPALA_DAERAH" {{ $hasBupati ? 'disabled class=text-slate-400' : '' }}>
                                Kepala Dinas Kabupaten {{ $hasBupati ? '(Terkunci)' : '' }}
                            </option>
                            <option value="SUPERADMIN" {{ $hasSuperAdmin ? 'disabled class=text-slate-400' : '' }}>
                                Super Administrator {{ $hasSuperAdmin ? '(Terkunci)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <input type="email" name="email" required placeholder="Email Akun (contoh: operator@kabupaten.go.id)"
                            class="w-full h-[42px] text-[12.5px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#F2EFE7] hover:bg-[#EAE5D9] focus:bg-white focus:outline-none focus:border-[#3368A0] transition">
                        <input type="text" name="phone" placeholder="No. Handphone / WhatsApp (08xxxxxxxxxx)"
                            class="w-full h-[42px] text-[12.5px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#F2EFE7] hover:bg-[#EAE5D9] focus:bg-white focus:outline-none focus:border-[#3368A0] transition">
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5">
                        <input type="text" name="password" placeholder="Kata Sandi Awal (opsional, min. 8 karakter huruf + angka)"
                            autocomplete="new-password"
                            class="flex-1 h-[42px] text-[12.5px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] px-3.5 bg-[#F2EFE7] hover:bg-[#EAE5D9] focus:bg-white focus:outline-none focus:border-[#3368A0] transition">
                        <button type="submit" class="h-[42px] px-5 rounded-[8px] bg-[#3368A0] hover:bg-[#275485] active:scale-[0.99] text-white font-semibold text-[12.5px] transition flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                            <i data-lucide="plus-circle" class="w-4 h-4"></i>
                            <span>Daftarkan Akun &amp; Kirim Undangan Email</span>
                        </button>
                    </div>

                    <p class="text-[11px] text-[#49637A]">
                        Isi sandi sendiri agar akun langsung bisa dipakai login. Bila dikosongkan, sistem membuat sandi sementara acak yang ditampilkan sekali.
                    </p>
                </form>
            </div>
        </div>
    </div>

    <!-- Tab Panel 2: Daftar Pengguna Terdaftar (SI-APPIK E-Gov Blue & Cream V2 — 1:1 FigCraft) -->
    <div id="tabPanel-users-list" class="admin-tab-panel {{ in_array($activeTab, ['users-management', 'users-list']) ? '' : 'hidden' }}">
        <div class="rounded-[12px] p-5 sm:p-6 bg-white border border-[#E6E2D8] shadow-[0_8px_24px_rgba(24,54,84,0.06)] space-y-4">
            <!-- Header & Filter Bar Terpadu -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-[8px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-[16px] text-[#183654] flex items-center gap-2.5 flex-wrap">
                        <span>Daftar Pengguna</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EAF2FA] text-[#3368A0] text-[11px] font-bold whitespace-nowrap">
                            <span id="filteredUserCount">{{ $users->count() }}</span> Akun
                        </span>
                    </h3>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Search Pengguna -->
                    <div class="relative flex-1 sm:w-56">
                        <i data-lucide="search" class="w-4 h-4 text-[#49637A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="userSearchInput" oninput="filterUsersTable()" placeholder="Cari nama, email, atau no. HP..."
                            class="w-full h-[38px] pl-9 pr-3 text-[12px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] bg-[#F2EFE7] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                    </div>

                    <select id="userRoleFilter" onchange="filterUsersTable()" class="egov-select h-[38px] text-[12px] font-semibold rounded-[8px] border border-[#E6E2D8] pl-3 bg-[#F2EFE7] text-[#183654] focus:outline-none focus:border-[#3368A0] focus:bg-white transition">
                        <option value="">Peran: Semua</option>
                        <option value="ADMIN">Super Administrator</option>
                        <option value="KEPALA_DAERAH">Kepala Dinas</option>
                        <option value="OPERATOR">Operator PUPR</option>
                        <option value="PETUGAS">Personil Lapangan (Anggota Regu)</option>
                        <option value="PENGAWAS">Pengawas Lapangan</option>
                        <option value="DINAS">Kepala Dinas</option>
                        <option value="MONITORING">Monitoring</option>
                        <option value="WARGA">Warga Masyarakat</option>
                    </select>

                    <select id="userStatusFilter" onchange="filterUsersTable()" class="egov-select h-[38px] text-[12px] font-semibold rounded-[8px] border border-[#E6E2D8] pl-3 bg-[#F2EFE7] text-[#183654] focus:outline-none focus:border-[#3368A0] focus:bg-white transition">
                        <option value="">Status: Semua</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>

                    <!-- Toggle Tata Letak Daftar / Petak -->
                    <div class="inline-flex items-center p-1 rounded-[8px] bg-[#F2EFE7] border border-[#E6E2D8] shrink-0 ml-auto gap-1" role="group" aria-label="Tata letak direktori akun">
                        <button type="button" id="usersLayoutBtn-list" onclick="setAdminUsersLayout('list')"
                            class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white">
                            <i data-lucide="list" class="w-3.5 h-3.5"></i>
                            <span>Daftar</span>
                        </button>
                        <button type="button" id="usersLayoutBtn-grid" onclick="setAdminUsersLayout('grid')"
                            class="px-3 py-1 rounded-[6px] text-[12px] font-medium flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                            <span>Petak</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Pengguna Sistem Editorial (Blue & Cream V2) -->
            <div id="usersTableWrap" class="overflow-x-visible md:overflow-x-auto rounded-[10px] border border-[#E6E2D8]">
                    <table class="w-full text-left text-xs text-[#2E4A66]" id="usersTable">
                        <thead class="hidden md:table-header-group bg-[#F2EFE7] text-[#49637A] font-bold border-b border-[#E6E2D8] uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3 px-4">Nama &amp; Email Akun</th>
                                <th class="py-3 px-4">Peran / Role</th>
                                <th class="py-3 px-4">No. Handphone</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E2D8]" id="usersTableBody">
                            @foreach($sortedUsers as $u)
                                @php
                                    $roleUpper = strtoupper((string) ($u->role?->value ?? $u->role));
                                    $roleDisplay = match($roleUpper) {
                                        'BUPATI', 'KEPALA_DAERAH', 'DINAS' => 'KEPALA DINAS',
                                        'OPERATOR' => 'OPERATOR PUPR',
                                        'PENGAWAS' => 'PENGAWAS LAPANGAN',
                                        'PETUGAS' => $u->leadsTeam() ? 'PENGAWAS LAPANGAN' : 'PERSONIL LAPANGAN',
                                        'WARGA' => 'WARGA MASYARAKAT',
                                        default => $roleUpper,
                                    };
                                    $rolePillClass = match(true) {
                                        in_array($roleUpper, ['ADMIN', 'SUPERADMIN', 'BUPATI', 'KEPALA_DAERAH', 'DINAS'], true) => 'bg-[#EAF2FA] text-[#3368A0]',
                                        $roleUpper === 'OPERATOR' => 'bg-[#ECFDF5] text-[#047857]',
                                        $roleUpper === 'PENGAWAS' || ($roleUpper === 'PETUGAS' && $u->leadsTeam()) => 'bg-[#FEF3C7] text-[#B45309]',
                                        default => 'bg-[#F2EFE7] text-[#49637A]',
                                    };
                                    $avatarClass = match(true) {
                                        in_array($roleUpper, ['ADMIN', 'SUPERADMIN'], true) => 'bg-[#183654] text-white',
                                        in_array($roleUpper, ['BUPATI', 'KEPALA_DAERAH', 'DINAS'], true) => 'bg-[#3368A0] text-white',
                                        $roleUpper === 'OPERATOR' => 'bg-[#ECFDF5] text-[#047857]',
                                        $roleUpper === 'PENGAWAS' || ($roleUpper === 'PETUGAS' && $u->leadsTeam()) => 'bg-[#FEF3C7] text-[#B45309]',
                                        default => 'bg-[#F2EFE7] text-[#49637A]',
                                    };
                                    $initial = strtoupper(substr($u->name, 0, 1));
                                    $isUserActive = (bool) ($u->is_active ?? true);
                                @endphp
                            <tr class="user-row flex flex-wrap sm:flex-nowrap md:table-row items-center justify-between gap-2 px-3.5 py-3 md:p-0 bg-white hover:bg-[#FAF8F4] transition"
                                data-name="{{ strtolower($u->name) }}"
                                data-email="{{ strtolower($u->email) }}"
                                data-phone="{{ $u->phone ?? '' }}"
                                data-role="{{ $roleUpper == 'BUPATI' ? 'KEPALA_DAERAH' : $roleUpper }}"
                                data-status="{{ $isUserActive ? 'active' : 'inactive' }}">
                                <td class="block md:table-cell p-0 md:py-3.5 md:px-4 min-w-0 flex-1 basis-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-[8px] {{ $avatarClass }} font-outfit font-bold text-[12px] flex items-center justify-center shrink-0">
                                            {{ $initial }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#183654] text-[12.5px] leading-snug truncate">{{ $u->name }}</div>
                                            <div class="text-[#49637A] text-[11.5px] leading-snug truncate">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] text-[10.5px] font-bold tracking-wide {{ $rolePillClass }}">
                                        {{ $roleDisplay }}
                                    </span>
                                </td>
                                <td class="hidden md:table-cell py-3.5 px-4 text-[#2E4A66] font-mono text-[12px] whitespace-nowrap">{{ $u->phone ?? '-' }}</td>
                                <td class="hidden md:table-cell py-3.5 px-4 whitespace-nowrap">
                                    @if($isUserActive)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] bg-[#ECFDF5] text-[#047857] text-[11px] font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#047857]"></span>
                                            <span>Aktif</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] bg-[#FEF2F2] text-[#DC2626] text-[11px] font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span>
                                            <span>Nonaktif</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="block md:table-cell p-0 md:py-3.5 md:px-4 text-right shrink-0 ml-auto whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($u->id !== auth()->id())
                                            <!-- Edit Profil & Akun Pengguna -->
                                            <button type="button"
                                                data-id="{{ $u->id }}"
                                                data-name="{{ $u->name }}"
                                                data-email="{{ $u->email }}"
                                                data-phone="{{ $u->phone ?? '' }}"
                                                data-role="{{ $roleUpper == 'BUPATI' ? 'KEPALA_DAERAH' : $roleUpper }}"
                                                onclick="openEditUserModalFromBtn(this)"
                                                class="px-2.5 py-1.5 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white text-[11px] font-semibold transition cursor-pointer inline-flex items-center gap-1"
                                                title="Edit Profil, Peran, No. HP, atau Password">
                                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                                <span>Edit</span>
                                            </button>

                                            <!-- Reset Password Cepat ke default: password -->
                                            <button type="button"
                                                onclick="openQuickResetModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}')"
                                                class="p-1.5 rounded-[6px] bg-[#F2EFE7] hover:bg-[#EAE5D9] text-[#49637A] hover:text-[#183654] transition cursor-pointer"
                                                title="Reset Password ke default (password)">
                                                <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                            </button>

                                            @php
                                                $isLeaderAccount = in_array($roleUpper, ['ADMIN', 'SUPERADMIN', 'BUPATI', 'KEPALA_DAERAH']);
                                            @endphp
                                            @if($isUserActive)
                                                <button type="button"
                                                    onclick="openDeactivateUserModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}', {{ $isLeaderAccount ? 'true' : 'false' }})"
                                                    class="px-2.5 py-1.5 rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white text-[11px] font-semibold transition cursor-pointer"
                                                    title="Nonaktifkan Akun Pengguna">
                                                    Nonaktif
                                                </button>
                                            @else
                                                <button type="button"
                                                    onclick="openReactivateUserModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}')"
                                                    class="px-2.5 py-1.5 rounded-[6px] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white text-[11px] font-semibold transition cursor-pointer"
                                                    title="Aktifkan Kembali Akun">
                                                    Aktifkan
                                                </button>
                                            @endif
                                        @else
                                            <span class="px-2.5 py-1.5 rounded-[6px] bg-[#F2EFE7] text-[#49637A] text-[11px] font-semibold cursor-not-allowed inline-flex items-center gap-1" title="Akun Anda Sendiri (Proteksi Anti-Self-Lockout)">
                                                <i data-lucide="lock" class="w-3 h-3"></i>
                                                <span>Terkunci</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Grid Kartu Pengguna (Tata Letak Petak — 1:1 FigCraft Blue & Cream V2) -->
            <div id="usersGridWrap" class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($sortedUsers as $u)
                    @php
                        $roleUpper = strtoupper((string) ($u->role?->value ?? $u->role));
                        $roleDisplay = match($roleUpper) {
                            'BUPATI', 'KEPALA_DAERAH', 'DINAS' => 'KEPALA DINAS',
                            'OPERATOR' => 'OPERATOR PUPR',
                            'PENGAWAS' => 'PENGAWAS LAPANGAN',
                            'PETUGAS' => $u->leadsTeam() ? 'PENGAWAS LAPANGAN' : 'PERSONIL LAPANGAN',
                            'WARGA' => 'WARGA MASYARAKAT',
                            default => $roleUpper,
                        };
                        $roleFilterVal = match($roleUpper) {
                            'ADMIN', 'SUPERADMIN' => 'ADMIN',
                            'BUPATI', 'KEPALA_DAERAH' => 'KEPALA_DAERAH',
                            default => $roleUpper,
                        };
                        $rolePillClass = match(true) {
                            in_array($roleUpper, ['ADMIN', 'SUPERADMIN', 'BUPATI', 'KEPALA_DAERAH', 'DINAS'], true) => 'bg-[#EAF2FA] text-[#3368A0]',
                            $roleUpper === 'OPERATOR' => 'bg-[#ECFDF5] text-[#047857]',
                            $roleUpper === 'PENGAWAS' || ($roleUpper === 'PETUGAS' && $u->leadsTeam()) => 'bg-[#FEF3C7] text-[#B45309]',
                            default => 'bg-[#F2EFE7] text-[#49637A]',
                        };
                        $avatarClass = match(true) {
                            in_array($roleUpper, ['ADMIN', 'SUPERADMIN'], true) => 'bg-[#183654] text-white',
                            in_array($roleUpper, ['BUPATI', 'KEPALA_DAERAH', 'DINAS'], true) => 'bg-[#3368A0] text-white',
                            $roleUpper === 'OPERATOR' => 'bg-[#ECFDF5] text-[#047857]',
                            $roleUpper === 'PENGAWAS' || ($roleUpper === 'PETUGAS' && $u->leadsTeam()) => 'bg-[#FEF3C7] text-[#B45309]',
                            default => 'bg-[#F2EFE7] text-[#49637A]',
                        };
                        $isUserActive = (bool) ($u->is_active ?? true);
                    @endphp
                    <div class="user-grid-card rounded-[10px] border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0] px-[18px] pt-4 pb-3.5 space-y-3 transition flex flex-col justify-between"
                        data-name="{{ strtolower($u->name) }}"
                        data-email="{{ strtolower($u->email) }}"
                        data-phone="{{ strtolower($u->phone ?? '') }}"
                        data-role="{{ $roleFilterVal }}"
                        data-status="{{ $isUserActive ? 'active' : 'inactive' }}">
                        <div class="space-y-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-[8px] {{ $avatarClass }} font-outfit font-bold text-[13px] flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-outfit font-bold text-[13.5px] text-[#183654] leading-snug truncate">{{ $u->name }}</div>
                                    <div class="text-[11px] text-[#49637A] leading-snug truncate">{{ $u->email }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="inline-flex items-center h-[22px] px-2 rounded-[6px] text-[10px] font-bold tracking-wide {{ $rolePillClass }}">{{ $roleDisplay }}</span>
                                @if($isUserActive)
                                    <span class="inline-flex items-center gap-1 h-[22px] px-2 rounded-[6px] bg-[#ECFDF5] text-[#047857] text-[10.5px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#047857]"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 h-[22px] px-2 rounded-[6px] bg-[#FEF2F2] text-[#DC2626] text-[10.5px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#DC2626]"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2 text-[11.5px]">
                                <span class="font-mono text-[#2E4A66] truncate">{{ $u->phone ?? '-' }}</span>
                                <span class="text-[11px] text-[#49637A] shrink-0">{{ $u->created_at?->format('d M Y') ?? '-' }}</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#E6E2D8] flex items-center justify-end gap-1.5">
                            @if($u->id !== auth()->id())
                                <button type="button"
                                    onclick="openEditUserModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ addslashes($u->phone ?? '') }}', '{{ $roleUpper == 'BUPATI' ? 'KEPALA_DAERAH' : $roleUpper }}')"
                                    class="h-[28px] px-2.5 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white text-[11px] font-semibold transition cursor-pointer">
                                    Edit
                                </button>
                                <button type="button"
                                    onclick="openQuickResetModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}')"
                                    class="h-[28px] px-2.5 rounded-[6px] bg-[#F2EFE7] hover:bg-[#EAE5D9] text-[#49637A] hover:text-[#183654] text-[11px] font-semibold transition cursor-pointer">
                                    Sandi
                                </button>
                                @php $isLeaderAccount = in_array($roleUpper, ['ADMIN', 'SUPERADMIN', 'BUPATI', 'KEPALA_DAERAH']); @endphp
                                @if($isUserActive)
                                    <button type="button"
                                        onclick="openDeactivateUserModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}', {{ $isLeaderAccount ? 'true' : 'false' }})"
                                        class="h-[28px] px-2.5 rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white text-[11px] font-semibold transition cursor-pointer">
                                        Nonaktif
                                    </button>
                                @else
                                    <button type="button"
                                        onclick="openReactivateUserModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ addslashes($u->email) }}', '{{ $roleDisplay }}')"
                                        class="h-[28px] px-2.5 rounded-[6px] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white text-[11px] font-semibold transition cursor-pointer">
                                        Aktifkan
                                    </button>
                                @endif
                            @else
                                <span class="h-[28px] px-3 rounded-[6px] bg-[#F2EFE7] text-[#49637A] text-[11px] font-semibold inline-flex items-center cursor-not-allowed" title="Akun Anda Sendiri">
                                    Terkunci
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div id="noUserFoundMsg" class="hidden p-8 text-center text-[#475569] text-xs">
                Tidak ada data pengguna yang sesuai dengan filter atau kata kunci pencarian.
            </div>

            <!-- Pagination Bar Direktori Akun (1:1 FigCraft Blue & Cream V2) -->
            <div id="usersPaginationBar" class="pt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
                <span id="usersPageInfo" class="font-normal text-[#49637A]">Menampilkan 0–0 dari 0 akun terdaftar</span>
                <div id="usersPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
        </div>

    </div>

    <!-- Tab Panel 3: Daftar Seluruh Pengaduan (SI-APPIK E-Gov Blue & Cream V2 — 1:1 FigCraft) -->
    <div id="tabPanel-complaints-list" class="admin-tab-panel {{ $activeTab === 'complaints-list' ? '' : 'hidden' }} space-y-5">
        @include('partials.kpi_summary_strip', ['summary' => $summary])
        <div class="rounded-[12px] p-5 sm:p-6 bg-white border border-[#E6E2D8] shadow-[0_8px_24px_rgba(24,54,84,0.06)] space-y-4">
            <!-- Header & Filter Bar Terpadu (1:1 FigCraft) -->
            <div class="flex flex-wrap xl:flex-nowrap items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 shrink-0">
                    <div class="w-9 h-9 rounded-[8px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-[16px] text-[#183654] flex items-center gap-2.5 whitespace-nowrap">
                        <span>Daftar Aduan</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EAF2FA] text-[#3368A0] text-[11px] font-bold">
                            {{ $complaints->count() }} Aduan
                        </span>
                    </h3>
                </div>

                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 flex-1 min-w-0 justify-end">
                    <div class="relative flex-1 min-w-[160px] xl:max-w-[220px]">
                        <i data-lucide="search" class="w-4 h-4 text-[#49637A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="complaintSearchInput" oninput="filterComplaintsTable()" placeholder="Cari kode, judul, pelapor..."
                            class="w-full h-[38px] pl-9 pr-3 text-[12px] text-[#183654] placeholder:text-[#49637A]/80 rounded-[8px] border border-[#E6E2D8] bg-[#F2EFE7] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                    </div>

                    <select id="complaintCategorySelect" onchange="filterComplaintsTable()"
                        class="egov-select h-[38px] text-[12px] font-semibold rounded-[8px] border border-[#E6E2D8] pl-3 bg-[#F2EFE7] text-[#183654] focus:outline-none focus:border-[#3368A0] focus:bg-white transition">
                        <option value="ALL">Kategori: Semua</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select id="complaintDamageTypeSelect" onchange="filterComplaintsTable()"
                        class="egov-select h-[38px] text-[12px] font-semibold rounded-[8px] border border-[#E6E2D8] pl-3 bg-[#F2EFE7] text-[#183654] focus:outline-none focus:border-[#3368A0] focus:bg-white transition">
                        <option value="ALL">Tipe: Semua</option>
                        <option value="minor">Titik</option>
                        <option value="major">Berat</option>
                    </select>

                    <select id="complaintStatusSelect" onchange="filterComplaintsTable()"
                        class="egov-select h-[38px] text-[12px] font-semibold rounded-[8px] border border-[#E6E2D8] pl-3 bg-[#F2EFE7] text-[#183654] focus:outline-none focus:border-[#3368A0] focus:bg-white transition">
                        <option value="ALL">Status: Semua</option>
                        <option value="SUBMITTED">Verifikasi</option>
                        <option value="DISPATCHED">Ditugaskan</option>
                        <option value="IN_PROGRESS">Dikerjakan</option>
                        <option value="COMPLETED">Selesai</option>
                        <option value="CANCELLED">Dibatalkan</option>
                        <option value="REJECTED">Ditolak</option>
                    </select>

                    <button type="button" id="complaintResetBtn" onclick="resetComplaintFilters()"
                        class="hidden h-[38px] px-3 rounded-[8px] bg-[#F2EFE7] hover:bg-[#EAE5D9] text-[#183654] border border-[#E6E2D8] font-semibold text-[12px] transition flex items-center gap-1 shrink-0 cursor-pointer">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset</span>
                    </button>

                    @if($complaints->isNotEmpty())
                    <div class="inline-flex items-center p-1 rounded-[8px] bg-[#F2EFE7] border border-[#E6E2D8] shrink-0 gap-1" role="group" aria-label="Tata letak semua aduan">
                        <button type="button" id="complaintsLayoutBtn-list" onclick="setAdminComplaintsLayout('list')"
                            class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white">
                            <i data-lucide="list" class="w-3.5 h-3.5"></i>
                            <span>Daftar</span>
                        </button>
                        <button type="button" id="complaintsLayoutBtn-grid" onclick="setAdminComplaintsLayout('grid')"
                            class="px-3 py-1 rounded-[6px] text-[12px] font-medium flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                            <span>Petak</span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Tabel Daftar Seluruh Pengaduan (1:1 FigCraft Blue & Cream V2) -->
            <div id="complaintsTableWrap" class="overflow-hidden md:overflow-x-auto rounded-[10px] border border-[#E6E2D8]">
                <table class="block md:table w-full text-left text-xs text-[#2E4A66]" id="complaintsTable">
                    <thead class="hidden md:table-header-group bg-[#F2EFE7] text-[#49637A] font-bold border-b border-[#E6E2D8] uppercase tracking-wider text-[10.5px]">
                    <tr>
                        <th class="py-3 px-4 w-32 whitespace-nowrap">Kode</th>
                        <th class="py-3 px-3">Judul &amp; Lokasi</th>
                        <th class="py-3 px-3 w-20 whitespace-nowrap">Tipe</th>
                        <th class="py-3 px-3 w-32 whitespace-nowrap">Kategori</th>
                        <th class="py-3 px-3 w-32 whitespace-nowrap">Pelapor</th>
                        <th class="py-3 px-3 w-28 whitespace-nowrap">Status</th>
                        <th class="py-3 px-3 w-32 whitespace-nowrap">Petugas</th>
                        <th class="py-3 px-4 w-16 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-[#E6E2D8]" id="complaintsTableBody">
                    @forelse($complaints as $c)
                        @php
                            $firstPhoto = $c->photos->first();
                            $firstPhotoUrl = $firstPhoto ? ($firstPhoto->url ?? asset('storage/' . $firstPhoto->storage_key)) : null;
                            $status = $c->status;
                            $statusLabel = $status;
                            $statusBadgeClass = 'bg-[#F2EFE7] text-[#49637A]';

                            if ($status === 'REJECTED') {
                                $statusLabel = 'DITOLAK';
                                $statusBadgeClass = 'bg-[#FEF2F2] text-[#DC2626]';
                            } elseif ($status === 'CANCELLED') {
                                $statusLabel = 'DIBATALKAN';
                                $statusBadgeClass = 'bg-[#F2EFE7] text-[#49637A]';
                            } elseif (in_array($status, ['COMPLETED', 'CLOSED'])) {
                                $statusLabel = 'SELESAI';
                                $statusBadgeClass = 'bg-[#ECFDF5] text-[#047857]';
                            } elseif ($status === 'WAITING_VERIFICATION') {
                                $statusLabel = 'DIPROSES';
                                $statusBadgeClass = 'bg-[#FEF3C7] text-[#B45309]';
                            } elseif ($status === 'IN_PROGRESS') {
                                $statusLabel = 'DIKERJAKAN';
                                $statusBadgeClass = 'bg-[#FEF3C7] text-[#B45309]';
                            } elseif ($status === 'DISPATCHED') {
                                $statusLabel = 'DITUGASKAN';
                                $statusBadgeClass = 'bg-[#EAF2FA] text-[#3368A0]';
                            } elseif ($status === 'VERIFIED') {
                                $statusLabel = 'VERIFIED';
                                $statusBadgeClass = 'bg-[#EAF2FA] text-[#3368A0]';
                            } elseif ($status === 'SUBMITTED') {
                                $statusLabel = 'VERIFIKASI';
                                $statusBadgeClass = 'bg-[#FEF2F2] text-[#DC2626]';
                            } elseif ($status === 'REVISION_REQUIRED') {
                                $statusLabel = 'REVISI';
                                $statusBadgeClass = 'bg-[#FEF3C7] text-[#B45309]';
                            }
                            $isMajorDmg = ($c->damage_type ?? 'point') === 'major';
                        @endphp
                        <tr onclick="openAdminDetailModal({{ $c->id }})" class="complaint-row flex flex-row items-center justify-between md:table-row gap-2.5 px-3.5 py-3 md:p-0 w-full bg-white hover:bg-[#FAF8F4] transition cursor-pointer"
                            data-search="{{ strtolower($c->public_code . ' ' . $c->title . ' ' . ($c->user?->name ?? $c->citizen?->name ?? '') . ' ' . $c->address) }}"
                            data-category="{{ $c->category_id }}"
                            data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                            data-status="{{ $c->status }}">
                            <td class="hidden md:table-cell py-3 px-4 font-mono font-bold text-[#183654] text-[11.5px] whitespace-nowrap">
                                <button type="button" onclick="event.stopPropagation(); openAdminDetailModal({{ $c->id }})" class="hover:text-[#3368A0] text-left cursor-pointer">
                                    #{{ $c->public_code }}
                                </button>
                                <div class="text-[10.5px] text-[#49637A] font-sans font-normal mt-0.5">{{ $c->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="block md:table-cell p-0 md:py-3 md:px-3 flex-1 md:w-auto min-w-0">
                                <div class="flex items-center gap-2.5 min-w-0 group">
                                    <div class="relative w-10 h-10 rounded-[6px] overflow-hidden border border-[#E6E2D8] bg-[#DCE6EF] shrink-0" title="Lihat Foto & Detail">
                                        @if($firstPhotoUrl)
                                            <img src="{{ $firstPhotoUrl }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-[#49637A]">
                                                <i data-lucide="image" class="w-4 h-4"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                            <span class="font-mono font-bold text-[#183654] text-[10px]">#{{ $c->public_code }}</span>
                                            <span class="px-2 py-0.5 rounded-[6px] text-[9.5px] font-bold {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap mb-0.5">
                                            <button type="button" onclick="openAdminDetailModal({{ $c->id }})" class="font-bold text-[#183654] text-[12px] truncate hover:text-[#3368A0] text-left cursor-pointer max-w-full md:max-w-[230px]" title="{{ $c->title }}">
                                                {{ $c->title }}
                                            </button>
                                        </div>
                                        <div class="text-[11px] text-[#49637A] truncate max-w-full md:max-w-[250px]" title="{{ $c->address }}">
                                            {{ $c->address ?? 'Kabupaten' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden md:table-cell py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 h-[22px] px-2 rounded-full text-[10px] font-bold {{ $isMajorDmg ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#FEF2F2] text-[#DC2626]' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isMajorDmg ? 'bg-[#B45309]' : 'bg-[#DC2626]' }}"></span>
                                    <span>{{ $isMajorDmg ? 'Berat' : 'Titik' }}</span>
                                </span>
                            </td>
                            <td class="hidden md:table-cell py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center h-[24px] px-2 rounded-[6px] bg-[#F2EFE7] text-[#2E4A66] text-[10.5px] font-semibold truncate max-w-[130px]" title="{{ $c->category?->name ?? 'Infrastruktur' }}">
                                    {{ $c->category?->name ?? 'Infrastruktur' }}
                                </span>
                            </td>
                            <td class="hidden md:table-cell py-3 px-3 whitespace-nowrap">
                                <div class="font-semibold text-[#183654] text-[11.5px] truncate max-w-[130px]">{{ $c->user?->name ?? $c->citizen?->name ?? 'Warga Terdaftar' }}</div>
                            </td>
                            <td class="hidden md:table-cell py-3 px-3 whitespace-nowrap">
                                <span class="inline-flex items-center h-[24px] px-2.5 rounded-[6px] text-[10px] font-bold {{ $statusBadgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="hidden md:table-cell py-3 px-3 text-[11.5px] text-[#2E4A66]">
                                @if(in_array($c->status, ['IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED']) && $c->latestDisposition?->assignee?->name)
                                    <span class="font-medium truncate max-w-[130px] block">{{ $c->latestDisposition->assignee->name }}</span>
                                @else
                                    <span class="text-[11.5px] text-[#49637A] italic">Belum diambil</span>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation();" class="block md:table-cell p-0 md:py-3 md:px-4 text-right whitespace-nowrap shrink-0 md:w-auto cursor-default">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($canManageAdmin && !in_array($c->status, ['REJECTED', 'CANCELLED', 'CLOSED', 'COMPLETED']))
                                    <button type="button"
                                        onclick="openRejectComplaintAdminModal('{{ route('admin.complaints.reject', $c->id) }}', '{{ $c->public_code }}', '{{ addslashes($c->title) }}')"
                                        title="Tolak Laporan"
                                        class="w-[26px] h-[26px] rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white transition inline-flex items-center justify-center cursor-pointer font-bold text-xs">
                                        &times;
                                    </button>
                                    @else
                                    <span class="text-[12px] text-[#49637A]">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 px-4 text-center">
                                    <p class="text-sm font-bold text-[#183654]">Belum ada aduan masuk</p>
                                    <p class="text-xs text-[#49637A] mt-1">Laporan warga dari aplikasi mobile akan muncul di sini setelah terkirim.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Grid Kartu Semua Aduan (Tata Letak Petak — 1:1 FigCraft Blue & Cream V2) -->
            <div id="complaintsGridWrap" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($complaints as $c)
                    @php
                        $cPhoto = $c->photos->first() ? ($c->photos->first()->url ?? asset('storage/' . $c->photos->first()->storage_key)) : null;
                        $cSt = $c->status?->value ?? $c->status;
                        $cStLabel = match($cSt) {
                            'COMPLETED', 'CLOSED' => 'SELESAI',
                            'WAITING_VERIFICATION' => 'DIPROSES',
                            'IN_PROGRESS' => 'DIKERJAKAN',
                            'DISPATCHED' => 'DITUGASKAN',
                            'VERIFIED' => 'VERIFIED',
                            'REFERRED' => 'DITERUSKAN',
                            'REJECTED' => 'DITOLAK',
                            'CANCELLED' => 'DIBATALKAN',
                            'REVISION_REQUIRED' => 'REVISI',
                            default => 'VERIFIKASI',
                        };
                        $cStClass = match($cSt) {
                            'COMPLETED', 'CLOSED' => 'bg-[#ECFDF5] text-[#047857]',
                            'WAITING_VERIFICATION', 'IN_PROGRESS', 'REVISION_REQUIRED' => 'bg-[#FEF3C7] text-[#B45309]',
                            'DISPATCHED', 'VERIFIED' => 'bg-[#EAF2FA] text-[#3368A0]',
                            'CANCELLED' => 'bg-[#F2EFE7] text-[#49637A]',
                            default => 'bg-[#FEF2F2] text-[#DC2626]',
                        };
                        $cIsMajor = ($c->damage_type ?? 'minor') === 'major';
                        $cSearch = strtolower($c->public_code . ' ' . $c->title . ' ' . $c->address . ' ' . ($c->citizen?->name ?? ''));
                    @endphp
                    <div onclick="if (window.innerWidth < 768) { openAdminDetailModal({{ $c->id }}); }" class="complaint-grid-card rounded-[10px] border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0] px-[18px] py-4 space-y-3 transition cursor-pointer md:cursor-default"
                        data-search="{{ $cSearch }}"
                        data-category="{{ $c->category_id ?? '' }}"
                        data-damage-type="{{ $c->damage_type ?? 'minor' }}"
                        data-status="{{ $cSt }}">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-bold text-[#183654]">#{{ $c->public_code }}</span>
                                <span class="inline-flex items-center gap-1 h-[20px] px-2 rounded-full text-[10px] font-bold {{ $cIsMajor ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#FEF2F2] text-[#DC2626]' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $cIsMajor ? 'bg-[#B45309]' : 'bg-[#DC2626]' }}"></span>
                                    <span>{{ $cIsMajor ? 'Kerusakan Berat' : 'Kerusakan Titik' }}</span>
                                </span>
                                <span class="inline-flex items-center h-[20px] px-2 rounded-[6px] text-[10px] font-semibold bg-[#F2EFE7] text-[#2E4A66]">{{ $c->category?->name ?? 'Infrastruktur' }}</span>
                            </div>
                            <span class="inline-flex items-center h-[22px] px-2 rounded-[6px] text-[10px] font-bold {{ $cStClass }}">{{ $cStLabel }}</span>
                        </div>
                        <div class="flex gap-3.5 items-center">
                            <div onclick="openAdminDetailModal({{ $c->id }})" class="w-[76px] h-[76px] rounded-[8px] overflow-hidden border border-[#E6E2D8] bg-[#DCE6EF] shrink-0 cursor-pointer">
                                @if($cPhoto)
                                    <img src="{{ $cPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-[#49637A] text-[10px]">Tanpa Foto</div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <h4 class="font-outfit font-bold text-[14px] text-[#183654] truncate" title="{{ $c->title }}">{{ $c->title }}</h4>
                                <p class="text-[11.5px] text-[#49637A] truncate" title="{{ $c->address }}">{{ $c->address }}</p>
                                <p class="text-[11px] text-[#49637A]">Pelapor: <span class="font-semibold text-[#183654]">{{ $c->citizen?->name ?? 'Warga' }}</span> &middot; {{ $c->created_at?->diffForHumans() }}</p>
                                <div class="flex items-center justify-between gap-2 pt-0.5">
                                    <button type="button" onclick="openAdminDetailModal({{ $c->id }})" class="text-[11.5px] font-semibold text-[#3368A0] hover:text-[#183654] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                        <span>Lihat Rincian Lengkap &amp; Foto &rarr;</span>
                                    </button>
                                    @if($canManageAdmin && !in_array($c->status, ['REJECTED', 'CANCELLED', 'CLOSED', 'COMPLETED']))
                                    <button type="button"
                                        onclick="event.stopPropagation(); openRejectComplaintAdminModal('{{ route('admin.complaints.reject', $c->id) }}', '{{ $c->public_code }}', '{{ addslashes($c->title) }}')"
                                        title="Tolak Laporan"
                                        class="h-[24px] px-2.5 rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white transition inline-flex items-center text-[10.5px] font-semibold cursor-pointer">
                                        Tolak
                                    </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="noComplaintFoundMsg" class="hidden p-8 text-center text-[#49637A] text-xs">
                Tidak ada data aduan yang sesuai dengan filter atau kata kunci pencarian.
            </div>

            @if($complaints->isNotEmpty())
            <!-- Pagination Bar Semua Aduan (1:1 FigCraft Blue & Cream V2 — Di Luar Border Tabel) -->
            <div id="complaintsPaginationBar" class="pt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
                <span id="complaintsPageInfo" class="font-normal text-[#49637A]">Menampilkan 0–0 dari 0 aduan terdaftar</span>
                <div id="complaintsPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
            </div>
            @endif
        </div>

    </div>

    <!-- Tab Panel 4: CMS Pemetaan Wilayah & Geofencing GIS (Kabupaten) -->
    <div id="tabPanel-regions-gis" class="admin-tab-panel {{ $activeTab === 'regions-gis' ? '' : 'hidden' }} space-y-5">
        @php
            $lasusuaData = collect($districtStats)->first(function($d) {
                return str_contains(strtolower($d['district']), 'lasusua');
            }) ?? ['id' => 1, 'district' => 'Kecamatan Lasusua', 'village' => 'Kel. Lasusua', 'latitude' => -3.5262, 'longitude' => 120.8407];
            $activeDistrictCount = collect($districtStats)->where('total', '>', 0)->count();
            $totalMappedComplaints = collect($districtStats)->sum('total');
            $safeDistrictCount = max(0, count($districtStats) - $activeDistrictCount);
        @endphp

        <!-- 3-Card KPI Strip (1:1 FigCraft Blue & Cream V2) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-[12px] p-4 sm:px-5 bg-white border border-[#E6E2D8] flex items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] text-[#49637A] font-bold uppercase tracking-wider block">Total Kecamatan Terdaftar</span>
                    <span class="text-[22px] font-outfit font-extrabold text-[#183654] block mt-0.5">15 Kecamatan</span>
                    <span class="text-[11.5px] text-[#49637A]">Wilayah Administratif Kabupaten</span>
                </div>
                <div class="w-10 h-10 rounded-[10px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                    <i data-lucide="building-2" class="w-4 h-4"></i>
                </div>
            </div>

            <div class="rounded-[12px] p-4 sm:px-5 bg-white border border-[#E6E2D8] flex items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] text-[#49637A] font-bold uppercase tracking-wider block">Pusat Pemerintahan (Ibukota)</span>
                    <span class="text-[22px] font-outfit font-extrabold text-[#3368A0] block mt-0.5">Lasusua</span>
                    @if($canManageAdmin)
                    <button type="button" onclick="startPickingCoordinate({{ $lasusuaData['id'] }}, '{{ $lasusuaData['district'] }} (Ibukota)', {{ $lasusuaData['latitude'] }}, {{ $lasusuaData['longitude'] }})"
                        class="text-[11.5px] font-semibold text-[#3368A0] hover:text-[#183654] hover:underline inline-flex items-center gap-1 cursor-pointer">
                        <i data-lucide="crosshair" class="w-3 h-3"></i>
                        <span>Atur Titik Pusat Ibukota di Peta</span>
                    </button>
                    @endif
                </div>
                <div class="w-10 h-10 rounded-[10px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center shrink-0">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                </div>
            </div>

            <div class="rounded-[12px] p-4 sm:px-5 bg-white border border-[#E6E2D8] flex items-center justify-between gap-3">
                <div>
                    <span class="text-[10px] text-[#49637A] font-bold uppercase tracking-wider block">Wilayah Beraduan Aktif</span>
                    <span class="text-[22px] font-outfit font-extrabold text-[#183654] block mt-0.5">{{ $activeDistrictCount }} Kecamatan</span>
                    <span class="text-[11.5px] text-[#49637A]">{{ $totalMappedComplaints }} Total Aduan Terpetakan</span>
                </div>
                <div class="w-10 h-10 rounded-[10px] bg-[#FEF3C7] text-[#B45309] flex items-center justify-center shrink-0">
                    <i data-lucide="map-pin" class="w-4 h-4"></i>
                </div>
            </div>
        </div>

        <!-- Banner Interaktif CMS Penentuan Titik Koordinat Peta -->
        <div id="pickingBanner" class="hidden p-4 rounded-[12px] bg-[#EAF2FA] border border-[#C8DFF2] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-[10px] bg-[#3368A0] text-white flex items-center justify-center shrink-0">
                    <i data-lucide="crosshair" class="w-5 h-5"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-[5px] text-[10px] font-bold uppercase tracking-wider bg-[#3368A0] text-white">Penyesuaian Koordinat</span>
                        <strong class="text-sm text-[#183654] font-outfit font-bold" id="pickingDistrictTitle">Kecamatan Lasusua</strong>
                    </div>
                    <span class="text-xs text-[#49637A] block mt-0.5">
                        Ketuk peta 2x untuk menentukan titik koordinat pusat baru pada wilayah ini.
                    </span>
                </div>
            </div>
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                <div class="px-3.5 py-2 rounded-[8px] bg-white border border-[#C8DFF2] text-xs font-mono font-bold text-[#3368A0]" id="pickingCoordsDisplay">
                    Klik pada peta...
                </div>
                <button type="button" id="savePickedBtn" onclick="savePickedCoordinate()" disabled
                    class="h-[34px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Simpan Titik</span>
                </button>
                <button type="button" onclick="cancelPickingCoordinate()"
                    class="h-[34px] px-4 rounded-[8px] bg-white hover:bg-[#FAF8F4] text-[#183654] border border-[#E6E2D8] font-semibold text-xs transition cursor-pointer">
                    Batal
                </button>
            </div>
        </div>

        <!-- Split GIS Workspace (1:1 FigCraft Blue & Cream V2) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">

            <!-- Kolom Kiri: Peta Spasial -->
            <div id="adminRegionMapCard" class="xl:col-span-7 rounded-[12px] p-5 bg-white border border-[#E6E2D8] flex flex-col gap-3.5 h-full">
                <div class="flex items-center justify-between gap-2 flex-nowrap overflow-x-auto no-scrollbar">
                    <h4 class="font-outfit font-bold text-[15px] text-[#183654] flex items-center gap-1.5 whitespace-nowrap shrink-0">
                        <i data-lucide="map-pin" class="w-4 h-4 text-[#3368A0] shrink-0"></i>
                        <span>Peta Spasial Kabupaten</span>
                    </h4>
                    <div class="flex items-center gap-2 shrink-0 whitespace-nowrap">
                        <button type="button" id="adminHeatmapToggleBtn" onclick="toggleAdminHeatmap()"
                            class="h-[28px] px-2.5 rounded-[6px] text-[11px] font-bold border border-[#E6E2D8] bg-[#FAF8F4] hover:bg-[#EAF2FA] text-[#183654] hover:text-[#3368A0] flex items-center gap-1 transition cursor-pointer shrink-0">
                            <i data-lucide="flame" class="w-3.5 h-3.5 text-[#D97706]"></i>
                            <span id="adminHeatmapBtnText">Heatmap</span>
                        </button>
                        <div class="flex items-center gap-2 text-[11px] font-semibold text-[#49637A] whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#EF4444]"></span> Verifikasi</span>
                            <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#3368A0]"></span> Ditugaskan</span>
                            <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span> Dikerjakan</span>
                            <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#047857]"></span> Selesai</span>
                            <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#DC2626]"></span> Ditolak</span>
                        </div>
                        <button type="button" onclick="resetAdminRegionMapView()" title="Fokus Kabupaten" aria-label="Fokus Kabupaten"
                            class="w-7 h-7 rounded-[6px] bg-white hover:bg-[#EAF2FA] text-[#3368A0] border border-[#E6E2D8] transition inline-flex items-center justify-center cursor-pointer shrink-0">
                            <i data-lucide="focus" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>

                <div class="relative w-full flex-1 min-h-[460px] xl:min-h-[580px] rounded-[10px] overflow-hidden border border-[#CBD8E4] bg-[#DCE8F2]">
                    <div id="adminRegionMap" class="w-full h-full z-0"></div>
                </div>
            </div>

            <!-- Kolom Kanan: Direktori 15 Kecamatan -->
            <div class="xl:col-span-5 rounded-[12px] p-5 bg-white border border-[#E6E2D8] flex flex-col gap-3.5 h-full">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-outfit font-bold text-[15px] text-[#183654]">
                        Direktori 15 Kecamatan
                    </h3>
                    <span class="text-[11.5px] font-semibold text-[#49637A]" id="adminRegionCountBadge">
                        {{ count($districtStats) }} Wilayah
                    </span>
                </div>

                <!-- Search & Filter Chips -->
                <div class="space-y-2.5">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#49637A]">
                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        </div>
                        <input type="text" id="adminRegionSearch" oninput="filterAdminRegions()"
                            placeholder="Cari nama kecamatan atau kelurahan/desa..."
                            class="w-full h-[36px] pl-9 pr-3.5 text-xs rounded-[8px] border border-[#E6E2D8] bg-[#FAF8F4] text-[#183654] placeholder:text-[#49637A] focus:bg-white focus:border-[#3368A0] focus:outline-none transition">
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" onclick="setAdminRegionFilter('all', this)" class="admin-region-filter-btn h-[28px] px-3 rounded-full text-[11px] font-bold bg-[#3368A0] text-white transition cursor-pointer">
                            Semua ({{ count($districtStats) }})
                        </button>
                        <button type="button" onclick="setAdminRegionFilter('active', this)" class="admin-region-filter-btn h-[28px] px-3 rounded-full text-[11px] font-semibold bg-[#FAF8F4] text-[#49637A] border border-[#E6E2D8] hover:border-[#3368A0] transition cursor-pointer">
                            Ada Aduan ({{ $activeDistrictCount }})
                        </button>
                        <button type="button" onclick="setAdminRegionFilter('safe', this)" class="admin-region-filter-btn h-[28px] px-3 rounded-full text-[11px] font-semibold bg-[#FAF8F4] text-[#49637A] border border-[#E6E2D8] hover:border-[#3368A0] transition cursor-pointer">
                            Aman ({{ $safeDistrictCount }})
                        </button>
                    </div>
                </div>

                <!-- Scrollable District List -->
                <div id="adminRegionListContainer" class="max-h-[480px] xl:max-h-[490px] overflow-y-auto pr-1 space-y-2.5">
                    @foreach($districtStats as $ds)
                        @php $isLasusua = str_contains(strtolower($ds['district']), 'lasusua'); @endphp
                        <div id="districtCard-{{ $ds['id'] }}"
                             data-name="{{ strtolower($ds['district'] . ' ' . $ds['village']) }}"
                             data-total="{{ $ds['total'] }}"
                             class="admin-region-item p-3.5 rounded-[10px] {{ $isLasusua ? 'bg-[#EAF2FA] border-[#C8DFF2]' : 'bg-[#FAF8F4] border-[#E6E2D8]' }} border hover:border-[#3368A0] transition space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-outfit font-bold text-[13.5px] text-[#183654] truncate">{{ $ds['district'] }}</span>
                                        @if($isLasusua)
                                            <span class="px-1.5 py-0.5 rounded-[4px] bg-white border border-[#C8DFF2] text-[#3368A0] text-[9.5px] font-bold uppercase">Ibukota</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#49637A] flex items-center gap-1.5 mt-0.5 flex-wrap">
                                        <span>Pusat: {{ $ds['village'] }}</span>
                                        <span>&bull;</span>
                                        <span id="coordsDisplay-{{ $ds['id'] }}" class="font-mono text-[10px] font-semibold text-[#2E4A66]">
                                            {{ number_format($ds['latitude'], 4) }}, {{ number_format($ds['longitude'], 4) }}
                                        </span>
                                    </div>
                                </div>
                                @if($ds['total'] > 0)
                                    <span class="h-[22px] px-2.5 rounded-full text-[10.5px] font-bold bg-[#3368A0] text-white inline-flex items-center shrink-0 whitespace-nowrap">
                                        {{ $ds['total'] }} Aduan
                                    </span>
                                @else
                                    <span class="h-[22px] px-2.5 rounded-full text-[10.5px] font-bold bg-[#F2EFE7] text-[#49637A] inline-flex items-center shrink-0 whitespace-nowrap">
                                        0 Aduan
                                    </span>
                                @endif
                            </div>

                            @if($ds['total'] > 0)
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if(($ds['pending'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF2F2] text-[#DC2626] text-[10px] font-bold">{{ $ds['pending'] }} Verifikasi</span>
                                    @endif
                                    @if(($ds['dispatched'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#EAF2FA] text-[#3368A0] text-[10px] font-bold">{{ $ds['dispatched'] }} Ditugaskan</span>
                                    @endif
                                    @if(($ds['in_progress'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF3C7] text-[#B45309] text-[10px] font-bold">{{ $ds['in_progress'] }} Dikerjakan</span>
                                    @endif
                                    @if(($ds['waiting_verification'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF3C7] text-[#B45309] text-[10px] font-bold">{{ $ds['waiting_verification'] }} Validasi</span>
                                    @endif
                                    @if(($ds['completed'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#ECFDF5] text-[#047857] text-[10px] font-bold">{{ $ds['completed'] }} Selesai</span>
                                    @endif
                                    @if(($ds['rejected'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF2F2] text-[#DC2626] text-[10px] font-bold">{{ $ds['rejected'] }} Ditolak</span>
                                    @endif
                                </div>
                            @endif

                            <div class="pt-0.5 flex items-center gap-3 text-[11px] font-bold">
                                <button type="button" onclick="focusDistrictOnAdminMap({{ $ds['latitude'] }}, {{ $ds['longitude'] }}, '{{ $ds['district'] }}')"
                                    class="text-[#3368A0] hover:text-[#183654] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                    <i data-lucide="crosshair" class="w-3 h-3"></i>
                                    <span>Fokus Peta</span>
                                </button>
                                @if($canManageAdmin)
                                <span class="text-[#CBD5E1]">&bull;</span>
                                <button type="button" onclick="startPickingCoordinate({{ $ds['id'] }}, '{{ $ds['district'] }}', {{ $ds['latitude'] }}, {{ $ds['longitude'] }})"
                                    class="text-[#3368A0] hover:text-[#183654] hover:underline inline-flex items-center gap-1 cursor-pointer">
                                    <i data-lucide="map-pin" class="w-3 h-3"></i>
                                    <span>Ubah Titik Pusat</span>
                                </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 border-t border-[#E6E2D8] text-[11px] font-medium text-[#49637A]">
                    Menampilkan <span id="adminRegionVisibleCount" class="font-bold text-[#183654]">{{ count($districtStats) }}</span> dari {{ count($districtStats) }} kecamatan &bull; Gulir untuk melihat lainnya
                </div>
            </div>

        </div>

        <script>
            let activeAdminRegionFilter = 'all';
            function setAdminRegionFilter(mode, btn) {
                activeAdminRegionFilter = mode;
                document.querySelectorAll('.admin-region-filter-btn').forEach(b => {
                    b.className = 'admin-region-filter-btn px-3 py-1 rounded-full text-[11px] font-semibold bg-[#F8FAFC] text-[#475569] border border-[#E2E8F0] hover:bg-slate-100 transition cursor-pointer';
                });
                if (btn) {
                    btn.className = 'admin-region-filter-btn px-3 py-1 rounded-full text-[11px] font-bold bg-[#2563EB] text-white transition cursor-pointer';
                }
                filterAdminRegions();
            }
            function filterAdminRegions() {
                const q = (document.getElementById('adminRegionSearch')?.value || '').toLowerCase().trim();
                let visible = 0;
                document.querySelectorAll('.admin-region-item').forEach(el => {
                    const name = el.getAttribute('data-name') || '';
                    const total = parseInt(el.getAttribute('data-total') || '0', 10);
                    const matchQuery = !q || name.includes(q);
                    const matchFilter = activeAdminRegionFilter === 'all'
                        || (activeAdminRegionFilter === 'active' && total > 0)
                        || (activeAdminRegionFilter === 'safe' && total === 0);
                    if (matchQuery && matchFilter) {
                        el.classList.remove('hidden');
                        visible++;
                    } else {
                        el.classList.add('hidden');
                    }
                });
                const countEl = document.getElementById('adminRegionVisibleCount');
                if (countEl) countEl.textContent = visible;
            }
        </script>
    </div>

    <!-- Tab Panel 5: Manajemen Regu Lapangan & Mode Penugasan Sistem (1:1 FigCraft Blue & Cream V2) -->
    <div id="tabPanel-teams-management" class="admin-tab-panel {{ $activeTab === 'teams-management' ? '' : 'hidden' }} space-y-5">

        @if($canManageAdmin)
        <!-- 1. KOTAK PENGATURAN MODE PENUGASAN SISTEM (1:1 FigCraft Blue & Cream V2) -->
        <div class="rounded-[12px] p-5 sm:px-6 bg-white border border-[#E6E2D8] space-y-4">
            <form id="dispatchModeForm" method="POST" action="{{ route('admin.settings.dispatch-mode') }}" onsubmit="handleDispatchModeSubmit(event)" class="space-y-4">
                @csrf
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="font-outfit font-bold text-[16px] text-[#183654]">
                            Mode Penugasan Regu Lapangan
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-[#EAF2FA] text-[#3368A0] border-[#C8DFF2]">
                            AKTIF: {{ $dispatchMode ?? 'HYBRID' }}
                        </span>
                    </div>
                    <button type="submit" class="self-start sm:self-auto h-[34px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[12px] inline-flex items-center gap-1.5 transition cursor-pointer shrink-0">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Terapkan Mode</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                    <!-- Opsi 1: HYBRID -->
                    <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'HYBRID' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                        <div class="space-y-1 min-w-0">
                            <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Mode Hybrid &bull; Direkomendasikan</span>
                            <p class="text-[11.5px] text-[#49637A] leading-snug">
                                Operator menugaskan langsung atau klaim mandiri regu.
                            </p>
                        </div>
                        <input type="radio" name="dispatch_mode" value="HYBRID" {{ $dispatchMode === 'HYBRID' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                    </label>

                    <!-- Opsi 2: OPERATOR_ONLY -->
                    <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'OPERATOR_ONLY' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                        <div class="space-y-1 min-w-0">
                            <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Operator Saja &bull; Komando Terpusat</span>
                            <p class="text-[11.5px] text-[#49637A] leading-snug">
                                Wajib ditunjuk manual oleh Operator Dinas PUPR.
                            </p>
                        </div>
                        <input type="radio" name="dispatch_mode" value="OPERATOR_ONLY" {{ $dispatchMode === 'OPERATOR_ONLY' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                    </label>

                    <!-- Opsi 3: SELF_CLAIM_ONLY -->
                    <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                        <div class="space-y-1 min-w-0">
                            <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Klaim Mandiri &bull; Klaim Bebas</span>
                            <p class="text-[11.5px] text-[#49637A] leading-snug">
                                Regu lapangan mengambil tugas siap tangani sendiri.
                            </p>
                        </div>
                        <input type="radio" name="dispatch_mode" value="SELF_CLAIM_ONLY" {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                    </label>
                </div>
            </form>
        </div>
        @endif

        <!-- 2. BARIS RINGKASAN REGU & AKSI (1:1 FigCraft Blue & Cream V2) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="h-[32px] px-3.5 rounded-full bg-[#EAF2FA] border border-[#C8DFF2] text-[12px] font-bold text-[#3368A0] inline-flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                    <span>{{ $teams->count() }} Regu Aktif</span>
                </span>
                <span class="h-[32px] px-3.5 rounded-full bg-white border border-[#E6E2D8] text-[12px] font-bold text-[#183654] inline-flex items-center gap-1.5">
                    <i data-lucide="hard-hat" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                    <span>{{ $availableOfficers->count() }} Personil Aktif</span>
                </span>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap justify-between sm:justify-end">
                @if($canManageAdmin)
                <button type="button" onclick="openCreateTeamModal()"
                    class="h-[36px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[12px] inline-flex items-center justify-center gap-1.5 transition cursor-pointer shrink-0">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span>+ Bentuk Regu Baru</span>
                </button>
                @endif

                <!-- Toggle Tata Letak Daftar / Petak (1:1 FigCraft) -->
                <div class="h-[36px] inline-flex items-center p-[3px] rounded-[8px] bg-white border border-[#E6E2D8] shrink-0" role="group" aria-label="Tata letak regu">
                    <button type="button" id="teamsLayoutBtn-list" onclick="setAdminTeamsLayout('list')"
                        class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white">
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        <span>Daftar</span>
                    </button>
                    <button type="button" id="teamsLayoutBtn-grid" onclick="setAdminTeamsLayout('grid')"
                        class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                        <span>Petak</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 3. TATA LETAK DAFTAR (1:1 FigCraft Blue & Cream V2) -->
        <div id="adminTeamsTableWrap" class="bg-white rounded-[12px] border border-[#E6E2D8] p-5 sm:px-6 space-y-4">
            <div class="rounded-[10px] border border-[#E6E2D8] overflow-hidden">
                <div class="overflow-x-visible md:overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="hidden md:table-header-group">
                            <tr class="bg-[#F2EFE7] border-b border-[#E6E2D8] text-[10.5px] font-bold text-[#49637A] uppercase tracking-wider">
                                <th class="px-4 py-3 whitespace-nowrap">KODE REGU</th>
                                <th class="px-4 py-3">NAMA REGU &amp; WILAYAH</th>
                                <th class="px-4 py-3">PENGAWAS LAPANGAN</th>
                                <th class="px-4 py-3 whitespace-nowrap">PERSONIL</th>
                                <th class="px-4 py-3 whitespace-nowrap">STATUS</th>
                                <th class="px-4 py-3 text-right whitespace-nowrap">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E2D8] text-xs">
                            @forelse($teams as $team)
                                @php
                                    $memberCount = $team->members->count();
                                    $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                                    $badgeText = $isIdeal ? 'Ideal (5-10 Personil)' : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
                                @endphp
                                <tr class="admin-team-row flex md:table-row items-center justify-between gap-2.5 px-3.5 py-3 md:p-0 hover:bg-[#FAF8F4] transition">
                                    <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center h-[24px] px-2.5 rounded-[6px] bg-[#183654] text-white font-mono text-[10.5px] font-bold">
                                            {{ $team->code }}
                                        </span>
                                    </td>
                                    <td class="block md:table-cell p-0 md:px-4 md:py-3.5 min-w-0 flex-1">
                                        <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-1">
                                            <span class="px-1.5 py-0.5 rounded-[5px] bg-[#183654] text-white font-mono text-[9.5px] font-bold">{{ $team->code }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold {{ $isIdeal ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#FEF3C7] text-[#B45309]' }}">{{ $memberCount }} Personil</span>
                                        </div>
                                        <div class="font-outfit font-bold text-[13.5px] text-[#183654] truncate">{{ $team->name }}</div>
                                        <div class="text-[11.5px] text-[#49637A] flex items-center gap-1 mt-0.5 truncate">
                                            <i data-lucide="map-pin" class="w-3 h-3 text-[#66A3BF] shrink-0"></i>
                                            <span class="truncate">{{ $team->district ?? $team->coverage_area ?? 'Kecamatan Terkait' }}</span>
                                        </div>
                                    </td>
                                    <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                        <div class="font-semibold text-[12.5px] text-[#183654]">{{ $team->leader?->name ?? 'Belum Ditunjuk' }}</div>
                                        @if($team->leader?->phone)
                                            <div class="text-[11px] text-[#49637A] font-mono">{{ $team->leader->phone }}</div>
                                        @endif
                                    </td>
                                    <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center h-[26px] px-2.5 rounded-full text-[11px] font-bold bg-[#F2EFE7] text-[#183654]">
                                            {{ $memberCount }} Personil
                                        </span>
                                    </td>
                                    <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center h-[26px] px-2.5 rounded-full text-[11px] font-bold {{ $isIdeal ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                                            {{ $badgeText }}
                                        </span>
                                    </td>
                                    <td class="block md:table-cell p-0 md:px-4 md:py-3.5 text-right whitespace-nowrap shrink-0">
                                        <button type="button" onclick="setAdminTeamsLayout('grid'); document.getElementById('team-card-{{ $team->id }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                                            class="h-[32px] px-3 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white text-[11.5px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                                            <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                            <span>{{ $canManageAdmin ? 'Kelola Personil' : 'Lihat Personil' }}</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-xs text-[#49637A]">
                                        Belum ada regu lapangan yang dibentuk.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. TATA LETAK PETAK (1:1 FigCraft Blue & Cream V2) -->
        <div id="adminTeamsGrid" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
            @forelse($teams as $team)
                @php
                    $memberCount = $team->members->count();
                    $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                    $badgeText = $isIdeal
                        ? 'Ideal (5-10 Personil)'
                        : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
                @endphp
                <div id="team-card-{{ $team->id }}" class="admin-team-card rounded-[12px] p-5 bg-white border border-[#E6E2D8] hover:border-[#3368A0] transition space-y-3.5 flex flex-col justify-between">
                    <div class="space-y-3.5">
                        <!-- Top Header Regu -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-[42px] h-[42px] rounded-[10px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center font-outfit font-bold text-sm shrink-0">
                                    <i data-lucide="hard-hat" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-[5px] bg-[#183654] text-white font-mono text-[10px] font-bold">
                                            {{ $team->code }}
                                        </span>
                                        <h4 class="font-outfit font-bold text-[15px] text-[#183654] leading-tight">
                                            {{ $team->name }}
                                        </h4>
                                    </div>
                                    <p class="text-[11.5px] text-[#49637A] mt-0.5 flex items-center gap-1.5">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#66A3BF] shrink-0"></i>
                                        <span>Wilayah: <strong class="text-[#183654] font-semibold">{{ $team->district ?? $team->coverage_area ?? 'Kecamatan Terkait' }}</strong></span>
                                    </p>
                                </div>
                            </div>
                            <span class="h-[24px] px-2.5 rounded-full text-[10.5px] font-bold bg-[#F2EFE7] text-[#183654] inline-flex items-center shrink-0">
                                {{ $memberCount }} Personil
                            </span>
                        </div>

                        <!-- Card Ketua Regu (Pengawas Lapangan) -->
                        <div class="p-3.5 rounded-[10px] bg-[#FAF8F4] border border-[#E6E2D8] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-[8px] bg-[#3368A0] text-white flex items-center justify-center text-xs font-bold shrink-0">
                                    <i data-lucide="crown" class="w-4 h-4 text-white"></i>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[10px] text-[#49637A] font-bold uppercase tracking-wider block">Pengawas Lapangan</span>
                                    <span class="font-outfit font-bold text-[14px] text-[#183654] block truncate">
                                        {{ $team->leader?->name ?? 'Belum Ditunjuk' }}
                                    </span>
                                    @if($team->leader?->phone)
                                        <div class="flex items-center gap-1.5 text-[11px] text-[#49637A] mt-0.5">
                                            <i data-lucide="phone" class="w-3 h-3 text-[#66A3BF]"></i>
                                            <span class="font-mono">{{ $team->leader->phone }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <span class="h-[24px] px-2.5 rounded-[6px] bg-white border border-[#E6E2D8] text-[#2E4A66] text-[10.5px] font-semibold inline-flex items-center shrink-0">
                                Penanggung Jawab
                            </span>
                        </div>

                        <!-- Daftar Anggota Tim -->
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between text-[12px] font-bold text-[#183654]">
                                <span class="flex items-center gap-1.5">
                                    <i data-lucide="users" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                                    <span>Personil Regu</span>
                                </span>
                                <span class="text-[11.5px] font-bold {{ $isIdeal ? 'text-[#047857]' : 'text-[#B45309]' }}">
                                    Status: {{ $badgeText }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @forelse($team->members as $member)
                                    @php
                                        $isLeader = ($member->role === 'LEADER' || $member->role_in_team === 'LEADER');
                                    @endphp
                                    <div class="p-2.5 rounded-[8px] border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/60 transition flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-7 h-7 rounded-[7px] {{ $isLeader ? 'bg-[#3368A0] text-white font-bold' : 'bg-[#EAF2FA] text-[#3368A0] font-bold' }} flex items-center justify-center font-outfit text-[11px] shrink-0">
                                                {{ strtoupper(substr($member->user?->name ?? 'P', 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-[12px] font-bold text-[#183654] truncate">
                                                    {{ $member->user?->name ?? 'Petugas' }}
                                                </div>
                                                <div class="text-[10px] text-[#49637A] font-mono truncate">
                                                    {{ $member->user?->phone ?? '-' }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1 shrink-0">
                                            @if($isLeader)
                                                <span class="flex items-center text-[#D97706] mr-0.5" title="Pengawas Lapangan">
                                                    <i data-lucide="crown" class="w-4 h-4"></i>
                                                </span>
                                            @elseif($canManageAdmin)
                                                <!-- Jadikan Pengawas Lapangan -->
                                                <form method="POST" action="{{ route('admin.teams.leader.set', [$team->id, $member->user_id]) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" title="Jadikan Pengawas Lapangan" class="p-1 rounded-md text-[#49637A] hover:text-[#183654] hover:bg-[#EAF2FA] transition cursor-pointer">
                                                        <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </form>
                                                <!-- Keluarkan dari Regu -->
                                                <button type="button"
                                                    onclick="openRemoveMemberModal({
                                                        teamId: {{ $team->id }},
                                                        memberId: {{ $member->user_id }},
                                                        memberName: '{{ addslashes($member->user?->name ?? 'Petugas') }}',
                                                        teamName: '{{ addslashes($team->name) }}'
                                                    })"
                                                    title="Keluarkan dari Regu"
                                                    class="p-1 rounded-md text-[#49637A] hover:text-[#DC2626] hover:bg-[#FEF2F2] transition cursor-pointer">
                                                    <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-2 text-center py-3 text-xs text-[#49637A] italic bg-[#FAF8F4] rounded-[8px] border border-dashed border-[#E6E2D8]">
                                        Belum ada personil yang dimasukkan ke regu ini.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        @if($canManageAdmin)
                        <!-- Form Tambah Personil ke Regu Ini -->
                        <form method="POST" action="{{ route('admin.teams.members.add', $team->id) }}" class="p-2.5 rounded-[10px] bg-[#F2EFE7] flex flex-col sm:flex-row items-center gap-2">
                            @csrf
                            <div class="w-full sm:flex-1">
                                <select name="user_id" required class="egov-select w-full h-[34px] text-[11.5px] rounded-[8px] border border-[#E6E2D8] px-3 pr-8 bg-white text-[#183654] focus:outline-none focus:border-[#3368A0]">
                                    @if($unassignedOfficers->isEmpty())
                                        <option value="" disabled selected>Semua Personil Lapangan Sudah Masuk Regu</option>
                                    @else
                                        <option value="" disabled selected>Pilih Personil Lapangan (Belum Ada Regu)...</option>
                                        @foreach($unassignedOfficers as $officer)
                                            <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? 'Tanpa No. HP' }})</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <input type="hidden" name="role" value="MEMBER">
                            <button type="submit" @if($unassignedOfficers->isEmpty()) disabled class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#E6E2D8] text-[#49637A] font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 shrink-0 cursor-not-allowed" @else class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 transition shrink-0 cursor-pointer" @endif>
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>Tambah Personil</span>
                            </button>
                        </form>
                        @endif
                    </div>

                    @if($canManageAdmin)
                    <!-- Footer Kartu Regu (Aksi Edit & Hapus) -->
                    <div class="pt-3 border-t border-[#E6E2D8] flex items-center justify-end gap-2">
                        <button type="button"
                            onclick="openEditTeamModal({
                                id: {{ $team->id }},
                                name: '{{ addslashes($team->name) }}',
                                code: '{{ $team->code }}',
                                coverage_area: '{{ addslashes($team->district ?? $team->coverage_area ?? '') }}',
                                leader_id: '{{ $team->leader_id ?? '' }}',
                                leader_name: '{{ addslashes($team->leader?->name ?? '') }}',
                                leader_phone: '{{ $team->leader?->phone ?? '' }}'
                            })"
                            class="h-[32px] px-3.5 rounded-[6px] bg-white border border-[#E6E2D8] hover:border-[#3368A0] text-[#183654] font-semibold text-[11.5px] transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span>Edit Regu</span>
                        </button>
                        <button type="button"
                            onclick="openDeleteTeamModal({
                                id: {{ $team->id }},
                                name: '{{ addslashes($team->name) }}',
                                code: '{{ $team->code }}',
                                district: '{{ addslashes($team->district ?? $team->coverage_area ?? 'Kecamatan Terkait') }}',
                                memberCount: {{ $team->members->count() }}
                            })"
                            class="h-[32px] px-3.5 rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white font-semibold text-[11.5px] transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                    @endif
                </div>
            @empty
                <div class="col-span-2 text-center py-12 bg-white rounded-[12px] border border-dashed border-[#E6E2D8] p-6 space-y-3">
                    <div class="w-12 h-12 rounded-[12px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center mx-auto">
                        <i data-lucide="users-2" class="w-6 h-6"></i>
                    </div>
                    <h4 class="font-outfit font-bold text-base text-[#183654]">Belum Ada Regu Lapangan</h4>
                    <p class="text-xs text-[#49637A] max-w-md mx-auto">
                        Bentuk regu lapangan (5–10 personil per regu) untuk penanganan terkoordinasi pekerjaan fisik infrastruktur jalan.
                    </p>
                    @if($canManageAdmin)
                    <button type="button" onclick="openCreateTeamModal()" class="h-[36px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white text-xs font-bold transition cursor-pointer">
                        + Bentuk Regu Pertama
                    </button>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Pagination Bar Regu & Tugas (1:1 FigCraft Blue & Cream V2) -->
        <div id="teamsPaginationBar" class="rounded-[12px] bg-white border border-[#E6E2D8] px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
            <span id="teamsPageInfo" class="font-normal text-[#49637A]">Menampilkan 0–0 dari 0 regu</span>
            <div id="teamsPageControls" class="flex items-center gap-1.5 flex-wrap"></div>
        </div>

    </div>

    <!-- Tab Panel 6: Pelaporan Resmi & Monitoring Eksekutif -->
    <div id="tabPanel-reporting" class="admin-tab-panel {{ $activeTab === 'reporting' ? '' : 'hidden' }} space-y-6">
        @include('partials.executive_monitoring_reporting')
    </div>

@push('modals')
    <!-- MODAL TOLAK LAPORAN RESMI (PENGGANTI HARD DELETE — WAJIB ALASAN & PERNYATAAN) -->
    <div id="rejectComplaintAdminModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div class="bg-white rounded-[24px] max-w-md w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform transition-all scale-95 opacity-0 duration-200" id="rejectComplaintAdminContent">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 border border-red-200 flex items-center justify-center shrink-0">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Tolak Laporan Pengaduan
                    </h3>
                </div>
                <button type="button" onclick="closeRejectComplaintAdminModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs space-y-1">
                    <div class="font-mono font-bold text-red-600" id="rejectAdminModalCode">#0001</div>
                    <div class="font-semibold text-[#0F172A] line-clamp-2" id="rejectAdminModalTitle">-</div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                    <span>Laporan yang ditolak akan dipindahkan ke <strong>Arsip Ditolak</strong> khusus Super Admin dan tidak akan tampil pada halaman peran lainnya.</span>
                </div>

                <form id="rejectComplaintAdminForm" method="POST" action="" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                        <textarea id="rejectAdminReasonInput" name="reason" rows="2" required minlength="10"
                            oninput="validateRejectAdminForm()"
                            placeholder="Tuliskan alasan logis dan resmi penolakan (minimal 10 karakter)..."
                            class="w-full text-xs px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-red-600 focus:ring-2 focus:ring-red-600/15 transition"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">
                            Ketik ulang kode laporan <span id="rejectAdminExpectedCode" class="font-mono text-red-600 bg-red-50 px-1.5 py-0.5 rounded border border-red-200"></span> sebagai pernyataan tanggung jawab <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="rejectAdminConfirmInput" name="confirmation_statement" required
                            oninput="validateRejectAdminForm()"
                            placeholder="Ketik kode laporan di atas"
                            class="w-full text-xs font-mono px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-red-600 focus:ring-2 focus:ring-red-600/15 transition">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                        <button type="button" onclick="closeRejectComplaintAdminModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="rejectAdminSubmitBtn" disabled
                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-45 disabled:cursor-not-allowed text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                            <span>Konfirmasi Tolak Laporan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL LENGKAP PENGADUAN SUPER ADMIN (FILE PARTIAL KHUSUS) -->
    @include('partials.modals.admin_complaint_detail_modal')


    <!-- MODAL EDIT PROFIL & KATA SANDI PENGGUNA (SUPER ADMIN) -->
    <div id="editUserModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div class="bg-white rounded-[24px] max-w-lg w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform transition-all scale-95 opacity-0 duration-200" id="editUserModalContent">
            <div class="px-5 py-4 sm:px-7 sm:py-5 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center font-bold shrink-0">
                        <i data-lucide="user-cog" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Edit Akun &amp; Profil Pengguna
                    </h3>
                </div>
                <button type="button" onclick="closeEditUserModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" title="Tutup" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 sm:px-7 sm:py-5">

                <form id="editUserForm" method="POST" action="" class="space-y-4">
                    @csrf
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" id="editUserId" name="id" value="">

                    <div class="space-y-3">
                        <!-- Nama Lengkap -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" id="editUserName" name="name" required
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                        </div>

                        <!-- Email & Nomor Handphone (Grid 2 kolom) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                                <input type="email" id="editUserEmail" name="email" required
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">No. Handphone / WA</label>
                                <input type="text" id="editUserPhone" name="phone" placeholder="08xxxxxxxxxx"
                                    class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition">
                            </div>
                        </div>

                        <!-- Peran Akun (Dikunci) -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Peran / Role Pengguna</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="shield" class="w-4 h-4"></i>
                                </div>
                                <select id="editUserRole" name="role"
                                    class="w-full text-xs font-bold pl-9 pr-8 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] cursor-pointer appearance-none focus:bg-white focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] transition">
                                    <option value="OPERATOR">Operator PUPR</option>
                                    <option value="PENGAWAS">Pengawas Lapangan</option>
                                    <option value="PETUGAS">Personil Lapangan (Anggota Regu)</option>
                                    <option value="DINAS">Kepala Dinas</option>
                                    <option value="MONITORING">Monitoring</option>
                                    <option value="KEPALA_DAERAH" id="editUserOptionBupati" {{ $hasBupati ? 'disabled class=text-slate-400' : '' }}>
                                        Kepala Dinas Kabupaten {{ $hasBupati ? '(Terkunci)' : '' }}
                                    </option>
                                    <option value="ADMIN" id="editUserOptionAdmin" {{ $hasSuperAdmin ? 'disabled class=text-slate-400' : '' }}>
                                        Super Administrator {{ $hasSuperAdmin ? '(Terkunci)' : '' }}
                                    </option>
                                    <option value="WARGA" id="editUserOptionWarga" class="hidden">Warga Terdaftar</option>
                                </select>
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-[#334155] mb-1">Kata Sandi Baru (opsional)</label>
                            <input type="text" id="editUserPassword" name="password" autocomplete="new-password"
                                placeholder="Kosongkan bila sandi tidak diubah"
                                class="w-full text-xs rounded-xl border border-[#E2E8F0] px-3 py-2.5 bg-[#F8FAFC] focus:bg-white focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] transition">
                            <p class="text-[11px] text-[#64748B] mt-1">Minimal 8 karakter, memuat huruf dan angka. Sandi lama tidak dapat dilihat.</p>
                        </div>

                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" onclick="closeEditUserModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL NONAKTIFKAN AKUN PENGGUNA (WAJIB ALASAN LOGIS & PERNYATAAN TANGGUNG JAWAB) -->
    <div id="deactivateUserModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="deactivateUserCard" class="bg-white rounded-[24px] max-w-md w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 border border-red-200 flex items-center justify-center shrink-0">
                        <i data-lucide="user-x" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Nonaktifkan Akun Pengguna
                    </h3>
                </div>
                <button type="button" onclick="closeDeactivateUserModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Nama Akun:</span>
                        <strong id="deactivateUserNameTarget" class="text-[#0F172A]"></strong>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-[#E2E8F0]">
                        <span class="text-[#64748B]">Email:</span>
                        <span id="deactivateUserEmailTarget" class="font-mono text-[#334155] font-semibold"></span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-[#E2E8F0]">
                        <span class="text-[#64748B]">Peran:</span>
                        <span id="deactivateUserRoleTarget" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE]"></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] flex items-start gap-2">
                    <i data-lucide="mail-warning" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                    <span>Pengguna yang dinonaktifkan tidak dapat masuk ke aplikasi mobile maupun portal web, dan akan menerima <strong>email pemberitahuan resmi</strong>.</span>
                </div>

                <form id="deactivateUserForm" method="POST" action="" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Alasan Penonaktifan <span class="text-red-500">*</span></label>
                        <textarea id="deactivateReasonInput" name="reason" rows="2" required minlength="10"
                            oninput="validateDeactivateForm()"
                            placeholder="Tuliskan alasan logis penonaktifan (minimal 10 karakter)..."
                            class="w-full text-xs px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-red-600 focus:ring-2 focus:ring-red-600/15 transition"></textarea>
                        <p class="mt-1 text-[11px] text-[#64748B]">Minimal 10 karakter, misalnya: "Mutasi jabatan ke provinsi".</p>
                    </div>

                    <div id="deactivateLeaderPasswordWrap" class="hidden">
                        <label class="block text-xs font-bold text-[#334155] mb-1">Kata Sandi Super Admin <span class="text-red-500">*</span></label>
                        <input type="password" id="deactivateAdminPasswordInput" name="admin_password"
                            oninput="validateDeactivateForm()"
                            placeholder="Masukkan kata sandi Super Admin Anda"
                            class="w-full text-xs px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-red-600 focus:ring-2 focus:ring-red-600/15 transition">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">
                            <span class="block mb-1">Ketik ulang pernyataan <span class="text-red-500">*</span></span>
                            <span id="deactivateExpectedStatement" class="block w-full font-mono text-[11px] text-red-600 bg-red-50 px-2.5 py-1.5 rounded-lg border border-red-200 whitespace-nowrap overflow-x-auto"></span>
                        </label>
                        <input type="text" id="deactivateConfirmInput" name="confirmation_statement" required
                            oninput="validateDeactivateForm()"
                            placeholder="Ketik pernyataan konfirmasi di atas"
                            class="w-full text-xs font-mono px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-red-600 focus:ring-2 focus:ring-red-600/15 transition">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                        <button type="button" onclick="closeDeactivateUserModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="deactivateSubmitBtn" disabled
                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-45 disabled:cursor-not-allowed text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="user-x" class="w-3.5 h-3.5"></i>
                            <span>Nonaktifkan Akun</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL AKTIFKAN KEMBALI AKUN PENGGUNA -->
    <div id="reactivateUserModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="reactivateUserCard" class="bg-white rounded-[24px] max-w-md w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] flex items-center justify-center shrink-0">
                        <i data-lucide="user-check" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Aktifkan Kembali Akun
                    </h3>
                </div>
                <button type="button" onclick="closeReactivateUserModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Nama Akun:</span>
                        <strong id="reactivateUserNameTarget" class="text-[#0F172A]"></strong>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 border-t border-[#E2E8F0]">
                        <span class="text-[#64748B]">Email:</span>
                        <span id="reactivateUserEmailTarget" class="font-mono text-[#334155] font-semibold"></span>
                    </div>
                </div>

                <form id="reactivateUserForm" method="POST" action="" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Catatan Pengaktifan (Opsional)</label>
                        <input type="text" name="reason" placeholder="Contoh: Masa evaluasi selesai, akses dipulihkan."
                            class="w-full text-xs px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                        <button type="button" onclick="closeReactivateUserModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                            <span>Ya, Aktifkan Akun</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL QUICK ACTION RESET PASSWORD -->
    <div id="quickResetPasswordModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="quickResetPasswordCard" class="bg-white rounded-[24px] max-w-md w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                        <i data-lucide="key" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Reset Kata Sandi Akun
                    </h3>
                </div>
                <button type="button" onclick="closeQuickResetModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-xs text-[#475569]">
                    Setel ulang kata sandi akun <strong id="resetUserNameTarget" class="text-[#0F172A]"></strong> ke kata sandi bawaan default.
                </p>

                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#64748B] text-[11px]">Email Akun:</span>
                        <span id="resetUserEmailTarget" class="font-mono text-[#0F172A] font-semibold text-[11.5px]"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-[#E2E8F0]">
                        <span class="text-[#64748B] text-[11px]">Kata Sandi Baru:</span>
                        <span class="font-mono font-bold text-[#2563EB] text-xs bg-[#EFF6FF] px-2.5 py-0.5 rounded-lg border border-[#BFDBFE]">password</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-[#EFF6FF]/60 border border-[#BFDBFE] flex items-start gap-2.5">
                    <i data-lucide="mail-check" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                    <p class="text-[11.5px] text-[#334155] leading-relaxed">
                        Email pemberitahuan resmi akan <strong>otomatis dikirimkan</strong> ke alamat email pengguna tersebut untuk memberitahukan reset kata sandi ini.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeQuickResetModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <form id="quickResetFormAction" method="POST" action="">
                        @csrf
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                            <span>Ya, Reset Kata Sandi</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Modern Notification Modal (Pengganti Browser alert) -->
    <div id="adminNoticeModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/60 transition-opacity duration-200">
        <div id="adminNoticeCard" class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-sm w-full p-6 text-center transform scale-95 opacity-0 transition-all duration-200 space-y-4">
            <div id="adminNoticeIconBox" class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 mx-auto flex items-center justify-center shadow-xs">
                <i id="adminNoticeIcon" data-lucide="check-circle-2" class="w-7 h-7"></i>
            </div>
            <div class="space-y-1.5">
                <h3 id="adminNoticeTitle" class="font-outfit font-extrabold text-base sm:text-lg text-slate-900 leading-tight">
                    Berhasil Disimpan
                </h3>
                <p id="adminNoticeMessage" class="text-xs sm:text-sm text-slate-600 leading-relaxed break-words">
                    Titik koordinat kecamatan berhasil diperbarui.
                </p>
            </div>
            <div class="pt-1">
                <button type="button" onclick="closeAdminNoticeModal()" 
                    class="w-full py-2.5 px-4 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs sm:text-sm shadow-md shadow-blue-600/20 transition cursor-pointer">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL BENTUK REGU BARU (SUPER ADMIN — KODE OTOMATIS & DINAS PUPR TERKUNCI) -->
    @php
        $maxTeamNum = 0;
        foreach ($teams as $t) {
            if (preg_match('/(\d+)/', $t->code ?? '', $m)) {
                $maxTeamNum = max($maxTeamNum, (int) $m[1]);
            }
        }
        $nextTeamNum = max($maxTeamNum + 1, $teams->count() + 1);
        $autoTeamNumStr = str_pad((string) $nextTeamNum, 2, '0', STR_PAD_LEFT);
        $autoTeamCode = 'REGU-' . $autoTeamNumStr;
        $puprDept = $departments->first();
    @endphp
    <div id="createTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="createTeamCard" class="bg-white rounded-[24px] max-w-lg w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                        <i data-lucide="users-2" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Bentuk Regu Lapangan Baru
                    </h3>
                </div>
                <button type="button" onclick="closeCreateTeamModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admin.teams.store') }}" onsubmit="const inp = document.getElementById('createTeamNameInput'); const cov = document.getElementById('createTeamCoverageSelect'); if (inp && cov) { const formatted = formatAutoTeamName(inp.value, '{{ $autoTeamNumStr }}', cov.value); if (formatted) inp.value = formatted; }" class="space-y-4">
                    @csrf
                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Nama / Jenis Regu Lapangan <span class="text-red-500">*</span></label>
                            <input type="text" id="createTeamNameInput" name="name" required placeholder="Cukup ketik jenis regu, misal: Combat"
                                oninput="updateCreateTeamPreview('{{ $autoTeamNumStr }}')"
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                            <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-[#64748B]">
                                <span>Hasil otomatis:</span>
                                <span id="createTeamNamePreview" class="font-bold text-[#2563EB] bg-[#EFF6FF] border border-[#BFDBFE] px-2 py-0.5 rounded-md">Regu Combat {{ $autoTeamNumStr }} - Semua Wilayah</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#334155] mb-1">Kode Regu (Otomatis) <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input type="text" name="code" value="{{ $autoTeamCode }}" readonly required tabindex="-1"
                                        class="w-full text-xs font-mono font-bold pl-3 pr-9 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#2563EB] cursor-not-allowed select-none">
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#334155] mb-1">Dinas Teknis Terkait</label>
                                <div class="relative">
                                    <input type="text" value="{{ $puprDept?->name ?? 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)' }}" readonly tabindex="-1"
                                        class="w-full text-xs font-semibold pl-3 pr-9 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#475569] cursor-not-allowed select-none truncate">
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                    </div>
                                    <input type="hidden" name="department_id" value="{{ $puprDept?->id ?? 1 }}">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Wilayah Cakupan Kerja / Kecamatan</label>
                            <select id="createTeamCoverageSelect" name="coverage_area" onchange="updateCreateTeamPreview('{{ $autoTeamNumStr }}')"
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                                <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                                @foreach($districts as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Pengawas Lapangan</label>
                            <select name="leader_id" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                                <option value="">Tentukan Nanti / Belum Ada</option>
                                @foreach($unassignedOfficers as $officer)
                                    <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                        <button type="button" onclick="closeCreateTeamModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>Bentuk Regu Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT REGU (SUPER ADMIN) -->
    <div id="editTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="editTeamCard" class="bg-white rounded-[24px] max-w-lg w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Edit Regu
                    </h3>
                </div>
                <button type="button" onclick="closeEditTeamModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6">
                <form id="editTeamForm" method="POST" action="" onsubmit="const inp = document.getElementById('editTeamName'); const cov = document.getElementById('editTeamCoverageArea'); const numStr = getEditTeamNumStr(); if (inp && cov) { const formatted = formatAutoTeamName(inp.value, numStr, cov.value); if (formatted) inp.value = formatted; }" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="space-y-3.5">
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Nama Regu Lapangan <span class="text-red-500">*</span></label>
                            <input type="text" id="editTeamName" name="name" required placeholder="Cukup ketik jenis regu, misal: Aspal"
                                oninput="updateEditTeamPreview()"
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                            <p class="text-[11px] text-[#64748B] mt-1.5 flex items-center gap-1.5 flex-wrap">
                                <span>Hasil nama otomatis:</span>
                                <span id="editTeamNamePreview" class="font-bold text-[#2563EB] bg-[#EFF6FF] border border-[#BFDBFE] px-2 py-0.5 rounded-md">Regu Aspal 01 - Lasusua</span>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#334155] mb-1">Kode Regu <span class="text-red-500">*</span></label>
                                <input type="text" id="editTeamCode" name="code" required readonly
                                    class="w-full text-xs font-mono font-bold px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#2563EB] cursor-not-allowed uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#334155] mb-1">Dinas Teknis Terkait</label>
                                <div class="relative">
                                    <input type="text" value="{{ $puprDept?->name ?? 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)' }}" readonly tabindex="-1"
                                        class="w-full text-xs font-semibold pl-3 pr-9 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#475569] cursor-not-allowed select-none truncate">
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Wilayah Cakupan Kerja / Kecamatan</label>
                            <select id="editTeamCoverageArea" name="coverage_area" onchange="updateEditTeamPreview()"
                                class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                                <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                                @foreach($districts as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Pengawas Lapangan</label>
                            <select id="editTeamLeaderId" name="leader_id" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                                <option value="">Belum Ditunjuk / Kosongkan</option>
                                @foreach($unassignedOfficers as $officer)
                                    <option value="{{ $officer->id }}" data-unassigned="true">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                        <button type="button" onclick="closeEditTeamModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KUSTOM KONFIRMASI HAPUS REGU LAPANGAN -->
    <div id="deleteTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
        <div id="deleteTeamCard" class="bg-white rounded-[24px] max-w-md w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 border border-red-200 flex items-center justify-center shrink-0">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                        Hapus Regu Lapangan
                    </h3>
                </div>
                <button type="button" onclick="closeDeleteTeamModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-xs text-[#475569]">
                    Apakah Anda yakin ingin menghapus regu ini dari daftar operasional?
                </p>

                <!-- Card Detail Regu yang Akan Dihapus -->
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-2">
                    <div class="flex items-center justify-between">
                        <span id="deleteTeamCodeBadge" class="px-2.5 py-0.5 rounded-full bg-[#2563EB] text-white font-mono text-[10px] font-bold">
                            REGU-01
                        </span>
                        <span id="deleteTeamMemberCountBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-[#334155]">
                            0 Personil
                        </span>
                    </div>
                    <div class="font-outfit font-bold text-sm text-[#0F172A] leading-snug" id="deleteTeamNameText">
                        Nama Regu
                    </div>
                    <div class="flex items-center gap-1.5 text-[11px] text-[#64748B]">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#64748B] shrink-0"></i>
                        <span id="deleteTeamDistrictText">Wilayah: Kecamatan Terkait</span>
                    </div>
                </div>

                <!-- Info Perlindungan Personil -->
                <div class="p-3.5 rounded-2xl bg-[#EFF6FF]/60 border border-[#BFDBFE] text-[#334155] text-[11px] flex items-start gap-2.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                    <span class="leading-relaxed">
                        <strong class="text-[#0F172A]">Perlindungan Personil:</strong> Anggota di dalam regu ini tidak akan dihapus dari sistem, melainkan dialihkan menjadi <em>Petugas Lepas</em> yang siap ditugaskan ke regu lainnya.
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeDeleteTeamModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <form id="deleteTeamForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Ya, Hapus Regu</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. MODAL KUSTOM KELUARKAN PERSONIL DARI REGU -->
    <div id="removeMemberModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-3 sm:p-5 bg-slate-900/65 overscroll-contain">
        <div id="removeMemberCard" class="bg-white rounded-[24px] max-w-md w-full shadow-2xl border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] bg-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-red-50 border border-red-200 text-[#DC2626] flex items-center justify-center shrink-0">
                        <i data-lucide="user-minus" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-outfit font-bold text-base text-[#0F172A] leading-tight truncate">
                            Keluarkan Petugas dari Regu
                        </h3>
                        <p class="text-[11px] text-[#64748B] mt-0.5 truncate">
                            Konfirmasi pelepasan personil dari formasi regu
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeRemoveMemberModal()" class="w-9 h-9 rounded-[10px] bg-white hover:bg-slate-100 text-slate-500 border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] text-left space-y-1.5">
                    <div class="text-[10px] font-bold text-[#64748B] uppercase tracking-wider">Nama Petugas</div>
                    <div class="font-outfit font-bold text-sm text-[#0F172A]" id="removeMemberNameText">
                        Nama Petugas
                    </div>
                    <div class="text-xs text-[#475569] pt-1.5 border-t border-[#E2E8F0] flex items-center gap-1.5">
                        <i data-lucide="users" class="w-3.5 h-3.5 text-[#64748B] shrink-0"></i>
                        <span>Dikeluarkan dari: <strong class="text-[#0F172A]" id="removeMemberTeamNameText">Nama Regu</strong></span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-[#334155] text-xs text-left flex items-start gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                    <span class="leading-relaxed">
                        Petugas akan kembali berstatus <strong class="text-[#0F172A]">Petugas Lepas</strong> dan dapat dialokasikan ke regu lain kapan saja.
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeRemoveMemberModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <form id="removeMemberForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#DC2626] hover:bg-red-700 text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                            <span>Ya, Keluarkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. MODAL KUSTOM KONFIRMASI PERGANTIAN MODE TUGAS -->
    <div id="confirmDispatchModeModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-3 sm:p-5 bg-slate-900/65 overscroll-contain">
        <div id="confirmDispatchModeCard" class="bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
            <div class="px-6 py-4 border-b border-[#E2E8F0] bg-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-blue-100 flex items-center justify-center shrink-0">
                        <i data-lucide="sliders" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-outfit font-bold text-base text-[#0F172A] truncate">
                            Konfirmasi Pergantian Mode Tugas
                        </h3>
                        <p class="text-[11px] text-[#64748B] truncate">
                            Perubahan alur kerja penanganan laporan infrastruktur daerah
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeDispatchModeModal()" class="w-9 h-9 rounded-[10px] bg-white hover:bg-slate-100 text-slate-500 border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <!-- Preview Mode Terpilih -->
                <div class="p-4 rounded-2xl border border-[#BFDBFE] bg-[#EFF6FF]/60 space-y-2" id="modeModalCard">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#2563EB] text-white text-[10px] font-bold" id="modeModalBadge">
                            DIREKOMENDASIKAN
                        </span>
                        <span class="text-[11px] text-[#475569] font-semibold flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                            <span>Akan Diaktifkan</span>
                        </span>
                    </div>
                    <h4 class="font-outfit font-bold text-base text-[#0F172A]" id="modeModalTitle">
                        Mode Hybrid
                    </h4>
                    <p class="text-xs text-[#475569] leading-relaxed" id="modeModalDesc">
                        Deskripsi dampak alur kerja...
                    </p>
                </div>

                <!-- Peringatan Sistem -->
                <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-[#475569] text-xs flex items-start gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                    <span class="leading-relaxed">
                        Perubahan mode tugas ini akan <strong class="text-[#0F172A]">langsung disinkronkan</strong> ke Pusat Kendali Operator serta aplikasi mobile Pengawas Lapangan.
                    </span>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeDispatchModeModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="button" onclick="confirmAndSubmitDispatchMode()"
                        class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Ya, Terapkan Mode Ini</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endpush

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const adminMeta = {
        'users-management': {
            title: 'Kelola Akun & Daftar Pengguna',
            subtitle: 'Daftarkan akun baru; perbarui nama, email, nomor HP, dan kata sandi lewat tombol pada daftar pengguna.'
        },
        'users-list': {
            title: 'Kelola Akun & Daftar Pengguna',
            subtitle: 'Daftarkan akun baru; perbarui nama, email, nomor HP, dan kata sandi lewat tombol pada daftar pengguna.'
        },
        'complaints-list': {
            title: 'Daftar Seluruh Pengaduan Infrastruktur',
            subtitle: 'Pantau seluruh laporan masyarakat lintas status, lokasi, dan perkembangan penanganan regu.'
        },
        'regions-gis': {
            title: 'Pengelolaan Wilayah & Batas Geografis',
            subtitle: 'Atur batas wilayah administratif, koordinat 15 kecamatan, dan cakupan lokasi laporan.'
        },
        'teams-management': {
            title: 'Pengelolaan Regu Lapangan & Penugasan',
            subtitle: 'Kelola regu kerja lapangan, koordinator regu, dan mekanisme pembagian tugas.'
        },
        'reporting': {
            title: 'Laporan Kinerja & Rekapitulasi Eksekutif',
            subtitle: 'Ringkasan capaian penanganan aduan, sebaran kategori kerusakan, dan cetak laporan resmi.'
        },
    };

    function switchAdminTab(tabId) {
        // 1. Sembunyikan semua tab panel
        document.querySelectorAll('.admin-tab-panel').forEach(panel => {
            panel.classList.add('hidden');
        });

        // 2. Tampilkan tab panel tujuan (gabungkan users-management & users-list)
        if (tabId === 'users-management' || tabId === 'users-list') {
            const p1 = document.getElementById('tabPanel-users-management');
            const p2 = document.getElementById('tabPanel-users-list');
            if (p1) p1.classList.remove('hidden');
            if (p2) p2.classList.remove('hidden');
        } else {
            const targetPanel = document.getElementById('tabPanel-' + tabId);
            if (targetPanel) {
                targetPanel.classList.remove('hidden');
            }
        }
        if (typeof window.syncSidebarSubItemActive === 'function') {
            window.syncSidebarSubItemActive('admin', tabId);
        }
        const topBadge = document.getElementById('topHeaderBadgePill');
        if (topBadge && adminMeta[tabId]) {
            topBadge.textContent = adminMeta[tabId].title;
        }

        // 3. Update styling tombol tab
        document.querySelectorAll('.admin-tab-btn').forEach(btn => {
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
            const badge = activeBtn.querySelector('.tab-badge');
            if (badge) {
                badge.className = 'tab-badge px-1.5 py-0.5 rounded-md text-[10px] font-bold shrink-0 bg-white text-[#2563EB]';
            }
            const sub = activeBtn.querySelector('.tab-sub');
            if (sub) {
                sub.classList.remove('text-[#475569]');
                sub.classList.add('text-blue-100');
            }
        }

        // 4. Update Header Judul & Subtitle
        if (adminMeta[tabId]) {
            document.getElementById('adminSectionTitle').innerText = adminMeta[tabId].title;
            document.getElementById('adminSectionSubtitle').innerText = adminMeta[tabId].subtitle;
        }

        // Inisialisasi peta saat tab GIS dibuka
        if (tabId === 'regions-gis') {
            setTimeout(initAdminRegionMap, 150);
        }

        // 5. Update parameter URL tanpa reload halaman
        const url = new URL(window.location);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);

        if (window.lucide) {
            lucide.createIcons();
        }
    }

    // State & Helper Pagination Reusable (Direktori Akun, Semua Aduan, & Regu & Tugas)
    const adminPaginationState = {
        users: { page: 1, size: 10 },
        complaints: { page: 1, size: 10 },
        teams: { page: 1, size: 5 },
    };

    function renderPagination(key, matchedRows, infoId, controlsId, unitLabel, onPageChange) {
        const state = adminPaginationState[key];
        const total = matchedRows.length;
        const size = state.size;
        const totalPages = Math.max(1, Math.ceil(total / size));
        if (state.page > totalPages) state.page = totalPages;
        if (state.page < 1) state.page = 1;

        const startIdx = (state.page - 1) * size;
        const endIdx = Math.min(startIdx + size, total);

        matchedRows.forEach((row, idx) => {
            row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });

        const infoEl = document.getElementById(infoId);
        if (infoEl) {
            infoEl.innerHTML = total === 0
                ? `<span class="hidden sm:inline">Menampilkan </span>0 dari 0 ${unitLabel}`
                : `<span class="hidden sm:inline">Menampilkan </span>${startIdx + 1}–${endIdx} dari ${total} ${unitLabel}`;
        }

        const controlsEl = document.getElementById(controlsId);
        if (!controlsEl) return;
        // Satu halaman saja: tombol Sebelumnya/Berikutnya hanya jadi noise.
        if (total === 0 || totalPages <= 1) {
            controlsEl.innerHTML = '';
            return;
        }

        const btnBase = 'h-8 min-w-[32px] px-3 rounded-[6px] border text-[12px] font-semibold transition cursor-pointer inline-flex items-center justify-center';
        const btnIdle = `${btnBase} bg-white border-[#E6E2D8] text-[#183654] hover:bg-[#F2EFE7]`;
        const btnActive = `${btnBase} bg-[#3368A0] border-[#3368A0] text-white font-bold`;
        const btnDisabled = 'h-8 px-3 rounded-[6px] border border-[#E6E2D8] bg-[#F2EFE7] text-[#49637A]/70 text-[12px] font-semibold cursor-not-allowed inline-flex items-center justify-center';

        let html = '';
        html += state.page > 1
            ? `<button type="button" class="${btnIdle}" onclick="${onPageChange}(${state.page - 1})">Sebelumnya</button>`
            : `<button type="button" class="${btnDisabled}" disabled>Sebelumnya</button>`;

        for (let p = 1; p <= totalPages; p++) {
            if (totalPages > 7 && p > 2 && p < totalPages - 1 && Math.abs(p - state.page) > 1) {
                if (p === 3 || p === totalPages - 2) {
                    html += `<span class="px-1.5 text-[#475569]">…</span>`;
                }
                continue;
            }
            html += `<button type="button" class="${p === state.page ? btnActive : btnIdle}" onclick="${onPageChange}(${p})">${p}</button>`;
        }

        html += state.page < totalPages
            ? `<button type="button" class="${btnIdle}" onclick="${onPageChange}(${state.page + 1})">Berikutnya</button>`
            : `<button type="button" class="${btnDisabled}" disabled>Berikutnya</button>`;

        controlsEl.innerHTML = html;
    }

    function changeUsersPageSize(size) {
        adminPaginationState.users.size = parseInt(size, 10) || 10;
        adminPaginationState.users.page = 1;
        filterUsersTable(false);
    }

    function goUsersPage(page) {
        adminPaginationState.users.page = page;
        filterUsersTable(false);
    }

    function changeComplaintsPageSize(size) {
        adminPaginationState.complaints.size = parseInt(size, 10) || 10;
        adminPaginationState.complaints.page = 1;
        filterComplaintsTable(false);
    }

    function goComplaintsPage(page) {
        adminPaginationState.complaints.page = page;
        filterComplaintsTable(false);
    }

    function applyAdminTeamsPagination() {
        const rows = Array.from(document.querySelectorAll('#adminTeamsTableWrap .admin-team-row'));
        const cards = Array.from(document.querySelectorAll('#adminTeamsGrid .admin-team-card'));
        const savedPage = adminPaginationState.teams.page;
        if (rows.length > 0) {
            renderPagination('teams', rows, 'teamsPageInfo', 'teamsPageControls', 'regu', 'goTeamsPage');
        }
        if (cards.length > 0) {
            adminPaginationState.teams.page = savedPage;
            renderPagination('teams', cards, 'teamsPageInfo', 'teamsPageControls', 'regu', 'goTeamsPage');
        }
    }

    function changeTeamsPageSize(size) {
        adminPaginationState.teams.size = parseInt(size, 10) || 5;
        adminPaginationState.teams.page = 1;
        applyAdminTeamsPagination();
    }

    function goTeamsPage(page) {
        adminPaginationState.teams.page = page;
        applyAdminTeamsPagination();
    }

    function setAdminUsersLayout(mode) {
        const tableWrap = document.getElementById('usersTableWrap');
        const gridWrap = document.getElementById('usersGridWrap');
        if (tableWrap && gridWrap) {
            tableWrap.classList.toggle('hidden', mode === 'grid');
            gridWrap.classList.toggle('hidden', mode !== 'grid');
        }
        const listBtn = document.getElementById('usersLayoutBtn-list');
        const gridBtn = document.getElementById('usersLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'list' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
            gridBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'grid' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
        }
    }

    function setAdminComplaintsLayout(mode) {
        const tableWrap = document.getElementById('complaintsTableWrap');
        const gridWrap = document.getElementById('complaintsGridWrap');
        if (tableWrap && gridWrap) {
            tableWrap.classList.toggle('hidden', mode === 'grid');
            gridWrap.classList.toggle('hidden', mode !== 'grid');
        }
        const listBtn = document.getElementById('complaintsLayoutBtn-list');
        const gridBtn = document.getElementById('complaintsLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'list' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
            gridBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'grid' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
        }
    }

    function setAdminTeamsLayout(mode) {
        const tableWrap = document.getElementById('adminTeamsTableWrap');
        const grid = document.getElementById('adminTeamsGrid');
        if (tableWrap) tableWrap.classList.toggle('hidden', mode !== 'list');
        if (grid) grid.classList.toggle('hidden', mode !== 'grid');
        const listBtn = document.getElementById('teamsLayoutBtn-list');
        const gridBtn = document.getElementById('teamsLayoutBtn-grid');
        if (listBtn && gridBtn) {
            listBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'list' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
            gridBtn.className = `px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer ${mode === 'grid' ? 'bg-[#3368A0] text-white' : 'text-[#49637A] hover:text-[#183654]'}`;
        }
    }

    // Filter Instan Real-time Tabel Pengguna + Pagination
    function filterUsersTable(resetPage = true) {
        if (resetPage) adminPaginationState.users.page = 1;
        const query = (document.getElementById('userSearchInput')?.value || '').toLowerCase().trim();
        const roleFilter = (document.getElementById('userRoleFilter')?.value || '').toUpperCase();
        const statusFilter = (document.getElementById('userStatusFilter')?.value || '').toLowerCase();
        const rows = document.querySelectorAll('#usersTableBody .user-row');
        const cards = document.querySelectorAll('#usersGridWrap .user-grid-card');
        const matchedRows = [];
        const matchedCards = [];

        rows.forEach((row, idx) => {
            const name = row.getAttribute('data-name') || '';
            const email = row.getAttribute('data-email') || '';
            const phone = row.getAttribute('data-phone') || '';
            const role = row.getAttribute('data-role') || '';
            const status = row.getAttribute('data-status') || 'active';

            const matchQuery = !query || name.includes(query) || email.includes(query) || phone.includes(query);
            const matchRole = !roleFilter || (role === roleFilter);
            const matchStatus = !statusFilter || (status === statusFilter);

            if (matchQuery && matchRole && matchStatus) {
                matchedRows.push(row);
                if (cards[idx]) matchedCards.push(cards[idx]);
            } else {
                row.style.display = 'none';
                if (cards[idx]) cards[idx].style.display = 'none';
            }
        });

        const counterEl = document.getElementById('filteredUserCount');
        if (counterEl) {
            counterEl.innerText = matchedRows.length;
        }

        const noDataEl = document.getElementById('noUserFoundMsg');
        if (noDataEl) {
            noDataEl.style.display = matchedRows.length === 0 ? 'block' : 'none';
        }

        renderPagination('users', matchedRows, 'usersPageInfo', 'usersPageControls', 'akun terdaftar', 'goUsersPage');
        matchedCards.forEach((card, i) => {
            card.style.display = matchedRows[i] ? matchedRows[i].style.display : 'none';
        });
    }

    // Filter Instan Real-time Tabel Pengaduan + Pagination
    function filterComplaintsTable(resetPage = true) {
        if (resetPage) adminPaginationState.complaints.page = 1;
        const query = (document.getElementById('complaintSearchInput')?.value || '').toLowerCase().trim();
        const categoryVal = document.getElementById('complaintCategorySelect')?.value || 'ALL';
        const damageTypeVal = document.getElementById('complaintDamageTypeSelect')?.value || 'ALL';
        const statusVal = document.getElementById('complaintStatusSelect')?.value || 'ALL';
        const rows = document.querySelectorAll('#complaintsTableBody .complaint-row');
        const cards = document.querySelectorAll('#complaintsGridWrap .complaint-grid-card');
        const matchedRows = [];
        const matchedCards = [];

        rows.forEach((row, idx) => {
            const searchData = row.getAttribute('data-search') || '';
            const category = row.getAttribute('data-category') || '';
            const damageType = row.getAttribute('data-damage-type') || 'minor';
            const status = row.getAttribute('data-status') || '';

            const matchQuery = !query || searchData.includes(query);
            const matchCategory = (categoryVal === 'ALL') || (category === categoryVal);
            const matchDamageType = (damageTypeVal === 'ALL') || (damageType === damageTypeVal);
            
            let matchStatus = true;
            if (statusVal !== 'ALL') {
                if (statusVal === 'COMPLETED') {
                    matchStatus = (status === 'COMPLETED' || status === 'CLOSED');
                } else if (statusVal === 'IN_PROGRESS') {
                    matchStatus = (status === 'IN_PROGRESS');
                } else if (statusVal === 'DISPATCHED') {
                    matchStatus = (status === 'DISPATCHED');
                } else if (statusVal === 'SUBMITTED') {
                    matchStatus = (status === 'SUBMITTED');
                } else {
                    matchStatus = (status === statusVal);
                }
            }

            if (matchQuery && matchCategory && matchDamageType && matchStatus) {
                matchedRows.push(row);
                if (cards[idx]) matchedCards.push(cards[idx]);
            } else {
                row.style.display = 'none';
                if (cards[idx]) cards[idx].style.display = 'none';
            }
        });

        const countBadge = document.getElementById('filteredComplaintCount');
        if (countBadge) {
            countBadge.innerText = matchedRows.length;
        }

        const noDataEl = document.getElementById('noComplaintFoundMsg');
        if (noDataEl) {
            noDataEl.style.display = matchedRows.length === 0 ? 'block' : 'none';
        }

        const hasActiveFilter = (query !== '' || categoryVal !== 'ALL' || damageTypeVal !== 'ALL' || statusVal !== 'ALL');
        const resetBtn = document.getElementById('complaintResetBtn');
        if (resetBtn) resetBtn.classList.toggle('hidden', !hasActiveFilter);

        renderPagination('complaints', matchedRows, 'complaintsPageInfo', 'complaintsPageControls', 'aduan terdaftar', 'goComplaintsPage');
        matchedCards.forEach((card, i) => {
            card.style.display = matchedRows[i] ? matchedRows[i].style.display : 'none';
        });
    }


    document.addEventListener('DOMContentLoaded', () => {
        if (window.innerWidth < 768) {
            setAdminUsersLayout('grid');
            setAdminComplaintsLayout('grid');
            setAdminTeamsLayout('grid');
            setAdminArchiveLayout('grid');
        }
        filterUsersTable(true);
        filterComplaintsTable(true);
        applyAdminTeamsPagination();
        filterAdminArchive(true);
    });

    function resetComplaintFilters() {
        const searchInput = document.getElementById('complaintSearchInput');
        const catSelect = document.getElementById('complaintCategorySelect');
        const damageTypeSelect = document.getElementById('complaintDamageTypeSelect');
        const statSelect = document.getElementById('complaintStatusSelect');

        if (searchInput) searchInput.value = '';
        if (catSelect) catSelect.value = 'ALL';
        if (damageTypeSelect) damageTypeSelect.value = 'ALL';
        if (statSelect) statSelect.value = 'ALL';

        filterComplaintsTable();
    }

    // Modal Tolak Laporan Resmi (Super Admin — Alasan & Pernyataan Kode)
    let rejectAdminExpectedCodeValue = '';

    function openRejectComplaintAdminModal(actionUrl, publicCode, title) {
        const modal = document.getElementById('rejectComplaintAdminModal');
        const content = document.getElementById('rejectComplaintAdminContent');
        const form = document.getElementById('rejectComplaintAdminForm');
        const codeEl = document.getElementById('rejectAdminModalCode');
        const titleEl = document.getElementById('rejectAdminModalTitle');
        const expectedEl = document.getElementById('rejectAdminExpectedCode');
        const reasonInput = document.getElementById('rejectAdminReasonInput');
        const confirmInput = document.getElementById('rejectAdminConfirmInput');

        rejectAdminExpectedCodeValue = '#' + publicCode;
        if (form) form.action = actionUrl;
        if (codeEl) codeEl.innerText = rejectAdminExpectedCodeValue;
        if (titleEl) titleEl.innerText = title || '-';
        if (expectedEl) expectedEl.innerText = rejectAdminExpectedCodeValue;
        if (reasonInput) reasonInput.value = '';
        if (confirmInput) confirmInput.value = '';
        validateRejectAdminForm();

        if (modal && content) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 20);
        }
        if (window.lucide) lucide.createIcons();
    }

    function validateRejectAdminForm() {
        const reason = (document.getElementById('rejectAdminReasonInput')?.value || '').trim();
        const confirm = (document.getElementById('rejectAdminConfirmInput')?.value || '').trim();
        const btn = document.getElementById('rejectAdminSubmitBtn');
        const rawCode = rejectAdminExpectedCodeValue.replace(/^#/, '').toLowerCase();
        const match = confirm.toLowerCase() === rejectAdminExpectedCodeValue.toLowerCase() || confirm.toLowerCase() === rawCode;
        if (btn) {
            btn.disabled = !(reason.length >= 10 && match);
        }
    }

    function closeRejectComplaintAdminModal() {
        const modal = document.getElementById('rejectComplaintAdminModal');
        const content = document.getElementById('rejectComplaintAdminContent');

        if (modal && content) {
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // Peta Spasial Administratif Kabupaten (Super Admin)
    let adminRegionMap = null;
    let districtMarkers = {};
    let currentPickingState = null;
    let pickingMarker = null;

    const districtDataList = @json($districtStats ?? []);

    function initAdminRegionMap() {
        const mapEl = document.getElementById('adminRegionMap');
        if (!mapEl) return;

        if (adminRegionMap) {
            adminRegionMap.invalidateSize();
            return;
        }

        // Default Pusat Lasusua, Kabupaten (-3.5262, 120.8407)
        adminRegionMap = L.map('adminRegionMap', {
            zoomControl: true,
            scrollWheelZoom: true,
            doubleClickZoom: false // Dinonaktifkan agar klik 2x (double-click) digunakan khusus untuk menentukan titik pusat
        }).setView([-3.5262, 120.8407], 9.5);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© OpenStreetMap | GIS Kabupaten'
        }).addTo(adminRegionMap);

        // Batas Administratif Resmi Kabupaten (OpenStreetMap GeoJSON Polygon)
        fetch('{{ asset("geojson/kolaka_utara.geojson") }}')
            .then(res => res.json())
            .then(geoJsonData => {
                L.geoJSON(geoJsonData, {
                    interactive: false, // PENTING: nonaktifkan intercept agar klik atau double-click user tembus langsung ke peta dan tidak terhalang popup batas
                    style: {
                        color: "#2563EB",
                        weight: 2.5,
                        dashArray: '6, 6',
                        fillColor: "#3B82F6",
                        fillOpacity: 0.08
                    }
                }).addTo(adminRegionMap);
            })
            .catch(err => console.log('Gagal memuat batas polygon Kabupaten:', err));

        if (typeof attachRoadsLayer === 'function') {
            attachRoadsLayer(adminRegionMap);
        }

        // Plot 15 Titik Koordinat Pusat Kecamatan Administratif
        districtDataList.forEach(ds => {
            if (ds.latitude && ds.longitude) {
                const distIcon = L.divIcon({
                    className: 'custom-district-center-pin',
                    html: `
                        <div style="
                            width: 28px; height: 28px; 
                            background: #2563EB; 
                            border: 2px solid #FFFFFF; 
                            border-radius: 999px; 
                            box-shadow: 0 4px 10px rgba(30,58,138,0.4); 
                            display: flex; align-items: center; justify-content: center;
                            color: white; font-size: 11px;
                        ">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </div>
                    `,
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                    popupAnchor: [0, -14]
                });

                const marker = L.marker([ds.latitude, ds.longitude], { icon: distIcon }).addTo(adminRegionMap);
                marker.bindPopup(`
                    <div style="font-family: 'Outfit', 'Inter', sans-serif; min-width: 170px; padding: 12px 14px;">
                        <div style="font-size:10px; font-weight:800; color:#2563EB; text-transform:uppercase; margin-bottom:2px;">
                            Pusat Administratif
                        </div>
                        <strong style="font-size:13px; color:#0F172A; display:block; line-height:1.3; margin-bottom:2px;">
                            ${ds.district}
                        </strong>
                        <span style="font-size:11px; color:#64748B; display:block;">Pusat: ${ds.village}</span>
                        <div style="margin-top:6px; padding-top:4px; border-top:1px solid #E2E8F0; font-size:10px; font-family: monospace; color:#475569;">
                            Lat: ${Number(ds.latitude).toFixed(4)}, Lon: ${Number(ds.longitude).toFixed(4)}
                        </div>
                        <button type="button" onclick="startPickingCoordinate(${ds.id}, '${ds.district}', ${ds.latitude}, ${ds.longitude})" style="
                            margin-top: 6px; width: 100%; padding: 4px 8px; border-radius: 8px; background: #2563EB; color: white;
                            font-size: 10px; font-weight: bold; border: none; cursor: pointer; text-align: center;
                        ">
                            Atur Titik di Peta
                        </button>
                    </div>
                `);
                districtMarkers[ds.id] = marker;
            }
        });

        // Plot Titik Pengaduan Aktual yang Masuk ke Sistem (Bukan Titik Dummy Manual)
        const complaintPoints = @json($mapPoints ?? []);
        if (complaintPoints && complaintPoints.length > 0) {
            complaintPoints.forEach(cp => {
                const lat = parseFloat(cp.latitude);
                const lng = parseFloat(cp.longitude);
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

                    if (cp.status === 'COMPLETED' || cp.status === 'CLOSED') {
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
                    } else if (cp.status === 'REJECTED') {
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
                    } else if (cp.status === 'IN_PROGRESS' || cp.status === 'REVISION_REQUIRED') {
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
                    } else if (cp.status === 'DISPATCHED') {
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
                    } else if (cp.status === 'WAITING_VERIFICATION') {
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

                    const pinIcon = L.divIcon({
                        className: 'custom-complaint-pin',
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
                        iconAnchor: [13, 13],
                        popupAnchor: [0, -13]
                    });

                    const marker = L.marker([lat, lng], { icon: pinIcon }).addTo(adminRegionMap);

                    // Polyline jika Kerusakan Ruas Panjang
                    if (cp.damage_type === 'major' && cp.end_latitude && cp.end_longitude) {
                        let lineCoords = [[lat, lng], [cp.end_latitude, cp.end_longitude]];
                        if (Array.isArray(cp.route_coordinates) && cp.route_coordinates.length > 1) {
                            lineCoords = cp.route_coordinates;
                        }
                        L.polyline(lineCoords, {
                            color: color,
                            weight: 5,
                            opacity: 0.85,
                            dashArray: '6, 8'
                        }).addTo(adminRegionMap);
                    }

                    const badgeSolidBg = cp.status === 'DISPATCHED' ? '#2563EB' : (color || '#2563EB');
                    const officerSub = cp.team_name ? `Personil Lapangan · ${cp.team_name}` : `Pelapor · ${cp.reporter_name || 'Warga'}`;
                    const popupHtml = `
                        <div style="width:100%;background:#FFFFFF;border-top:3.5px solid #2563EB;border-radius:10px;overflow:hidden;font-family:'Inter','Outfit',system-ui,sans-serif;box-sizing:border-box;padding:16px 18px 14px 18px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                                <span style="font-size:12px;font-weight:700;color:#475569;font-family:monospace;">#${cp.public_code}</span>
                                <span style="font-size:11px;font-weight:700;background:${badgeSolidBg};color:#FFFFFF;padding:3px 10px;border-radius:5px;white-space:nowrap;">${statusText}</span>
                            </div>
                            <h4 style="font-size:14.5px;font-weight:800;color:#0F172A;line-height:1.35;margin:0 0 7px 0;font-family:'Outfit',system-ui,sans-serif;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                ${cp.title}
                            </h4>
                            <p style="font-size:12px;color:#475569;line-height:1.45;margin:0 0 12px 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                ${cp.address}
                            </p>
                            <div style="border-top:1px solid #E2E8F0;padding-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
                                <span style="font-size:11.5px;color:#64748B;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${officerSub}</span>
                                <button type="button" onclick="openAdminDetailModal(${cp.id})" style="background:none;border:none;padding:0;color:#2563EB;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">Lihat Detail &rarr;</button>
                            </div>
                        </div>
                    `;

                    marker.bindPopup(popupHtml, { className: 'siappik-clean-popup', minWidth: 300, maxWidth: 300, closeButton: false, autoPan: true, autoPanPadding: [20, 20] });
                }
            });

        window.adminHeatmapCoords = (complaintPoints || [])
            .filter(cp => cp.latitude && cp.longitude && !isNaN(parseFloat(cp.latitude)) && !isNaN(parseFloat(cp.longitude)))
            .map(cp => [parseFloat(cp.latitude), parseFloat(cp.longitude), cp.damage_type === 'major' ? 1.0 : 0.65]);

        if (typeof L.heatLayer === 'function' && window.adminHeatmapCoords.length > 0) {
            window.adminHeatLayer = L.heatLayer(window.adminHeatmapCoords, {
                radius: 28,
                blur: 18,
                maxZoom: 15,
                gradient: { 0.2: '#3B82F6', 0.5: '#F59E0B', 0.85: '#EF4444', 1.0: '#991B1B' }
            });
        }
        }

        window.adminHeatmapActive = false;
        window.toggleAdminHeatmap = function () {
            if (!adminRegionMap) {
                initAdminRegionMap();
            }
            if (!adminRegionMap) return;

            if (!window.adminHeatLayer && typeof L.heatLayer === 'function') {
                const coords = window.adminHeatmapCoords || [];
                window.adminHeatLayer = L.heatLayer(coords, {
                    radius: 28,
                    blur: 18,
                    maxZoom: 15,
                    gradient: { 0.2: '#3B82F6', 0.5: '#F59E0B', 0.85: '#EF4444', 1.0: '#991B1B' }
                });
            }
            if (!window.adminHeatLayer) return;

            window.adminHeatmapActive = !window.adminHeatmapActive;
            const btn = document.getElementById('adminHeatmapToggleBtn');
            const text = document.getElementById('adminHeatmapBtnText');
            if (window.adminHeatmapActive) {
                window.adminHeatLayer.addTo(adminRegionMap);
                if (btn) btn.className = 'px-2.5 py-1 rounded-lg text-[11px] font-bold border border-orange-300 bg-orange-50 text-orange-700 flex items-center gap-1 transition cursor-pointer shrink-0';
                if (text) text.textContent = 'Heatmap Aktif';
            } else {
                adminRegionMap.removeLayer(window.adminHeatLayer);
                if (btn) btn.className = 'px-2.5 py-1 rounded-lg text-[11px] font-bold border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#EFF6FF] text-[#0F172A] hover:text-[#2563EB] flex items-center gap-1 transition cursor-pointer shrink-0';
                if (text) text.textContent = 'Heatmap';
            }
        };

        // Fungsi Penentuan Titik Koordinat (Bisa klik 1x maupun klik 2x)
        function handleSetCoordinate(latlng) {
            if (!currentPickingState) return;

            const lat = latlng.lat;
            const lon = latlng.lng;
            currentPickingState.lat = lat;
            currentPickingState.lon = lon;

            // Update display coords & enable save button
            const coordsDisplay = document.getElementById('pickingCoordsDisplay');
            if (coordsDisplay) {
                coordsDisplay.textContent = `Lat: ${lat.toFixed(5)}, Lon: ${lon.toFixed(5)}`;
            }
            const saveBtn = document.getElementById('savePickedBtn');
            if (saveBtn) {
                saveBtn.removeAttribute('disabled');
            }

            // Create or move picking marker
            if (!pickingMarker) {
                const pickIcon = L.divIcon({
                    className: 'custom-pick-marker',
                    html: `
                        <div style="
                            width: 34px; height: 34px; 
                            background: #0284C7; 
                            border: 3px solid #FFFFFF; 
                            border-radius: 999px; 
                            box-shadow: 0 0 0 6px rgba(2,132,199,0.35); 
                            display: flex; align-items: center; justify-content: center;
                            color: white; animation: pulse 1s infinite alternate;
                        ">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </div>
                    `,
                    iconSize: [34, 34],
                    iconAnchor: [17, 17],
                    popupAnchor: [0, -18]
                });
                pickingMarker = L.marker([lat, lon], { icon: pickIcon }).addTo(adminRegionMap);
            } else {
                pickingMarker.setLatLng([lat, lon]);
            }

            pickingMarker.bindPopup(`
                <div style="font-family: 'Outfit', 'Inter', sans-serif; min-width: 170px;">
                    <strong style="font-size:12px; color:#0284C7; display:block;">Titik Baru: ${currentPickingState.name}</strong>
                    <span style="font-size:11px; color:#475569; display:block;">Lat: ${lat.toFixed(5)}, Lon: ${lon.toFixed(5)}</span>
                    <span style="font-size:10px; color:#10B981; display:block; font-weight:bold; margin-top:3px;">Klik tombol "Simpan Titik" di atas untuk menyimpan.</span>
                </div>
            `).openPopup();
        }

        // Listener Klik 1x pada Peta (Saat Mode Penentuan Titik Aktif)
        adminRegionMap.on('click', function(e) {
            if (currentPickingState) {
                handleSetCoordinate(e.latlng);
            }
        });

        // Listener Klik 2x (Double-Click) pada Peta (Sesuai Permintaan: klik 1x geser peta, klik 2x tentukan titik)
        adminRegionMap.on('dblclick', function(e) {
            if (currentPickingState) {
                handleSetCoordinate(e.latlng);
            }
        });
    }

    // Scroll & Fokus ke Peta saat tombol Fokus Peta diklik (Sama persis seperti halaman bupati)
    function focusDistrictOnAdminMap(lat, lon, districtName) {
        const mapCard = document.getElementById('adminRegionMapCard');
        if (mapCard) {
            mapCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (!adminRegionMap) {
            initAdminRegionMap();
        }
        setTimeout(() => {
            if (adminRegionMap) {
                adminRegionMap.flyTo([lat, lon], 12.5, { duration: 1.2 });
                L.popup()
                    .setLatLng([lat, lon])
                    .setContent(`
                        <div style="font-family: 'Outfit', 'Inter', sans-serif;">
                            <div style="display:flex; align-items:center; gap:6px; margin-bottom:3px;">
                                <span style="width:8px; height:8px; border-radius:999px; background:#2563EB; display:inline-block;"></span>
                                <span style="font-size:12px; font-weight:800; color:#0F172A;">${districtName}</span>
                            </div>
                            <span style="font-size:11px; color:#64748B; display:block;">Pusat Wilayah Administratif Kabupaten</span>
                        </div>
                    `)
                    .openOn(adminRegionMap);
            }
        }, 200);
    }

    // CMS Start Picking Coordinate
    function startPickingCoordinate(id, districtName, currentLat, currentLon) {
        const mapCard = document.getElementById('adminRegionMapCard');
        if (mapCard) {
            mapCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (!adminRegionMap) {
            initAdminRegionMap();
        }

        currentPickingState = {
            id: id,
            name: districtName,
            lat: null,
            lon: null
        };

        const mapElement = document.getElementById('adminRegionMap');
        if (mapElement) {
            mapElement.style.cursor = 'crosshair';
        }

        const banner = document.getElementById('pickingBanner');
        const titleEl = document.getElementById('pickingDistrictTitle');
        const coordsDisplay = document.getElementById('pickingCoordsDisplay');
        const saveBtn = document.getElementById('savePickedBtn');

        if (banner) banner.classList.remove('hidden');
        if (titleEl) titleEl.textContent = districtName;
        if (coordsDisplay) coordsDisplay.textContent = currentLat && currentLon ? `Posisi saat ini: ${Number(currentLat).toFixed(4)}, ${Number(currentLon).toFixed(4)} (Klik 2x di posisi baru)` : 'Klik atau klik 2x pada peta...';
        if (saveBtn) {
            saveBtn.setAttribute('disabled', 'true');
            saveBtn.innerHTML = '<i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Titik</span>';
        }
        if (window.lucide) lucide.createIcons();

        setTimeout(() => {
            if (adminRegionMap && currentLat && currentLon) {
                adminRegionMap.flyTo([currentLat, currentLon], 12.5, { duration: 1.0 });
            }
        }, 150);
    }

    // CMS Save Picked Coordinate
    function savePickedCoordinate() {
        if (!currentPickingState || !currentPickingState.lat || !currentPickingState.lon) {
            showAdminNotice('Pilih Titik di Peta', 'Silakan klik atau klik 2 kali salah satu lokasi di dalam peta terlebih dahulu untuk meletakkan titik koordinat baru.', 'warning');
            return;
        }

        const saveBtn = document.getElementById('savePickedBtn');
        if (saveBtn) {
            saveBtn.setAttribute('disabled', 'true');
            saveBtn.innerHTML = '<span>Menyimpan...</span>';
        }

        fetch(`{{ url('/admin/regions') }}/${currentPickingState.id}/update-coordinates`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                latitude: currentPickingState.lat,
                longitude: currentPickingState.lon
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const targetId = currentPickingState.id;
                const newLat = currentPickingState.lat;
                const newLon = currentPickingState.lon;

                // Update display on card
                const coordSpan = document.getElementById(`coordsDisplay-${targetId}`);
                if (coordSpan) {
                    coordSpan.textContent = `${newLat.toFixed(4)}, ${newLon.toFixed(4)}`;
                }

                // Update marker on map
                if (districtMarkers[targetId]) {
                    districtMarkers[targetId].setLatLng([newLat, newLon]);
                    districtMarkers[targetId].openPopup();
                }

                showAdminNotice('Titik Koordinat Disimpan', data.message || 'Titik koordinat kecamatan berhasil diperbarui.', 'success');
                cancelPickingCoordinate();
            } else {
                showAdminNotice('Gagal Menyimpan', data.message || 'Terjadi kesalahan saat menyimpan koordinat.', 'error');
                if (saveBtn) {
                    saveBtn.removeAttribute('disabled');
                    saveBtn.innerHTML = '<i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Titik</span>';
                    if (window.lucide) lucide.createIcons();
                }
            }
        })
        .catch(err => {
            console.error('Error saving coordinates:', err);
            showAdminNotice('Koneksi Terputus', 'Gagal menghubungi server untuk menyimpan koordinat. Silakan periksa koneksi internet Anda.', 'error');
            if (saveBtn) {
                saveBtn.removeAttribute('disabled');
                saveBtn.innerHTML = '<i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Titik</span>';
                if (window.lucide) lucide.createIcons();
            }
        });
    }

    // Modal Notifikasi Kustom Modern (Pengganti alert bawaan browser)
    function showAdminNotice(title, message, type = 'success') {
        const modal = document.getElementById('adminNoticeModal');
        const card = document.getElementById('adminNoticeCard');
        const titleEl = document.getElementById('adminNoticeTitle');
        const msgEl = document.getElementById('adminNoticeMessage');
        const iconBox = document.getElementById('adminNoticeIconBox');
        const icon = document.getElementById('adminNoticeIcon');

        if (!modal) {
            alert(message);
            return;
        }

        titleEl.textContent = title;
        msgEl.textContent = message;

        if (type === 'success') {
            iconBox.className = 'w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 mx-auto flex items-center justify-center shadow-xs';
            icon.setAttribute('data-lucide', 'check-circle-2');
        } else if (type === 'warning') {
            iconBox.className = 'w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 border border-amber-100 mx-auto flex items-center justify-center shadow-xs';
            icon.setAttribute('data-lucide', 'alert-triangle');
        } else {
            iconBox.className = 'w-14 h-14 rounded-2xl bg-red-50 text-red-600 border border-red-100 mx-auto flex items-center justify-center shadow-xs';
            icon.setAttribute('data-lucide', 'alert-circle');
        }

        if (window.lucide) lucide.createIcons();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            card.classList.remove('scale-95', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeAdminNoticeModal() {
        const modal = document.getElementById('adminNoticeModal');
        const card = document.getElementById('adminNoticeCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // Modal Edit User (Super Admin)
    function openEditUserModalFromBtn(btn) {
        if (!btn) return;
        const user = {
            id: btn.getAttribute('data-id'),
            name: btn.getAttribute('data-name'),
            email: btn.getAttribute('data-email'),
            phone: btn.getAttribute('data-phone'),
            role: btn.getAttribute('data-role')
        };
        openEditUserModal(user);
    }

    function openEditUserModal(userOrId, name, email, phone, role) {
        const user = (typeof userOrId === 'object' && userOrId !== null)
            ? userOrId
            : { id: userOrId, name: name, email: email, phone: phone, role: role };
        const modal = document.getElementById('editUserModal');
        const content = document.getElementById('editUserModalContent');
        const form = document.getElementById('editUserForm');

        document.getElementById('editUserId').value = user.id;
        document.getElementById('editUserName').value = user.name || '';
        document.getElementById('editUserEmail').value = user.email || '';
        document.getElementById('editUserPhone').value = user.phone || '';
        const sandiEdit = document.getElementById('editUserPassword');
        if (sandiEdit) sandiEdit.value = '';
        const wargaOpt = document.getElementById('editUserOptionWarga');
        if (wargaOpt) {
            if (user.role === 'WARGA') {
                wargaOpt.classList.remove('hidden');
            } else {
                wargaOpt.classList.add('hidden');
            }
        }
        const roleVal = user.role || 'PETUGAS';
        const bupatiOpt = document.getElementById('editUserOptionBupati');
        if (bupatiOpt) {
            const isBupatiUser = ['KEPALA_DAERAH', 'BUPATI'].includes(roleVal);
            bupatiOpt.disabled = {{ $hasBupati ? 'true' : 'false' }} && !isBupatiUser;
        }
        const adminOpt = document.getElementById('editUserOptionAdmin');
        if (adminOpt) {
            const isAdminUser = ['SUPERADMIN', 'ADMIN'].includes(roleVal);
            adminOpt.disabled = {{ $hasSuperAdmin ? 'true' : 'false' }} && !isAdminUser;
        }
        document.getElementById('editUserRole').value = (roleVal === 'SUPERADMIN') ? 'ADMIN' : (roleVal === 'BUPATI' ? 'KEPALA_DAERAH' : roleVal);

        form.action = '{{ url("/admin/users") }}/' + user.id;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);

        if (window.lucide) lucide.createIcons();
    }

    function closeEditUserModal() {
        const modal = document.getElementById('editUserModal');
        const content = document.getElementById('editUserModalContent');
        if (modal && content) {
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // Modal Nonaktifkan & Aktifkan Kembali Akun Pengguna
    let deactivateExpectedStatementValue = '';
    let deactivateRequiresLeaderPass = false;

    function openDeactivateUserModal(userId, userName, userEmail, userRole, isLeader) {
        const modal = document.getElementById('deactivateUserModal');
        const card = document.getElementById('deactivateUserCard');
        const form = document.getElementById('deactivateUserForm');
        const leaderWrap = document.getElementById('deactivateLeaderPasswordWrap');
        const adminPassInput = document.getElementById('deactivateAdminPasswordInput');
        const reasonInput = document.getElementById('deactivateReasonInput');
        const confirmInput = document.getElementById('deactivateConfirmInput');

        deactivateExpectedStatementValue = 'NONAKTIFKAN ' + userEmail;
        deactivateRequiresLeaderPass = !!isLeader;

        if (document.getElementById('deactivateUserNameTarget')) document.getElementById('deactivateUserNameTarget').innerText = userName;
        if (document.getElementById('deactivateUserEmailTarget')) document.getElementById('deactivateUserEmailTarget').innerText = userEmail;
        if (document.getElementById('deactivateUserRoleTarget')) document.getElementById('deactivateUserRoleTarget').innerText = userRole;
        if (document.getElementById('deactivateExpectedStatement')) document.getElementById('deactivateExpectedStatement').innerText = deactivateExpectedStatementValue;
        if (form) form.action = `{{ url('/admin/users') }}/${userId}/deactivate`;

        if (leaderWrap && adminPassInput) {
            if (deactivateRequiresLeaderPass) {
                leaderWrap.classList.remove('hidden');
                adminPassInput.setAttribute('required', 'required');
            } else {
                leaderWrap.classList.add('hidden');
                adminPassInput.removeAttribute('required');
            }
            adminPassInput.value = '';
        }
        if (reasonInput) reasonInput.value = '';
        if (confirmInput) confirmInput.value = '';
        validateDeactivateForm();

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function validateDeactivateForm() {
        const reason = (document.getElementById('deactivateReasonInput')?.value || '').trim();
        const confirm = (document.getElementById('deactivateConfirmInput')?.value || '').trim();
        const adminPass = (document.getElementById('deactivateAdminPasswordInput')?.value || '').trim();
        const btn = document.getElementById('deactivateSubmitBtn');
        const match = confirm.toLowerCase() === deactivateExpectedStatementValue.toLowerCase();
        const passOk = !deactivateRequiresLeaderPass || adminPass.length > 0;
        if (btn) {
            btn.disabled = !(reason.length >= 10 && match && passOk);
        }

        // Tombol yang terkunci tanpa penjelasan membuat pengguna mengira tidak bisa.
        const hint = document.getElementById('deactivateBlockedHint');
        if (hint) {
            const kurang = [];
            if (reason.length < 10) kurang.push(`alasan minimal 10 karakter (baru ${reason.length})`);
            if (!match) kurang.push('pernyataan konfirmasi belum sama persis');
            if (!passOk) kurang.push('kata sandi Super Admin wajib diisi');
            hint.textContent = kurang.length ? 'Belum bisa disimpan: ' + kurang.join(', ') + '.' : '';
        }
    }

    function closeDeactivateUserModal() {
        const modal = document.getElementById('deactivateUserModal');
        const card = document.getElementById('deactivateUserCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    function openReactivateUserModal(userId, userName, userEmail, userRole) {
        const modal = document.getElementById('reactivateUserModal');
        const card = document.getElementById('reactivateUserCard');
        const form = document.getElementById('reactivateUserForm');
        if (document.getElementById('reactivateUserNameTarget')) document.getElementById('reactivateUserNameTarget').innerText = userName;
        if (document.getElementById('reactivateUserEmailTarget')) document.getElementById('reactivateUserEmailTarget').innerText = userEmail;
        if (form) form.action = `{{ url('/admin/users') }}/${userId}/reactivate`;

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeReactivateUserModal() {
        const modal = document.getElementById('reactivateUserModal');
        const card = document.getElementById('reactivateUserCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // Modal Quick Action Reset Password ke default "password"
    function openQuickResetModal(userId, userName, userEmail, userRole) {
        const modal = document.getElementById('quickResetPasswordModal');
        const card  = document.getElementById('quickResetPasswordCard');
        const form  = document.getElementById('quickResetFormAction');
        
        if (document.getElementById('resetUserNameTarget')) {
            document.getElementById('resetUserNameTarget').innerText = userName;
        }
        if (document.getElementById('resetUserEmailTarget')) {
            document.getElementById('resetUserEmailTarget').innerText = userEmail;
        }
        if (form) {
            form.action = `/admin/users/${userId}/reset`;
        }

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeQuickResetModal() {
        const modal = document.getElementById('quickResetPasswordModal');
        const card  = document.getElementById('quickResetPasswordCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // CMS Cancel Picking Coordinate
    function cancelPickingCoordinate() {
        currentPickingState = null;
        const banner = document.getElementById('pickingBanner');
        if (banner) banner.classList.add('hidden');

        const mapElement = document.getElementById('adminRegionMap');
        if (mapElement) {
            mapElement.style.cursor = '';
        }

        if (pickingMarker && adminRegionMap) {
            adminRegionMap.removeLayer(pickingMarker);
            pickingMarker = null;
        }

        const saveBtn = document.getElementById('savePickedBtn');
        if (saveBtn) {
            saveBtn.innerHTML = '<i data-lucide="save" class="w-3.5 h-3.5"></i><span>Simpan Titik</span>';
            saveBtn.setAttribute('disabled', 'true');
            if (window.lucide) lucide.createIcons();
        }
    }

    function resetAdminRegionMapView() {
        if (adminRegionMap) {
            adminRegionMap.setView([-3.5262, 120.8407], 10);
        }
    }

    // Listener Keyboard Escape & Enter untuk tutup modal notifikasi
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Enter') {
            const modal = document.getElementById('adminNoticeModal');
            if (modal && !modal.classList.contains('hidden')) {
                closeAdminNoticeModal();
            }
        }
    });

    // Data Peta Pengaduan untuk Modal Super Admin
    const adminComplaintsMap = @json($complaintsDetailMap ?? []);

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

    function openAdminDetailModal(id) {
        const item = adminComplaintsMap[id];
        if (!item) return;

        document.getElementById('admModalCode').innerText = '#' + item.public_code;

        const typeBadge = document.getElementById('admModalTypeBadge');
        if (typeBadge) {
            typeBadge.className = 'font-medium text-[#49637A]';
            typeBadge.textContent = item.damage_type === 'major' ? 'Kerusakan Berat' : 'Kerusakan Titik';
        }

        const statusBadge = document.getElementById('admModalStatusBadge');
        const stUp = String(item.status || '').toUpperCase();
        let statusLabel = item.status;
        let statusClass = 'bg-[#49637A] text-white';

        if (stUp === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusClass = 'bg-[#DC2626] text-white';
        } else if (stUp === 'CANCELLED') {
            statusLabel = 'Dibatalkan';
            statusClass = 'bg-[#49637A] text-white';
        } else if (stUp === 'COMPLETED' || stUp === 'CLOSED') {
            statusLabel = 'Selesai';
            statusClass = 'bg-[#047857] text-white';
        } else if (stUp === 'WAITING_VERIFICATION') {
            statusLabel = 'Diproses';
            statusClass = 'bg-[#B45309] text-white';
        } else if (stUp === 'IN_PROGRESS') {
            statusLabel = 'Dikerjakan';
            statusClass = 'bg-[#B45309] text-white';
        } else if (stUp === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusClass = 'bg-[#3368A0] text-white';
        } else if (stUp === 'SUBMITTED' || stUp === 'VERIFIED') {
            statusLabel = 'Verifikasi';
            statusClass = 'bg-[#DC2626] text-white';
        } else if (stUp === 'REVISION_REQUIRED') {
            statusLabel = 'Perlu Revisi';
            statusClass = 'bg-[#B45309] text-white';
        }

        statusBadge.innerText = statusLabel;
        statusBadge.className = `shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold leading-none whitespace-nowrap ${statusClass}`;
        document.getElementById('admModalCategoryBadge').innerText = item.category_name || 'Infrastruktur';
        document.getElementById('admModalDate').innerText = item.created_at_full || item.created_at_formatted || '-';
        document.getElementById('admModalTitle').innerText = item.title || 'Laporan Pengaduan';
        document.getElementById('admModalCoords').innerText = (item.latitude && item.longitude) ? `${item.latitude}, ${item.longitude}` : 'Tidak tercatat';
        document.getElementById('admModalDescription').innerText = item.description || 'Tidak ada catatan tambahan.';

        // Ditangani oleh (Kartu Info Krem 1:1 Landing Page)
        const admHandledBy = document.getElementById('admModalHandledBy');
        if (admHandledBy) {
            if (item.team_name) admHandledBy.innerText = `${item.team_name}, Dinas PUPR`;
            else if (item.assignee_name || item.officer_name) admHandledBy.innerText = `${item.assignee_name || item.officer_name}, Dinas PUPR`;
            else admHandledBy.innerText = 'Menunggu Penugasan Regu, Dinas PUPR';
        }

        // Progres Penanganan Aduan 4-Tahap (1:1 Landing Page)
        (function updateAdmProgress(statusStr, shortDateStr) {
            const timeline = document.getElementById('admModalTimeline');
            if (!timeline) return;
            const s = String(statusStr || '').toUpperCase();
            let activeStep = 1;
            let isDone = false;
            if (s === 'DISPATCHED') activeStep = 2;
            else if (s === 'IN_PROGRESS' || s === 'WAITING_VERIFICATION' || s === 'REVISION_REQUIRED') activeStep = 3;
            else if (s === 'COMPLETED' || s === 'CLOSED') { activeStep = 4; isDone = true; }

            const fillEl = document.getElementById('admProgressFill');
            if (fillEl) {
                fillEl.style.width = ((activeStep - 1) / 3 * 100) + '%';
                fillEl.style.backgroundColor = isDone ? '#3368A0' : '#3368A0';
            }

            timeline.querySelectorAll('[data-step]').forEach(node => {
                const n = parseInt(node.getAttribute('data-step'), 10);
                const dot = node.querySelector('.step-dot');
                const lbl = node.querySelector('.step-label');
                const sub = node.querySelector('.step-sub');
                const conn = node.querySelector('[data-mobile-connector]');

                if (n === 1 && sub) {
                    sub.textContent = (shortDateStr || 'Tercatat').split(',')[0];
                }
                if (n <= activeStep) {
                    const isFinalDone = (n === 4 && isDone);
                    if (dot) dot.className = `step-dot w-3.5 h-3.5 rounded-full ${isFinalDone ? 'bg-[#047857]' : 'bg-[#3368A0]'} ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block`;
                    if (lbl) lbl.className = `step-label block text-[13px] sm:text-[12.5px] font-bold ${isFinalDone ? 'text-[#047857]' : 'text-[#183654]'} leading-tight`;
                } else {
                    if (dot) dot.className = 'step-dot w-3.5 h-3.5 rounded-full bg-[#C8DFDB] ring-[3px] ring-white transition-colors duration-300 shrink-0 mt-0.5 sm:mt-0 block';
                    if (lbl) lbl.className = 'step-label block text-[13px] sm:text-[12.5px] font-medium text-[#49637A] leading-tight';
                }
                if (conn) {
                    conn.style.backgroundColor = n < activeStep ? '#3368A0' : '#E6E2D8';
                }
            });
        })(item.status, item.created_at_full || item.created_at_formatted);

        // Estimasi teknis material disembunyikan sementara
        const admMatBox = document.getElementById('admModalMaterialBox');
        if (admMatBox) admMatBox.classList.add('hidden');

        // Uraian Wilayah Administrasi & Alamat Bersih (hapus segmen duplikat)
        const cleanAddress = (addr) => {
            if (!addr) return 'Alamat lokasi tidak tercatat';
            const seen = new Set();
            return String(addr).split(',').map(s => s.trim()).filter(p => {
                if (!p) return false;
                const key = p.toLowerCase();
                if (seen.has(key)) return false;
                seen.add(key);
                return true;
            }).join(', ');
        };
        const adm = parseAdministrativeAddress(item.address);
        const admRoadEl = document.getElementById('admModalRoad');
        const admVillageEl = document.getElementById('admModalVillage');
        const admDistrictEl = document.getElementById('admModalDistrict');
        const admRegencyEl = document.getElementById('admModalRegency');
        if (admRoadEl) admRoadEl.innerText = adm.road;
        if (admVillageEl) admVillageEl.innerText = adm.village;
        if (admDistrictEl) admDistrictEl.innerText = adm.district;
        if (admRegencyEl) admRegencyEl.innerText = adm.regency;

        const admAddressEl = document.getElementById('admModalAddress');
        if (admAddressEl) admAddressEl.innerText = cleanAddress(item.address);

        // Identitas Pelapor & Nomor Telepon
        const citizenNameEl = document.getElementById('admModalCitizenName');
        const citizenPhoneEl = document.getElementById('admModalCitizenPhone');
        const citizenName = item.citizen_name || item.reporter_name || 'Warga Terdaftar';
        const citizenPhone = item.citizen_phone || item.reporter_phone || '-';
        if (citizenNameEl) citizenNameEl.innerText = citizenName;
        if (citizenPhoneEl) {
            citizenPhoneEl.innerText = citizenPhone;
            if (citizenPhone && citizenPhone !== '-') {
                let cleanPhone = citizenPhone.replace(/[^0-9]/g, '');
                if (cleanPhone.startsWith('0')) cleanPhone = '62' + cleanPhone.slice(1);
                else if (cleanPhone.startsWith('8')) cleanPhone = '62' + cleanPhone;
                citizenPhoneEl.href = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent('Halo ' + citizenName + ', kami dari Dinas PUPR / Pemerintah Kabupaten terkait laporan pengaduan #' + (item.tracking_code || item.id));
                citizenPhoneEl.target = '_blank';
                citizenPhoneEl.title = 'Kirim Chat WhatsApp ke Warga';
            } else {
                citizenPhoneEl.removeAttribute('href');
            }
        }

        // Regu Penanganan Lapangan (Sesuai Permintaan: Menampilkan Regu, Ketua Regu, & Nomor HP)
        const officerCard = document.getElementById('admModalOfficerCard');
        const teamNameEl = document.getElementById('admModalTeamName');
        const officerDeptEl = document.getElementById('admModalOfficerDept');
        const teamLeaderEl = document.getElementById('admModalTeamLeader');
        const teamPhoneLink = document.getElementById('admModalTeamPhone');
        const teamPhoneText = document.getElementById('admModalTeamPhoneText');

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
                if (officerDeptEl) officerDeptEl.innerText = item.department_name || 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)';

                // Ketua Regu & Nomor Telepon
                const showOfficerIdentity = ['IN_PROGRESS', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);
                const leaderName = item.team_leader || item.officer_name || 'Pengawas Lapangan';
                const leaderPhone = item.team_leader_phone || item.officer_phone || '-';

                if (teamLeaderEl) {
                    teamLeaderEl.innerText = showOfficerIdentity ? leaderName : 'Menunggu Konfirmasi Regu';
                }

                if (teamPhoneLink && teamPhoneText) {
                    if (showOfficerIdentity && leaderPhone && leaderPhone !== '-') {
                        teamPhoneText.innerText = leaderPhone;
                        let cleanLeader = leaderPhone.replace(/[^0-9]/g, '');
                        if (cleanLeader.startsWith('0')) cleanLeader = '62' + cleanLeader.slice(1);
                        else if (cleanLeader.startsWith('8')) cleanLeader = '62' + cleanLeader;
                        teamPhoneLink.href = 'https://wa.me/' + cleanLeader + '?text=' + encodeURIComponent('Halo Tim Lapangan, konfirmasi penanganan tugas lapangan #' + (item.tracking_code || item.id));
                        teamPhoneLink.target = '_blank';
                        teamPhoneLink.title = 'Kirim Chat WhatsApp ke Regu Lapangan';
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
                const officerNameEl = document.getElementById('admModalOfficerName');
                if (officerNameEl) officerNameEl.innerText = leaderName;
                const officerPhoneEl = document.getElementById('admModalOfficerPhone');
                if (officerPhoneEl) officerPhoneEl.innerText = leaderPhone;

                const deadlineBox = document.getElementById('admModalDeadlineBox');
                if (deadlineBox) {
                    if (item.deadline) {
                        deadlineBox.classList.remove('hidden');
                        document.getElementById('admModalOfficerDeadline').innerText = item.deadline;
                    } else {
                        deadlineBox.classList.add('hidden');
                    }
                }
                const instructionRow = document.getElementById('admModalInstructionRow');
                if (instructionRow) {
                    if (item.instruction && item.instruction !== '-') {
                        instructionRow.classList.remove('hidden');
                        document.getElementById('admModalOfficerInstruction').innerText = item.instruction;
                    } else {
                        instructionRow.classList.add('hidden');
                    }
                }
            } else {
                officerCard.classList.add('hidden');
            }
        }

        // 1. Foto Kondisi Dilaporkan (Carousel Panah Kiri/Kanan jika > 1 foto — 1:1 Landing Page)
        const photoContainer = document.getElementById('admModalPhotoContainer');
        const photoImg = document.getElementById('admModalPhoto');
        const photoLabel = document.getElementById('admModalPhotoLabel');
        const cPrevBtn = document.getElementById('admPhotoPrevBtn');
        const cNextBtn = document.getElementById('admPhotoNextBtn');
        const cCounter = document.getElementById('admPhotoCounter');

        const citizenPhotos = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : []);

        window._admCitizenPhotos = citizenPhotos;
        window._admCitizenIdx = 0;

        window.stepAdmCitizenPhoto = function(delta) {
            const list = window._admCitizenPhotos || [];
            if (list.length <= 1) return;
            window._admCitizenIdx = (window._admCitizenIdx + delta + list.length) % list.length;
            const imgEl = document.getElementById('admModalPhoto');
            const cntEl = document.getElementById('admPhotoCounter');
            if (imgEl) imgEl.src = list[window._admCitizenIdx];
            if (cntEl) cntEl.textContent = `${window._admCitizenIdx + 1}/${list.length}`;
        };

        if (citizenPhotos.length > 0) {
            photoImg.src = citizenPhotos[0];
            photoContainer.classList.remove('hidden');
            if (photoLabel) photoLabel.innerText = 'Kondisi Dilaporkan';
            const showArrows = citizenPhotos.length > 1;
            if (cPrevBtn) { cPrevBtn.classList.toggle('hidden', !showArrows); cPrevBtn.classList.toggle('flex', showArrows); }
            if (cNextBtn) { cNextBtn.classList.toggle('hidden', !showArrows); cNextBtn.classList.toggle('flex', showArrows); }
            if (cCounter) { cCounter.classList.toggle('hidden', !showArrows); cCounter.textContent = `1/${citizenPhotos.length}`; }
        } else {
            photoContainer.classList.add('hidden');
        }

        // Ruas Panjang Box
        const majorBox = document.getElementById('admModalMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major' || item.road_length) {
                majorBox.classList.remove('hidden');
                document.getElementById('admModalRoadLength').innerText = item.road_length || '≥ 500 Meter';
                document.getElementById('admModalRoadCondition').innerText = item.road_condition || 'Jalan Tanah / Rusak';
                document.getElementById('admModalStartCoords').innerText = `${item.latitude}, ${item.longitude}`;
                document.getElementById('admModalEndCoords').innerText = (item.end_latitude && item.end_longitude) ? `${item.end_latitude}, ${item.end_longitude}` : 'Tidak ditentukan';
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // 2. Foto Hasil Perbaikan (Carousel Panah Kiri/Kanan jika > 1 foto — 1:1 Landing Page)
        const compContainer = document.getElementById('admModalCompletionPhotoContainer');
        const compImg = document.getElementById('admModalCompletionPhoto');
        const compPlaceholder = document.getElementById('admModalCompletionPlaceholder');
        const oPrevBtn = document.getElementById('admOfficerPhotoPrevBtn');
        const oNextBtn = document.getElementById('admOfficerPhotoNextBtn');
        const oCounter = document.getElementById('admOfficerPhotoCounter');

        const officerPhotos = (item.officer_photos && item.officer_photos.length > 0)
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : (item.photo_after_url ? [item.photo_after_url] : []));

        window._admOfficerPhotos = officerPhotos;
        window._admOfficerIdx = Math.max(0, officerPhotos.length - 1);

        window.stepAdmOfficerPhoto = function(delta) {
            const list = window._admOfficerPhotos || [];
            if (list.length <= 1) return;
            window._admOfficerIdx = (window._admOfficerIdx + delta + list.length) % list.length;
            const imgEl = document.getElementById('admModalCompletionPhoto');
            const cntEl = document.getElementById('admOfficerPhotoCounter');
            if (imgEl) imgEl.src = list[window._admOfficerIdx];
            if (cntEl) cntEl.textContent = `${window._admOfficerIdx + 1}/${list.length}`;
        };

        const admBox = document.getElementById('admModalCompletionBox');
        const admPill = document.getElementById('admModalCompletionPill');

        if (compContainer) compContainer.classList.remove('hidden');
        if (admBox) admBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group';

        if (officerPhotos.length > 0) {
            compImg.src = officerPhotos[window._admOfficerIdx];
            compImg.classList.remove('hidden');
            if (compPlaceholder) compPlaceholder.classList.add('hidden');
            if (admPill) {
                admPill.classList.remove('hidden');
                admPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                admPill.innerHTML = '<span>&#10003;</span><span id="admModalCompletionPhotoLabel">Hasil Perbaikan</span>';
            }
            const showOArrows = officerPhotos.length > 1;
            if (oPrevBtn) { oPrevBtn.classList.toggle('hidden', !showOArrows); oPrevBtn.classList.toggle('flex', showOArrows); }
            if (oNextBtn) { oNextBtn.classList.toggle('hidden', !showOArrows); oNextBtn.classList.toggle('flex', showOArrows); }
            if (oCounter) { oCounter.classList.toggle('hidden', !showOArrows); oCounter.textContent = `${window._admOfficerIdx + 1}/${officerPhotos.length}`; }
        } else {
            compImg.classList.add('hidden');
            if (oPrevBtn) { oPrevBtn.classList.add('hidden'); oPrevBtn.classList.remove('flex'); }
            if (oNextBtn) { oNextBtn.classList.add('hidden'); oNextBtn.classList.remove('flex'); }
            if (oCounter) oCounter.classList.add('hidden');
            if (compPlaceholder) compPlaceholder.classList.remove('hidden');

            const statusUpper = String(item.status || '').toUpperCase();
            if (statusUpper === 'CANCELLED') {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    compPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#49637A]"></i><span class="text-xs font-bold text-[#183654]">Laporan Dibatalkan</span>';
                }
                if (admPill) admPill.classList.add('hidden');
            } else if (statusUpper === 'REJECTED') {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#FEF2F2] text-[#DC2626]';
                    compPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#DC2626]"></i><span class="text-xs font-bold text-[#DC2626]">Laporan Ditolak</span>';
                }
                if (admPill) admPill.classList.add('hidden');
            } else {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    compPlaceholder.innerHTML = '<i data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i><span class="text-xs font-bold text-[#183654]">Menunggu Dokumentasi Perbaikan</span><span class="text-[11px] text-[#49637A] mt-0.5">Foto tampil setelah Personil Lapangan selesai</span>';
                }
                if (admPill) admPill.classList.add('hidden');
            }
        }
        if (window.lucide) window.lucide.createIcons();

        const modal = document.getElementById('adminComplaintDetailModal');
        const scrollBox = modal.querySelector('.overflow-y-auto');
        if (scrollBox) scrollBox.scrollTop = 0;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        if (window.lucide) {
            lucide.createIcons({ root: modal });
        }
    }

    function closeAdminDetailModal() {
        const modal = document.getElementById('adminComplaintDetailModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // Tutup modal admin jika klik luar dialog
    window.addEventListener('click', function(e) {
        const modal = document.getElementById('adminComplaintDetailModal');
        if (e.target === modal) {
            closeAdminDetailModal();
        }
    });

    // Modal Tim / Regu Lapangan
    function formatAutoTeamName(rawInput, numStr, coverageArea) {
        const clean = (rawInput || '').trim();
        if (!clean) return '';
        const loc = (coverageArea || 'Semua Wilayah').replace(/^Kecamatan\s+/i, '').trim();
        if (/^Regu\s+.+\s+\d{2}\s*-\s*.+$/i.test(clean)) {
            return clean.replace(/\s*-\s*.+$/, ' - ' + loc);
        }
        const stripped = clean.replace(/^Regu\s+/i, '').replace(/\s+\d{2}$/, '').trim();
        const titled = stripped.replace(/\b\w/g, c => c.toUpperCase());
        return `Regu ${titled} ${numStr} - ${loc}`;
    }

    function updateCreateTeamPreview(numStr) {
        const inp = document.getElementById('createTeamNameInput');
        const cov = document.getElementById('createTeamCoverageSelect');
        const preview = document.getElementById('createTeamNamePreview');
        if (!preview || !cov) return;
        const val = inp && inp.value.trim() ? inp.value.trim() : 'Combat';
        preview.textContent = formatAutoTeamName(val, numStr, cov.value);
    }

    function openCreateTeamModal() {
        const modal = document.getElementById('createTeamModal');
        const card = document.getElementById('createTeamCard');
        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
            if (window.lucide) lucide.createIcons({ root: modal });
        }
    }

    function closeCreateTeamModal() {
        const modal = document.getElementById('createTeamModal');
        const card = document.getElementById('createTeamCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    function getEditTeamNumStr() {
        const codeVal = document.getElementById('editTeamCode')?.value || '';
        const m = codeVal.match(/(\d+)$/);
        return m ? m[1].padStart(2, '0') : '01';
    }

    function updateEditTeamPreview() {
        const inp = document.getElementById('editTeamName');
        const cov = document.getElementById('editTeamCoverageArea');
        const preview = document.getElementById('editTeamNamePreview');
        if (!preview || !cov) return;
        const val = inp && inp.value.trim() ? inp.value.trim() : 'Aspal';
        preview.textContent = formatAutoTeamName(val, getEditTeamNumStr(), cov.value);
    }

    function openEditTeamModal(team) {
        const modal = document.getElementById('editTeamModal');
        const card = document.getElementById('editTeamCard');
        const form = document.getElementById('editTeamForm');

        // Ekstrak nama dasar jika sudah berformat "Regu <Nama> <NN> - <Wilayah>"
        let baseName = team.name || '';
        const matchBase = baseName.match(/^Regu\s+(.+?)\s+\d{2}\s*-\s*.+$/i);
        if (matchBase) {
            baseName = matchBase[1].trim();
        }
        document.getElementById('editTeamName').value = baseName;
        document.getElementById('editTeamCode').value = team.code || '';

        // Select matching district in dropdown or fallback
        const covAreaSelect = document.getElementById('editTeamCoverageArea');
        if (covAreaSelect) {
            let matched = false;
            for (let i = 0; i < covAreaSelect.options.length; i++) {
                if (covAreaSelect.options[i].value === team.coverage_area) {
                    covAreaSelect.selectedIndex = i;
                    matched = true;
                    break;
                }
            }
            if (!matched) {
                if (team.coverage_area && team.coverage_area.trim() !== '') {
                    let opt = document.createElement('option');
                    opt.value = team.coverage_area;
                    opt.textContent = team.coverage_area;
                    opt.selected = true;
                    covAreaSelect.appendChild(opt);
                } else {
                    covAreaSelect.value = 'Semua Wilayah';
                }
            }
        }
        updateEditTeamPreview();

        // Leader select: retain current team leader if already assigned
        const leaderSelect = document.getElementById('editTeamLeaderId');
        if (leaderSelect) {
            const oldCustomOpt = leaderSelect.querySelector('option[data-current-leader="true"]');
            if (oldCustomOpt) oldCustomOpt.remove();

            if (team.leader_id && team.leader_name) {
                const exists = Array.from(leaderSelect.options).some(opt => opt.value == team.leader_id);
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = team.leader_id;
                    opt.textContent = team.leader_name + (team.leader_phone ? ' (' + team.leader_phone + ')' : '') + ' (Ketua Saat Ini)';
                    opt.setAttribute('data-current-leader', 'true');
                    leaderSelect.appendChild(opt);
                }
            }
            leaderSelect.value = team.leader_id || '';
        }

        form.action = '{{ url("/admin/teams") }}/' + team.id;

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeEditTeamModal() {
        const modal = document.getElementById('editTeamModal');
        const card = document.getElementById('editTeamCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    // -------------------------------------------------------------
    // MODAL HAPUS REGU, KELUARKAN PERSONIL & KONFIRMASI MODE TUGAS
    // -------------------------------------------------------------
    function openDeleteTeamModal(team) {
        const modal = document.getElementById('deleteTeamModal');
        const card = document.getElementById('deleteTeamCard');
        const form = document.getElementById('deleteTeamForm');

        if (form) form.action = '{{ url("/admin/teams") }}/' + team.id;
        const codeEl = document.getElementById('deleteTeamCodeBadge');
        if (codeEl) codeEl.textContent = team.code || 'REGU';
        const nameEl = document.getElementById('deleteTeamNameText');
        if (nameEl) nameEl.textContent = team.name || 'Nama Regu';
        const districtEl = document.getElementById('deleteTeamDistrictText');
        if (districtEl) districtEl.textContent = 'Wilayah: ' + (team.district || 'Semua Wilayah');
        const countEl = document.getElementById('deleteTeamMemberCountBadge');
        if (countEl) countEl.textContent = (team.memberCount || 0) + ' Personil Terdaftar';

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeDeleteTeamModal() {
        const modal = document.getElementById('deleteTeamModal');
        const card = document.getElementById('deleteTeamCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    function openRemoveMemberModal(data) {
        const modal = document.getElementById('removeMemberModal');
        const card = document.getElementById('removeMemberCard');
        const form = document.getElementById('removeMemberForm');

        if (form) form.action = '{{ url("/admin/teams") }}/' + data.teamId + '/members/' + data.memberId;
        const nameEl = document.getElementById('removeMemberNameText');
        if (nameEl) nameEl.textContent = data.memberName || 'Petugas';
        const teamEl = document.getElementById('removeMemberTeamNameText');
        if (teamEl) teamEl.textContent = data.teamName || 'Regu Terkait';

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeRemoveMemberModal() {
        const modal = document.getElementById('removeMemberModal');
        const card = document.getElementById('removeMemberCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    let isDispatchModeConfirmed = false;
    function handleDispatchModeSubmit(event) {
        if (isDispatchModeConfirmed) return true;
        event.preventDefault();

        const form = document.getElementById('dispatchModeForm');
        const selectedRadio = form ? form.querySelector('input[name="dispatch_mode"]:checked') : null;
        const mode = selectedRadio ? selectedRadio.value : 'HYBRID';

        openDispatchModeModal(mode);
        return false;
    }

    function openDispatchModeModal(mode) {
        const modal = document.getElementById('confirmDispatchModeModal');
        const card = document.getElementById('confirmDispatchModeCard');
        const titleEl = document.getElementById('modeModalTitle');
        const badgeEl = document.getElementById('modeModalBadge');
        const descEl = document.getElementById('modeModalDesc');

        if (mode === 'OPERATOR_ONLY') {
            if (titleEl) titleEl.textContent = 'Mode 1: Khusus Operator (Komando Terpusat)';
            if (badgeEl) badgeEl.textContent = 'KOMANDO TERPUSAT';
            if (descEl) descEl.innerHTML = 'Setiap laporan yang valid <strong>wajib ditunjuk regunya</strong> secara manual oleh Operator dinas sebelum regu bisa memulai pengerjaan fisik di lapangan.';
        } else if (mode === 'SELF_CLAIM_ONLY') {
            if (titleEl) titleEl.textContent = 'Mode 3: Klaim Bebas Mandiri (Self-Service)';
            if (badgeEl) badgeEl.textContent = 'KLAIM MANDIRI';
            if (descEl) descEl.innerHTML = 'Laporan yang terverifikasi langsung masuk ke daftar antrean terbuka. Regu lapangan berhak mengambil tugas secara mandiri sesuai kesiapan alat dan lokasi.';
        } else {
            if (titleEl) titleEl.textContent = 'Mode 2: Hybrid (Kombinasi Rekomendasi)';
            if (badgeEl) badgeEl.textContent = 'DIREKOMENDASIKAN';
            if (descEl) descEl.innerHTML = 'Operator dapat menugaskan langsung ke regu tertentu <strong>ATAU</strong> membiarkan terbuka agar bisa diklaim mandiri oleh regu lapangan yang siap.';
        }

        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        }
        if (window.lucide) lucide.createIcons();
    }

    function closeDispatchModeModal() {
        const modal = document.getElementById('confirmDispatchModeModal');
        const card = document.getElementById('confirmDispatchModeCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }

    function confirmAndSubmitDispatchMode() {
        isDispatchModeConfirmed = true;
        const form = document.getElementById('dispatchModeForm');
        if (form) form.submit();
    }

    document.addEventListener('DOMContentLoaded', () => {
        if ('{{ $activeTab }}' === 'regions-gis') {
            setTimeout(initAdminRegionMap, 200);
        } else if ('{{ $activeTab }}' === 'reporting') {
            setTimeout(initExecutiveMonitoringCharts, 200);
        }
    });
</script>

@include('partials.executive_monitoring_reporting_js')
@include('partials.roads_layer_js')
@endsection
