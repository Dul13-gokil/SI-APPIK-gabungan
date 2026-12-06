<!DOCTYPE html>
<html lang="id" class="bg-[#F8FAFC] scroll-smooth overscroll-y-none">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal resmi pengaduan dan pemantauan infrastruktur jalan, jembatan, dan fasilitas umum Kabupaten (Dinas PUPR).">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SI-APPIK')</title>
    @if(request()->routeIs('home'))
        <link rel="preload" as="image" href="{{ asset('images/hero/hero-1.webp') }}" fetchpriority="high">
    @endif
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pin.png') }}?v=6">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-pin.png') }}?v=6">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-pin.png') }}?v=6">

    <!-- Google Fonts: Inter & Outfit + Preconnect CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Precompiled Vite CSS jika tersedia, fallback ke CDN) -->
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', 'sans-serif'],
                            outfit: ['Outfit', 'sans-serif'],
                        },
                        colors: {
                            primary: '#2563EB',
                            primaryLight: '#3B82F6',
                            primaryDark: '#1D4ED8',
                            secondary: '#0D9488',
                            accent: '#F59E0B',
                            textPrimary: '#0F172A',
                            textSecondary: '#64748B',
                            borderSlate: '#E2E8F0',
                            bgSlate: '#F8FAFC',
                        }
                    }
                }
            }
        </script>
    @endif

    <!-- Lucide Icons CDN (Non-blocking) -->
    <script defer src="https://unpkg.com/lucide@latest"></script>

    @if(!request()->routeIs('login'))
        <!-- Leaflet GIS Map CSS (Non-blocking) & JS (Defer) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" media="print" onload="this.media='all'" />
        <noscript><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" /></noscript>
        <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script defer src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    @endif

    <style>
        body {
            background-color: #F8FAFC;
            color: #0F172A;
            font-family: 'Inter', sans-serif;
        }
        .card-white {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
            transition: all 0.15s ease-in-out;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        /* Custom map popup matching official government civic clarity */
        .leaflet-popup-content-wrapper {
            border-radius: 12px !important;
            padding: 0 !important;
            background: #FFFFFF !important;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12) !important;
            border: 1px solid #E2E8F0 !important;
            overflow: hidden !important;
        }
        .leaflet-popup-content {
            margin: 0 !important;
            line-height: 1.4 !important;
            background: #FFFFFF !important;
            padding: 0 !important;
            width: 280px !important;
            box-sizing: border-box !important;
        }
        .leaflet-popup-tip-container {
            margin-top: -1px !important;
        }
        .leaflet-popup-tip {
            background: #FFFFFF !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.1) !important;
        }
        .leaflet-container a.leaflet-popup-close-button {
            top: 8px !important;
            right: 8px !important;
            width: 28px !important;
            height: 28px !important;
            background: #FFFFFF !important;
            border-radius: 9999px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.15) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: #0F172A !important;
            font: bold 14px/28px Arial, sans-serif !important;
            z-index: 30 !important;
            border: 1px solid #E2E8F0 !important;
            padding: 0 !important;
        }
        .leaflet-container a.leaflet-popup-close-button:hover {
            background: #FFFFFF !important;
            color: #EF4444 !important;
        }
        @if(request()->is('/') || request()->routeIs('home'))
        .leaflet-popup-content-wrapper {
            border-radius: 10px !important;
            border: none !important;
            box-shadow: 0 12px 30px rgba(24, 54, 84, 0.18) !important;
        }
        .leaflet-bar {
            border-radius: 8px !important;
            overflow: hidden !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(24, 54, 84, 0.16) !important;
        }
        .leaflet-bar a {
            border-radius: 0px !important;
            border-color: #E6E2D8 !important;
            color: #183654 !important;
            transition: background-color 0.2s ease, color 0.2s ease !important;
        }
        .leaflet-bar a:hover {
            background-color: #F2EFE7 !important;
            color: #3368A0 !important;
        }
        @endif
        .smooth-ease {
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
        }
        a, button {
            -webkit-tap-highlight-color: transparent;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
        /* Layer control (Jalan Nasional / Provinsi / Kabupaten) seragam desain dashboard */
        .leaflet-control-layers {
            border-radius: 12px !important;
            border: 1px solid #E2E8F0 !important;
            background: rgba(255, 255, 255, 0.96) !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08) !important;
            padding: 8px 12px !important;
            font-family: 'Inter', sans-serif !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            color: #334155 !important;
        }
        .leaflet-control-layers-overlays label {
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
            margin-bottom: 4px !important;
            cursor: pointer !important;
        }
        .leaflet-control-layers-overlays label:last-child {
            margin-bottom: 0 !important;
        }
        .leaflet-control-layers-overlays input[type="checkbox"] {
            accent-color: #2563EB !important;
            width: 14px !important;
            height: 14px !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            margin: 0 !important;
        }
    </style>
    <style>
        .siappik-clean-popup .leaflet-popup-content-wrapper {
            padding: 0 !important;
            border-radius: 10px !important;
            overflow: hidden !important;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.16) !important;
        }
        .siappik-clean-popup .leaflet-popup-content {
            margin: 0 !important;
            width: 300px !important;
        }
        /* Custom Branded Scrollbar — Deep Navy Sidebar & Warm Cream Page (Zero Default OS Gray Bar) */
        .sidebar-navy-scroll {
            scrollbar-width: thin;
            scrollbar-color: #2B4D6F #183654;
        }
        .sidebar-navy-scroll::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-track {
            background: #183654;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-thumb {
            background-color: #2B4D6F;
            border-radius: 9999px;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #3368A0;
        }
        html::-webkit-scrollbar, body::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        html::-webkit-scrollbar-track, body::-webkit-scrollbar-track {
            background: #F2EFE7;
        }
        html::-webkit-scrollbar-thumb, body::-webkit-scrollbar-thumb {
            background-color: #C8C0B4;
            border-radius: 9999px;
            border: 2px solid #F2EFE7;
        }
        html::-webkit-scrollbar-thumb:hover, body::-webkit-scrollbar-thumb:hover {
            background-color: #3368A0;
        }
        /* Unified FigCraft Dropdown Caret (▾) */
        select.egov-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6' fill='none'%3E%3Cpath d='M1 1L5 5L9 1H1Z' fill='%23183654'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 13px center;
            background-size: 9px 6px;
            padding-right: 34px !important;
        }
        /* Desktop Collapsible Sidebar: Collapsed = Icons Only, Expanded = Clean Text Only (No Icons) */
        @media (min-width: 1024px) {
            #mainSidebar.sidebar-collapsed {
                width: 78px !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-brand-row {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }
            #mainSidebar.sidebar-collapsed .sidebar-brand-text,
            #mainSidebar.sidebar-collapsed .sidebar-section-heading,
            #mainSidebar.sidebar-collapsed .sidebar-role-trigger,
            #mainSidebar.sidebar-collapsed .sidebar-item-label,
            #mainSidebar.sidebar-collapsed .sidebar-item-badge,
            #mainSidebar.sidebar-collapsed .sidebar-active-bar,
            #mainSidebar.sidebar-collapsed .sidebar-profile-meta {
                display: none !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-nav-wrap {
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-brand-wrap {
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-subitem {
                justify-content: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
                width: 44px;
                height: 42px;
                margin-left: auto;
                margin-right: auto;
            }
            #mainSidebar.sidebar-collapsed .sidebar-item-inner {
                justify-content: center;
                gap: 0;
            }
            #mainSidebar.sidebar-collapsed .sidebar-collapsed-icon {
                display: inline-block !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-profile-wrap {
                padding: 12px !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-profile-card {
                justify-content: center;
                padding: 8px !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[#F2EFE7] antialiased overflow-x-clip overscroll-y-none">

@php
    // Cek apakah halaman ini adalah halaman publik (Landing / Login)
    $isPublicPage = request()->is('/') || request()->routeIs('home') || request()->routeIs('login');
    $isLoggedIn = auth()->check();
    // Sidebar hanya muncul jika pengguna SUDAH LOGIN dan BUKAN di halaman login
    $showSidebar = $isLoggedIn && !request()->routeIs('login');
@endphp

@if($showSidebar)
    <!-- Panel Internal (Sidebar) -->
    <div class="min-h-full flex flex-col lg:flex-row">
        <!-- Backdrop for Mobile Sidebar -->
        <div id="sidebarBackdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden transition-opacity"></div>

        <!-- Left Sidebar Navigation (SI-APPIK E-Gov Blue & Cream — Deep Navy #183654, Collapsible Icon Rail) -->
        <aside id="mainSidebar" class="fixed lg:sticky top-0 inset-y-0 left-0 z-50 w-[264px] lg:h-screen bg-[#183654] border-r border-[#2B4D6F] flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-[transform,width] duration-200 ease-in-out shrink-0 text-white">
            <div class="flex-1 min-h-0 flex flex-col">
                <!-- Brand Top (Inset Divider 1:1 FigCraft + Collapse Toggle Top-Right) -->
                <div class="sidebar-brand-wrap px-5 pt-5 pb-4 shrink-0">
                    <div class="sidebar-brand-row flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-[38px] h-[38px] rounded-[8px] bg-white flex items-center justify-center p-1.5 shrink-0">
                                <img src="{{ asset('images/logo-pin.png') }}" class="w-full h-full object-contain" alt="Logo SI-APPIK">
                            </div>
                            <div class="sidebar-brand-text leading-none min-w-0">
                                <a href="{{ url('/') }}" class="font-outfit font-bold text-[18px] block hover:opacity-90 transition text-white tracking-tight">
                                    SI-APPIK
                                </a>
                                <span class="text-[10px] text-[#C8DFDB] font-medium uppercase tracking-wider block mt-1 truncate">Kabupaten &bull; PUPR</span>
                            </div>
                        </div>
                        <button type="button" id="sidebarCollapseBtn" onclick="toggleDesktopSidebarCollapse()" title="Ciutkan / Perlebar Sidebar" aria-label="Ciutkan atau perlebar sidebar"
                            class="hidden lg:flex w-8 h-8 rounded-[6px] bg-[#224363]/80 hover:bg-[#3368A0] text-[#C8DFDB] hover:text-white items-center justify-center transition shrink-0 cursor-pointer">
                            <i id="sidebarCollapseIcon" data-lucide="panel-left-close" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <div class="h-[1px] bg-[#2B4D6F] mt-4 w-full"></div>
                </div>

                <!-- Navigation List -->
                @php
                    $isAdminRoute = request()->routeIs('admin.*');
                    $isOperatorRoute = request()->routeIs('operator.*');
                    $isBupatiRoute = request()->routeIs('bupati.*');
                    $isPetugasRoute = request()->routeIs('petugas.*') || request()->routeIs('pengawas.*');
                    $isAnyPortalRoute = $isAdminRoute || $isOperatorRoute || $isBupatiRoute || $isPetugasRoute;
                    $defaultTab = request()->routeIs('admin.dashboard')
                        ? 'complaints-list'
                        : (request()->routeIs('operator.dashboard') ? 'ready' : ($isBupatiRoute ? 'executive' : (request()->routeIs('petugas.dashboard') ? 'spatial' : '')));
                    $currentQueryTab = request()->get('tab', $defaultTab);
                    if (request()->routeIs('admin.activity', 'admin.settings')) {
                        $currentQueryTab = '';
                    }
                @endphp
                <nav class="sidebar-nav-wrap sidebar-navy-scroll px-5 pb-4 space-y-1 flex-1 overflow-y-auto">
                    @php
                        // Satu daftar menu panel admin. Kepala Dinas memakai daftar yang sama
                        // persis, hanya tanpa Manajemen Akun, Log Aktivitas & Pengaturan Sistem.
                        $sidebarComplaintCount = \App\Models\Complaint::whereNotIn('status', ['REJECTED', 'DRAFT', 'CANCELLED'])->count();
                        $menuPanelAdmin = [
                            ['tab' => 'users-management', 'label' => 'Kelola Akun & Pengguna', 'icon' => 'users'],
                            ['tab' => 'complaints-list', 'label' => 'Daftar Aduan', 'icon' => 'layers', 'badge' => $sidebarComplaintCount > 0 ? $sidebarComplaintCount : null],
                            ['tab' => 'teams-management', 'label' => 'Regu & Tugas', 'icon' => 'hard-hat'],
                            ['tab' => 'regions-gis', 'label' => 'Peta Wilayah GIS', 'icon' => 'map-pin'],
                            ['tab' => 'reporting', 'label' => 'Laporan Kinerja', 'icon' => 'bar-chart-3'],
                            ['url' => route('admin.activity'), 'label' => 'Log Aktivitas', 'icon' => 'scroll-text', 'active' => 'admin.activity', 'khusus_super_admin' => true],
                            ['url' => route('admin.settings'), 'label' => 'Pengaturan Sistem', 'icon' => 'settings', 'active' => 'admin.settings', 'khusus_super_admin' => true],
                        ];
                        // Manajemen akun hanya untuk Super Admin/Admin; Kepala Dinas
                        // tidak boleh melihat menu yang aksinya pasti 403.
                        $menuKepalaDinas = array_values(array_filter(
                            $menuPanelAdmin,
                            fn ($i) => empty($i['khusus_super_admin']) && ($i['tab'] ?? null) !== 'users-management'
                        ));
                        $menuSuperAdmin = array_values(array_filter($menuPanelAdmin, fn ($i) => empty($i['khusus_super_admin']) || auth()->user()->isSuperAdmin()));
                        $operatorMenuItems = [
                            ['tab' => 'ready', 'label' => 'Penugasan', 'icon' => 'sparkles'],
                            ['tab' => 'dispatched', 'label' => 'Ditugaskan', 'icon' => 'send'],
                            ['tab' => 'inprogress', 'label' => 'Dikerjakan', 'icon' => 'hammer'],
                            ['tab' => 'validation', 'label' => 'Validasi', 'icon' => 'shield-check'],
                            ['tab' => 'archive', 'label' => 'Arsip Aduan', 'icon' => 'archive'],
                            ['url' => route('operator.teams'), 'label' => 'Regu & Anggota', 'icon' => 'users', 'active' => 'operator.teams'],
                            ['tab' => 'regions-gis', 'label' => 'Peta Wilayah GIS', 'icon' => 'map-pin'],
                            ['tab' => 'monitoring', 'label' => 'Laporan Kinerja', 'icon' => 'bar-chart-3'],
                        ];
                        $petugasMenuItems = array_values(array_filter([
                            ['tab' => 'assigned', 'label' => 'Penugasan', 'icon' => 'send'],
                            ['tab' => 'tasks', 'label' => 'Dikerjakan', 'icon' => 'hard-hat'],
                            ['tab' => 'history', 'label' => 'Tugas Selesai', 'icon' => 'check-circle'],
                            (auth()->user()->isSuperAdmin() || auth()->user()->isPetugas() || auth()->user()->isPengawas() || auth()->user()->leadsTeam())
                                ? ['url' => route('pengawas.team'), 'label' => 'Regu & Anggota', 'icon' => 'users', 'active' => 'pengawas.team']
                                : null,
                            ['tab' => 'spatial', 'label' => 'Peta Wilayah GIS', 'icon' => 'map-pin'],
                        ]));
                    @endphp

                    @if(auth()->user()->isSuperAdmin())
                        <div class="space-y-1">
                            <div class="sidebar-section-heading pt-0.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-[#8FB3CC]">
                                Super Admin
                            </div>
                            @include('partials.sidebar_menu_items', ['items' => $menuSuperAdmin, 'role' => 'admin', 'activeRoute' => 'admin'])

                            @php
                                // Sembunyikan menu yang sudah ada di Super Admin (Peta Wilayah GIS & Laporan Kinerja)
                                $superAdminOperatorItems = array_values(array_filter(
                                    $operatorMenuItems,
                                    fn ($i) => !in_array($i['tab'] ?? null, ['regions-gis', 'monitoring'], true)
                                ));
                                $superAdminPetugasItems = array_values(array_filter(
                                    $petugasMenuItems,
                                    fn ($i) => ($i['tab'] ?? null) !== 'spatial'
                                ));
                            @endphp

                            <div class="sidebar-section-heading px-2 pt-3 pb-0.5 mt-2 border-t border-[#2B4D6F] text-[10px] font-bold uppercase tracking-wider text-[#8FB3CC]">
                                Operator PUPR
                            </div>
                            @include('partials.sidebar_menu_items', ['items' => $superAdminOperatorItems, 'role' => 'operator', 'activeRoute' => 'operator'])

                            <div class="sidebar-section-heading px-2 pt-3 pb-0.5 mt-2 border-t border-[#2B4D6F] text-[10px] font-bold uppercase tracking-wider text-[#8FB3CC]">
                                Pengawas Lapangan
                            </div>
                            @include('partials.sidebar_menu_items', ['items' => $superAdminPetugasItems, 'role' => 'petugas', 'activeRoute' => 'petugas'])
                        </div>
                    @else
                        @if(auth()->user()->isKepalaDinas() || auth()->user()->isBupati())
                            <div class="space-y-1 pt-0.5">
                                @include('partials.sidebar_menu_items', ['items' => $menuKepalaDinas, 'role' => 'admin', 'activeRoute' => 'admin'])
                            </div>
                        @endif

                        @if(auth()->user()->isOperator())
                            <div class="space-y-1 pt-0.5">
                                @include('partials.sidebar_menu_items', ['items' => $operatorMenuItems, 'role' => 'operator', 'activeRoute' => 'operator'])
                            </div>
                        @endif

                        @if(auth()->user()->isPetugas() || auth()->user()->isPengawas())
                            <div class="space-y-1 pt-0.5">
                                @include('partials.sidebar_menu_items', ['items' => $petugasMenuItems, 'role' => 'petugas', 'activeRoute' => 'petugas'])
                            </div>
                        @endif
                    @endif
                </nav>
            </div>

            <!-- Profile Tile (Deep Navy Card #132B44 — Flush 1:1 FigCraft) -->
            <div class="sidebar-profile-wrap p-4 pt-2 bg-[#183654]">
                <div class="sidebar-profile-card p-3 rounded-[10px] bg-[#132B44] flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-[8px] bg-[#3368A0] text-white flex items-center justify-center font-outfit font-bold text-sm shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="sidebar-profile-meta min-w-0">
                        <span class="block text-[12.5px] font-semibold text-white truncate">{{ auth()->user()->name }}</span>
                        @php
                            $authRoleUpper = strtoupper((string) auth()->user()->role);
                            $roleLabelMap = [
                                'SUPERADMIN' => 'Super Admin', 'ADMIN' => 'Admin · Dinas PUPR', 'OPERATOR' => 'Operator PUPR',
                                'KEPALA_DAERAH' => 'Kepala Dinas', 'BUPATI' => 'Kepala Dinas',
                                'DINAS' => 'Kepala Dinas', 'MONITORING' => 'Layar Monitoring', 'WARGA' => 'Warga',
                            ];
                            if (in_array($authRoleUpper, ['PETUGAS', 'PENGAWAS'], true)) {
                                $roleLabel = auth()->user()->fieldPositionLabel();
                            } else {
                                $roleLabel = $roleLabelMap[$authRoleUpper]
                                    ?? ucwords(strtolower(str_replace('_', ' ', (string) auth()->user()->role)));
                            }
                        @endphp
                        <span class="block text-[11px] font-medium text-[#8FB3CC] truncate">{{ $roleLabel }}</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Content Area (Warm Cream #F2EFE7 Canvas) -->
        <div class="flex-1 flex flex-col min-w-0 bg-[#F2EFE7]">
            <!-- Top Header Bar (72px Pure White, #E6E2D8 Border — 1:1 FigCraft V2) -->
            @php
                $topHeaderWita = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y · HH:mm') . ' WITA';
            @endphp
            <header class="sticky top-0 z-30 bg-white border-b border-[#E6E2D8] h-[72px] flex items-center justify-between gap-3 px-5 sm:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-[8px] text-[#183654] hover:bg-[#F2EFE7] border border-[#E6E2D8] transition shrink-0">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <h1 class="font-outfit font-bold text-[17px] sm:text-[19px] text-[#183654] tracking-tight truncate">
                        @yield('header_title', 'Sistem Pengaduan')
                    </h1>
                    @hasSection('header_badge')
                        <span id="topHeaderBadgePill" class="hidden sm:inline-flex items-center px-2.5 h-[26px] rounded-[6px] bg-[#EAF2FA] text-[#3368A0] text-[11.5px] font-semibold whitespace-nowrap shrink-0">
                            @yield('header_badge')
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline-flex items-center h-9 px-3.5 rounded-[8px] bg-[#F2EFE7] text-[#49637A] text-[12px] font-medium whitespace-nowrap">
                        <span class="live-wita-clock">{{ $topHeaderWita }}</span>
                    </span>
                    <a href="{{ route('logout') }}" class="h-9 px-4 rounded-[8px] bg-white hover:bg-[#FEF2F2] text-[#183654] hover:text-[#DC2626] text-[12.5px] font-semibold transition flex items-center gap-1.5 border border-[#E6E2D8] hover:border-red-200">
                        <span>Keluar</span>
                    </a>
                </div>
            </header>

            <!-- Main Page Content -->
            <main class="flex-1 w-full {{ request()->is('/') ? '' : 'max-w-[1440px] mx-auto px-5 sm:px-8 pb-12' }}">
                @yield('content')
            </main>

            <footer class="border-t border-[#E6E2D8] bg-[#F2EFE7] py-4 px-6 text-center text-xs text-[#49637A]">
                © 2026 Pemerintah Kabupaten • Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
            </footer>
        </div>
    </div>

@else
    <!-- Halaman Publik (Tanpa Sidebar - SI-APPIK E-Gov Blue & Cream 1:1) -->
    <div class="min-h-full flex flex-col justify-between {{ request()->routeIs('login') ? 'bg-[#F2EFE7]' : 'bg-white' }}">
        @if(!request()->routeIs('login'))
            <!-- Public Top Navbar: Transparent at top (shows hero photo directly), solid #183654 on scroll -->
            <div id="publicNavWrapper" class="fixed top-0 left-0 right-0 z-40 w-full transition-all duration-300 smooth-ease">
                <header id="publicHeader" class="bg-transparent text-white w-full transition-[background-color,backdrop-filter] duration-300 smooth-ease">
                    <div class="max-w-[1280px] mx-auto px-4 sm:px-6 xl:px-0 h-[72px] md:h-[80px] flex items-center justify-between gap-3 sm:gap-4 relative">
                        <!-- Brand & Instansi -->
                        <a href="{{ url('/') }}#top" class="flex items-center gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white rounded-[6px] min-w-0 shrink-0 group">
                            <div class="w-9 h-9 rounded-[6px] bg-white flex items-center justify-center p-1.5 shrink-0 transition-transform duration-300 smooth-ease group-hover:scale-[1.04]">
                                <img src="{{ asset('images/logo-pin.png') }}" class="w-full h-full object-contain" alt="Logo SI-APPIK">
                            </div>
                            <div class="leading-none min-w-0">
                                <span class="font-outfit font-bold text-[18px] text-white tracking-[0.2px] block">
                                    SI-APPIK
                                </span>
                                <span class="block text-[11px] sm:text-[11.5px] text-[#F2EFE7] font-normal mt-1 truncate">
                                    <span class="sm:hidden">Kabupaten &bull; Dinas PUPR</span>
                                    <span class="hidden sm:inline">Pemerintah Kabupaten &bull; Dinas PUPR</span>
                                </span>
                            </div>
                        </a>

                        <!-- Desktop Center Nav Links -->
                        <nav id="publicDesktopNav" class="hidden md:flex items-center gap-7 lg:gap-9 h-full text-[13.5px] font-normal text-[#F2EFE7]" aria-label="Navigasi Utama">
                            <a href="{{ url('/') }}#top" data-nav-target="top" class="public-nav-link relative h-full inline-flex items-center font-semibold text-white border-b-2 border-[#66A3BF] transition-colors duration-250 smooth-ease">Beranda</a>
                            <a href="{{ url('/') }}#kategori-infrastruktur" data-nav-target="kategori-infrastruktur" class="public-nav-link relative h-full inline-flex items-center border-b-2 border-transparent hover:text-white transition-colors duration-250 smooth-ease whitespace-nowrap">Bidang Layanan</a>
                            <a href="{{ url('/') }}#mapSectionContainer" data-nav-target="mapSectionContainer" class="public-nav-link relative h-full inline-flex items-center border-b-2 border-transparent hover:text-white transition-colors duration-250 smooth-ease whitespace-nowrap">Peta Sebaran</a>
                            <a href="{{ url('/') }}#alur-penanganan" data-nav-target="alur-penanganan" class="public-nav-link relative h-full inline-flex items-center border-b-2 border-transparent hover:text-white transition-colors duration-250 smooth-ease whitespace-nowrap">Alur Penanganan</a>
                            <a href="{{ url('/') }}#download-app" data-nav-target="download-app" class="public-nav-link relative h-full inline-flex items-center border-b-2 border-transparent hover:text-white transition-colors duration-250 smooth-ease whitespace-nowrap">Aplikasi Mobile</a>
                        </nav>

                        <!-- Right CTA + Mobile Menu -->
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="publicBurgerBtn" onclick="togglePublicMobileMenu()" aria-label="Buka Menu Navigasi" aria-expanded="false" aria-controls="publicMobileMenu"
                                class="md:hidden h-[42px] px-4 rounded-[8px] bg-[#224363]/95 hover:bg-[#3368A0] active:scale-[0.97] text-white text-[13px] font-semibold inline-flex items-center justify-center transition-all duration-250 smooth-ease cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                <span id="publicBurgerLabel">Menu</span>
                            </button>

                            @auth
                                <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : (auth()->user()->isOperator() ? route('operator.dashboard') : (auth()->user()->isBupati() ? route('bupati.dashboard') : route('petugas.dashboard'))) }}"
                                    class="px-5 h-[44px] rounded-[8px] bg-white hover:bg-[#F2EFE7] active:scale-[0.98] text-[#183654] font-semibold text-[13.5px] transition-all duration-250 smooth-ease inline-flex items-center gap-2 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#66A3BF]">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                                    <span class="whitespace-nowrap">Dashboard Petugas</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" title="Masuk Portal" aria-label="Masuk Portal"
                                    class="px-4 md:px-6 h-[42px] md:h-[44px] rounded-[8px] bg-white hover:bg-[#F2EFE7] active:scale-[0.98] text-[#183654] font-semibold text-[13px] md:text-[13.5px] transition-all duration-250 smooth-ease inline-flex items-center justify-center whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#66A3BF]">
                                    <span class="md:hidden">Masuk</span>
                                    <span class="hidden md:inline whitespace-nowrap">Masuk Portal</span>
                                </a>
                            @endauth
                        </div>

                        <!-- Quiet Hairline at bottom of transparent top nav (1280px) -->
                        <div id="publicNavHairline" class="hidden md:block absolute left-0 right-0 bottom-0 h-[1px] bg-[#C8DFDB]/25 pointer-events-none transition-opacity duration-300"></div>
                    </div>

                    <!-- Mobile Dropdown Menu (Frosted Glass Navy) -->
                    <div id="publicMobileMenu" class="md:hidden overflow-hidden bg-[#132B44]/85 backdrop-blur-xl px-4 transition-all duration-300 smooth-ease" style="max-height: 0px; opacity: 0; padding-top: 0px; padding-bottom: 0px; transform: translateY(-6px);">
                        <div class="space-y-1">
                            <a href="{{ url('/') }}#top" data-nav-target="top" onclick="closePublicMobileMenu()" class="public-mobile-link block px-3.5 py-3 rounded-[8px] border-l-[3px] border-[#66A3BF] bg-[#183654] text-sm font-bold text-white transition-all duration-200">Beranda</a>
                            <a href="{{ url('/') }}#kategori-infrastruktur" data-nav-target="kategori-infrastruktur" onclick="closePublicMobileMenu()" class="public-mobile-link block px-3.5 py-3 rounded-[8px] border-l-[3px] border-transparent text-sm font-medium text-[#F2EFE7] hover:bg-[#183654] hover:text-white transition-all duration-200">Bidang Layanan</a>
                            <a href="{{ url('/') }}#mapSectionContainer" data-nav-target="mapSectionContainer" onclick="closePublicMobileMenu()" class="public-mobile-link block px-3.5 py-3 rounded-[8px] border-l-[3px] border-transparent text-sm font-medium text-[#F2EFE7] hover:bg-[#183654] hover:text-white transition-all duration-200">Peta Sebaran</a>
                            <a href="{{ url('/') }}#alur-penanganan" data-nav-target="alur-penanganan" onclick="closePublicMobileMenu()" class="public-mobile-link block px-3.5 py-3 rounded-[8px] border-l-[3px] border-transparent text-sm font-medium text-[#F2EFE7] hover:bg-[#183654] hover:text-white transition-all duration-200">Alur Penanganan</a>
                            <a href="{{ url('/') }}#download-app" data-nav-target="download-app" onclick="closePublicMobileMenu()" class="public-mobile-link block px-3.5 py-3 rounded-[8px] border-l-[3px] border-transparent text-sm font-medium text-[#F2EFE7] hover:bg-[#183654] hover:text-white transition-all duration-200">Aplikasi Mobile</a>
                        </div>
                    </div>
                </header>
            </div>
            <script>
                let isPublicMobileMenuOpen = false;
                function syncPublicHeaderBackground() {
                    const navWrapper = document.getElementById('publicNavWrapper');
                    const headerEl = document.getElementById('publicHeader');
                    const hairlineEl = document.getElementById('publicNavHairline');
                    if (!navWrapper || !headerEl) return;
                    const scrolled = (window.scrollY || 0) > 16;
                    const showBg = scrolled || isPublicMobileMenuOpen;

                    if (showBg) {
                        headerEl.style.backgroundColor = 'rgba(24, 54, 84, 0.72)';
                        headerEl.style.backdropFilter = 'blur(18px) saturate(160%)';
                        headerEl.style.webkitBackdropFilter = 'blur(18px) saturate(160%)';
                        headerEl.style.borderBottom = '1px solid rgba(200, 223, 219, 0.22)';
                        navWrapper.classList.add('shadow-[0_10px_30px_rgba(12,28,46,0.22)]');
                        if (hairlineEl) hairlineEl.classList.add('opacity-0');
                    } else {
                        headerEl.style.backgroundColor = 'transparent';
                        headerEl.style.backdropFilter = 'none';
                        headerEl.style.webkitBackdropFilter = 'none';
                        headerEl.style.borderBottom = '1px solid transparent';
                        navWrapper.classList.remove('shadow-[0_10px_30px_rgba(12,28,46,0.22)]');
                        if (hairlineEl) hairlineEl.classList.remove('opacity-0');
                    }
                }

                function applyPublicMobileMenuState(open) {
                    const menu = document.getElementById('publicMobileMenu');
                    const btn = document.getElementById('publicBurgerBtn');
                    const lbl = document.getElementById('publicBurgerLabel');
                    isPublicMobileMenuOpen = open;
                    if (menu) {
                        if (open) {
                            menu.style.maxHeight = '320px';
                            menu.style.opacity = '1';
                            menu.style.paddingTop = '12px';
                            menu.style.paddingBottom = '14px';
                            menu.style.transform = 'translateY(0)';
                        } else {
                            menu.style.maxHeight = '0px';
                            menu.style.opacity = '0';
                            menu.style.paddingTop = '0px';
                            menu.style.paddingBottom = '0px';
                            menu.style.transform = 'translateY(-4px)';
                        }
                    }
                    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (lbl) lbl.textContent = open ? 'Tutup' : 'Menu';
                    syncPublicHeaderBackground();
                }
                function togglePublicMobileMenu() {
                    applyPublicMobileMenuState(!isPublicMobileMenuOpen);
                }
                function closePublicMobileMenu() {
                    applyPublicMobileMenuState(false);
                }

                // Scroll-Spy Navbar + Transparent-to-Solid Header (Desktop & Mobile)
                document.addEventListener('DOMContentLoaded', () => {
                    const sectionIds = ['top', 'kategori-infrastruktur', 'mapSectionContainer', 'alur-penanganan', 'download-app'];
                    const sections = sectionIds.map(id => document.getElementById(id)).filter(Boolean);

                    const setActiveNav = (activeId) => {
                        document.querySelectorAll('.public-nav-link').forEach(link => {
                            const isMatch = link.getAttribute('data-nav-target') === activeId;
                            if (isMatch) {
                                link.classList.add('text-white', 'font-semibold', 'border-[#66A3BF]');
                                link.classList.remove('border-transparent', 'font-normal');
                            } else {
                                link.classList.remove('text-white', 'font-semibold', 'border-[#66A3BF]');
                                link.classList.add('border-transparent', 'font-normal');
                            }
                        });
                        document.querySelectorAll('.public-mobile-link').forEach(link => {
                            const isMatch = link.getAttribute('data-nav-target') === activeId;
                            if (isMatch) {
                                link.classList.add('text-white', 'bg-[#183654]', 'border-[#66A3BF]', 'font-bold');
                                link.classList.remove('text-[#F2EFE7]', 'border-transparent', 'font-medium');
                            } else {
                                link.classList.remove('text-white', 'bg-[#183654]', 'border-[#66A3BF]', 'font-bold');
                                link.classList.add('text-[#F2EFE7]', 'border-transparent', 'font-medium');
                            }
                        });
                    };

                    const updateOnScroll = () => {
                        syncPublicHeaderBackground();
                        if (!sections.length) return;
                        let currentId = 'top';
                        for (const sec of sections) {
                            const rect = sec.getBoundingClientRect();
                            if (rect.top <= 140) {
                                currentId = sec.id;
                            }
                        }
                        const docHeight = document.documentElement.scrollHeight;
                        if (window.scrollY > 100 && docHeight > window.innerHeight + 100 && (window.innerHeight + window.scrollY) >= docHeight - 30) {
                            currentId = sections[sections.length - 1].id;
                        }
                        setActiveNav(currentId);
                    };

                    document.querySelectorAll('.public-nav-link, .public-mobile-link').forEach(link => {
                        link.addEventListener('click', (e) => {
                            const targetId = link.getAttribute('data-nav-target');
                            const targetEl = targetId ? document.getElementById(targetId) : null;
                            if (targetEl && (window.location.pathname === '/' || window.location.pathname === '')) {
                                e.preventDefault();
                                setActiveNav(targetId);
                                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                if (history.replaceState) {
                                    history.replaceState(null, '', '#' + targetId);
                                }
                            } else if (targetId) {
                                setActiveNav(targetId);
                            }
                        });
                    });

                    window.addEventListener('scroll', updateOnScroll, { passive: true });
                    document.addEventListener('scroll', updateOnScroll, { passive: true, capture: true });
                    updateOnScroll();
                });
            </script>
        @endif

        <!-- Main Content (Full-width on landing page & login split-screen, container on other pages) -->
        <main class="flex-1 w-full {{ (request()->is('/') || request()->routeIs('login')) ? '' : 'max-w-[1280px] mx-auto px-6 sm:px-8 lg:px-10 pt-24 pb-12' }}">
            @yield('content')
        </main>

        @if(!request()->routeIs('login') && !(request()->is('/') || request()->routeIs('home')))
        <footer class="bg-transparent text-[#183654]">
            <div class="max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0">
                <div class="h-[1px] bg-[#C8DFDB] w-full"></div>
                <div class="py-7 md:h-[108px] flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                    <div class="flex items-center gap-3">
                        <div class="w-[34px] h-[34px] rounded-none bg-white flex items-center justify-center p-1.5 shrink-0">
                            <img src="{{ asset('images/logo-pin.png') }}" class="w-full h-full object-contain" alt="Logo SI-APPIK">
                        </div>
                        <div>
                            <span class="font-outfit font-bold text-[16px] text-[#183654] block leading-tight">SI-APPIK Kabupaten</span>
                            <span class="text-[12px] text-[#49637A] block mt-0.5">&copy; 2026 Pemerintah Kabupaten &bull; Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)</span>
                        </div>
                    </div>
                    <div class="hidden md:flex items-center gap-7 text-[12.5px] font-normal text-[#49637A]">
                        <a href="{{ url('/') }}#top" class="hover:text-[#183654] transition">Beranda</a>
                        <a href="{{ url('/') }}#kategori-infrastruktur" class="hover:text-[#183654] transition">Bidang Layanan</a>
                        <a href="{{ url('/') }}#mapSectionContainer" class="hover:text-[#183654] transition">Peta Sebaran</a>
                        <a href="{{ url('/') }}#alur-penanganan" class="hover:text-[#183654] transition">Alur Penanganan</a>
                        <a href="{{ route('login') }}" class="text-[#3368A0] hover:text-[#183654] font-semibold transition">Masuk Portal</a>
                    </div>
                </div>
            </div>
        </footer>
        @endif
    </div>
@endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('mainSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar && backdrop) {
                if (sidebar.classList.contains('-translate-x-full')) {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('hidden');
                } else {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                }
            }
        }

        function applyDesktopSidebarState(collapsed) {
            const sidebar = document.getElementById('mainSidebar');
            const btn = document.getElementById('sidebarCollapseBtn');
            if (!sidebar) return;
            sidebar.classList.toggle('sidebar-collapsed', collapsed);
            if (btn) {
                btn.innerHTML = collapsed
                    ? '<i data-lucide="panel-left-open" class="w-4 h-4"></i>'
                    : '<i data-lucide="panel-left-close" class="w-4 h-4"></i>';
                if (window.lucide) lucide.createIcons({ root: btn });
            }
        }

        function toggleDesktopSidebarCollapse() {
            const sidebar = document.getElementById('mainSidebar');
            if (!sidebar) return;
            const next = !sidebar.classList.contains('sidebar-collapsed');
            applyDesktopSidebarState(next);
            try { localStorage.setItem('siappik_sidebar_collapsed', next ? '1' : '0'); } catch (_) {}
        }

        document.addEventListener('DOMContentLoaded', () => {
            try {
                if (localStorage.getItem('siappik_sidebar_collapsed') === '1') {
                    applyDesktopSidebarState(true);
                }
            } catch (_) {}
        });

        function toggleRoleAccordion(roleKey) {
            const body = document.getElementById('accordionBody-' + roleKey);
            const chevron = document.getElementById('accordionChevron-' + roleKey);
            if (!body) return;
            const isHidden = body.classList.contains('hidden');

            // Satu panel terbuka sekaligus supaya sidebar tidak menumpuk.
            if (isHidden) {
                document.querySelectorAll('[id^="accordionBody-"]').forEach(other => {
                    if (other === body || other.classList.contains('hidden')) return;
                    other.classList.add('hidden');
                    const otherKey = other.id.replace('accordionBody-', '');
                    const otherChevron = document.getElementById('accordionChevron-' + otherKey);
                    if (otherChevron) otherChevron.classList.remove('rotate-180');
                    const otherBtn = other.previousElementSibling;
                    if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                });
            }

            body.classList.toggle('hidden', !isHidden);
            if (chevron) {
                chevron.classList.toggle('rotate-180', isHidden);
            }
            const btn = body.previousElementSibling;
            if (btn) btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        }

        function syncSidebarSubItemActive(roleKey, tabId) {
            const normalizedTab = (roleKey === 'admin' && tabId === 'users-list') ? 'users-management' : tabId;
            document.querySelectorAll(`.sidebar-subitem[data-sidebar-role="${roleKey}"]`).forEach(el => {
                const isMatch = el.getAttribute('data-sidebar-tab') === normalizedTab;
                el.classList.toggle('bg-[#3368A0]', isMatch);
                el.classList.toggle('text-white', isMatch);
                el.classList.toggle('font-semibold', isMatch);
                el.classList.toggle('px-2.5', isMatch);
                el.classList.toggle('px-3', !isMatch);
                el.classList.toggle('text-[#C8DFDB]', !isMatch);
                el.classList.toggle('font-medium', !isMatch);
                el.classList.toggle('hover:bg-[#224363]', !isMatch);
                el.classList.toggle('hover:text-white', !isMatch);
                const bar = el.querySelector('.sidebar-active-bar');
                if (bar) bar.classList.toggle('hidden', !isMatch);
            });
        }

        function handleSidebarTabClick(event, roleKey, tabId) {
            if (roleKey === 'admin' && typeof window.switchAdminTab === 'function') {
                event.preventDefault();
                window.switchAdminTab(tabId);
            } else if (roleKey === 'operator' && typeof window.switchTab === 'function') {
                event.preventDefault();
                window.switchTab(tabId);
            } else if (roleKey === 'bupati' && typeof window.switchBupatiTab === 'function') {
                event.preventDefault();
                window.switchBupatiTab(tabId);
            } else if (roleKey === 'petugas' && typeof window.switchPetugasTab === 'function') {
                event.preventDefault();
                window.switchPetugasTab(tabId);
            } else {
                return true;
            }
            syncSidebarSubItemActive(roleKey, tabId);
            if (window.innerWidth < 1024) {
                const sidebar = document.getElementById('mainSidebar');
                if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
                    toggleSidebar();
                }
            }
            return false;
        }

        // Jam Realtime Berjalan Akurat Waktu Indonesia Tengah (WITA / Kabupaten, UTC+8)
        function updateLiveWitaClock() {
            const clockElements = document.querySelectorAll('.live-wita-clock');
            if (!clockElements.length) return;

            const now = new Date();
            const optionsDate = {
                timeZone: 'Asia/Makassar',
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            };
            const optionsTime = {
                timeZone: 'Asia/Makassar',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };

            try {
                const dateStr = new Intl.DateTimeFormat('id-ID', optionsDate).format(now);
                const timeStr = new Intl.DateTimeFormat('id-ID', optionsTime).format(now).replace(/\./g, ':');
                const formatted = `${dateStr} • ${timeStr} WITA`;

                clockElements.forEach(el => {
                    el.textContent = formatted;
                });
            } catch (e) {
                console.error('Error updating live WITA clock:', e);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateLiveWitaClock();
            setInterval(updateLiveWitaClock, 1000);
        });
    </script>

    @if(auth()->check() && auth()->user()->needsFirstLoginSetup())
    <!-- Modal Aktivasi Login Pertama Kali -->
    <div id="firstLoginModal" class="fixed inset-0 z-[999999] flex items-center justify-center p-3 sm:p-5 bg-slate-900/65 select-none overflow-y-auto overscroll-contain">
        <div class="bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-[#E2E8F0] overflow-hidden my-auto">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-[#E2E8F0] bg-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-blue-100 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-outfit font-bold text-base text-[#0F172A] leading-tight">
                                Verifikasi Akun Baru
                            </h3>
                            <span class="px-2 py-0.5 rounded-md bg-[#EFF6FF] text-[#2563EB] border border-blue-100 text-[10px] font-bold uppercase tracking-wide">
                                {{ str_replace('_', ' ', auth()->user()->role) }}
                            </span>
                        </div>
                        <p class="text-[11px] text-[#64748B] mt-0.5 truncate">
                            Lengkapi nomor WhatsApp dan buat kata sandi baru Anda
                        </p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('firstLoginLogoutForm').submit()" class="w-9 h-9 rounded-[10px] bg-white hover:bg-slate-100 text-slate-500 border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Modal Form Body -->
            <form method="POST" action="{{ route('profile.first-login.setup') }}" class="p-6 space-y-4">
                @csrf

                @if($errors->any())
                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-red-600"></i>
                        <span>Mohon periksa data:</span>
                    </div>
                    <ul class="list-disc list-inside pl-1 text-[11px] space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <input type="hidden" name="latitude" id="firstLoginLat" value="">
                <input type="hidden" name="longitude" id="firstLoginLon" value="">

                <div class="space-y-3.5">
                    <!-- 1. Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1.5">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                            placeholder="Nama sesuai SK / identitas"
                            class="w-full px-3.5 py-2.5 text-xs font-semibold rounded-xl border border-[#CBD5E1] bg-white text-[#0F172A] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 focus:outline-none transition">
                    </div>

                    <!-- 2. Nomor Handphone / WhatsApp (Standar Indonesia) -->
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1.5">
                            Nomor WhatsApp Aktif <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="tel" name="phone" id="setupPhoneInput"
                                value="{{ old('phone', auth()->user()->phone) }}" required
                                maxlength="13"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 text-xs font-mono font-semibold rounded-xl border border-[#CBD5E1] bg-white text-[#0F172A] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 focus:outline-none transition">
                        </div>
                        <p class="text-[11px] text-[#64748B] mt-1">Format standar Indonesia diawali 08 (10–13 digit angka).</p>
                    </div>

                    <!-- 3. Kata Sandi Baru & Ulangi Sandi (Dengan Ikon Mata) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-0.5">
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1.5">
                                Sandi Baru <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="password" name="password" id="setupNewPassInput" required minlength="8"
                                    placeholder="Min. 8 karakter (A-Z, a-z, 0-9)"
                                    class="w-full pl-3.5 pr-9 py-2.5 text-xs rounded-xl border border-[#CBD5E1] bg-white text-[#0F172A] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 focus:outline-none transition">
                                <button type="button" onclick="toggleSetupPass('setupNewPassInput', 'eyeIconSetup1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i id="eyeIconSetup1" data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1.5">
                                Ulangi Sandi <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="password" name="password_confirmation" id="setupConfirmPassInput" required minlength="8"
                                    placeholder="Ulangi sandi baru"
                                    class="w-full pl-3.5 pr-9 py-2.5 text-xs rounded-xl border border-[#CBD5E1] bg-white text-[#0F172A] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/20 focus:outline-none transition">
                                <button type="button" onclick="toggleSetupPass('setupConfirmPassInput', 'eyeIconSetup2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i id="eyeIconSetup2" data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Tombol -->
                <div class="pt-4 border-t border-[#E2E8F0] flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('firstLoginLogoutForm').submit()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Nanti Saja
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan &amp; Aktifkan</span>
                    </button>
                </div>
            </form>

            <!-- Form Logout Tersembunyi untuk Tombol Nanti Saja -->
            <form id="firstLoginLogoutForm" action="{{ route('logout') }}" method="POST" class="hidden">
                @csrf
            </form>
        </div>
    </div>
    <script>
        function toggleSetupPass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                if (icon) icon.setAttribute('data-lucide', 'eye');
            }
            if (window.lucide) lucide.createIcons();
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
                const latEl = document.getElementById('firstLoginLat');
                const lonEl = document.getElementById('firstLoginLon');
                if (latEl) latEl.value = pos.coords.latitude;
                if (lonEl) lonEl.value = pos.coords.longitude;
            }, function() {}, { timeout: 6000, maximumAge: 300000 });
        }
    </script>
    @endif

    @if(session('success') || session('info') || session('error') || (isset($errors) && $errors->any()))
    <!-- Floating Bottom-Right Toast Notification (Auto-Dismiss 4s) -->
    <div id="globalToastStack" class="fixed bottom-5 right-5 z-[999999] flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none">
        @if(session('success'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border border-emerald-200 shadow-lg rounded-2xl px-4 py-3 transition-all duration-300"
             @if(str_contains((string) session('success'), 'Sandi sementara:')) data-persist="1" @endif>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-[#0F172A]">Berhasil</p>
                <p class="text-[11px] text-[#475569] mt-0.5 leading-snug">{{ session('success') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(session('info'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border border-blue-200 shadow-lg rounded-2xl px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="info" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-[#0F172A]">Informasi</p>
                <p class="text-[11px] text-[#475569] mt-0.5 leading-snug">{{ session('info') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(isset($errors) && $errors->any() && !session('error'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border border-red-200 shadow-lg rounded-2xl px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-xl bg-red-50 text-red-600 border border-red-100 flex items-center justify-center shrink-0">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-red-700">Data belum bisa disimpan</p>
                <ul class="text-[11px] text-[#475569] mt-0.5 leading-snug list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(session('error'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border border-red-200 shadow-lg rounded-2xl px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-xl bg-red-50 text-red-600 border border-red-100 flex items-center justify-center shrink-0">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-red-700">Perhatian</p>
                <p class="text-[11px] text-[#475569] mt-0.5 leading-snug">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif
    </div>
    <script>
        setTimeout(() => {
            // Toast berisi sandi sementara sengaja dibiarkan agar admin sempat mencatatnya.
            document.querySelectorAll('#globalToastStack .global-toast:not([data-persist])').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(8px)';
                setTimeout(() => el.remove(), 300);
            });
        }, 4000);
    </script>
    @endif

    @stack('modals')
    @stack('scripts')

    <!-- Global Photo Lightbox (Zoom-in / Zoom-out di semua modal detail laporan website) -->
    <div id="globalPhotoLightbox" onclick="window.closePhotoLightbox()" class="hidden fixed inset-0 z-[100000] bg-slate-950/85 flex items-center justify-center p-4 sm:p-8 cursor-zoom-out">
        <img id="globalPhotoLightboxImg" src="" alt="Perbesar Foto Bukti" class="max-w-full max-h-[92vh] rounded-2xl shadow-2xl object-contain cursor-zoom-out">
    </div>
    <script>
        window.openPhotoLightbox = function(src) {
            if (!src || String(src).startsWith('data:image/gif')) return;
            const lb = document.getElementById('globalPhotoLightbox');
            const img = document.getElementById('globalPhotoLightboxImg');
            if (!lb || !img) return;
            img.src = src;
            lb.classList.remove('hidden');
        };
        window.closePhotoLightbox = function() {
            const lb = document.getElementById('globalPhotoLightbox');
            if (lb) lb.classList.add('hidden');
        };
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') window.closePhotoLightbox();
        });
    </script>

    <!-- Real-Time Auto-Sync: otomatis muat ulang halaman saat ada perubahan aduan/foto dari mobile atau AI -->
    <script>
        (function() {
            const path = window.location.pathname || '';
            if (path.startsWith('/login') || path.startsWith('/register')) return;
            let lastSyncHash = null;
            let pendingReload = false;

            function isUserBusy() {
                const active = document.activeElement;
                if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) return true;
                const openModals = document.querySelectorAll('[id*="Modal"]:not(.hidden), [id*="modal"]:not(.hidden)');
                for (const m of openModals) {
                    const st = window.getComputedStyle(m);
                    if (st.display !== 'none' && st.visibility !== 'hidden') return true;
                }
                return false;
            }

            async function pollSyncHash() {
                if (document.hidden) return;
                try {
                    const res = await fetch('/api/v1/complaints/sync-hash', { cache: 'no-store' });
                    if (!res.ok) return;
                    const json = await res.json();
                    const hash = json?.data?.hash;
                    if (!hash) return;
                    if (lastSyncHash === null) {
                        lastSyncHash = hash;
                        return;
                    }
                    if (hash !== lastSyncHash) {
                        lastSyncHash = hash;
                        if (!isUserBusy()) {
                            window.location.reload();
                        } else {
                            pendingReload = true;
                        }
                    } else if (pendingReload && !isUserBusy()) {
                        pendingReload = false;
                        window.location.reload();
                    }
                } catch (_) {}
            }

            pollSyncHash();
            setInterval(pollSyncHash, 10000);
        })();
    </script>
</body>
</html>
