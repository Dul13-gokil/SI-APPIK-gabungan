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
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon-siappik.svg') }}?v=7">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-siappik.png') }}?v=7">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=7">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/apple-touch-icon-siappik.png') }}?v=7">

    <!-- Google Fonts: Plus Jakarta Sans + Preconnect CDN -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
                            sans: ['Plus Jakarta Sans', 'sans-serif'],
                            outfit: ['Plus Jakarta Sans', 'sans-serif'],
                        },
                        colors: {
                            primary: '#1E4FA8',
                            primaryLight: '#3B82F6',
                            primaryDark: '#163E8A',
                            secondary: '#061B44',
                            accent: '#1E4FA8',
                            textPrimary: '#0F172A',
                            textSecondary: '#475569',
                            borderSlate: '#E2E8F0',
                            bgSlate: '#EEF3FA',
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
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-outfit {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .card-white {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            box-shadow: none;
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
            border-color: #E2E8F0 !important;
            color: #0F3D4C !important;
            transition: background-color 0.2s ease, color 0.2s ease !important;
        }
        .leaflet-bar a:hover {
            background-color: #F8FAFC !important;
            color:#0F172A !important;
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
            font-family: 'Plus Jakarta Sans', sans-serif !important;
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
            appearance: none !important;
            -webkit-appearance: none !important;
            width: 15px !important;
            height: 15px !important;
            border-radius: 5px !important;
            border: 1.5px solid #CBD5E1 !important;
            background-color: #F1F5F9 !important;
            cursor: pointer !important;
            margin: 0 !important;
            flex-shrink: 0 !important;
            transition: background-color 0.15s ease, border-color 0.15s ease !important;
        }
        .leaflet-control-layers-overlays input[type="checkbox"]:checked {
            background-color: #1E4FA8 !important;
            border-color: #1E4FA8 !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23FFFFFF' stroke-width='3.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: center !important;
            background-size: 10px 10px !important;
        }
        /* Unified Clean Custom Checkbox — Squircle Royal Blue #1E4FA8 */
        .siappik-check-label {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }
        .siappik-check-input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .siappik-check-box {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            background-color: #F1F5F9;
            border: 1.5px solid #CBD5E1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background-color 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .siappik-check-box svg {
            width: 11px;
            height: 11px;
            color: #FFFFFF;
            opacity: 0;
            transform: scale(0.65);
            transition: opacity 0.14s ease, transform 0.16s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .siappik-check-label:hover .siappik-check-box {
            border-color: #94A3B8;
            background-color: #EEF3FA;
        }
        .siappik-check-input:checked + .siappik-check-box {
            background-color: #1E4FA8;
            border-color: #1E4FA8;
        }
        .siappik-check-label:hover .siappik-check-input:checked + .siappik-check-box {
            background-color: #163E8A;
            border-color: #163E8A;
        }
        .siappik-check-input:checked + .siappik-check-box svg {
            opacity: 1;
            transform: scale(1);
        }
        .siappik-check-input:focus-visible + .siappik-check-box {
            box-shadow: 0 0 0 3px rgba(30, 79, 168, 0.18);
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
        /* Unified Global Custom Scrollbar — Clean Pill, Zero OS Arrows (Semua Halaman, Panel, Modal & Dropdown) */
        *::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        *::-webkit-scrollbar-button {
            display: none;
            width: 0;
            height: 0;
        }
        *::-webkit-scrollbar-track {
            background: transparent;
            border-radius: 9999px;
        }
        *::-webkit-scrollbar-thumb {
            background-color: #CBD5E1;
            border-radius: 9999px;
            border: 1.5px solid transparent;
            background-clip: content-box;
        }
        *::-webkit-scrollbar-thumb:hover {
            background-color: #94A3B8;
        }
        *::-webkit-scrollbar-thumb:active {
            background-color: #1E4FA8;
        }
        *::-webkit-scrollbar-corner {
            background: transparent;
        }
        html::-webkit-scrollbar, body::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        html::-webkit-scrollbar-track, body::-webkit-scrollbar-track {
            background: #EEF3FA;
        }
        html::-webkit-scrollbar-thumb, body::-webkit-scrollbar-thumb {
            background-color: #CBD5E1;
            border-radius: 9999px;
            border: 2px solid #EEF3FA;
            background-clip: padding-box;
        }
        html::-webkit-scrollbar-thumb:hover, body::-webkit-scrollbar-thumb:hover {
            background-color: #64748B;
        }
        html::-webkit-scrollbar-thumb:active, body::-webkit-scrollbar-thumb:active {
            background-color: #1E4FA8;
        }
        /* Dropdown & Compact Scrollbar (SI-APPIK Select, Kecamatan, Saran Pencarian) */
        .siappik-select-menu::-webkit-scrollbar,
        .custom-dropdown-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .siappik-select-menu::-webkit-scrollbar-button,
        .custom-dropdown-scroll::-webkit-scrollbar-button {
            display: none;
            width: 0;
            height: 0;
        }
        .siappik-select-menu::-webkit-scrollbar-track,
        .custom-dropdown-scroll::-webkit-scrollbar-track {
            background: transparent;
            margin: 6px 0;
        }
        .siappik-select-menu::-webkit-scrollbar-thumb,
        .custom-dropdown-scroll::-webkit-scrollbar-thumb {
            background-color: #CBD5E1;
            border-radius: 9999px;
            border: 1px solid transparent;
            background-clip: content-box;
        }
        .siappik-select-menu::-webkit-scrollbar-thumb:hover,
        .custom-dropdown-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #1E4FA8;
        }
        /* Custom Branded Scrollbar — Deep Midnight Navy Sidebar */
        .sidebar-navy-scroll::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-button {
            display: none;
            width: 0;
            height: 0;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-track {
            background: #061B44;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-thumb {
            background-color: #64748B;
            border-radius: 9999px;
            border: 0;
        }
        .sidebar-navy-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #94A3B8;
        }
        /* Firefox-only fallback (tidak mengganggu Chrome/Edge ::-webkit-scrollbar) */
        @supports not selector(::-webkit-scrollbar) {
            * {
                scrollbar-width: thin;
                scrollbar-color: #CBD5E1 transparent;
            }
            .sidebar-navy-scroll {
                scrollbar-width: thin;
                scrollbar-color: #64748B #061B44;
            }
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none !important;
        }
        .no-scrollbar {
            -ms-overflow-style: none !important;
            scrollbar-width: none !important;
        }
        /* Unified Clean Dropdown Caret (▾ Royal Blue) */
        select.egov-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%231E4FA8' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 13px 13px;
            padding-right: 36px !important;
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
            #mainSidebar.sidebar-collapsed .sidebar-brand-link,
            #mainSidebar.sidebar-collapsed .sidebar-brand-text,
            #mainSidebar.sidebar-collapsed .sidebar-section-heading,
            #mainSidebar.sidebar-collapsed .sidebar-role-trigger,
            #mainSidebar.sidebar-collapsed .sidebar-item-label,
            #mainSidebar.sidebar-collapsed .sidebar-item-badge,
            #mainSidebar.sidebar-collapsed .sidebar-active-bar,
            #mainSidebar.sidebar-collapsed .sidebar-profile-meta {
                display: none !important;
            }
            #mainSidebar.sidebar-collapsed .sidebar-brand-row {
                justify-content: center !important;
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
<body class="min-h-screen bg-[#F8FAFC] antialiased overflow-x-clip overscroll-y-none">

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

        <!-- Left Sidebar Navigation (Deep Midnight Navy #061B44 + Royal Blue #1E4FA8 Active) -->
        <aside id="mainSidebar" class="fixed lg:sticky top-0 inset-y-0 left-0 z-50 w-[264px] lg:h-screen bg-[#061B44] border-r border-white/10 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-[transform,width] duration-200 ease-in-out shrink-0 text-white">
            <div class="flex-1 min-h-0 flex flex-col">
                <!-- Brand Top + Collapse Toggle -->
                <div class="sidebar-brand-wrap px-5 pt-5 pb-4 shrink-0">
                    <div class="sidebar-brand-row flex items-center justify-between gap-2.5">
                        <a href="{{ url('/') }}" class="sidebar-brand-link flex items-center gap-2 min-w-0 group focus:outline-none rounded-[6px]">
                            <img src="{{ asset('images/logo-siappik-white.svg') }}?v=1" class="sidebar-brand-text h-[42px] w-auto object-contain shrink-0" alt="Logo SI-APPIK Dinas PUPR">
                        </a>
                        <button type="button" id="sidebarCollapseBtn" onclick="toggleDesktopSidebarCollapse()" title="Ciutkan / Perlebar Sidebar" aria-label="Ciutkan atau perlebar sidebar"
                            class="hidden lg:flex w-8 h-8 rounded-[8px] bg-white/10 hover:bg-[#1E4FA8] text-white/85 hover:text-white items-center justify-center transition shrink-0 cursor-pointer outline-none focus:outline-none">
                            <i id="sidebarCollapseIcon" data-lucide="panel-left-close" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <div class="h-[1px] bg-white/10 mt-4 w-full"></div>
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
                        $sidebarUser = auth()->user();
                        $canAccessFieldTeamPage = $sidebarUser->isSuperAdmin()
                            || (in_array(strtoupper((string) $sidebarUser->role), ['PETUGAS', 'PENGAWAS'], true)
                                && $sidebarUser->currentTeam() !== null);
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
                            ['tab' => 'inprogress', 'label' => 'Diproses', 'icon' => 'hammer'],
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
                            $canAccessFieldTeamPage
                                ? ['url' => route('pengawas.team'), 'label' => 'Regu & Anggota', 'icon' => 'users', 'active' => 'pengawas.team']
                                : null,
                            ['tab' => 'spatial', 'label' => 'Peta Wilayah GIS', 'icon' => 'map-pin'],
                        ]));
                    @endphp

                    @if(auth()->user()->isSuperAdmin())
                        <div class="space-y-1">
                            <div class="sidebar-section-heading pt-0.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-[#93C5FD]/80">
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

                            <div class="sidebar-section-heading px-2 pt-3 pb-0.5 mt-2 border-t border-white/10 text-[10px] font-bold uppercase tracking-wider text-[#93C5FD]/80">
                                Operator PUPR
                            </div>
                            @include('partials.sidebar_menu_items', ['items' => $superAdminOperatorItems, 'role' => 'operator', 'activeRoute' => 'operator'])

                            <div class="sidebar-section-heading px-2 pt-3 pb-0.5 mt-2 border-t border-white/10 text-[10px] font-bold uppercase tracking-wider text-[#93C5FD]/80">
                                Personil Lapangan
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

            <!-- Profile Tile (Clean Midnight Navy Card) -->
            <div class="sidebar-profile-wrap p-4 pt-2 bg-[#061B44]">
                <div class="sidebar-profile-card p-3 rounded-[12px] bg-white/[0.06] flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white flex items-center justify-center font-outfit font-bold text-sm shrink-0">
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
                        <span class="block text-[11px] font-medium text-[#93C5FD]/85 truncate">{{ $roleLabel }}</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Content Area (Soft Ice #EEF3FA Canvas — Matching Landing & Login) -->
        <div class="flex-1 flex flex-col min-w-0 bg-[#EEF3FA]">
            <!-- Top Header Bar (Clean Pure White, Subtle Bottom Hairline, Royal Blue Accent) -->
            @php
                $topHeaderWita = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y · HH:mm') . ' WITA';
            @endphp
            <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-xs border-b border-[#E2E8F0]/80 h-[68px] flex items-center justify-between gap-3 px-5 sm:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button onclick="toggleSidebar()" class="lg:hidden w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] inline-flex items-center justify-center transition shrink-0">
                        <i data-lucide="menu" class="w-4 h-4"></i>
                    </button>
                    <h1 class="font-outfit font-bold text-[17px] sm:text-[19px] text-[#0F172A] tracking-[-0.015em] truncate">
                        @yield('header_title', 'Sistem Pengaduan')
                    </h1>
                    @hasSection('header_badge')
                        <span id="topHeaderBadgePill" class="hidden sm:inline-flex items-center px-3 h-[26px] rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11.5px] font-semibold whitespace-nowrap shrink-0">
                            @yield('header_badge')
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline-flex items-center h-9 px-3.5 rounded-full bg-[#F8FAFC] text-[#475569] text-[12px] font-medium whitespace-nowrap">
                        <span class="live-wita-clock">{{ $topHeaderWita }}</span>
                    </span>
                    <a href="{{ route('logout') }}" class="h-9 px-4 rounded-full bg-[#334155] hover:bg-[#DC2626] text-white text-[12px] font-semibold transition-colors flex items-center gap-1.5 border-0">
                        <span>Keluar</span>
                    </a>
                </div>
            </header>

            <!-- Main Page Content -->
            <main class="flex-1 w-full {{ request()->is('/') ? '' : 'max-w-[1440px] mx-auto px-5 sm:px-8 pb-12' }}">
                @yield('content')
            </main>

            <footer class="border-t border-[#E2E8F0]/70 bg-[#EEF3FA] py-4 px-6 text-center text-xs text-[#64748B]">
                © 2026 Pemerintah Kabupaten • Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
            </footer>
        </div>
    </div>

@else
    <!-- Halaman Publik (Tanpa Sidebar - SI-APPIK E-Gov Blue & Cream 1:1) -->
    <div class="min-h-full flex flex-col justify-between {{ request()->routeIs('login') ? 'bg-[#EEF3FA]' : 'bg-white' }}">
        @if(!request()->routeIs('login'))
            <!-- Public Top Navbar: Transparent over Hero -> Crisp White (#FFFFFF) on Scroll -->
            <div id="publicNavWrapper" class="fixed top-0 left-0 right-0 z-40 w-full transition-all duration-300 smooth-ease">
                <header id="publicHeader" class="bg-transparent text-white w-full transition-colors duration-300 smooth-ease">
                    <div class="max-w-[1280px] mx-auto px-4 sm:px-6 xl:px-0 h-[72px] md:h-[82px] flex items-center justify-between gap-4 relative">
                        <!-- Left Group: Wordmark Logo SI-APPIK + Compact Nav Links (Close Grouping like Reference) -->
                        <div class="flex items-center gap-8 lg:gap-11 h-full min-w-0">
                            <a href="{{ url('/') }}" data-home-link="true" class="flex items-center rounded-[6px] shrink-0 group outline-none focus:outline-none">
                                <img id="publicLogoWhite" src="{{ asset('images/logo-siappik-white.svg') }}?v=1" class="h-[42px] md:h-[46px] w-auto object-contain transition-opacity duration-200" alt="Logo SI-APPIK Dinas PUPR">
                                <img id="publicLogoDark" src="{{ asset('images/logo-siappik-dark.svg') }}?v=1" class="hidden h-[42px] md:h-[46px] w-auto object-contain transition-opacity duration-200" alt="Logo SI-APPIK Dinas PUPR">
                            </a>

                            <!-- Desktop Nav Links -->
                            <nav id="publicDesktopNav" class="hidden md:flex items-center gap-6 lg:gap-7 h-full text-[14px] font-medium text-white/85" aria-label="Navigasi Utama">
                                <a href="{{ url('/') }}" data-nav-target="top" data-home-link="true" class="public-nav-link relative inline-flex items-center font-semibold text-white transition-colors duration-200 outline-none focus:outline-none">Beranda</a>
                                <a href="{{ url('/') }}#kategori-infrastruktur" data-nav-target="kategori-infrastruktur" class="public-nav-link relative inline-flex items-center hover:text-white transition-colors duration-200 whitespace-nowrap outline-none focus:outline-none">Bidang Layanan</a>
                                <a href="{{ url('/') }}#mapSectionContainer" data-nav-target="mapSectionContainer" class="public-nav-link relative inline-flex items-center hover:text-white transition-colors duration-200 whitespace-nowrap outline-none focus:outline-none">Peta Sebaran</a>
                                <a href="{{ url('/') }}#alur-penanganan" data-nav-target="alur-penanganan" class="public-nav-link relative inline-flex items-center hover:text-white transition-colors duration-200 whitespace-nowrap outline-none focus:outline-none">Alur Penanganan</a>
                                <a href="{{ url('/') }}#download-app" data-nav-target="download-app" class="public-nav-link relative inline-flex items-center hover:text-white transition-colors duration-200 whitespace-nowrap outline-none focus:outline-none">Aplikasi Mobile</a>
                            </nav>
                        </div>

                        <!-- Right Circular Search Button + Clean Mobile Burger Icon + Desktop Royal Blue Pill CTA -->
                        <div class="flex items-center gap-2.5 shrink-0">
                            <button type="button" id="publicSearchTriggerBtn" onclick="if(typeof openLandingSearchOverlay==='function'){openLandingSearchOverlay();}" aria-label="Cari Aduan atau Nomor Tiket" title="Cari Aduan (Tekan /)"
                                class="w-[40px] h-[40px] rounded-full border border-white/60 bg-[#061B44]/40 hover:bg-[#061B44]/65 active:scale-[0.97] text-white inline-flex items-center justify-center transition-all duration-200 cursor-pointer outline-none focus:outline-none">
                                <svg class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            </button>

                            <button type="button" id="publicBurgerBtn" onclick="togglePublicMobileMenu()" aria-label="Buka Menu Navigasi" aria-expanded="false" aria-controls="publicMobileMenu"
                                class="md:hidden w-[40px] h-[40px] rounded-full bg-transparent hover:bg-white/10 active:scale-[0.96] text-white inline-flex items-center justify-center transition-colors duration-200 cursor-pointer border-0 outline-none focus:outline-none">
                                <svg id="publicBurgerIconOpen" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true">
                                    <line x1="4" y1="7" x2="20" y2="7"/>
                                    <line x1="4" y1="12" x2="20" y2="12"/>
                                    <line x1="4" y1="17" x2="20" y2="17"/>
                                </svg>
                                <svg id="publicBurgerIconClose" class="hidden w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <line x1="6" y1="6" x2="18" y2="18"/>
                                    <line x1="18" y1="6" x2="6" y2="18"/>
                                </svg>
                            </button>

                            @auth
                                <a href="{{ (auth()->user()->isSuperAdmin() || auth()->user()->isKepalaDinas() || auth()->user()->isBupati()) ? route('admin.dashboard') : (auth()->user()->isOperator() ? route('operator.dashboard') : route('petugas.dashboard')) }}"
                                    class="hidden md:inline-flex px-5 h-[42px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[13.5px] transition-all duration-200 items-center gap-2 whitespace-nowrap shrink-0 outline-none focus:outline-none">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                                    <span class="whitespace-nowrap">Dashboard</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" title="Masuk Portal" aria-label="Masuk Portal"
                                    class="hidden md:inline-flex px-6 h-[42px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[13.5px] transition-all duration-200 items-center justify-center whitespace-nowrap shrink-0 outline-none focus:outline-none">
                                    <span class="whitespace-nowrap">Masuk Portal</span>
                                </a>
                            @endauth
                        </div>
                    </div>

                    <!-- Mobile Dropdown Menu (Pure Clean White Drawer — Matching Reference) -->
                    <div id="publicMobileMenu" class="md:hidden overflow-hidden bg-white shadow-[0_20px_44px_rgba(6,27,68,0.16)] px-6 transition-all duration-300 smooth-ease" style="max-height: 0px; opacity: 0; padding-top: 0px; padding-bottom: 0px; transform: translateY(-6px);">
                        <nav class="space-y-1" aria-label="Menu Mobile">
                            <a href="{{ url('/') }}" data-nav-target="top" data-home-link="true" onclick="closePublicMobileMenu()" class="public-mobile-link block py-3 text-[15.5px] font-semibold text-[#1E4FA8] transition-colors duration-200 outline-none focus:outline-none">Beranda</a>
                            <a href="{{ url('/') }}#kategori-infrastruktur" data-nav-target="kategori-infrastruktur" onclick="closePublicMobileMenu()" class="public-mobile-link block py-3 text-[15.5px] font-medium text-[#0F172A] hover:text-[#1E4FA8] transition-colors duration-200">Bidang Layanan</a>
                            <a href="{{ url('/') }}#mapSectionContainer" data-nav-target="mapSectionContainer" onclick="closePublicMobileMenu()" class="public-mobile-link block py-3 text-[15.5px] font-medium text-[#0F172A] hover:text-[#1E4FA8] transition-colors duration-200">Peta Sebaran</a>
                            <a href="{{ url('/') }}#alur-penanganan" data-nav-target="alur-penanganan" onclick="closePublicMobileMenu()" class="public-mobile-link block py-3 text-[15.5px] font-medium text-[#0F172A] hover:text-[#1E4FA8] transition-colors duration-200">Alur Penanganan</a>
                            <a href="{{ url('/') }}#download-app" data-nav-target="download-app" onclick="closePublicMobileMenu()" class="public-mobile-link block py-3 text-[15.5px] font-medium text-[#0F172A] hover:text-[#1E4FA8] transition-colors duration-200">Aplikasi Mobile</a>
                        </nav>
                        <div class="pt-4 mt-2 border-t border-[#F1F5F9]">
                            @auth
                                <a href="{{ (auth()->user()->isSuperAdmin() || auth()->user()->isKepalaDinas() || auth()->user()->isBupati()) ? route('admin.dashboard') : (auth()->user()->isOperator() ? route('operator.dashboard') : route('petugas.dashboard')) }}"
                                    onclick="closePublicMobileMenu()"
                                    class="w-full h-[42px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[13.5px] inline-flex items-center justify-center gap-2 transition-colors">
                                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                                    <span>Dashboard</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" onclick="closePublicMobileMenu()"
                                    class="w-full h-[42px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[13.5px] inline-flex items-center justify-center transition-colors">
                                    Masuk Portal
                                </a>
                            @endauth
                        </div>
                    </div>
                </header>
            </div>
            <script>
                let isPublicMobileMenuOpen = false;
                let currentPublicActiveNav = 'top';

                function syncPublicNavLinkColors(isSolidLight) {
                    document.querySelectorAll('.public-nav-link').forEach(link => {
                        const isMatch = link.getAttribute('data-nav-target') === currentPublicActiveNav;
                        link.classList.remove('text-white', 'text-white/85', 'text-white/80', 'text-[#1E4FA8]', 'text-[#334155]', 'hover:text-white', 'hover:text-[#1E4FA8]', 'font-semibold', 'font-medium');
                        if (isSolidLight) {
                            if (isMatch) {
                                link.classList.add('text-[#1E4FA8]', 'font-semibold');
                            } else {
                                link.classList.add('text-[#334155]', 'hover:text-[#1E4FA8]', 'font-medium');
                            }
                        } else {
                            if (isMatch) {
                                link.classList.add('text-white', 'font-semibold');
                            } else {
                                link.classList.add('text-white/80', 'hover:text-white', 'font-medium');
                            }
                        }
                    });
                }

                function syncPublicHeaderBackground() {
                    const navWrapper = document.getElementById('publicNavWrapper');
                    const headerEl = document.getElementById('publicHeader');
                    const logoWhite = document.getElementById('publicLogoWhite');
                    const logoDark = document.getElementById('publicLogoDark');
                    const searchBtn = document.getElementById('publicSearchTriggerBtn');
                    const burgerBtn = document.getElementById('publicBurgerBtn');
                    if (!navWrapper || !headerEl) return;
                    const scrolled = (window.scrollY || 0) > 24;
                    const isSolidLight = scrolled;

                    if (isSolidLight) {
                        headerEl.style.backgroundColor = 'rgba(255, 255, 255, 0.98)';
                        headerEl.style.borderBottom = isPublicMobileMenuOpen ? '1px solid #F1F5F9' : '1px solid #E2E8F0';
                        navWrapper.classList.add('shadow-[0_4px_20px_rgba(15,23,42,0.06)]');
                        if (logoWhite) logoWhite.classList.add('hidden');
                        if (logoDark) logoDark.classList.remove('hidden');
                        if (searchBtn) {
                            searchBtn.className = 'w-[40px] h-[40px] rounded-full border border-[#CBD5E1] bg-white hover:bg-[#EEF3FA] hover:border-[#1E4FA8]/45 shadow-[0_2px_8px_rgba(15,23,42,0.06)] active:scale-[0.97] text-[#0F172A] hover:text-[#1E4FA8] inline-flex items-center justify-center transition-all duration-200 cursor-pointer outline-none focus:outline-none';
                        }
                        if (burgerBtn) {
                            burgerBtn.className = 'md:hidden w-[40px] h-[40px] rounded-full bg-transparent hover:bg-[#F1F5F9] active:scale-[0.96] text-[#0F172A] inline-flex items-center justify-center transition-colors duration-200 cursor-pointer border-0 outline-none focus:outline-none';
                        }
                    } else if (isPublicMobileMenuOpen) {
                        headerEl.style.backgroundColor = 'rgba(6, 27, 68, 0.86)';
                        headerEl.style.borderBottom = '1px solid rgba(255, 255, 255, 0.08)';
                        navWrapper.classList.remove('shadow-[0_4px_20px_rgba(15,23,42,0.06)]');
                        if (logoWhite) logoWhite.classList.remove('hidden');
                        if (logoDark) logoDark.classList.add('hidden');
                        if (searchBtn) {
                            searchBtn.className = 'w-[40px] h-[40px] rounded-full border border-white/60 bg-[#061B44]/40 hover:bg-[#061B44]/65 active:scale-[0.97] text-white inline-flex items-center justify-center transition-all duration-200 cursor-pointer outline-none focus:outline-none';
                        }
                        if (burgerBtn) {
                            burgerBtn.className = 'md:hidden w-[40px] h-[40px] rounded-full bg-transparent hover:bg-white/10 active:scale-[0.96] text-white inline-flex items-center justify-center transition-colors duration-200 cursor-pointer border-0 outline-none focus:outline-none';
                        }
                    } else {
                        headerEl.style.backgroundColor = 'transparent';
                        headerEl.style.borderBottom = '1px solid transparent';
                        navWrapper.classList.remove('shadow-[0_4px_20px_rgba(15,23,42,0.06)]', 'shadow-[0_10px_28px_rgba(6,27,68,0.28)]');
                        if (logoWhite) logoWhite.classList.remove('hidden');
                        if (logoDark) logoDark.classList.add('hidden');
                        if (searchBtn) {
                            searchBtn.className = 'w-[40px] h-[40px] rounded-full border border-white/60 bg-[#061B44]/40 hover:bg-[#061B44]/65 active:scale-[0.97] text-white inline-flex items-center justify-center transition-all duration-200 cursor-pointer outline-none focus:outline-none';
                        }
                        if (burgerBtn) {
                            burgerBtn.className = 'md:hidden w-[40px] h-[40px] rounded-full bg-transparent hover:bg-white/10 active:scale-[0.96] text-white inline-flex items-center justify-center transition-colors duration-200 cursor-pointer border-0 outline-none focus:outline-none';
                        }
                    }
                    syncPublicNavLinkColors(isSolidLight);
                }

                function applyPublicMobileMenuState(open) {
                    const menu = document.getElementById('publicMobileMenu');
                    const btn = document.getElementById('publicBurgerBtn');
                    const iconOpen = document.getElementById('publicBurgerIconOpen');
                    const iconClose = document.getElementById('publicBurgerIconClose');
                    isPublicMobileMenuOpen = open;
                    if (menu) {
                        if (open) {
                            menu.style.maxHeight = '420px';
                            menu.style.opacity = '1';
                            menu.style.paddingTop = '16px';
                            menu.style.paddingBottom = '20px';
                            menu.style.transform = 'translateY(0)';
                        } else {
                            menu.style.maxHeight = '0px';
                            menu.style.opacity = '0';
                            menu.style.paddingTop = '0px';
                            menu.style.paddingBottom = '0px';
                            menu.style.transform = 'translateY(-4px)';
                        }
                    }
                    if (btn) {
                        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                        btn.setAttribute('aria-label', open ? 'Tutup Menu Navigasi' : 'Buka Menu Navigasi');
                    }
                    if (iconOpen) iconOpen.classList.toggle('hidden', open);
                    if (iconClose) iconClose.classList.toggle('hidden', !open);
                    syncPublicHeaderBackground();
                }
                function togglePublicMobileMenu() {
                    applyPublicMobileMenuState(!isPublicMobileMenuOpen);
                }
                function closePublicMobileMenu() {
                    applyPublicMobileMenuState(false);
                }

                // Scroll-Spy Navbar + Transparent-to-White Header (Desktop & Mobile)
                document.addEventListener('DOMContentLoaded', () => {
                    const sectionIds = ['top', 'kategori-infrastruktur', 'mapSectionContainer', 'alur-penanganan', 'download-app'];
                    const sections = sectionIds.map(id => document.getElementById(id)).filter(Boolean);

                    const setActiveNav = (activeId) => {
                        currentPublicActiveNav = activeId;
                        const isSolidLight = (window.scrollY || 0) > 24;
                        syncPublicNavLinkColors(isSolidLight);
                        document.querySelectorAll('.public-mobile-link').forEach(link => {
                            const isMatch = link.getAttribute('data-nav-target') === activeId;
                            if (isMatch) {
                                link.classList.add('text-[#1E4FA8]', 'font-semibold');
                                link.classList.remove('text-[#0F172A]', 'font-medium');
                            } else {
                                link.classList.remove('text-[#1E4FA8]', 'font-semibold');
                                link.classList.add('text-[#0F172A]', 'font-medium');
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

                    const isHomePath = () => (window.location.pathname === '/' || window.location.pathname === '');
                    const cleanHomeUrl = () => {
                        if (history.replaceState) {
                            history.replaceState(null, '', window.location.pathname + window.location.search);
                        }
                    };

                    if (isHomePath() && window.location.hash === '#top') {
                        cleanHomeUrl();
                    }

                    document.querySelectorAll('.public-nav-link, .public-mobile-link, [data-home-link="true"]').forEach(link => {
                        link.addEventListener('click', (e) => {
                            const isHomeBtn = link.getAttribute('data-home-link') === 'true' || link.getAttribute('data-nav-target') === 'top';
                            if (isHomeBtn && isHomePath()) {
                                e.preventDefault();
                                setActiveNav('top');
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                cleanHomeUrl();
                                link.blur();
                                return;
                            }
                            const targetId = link.getAttribute('data-nav-target');
                            const targetEl = targetId ? document.getElementById(targetId) : null;
                            if (targetEl && isHomePath()) {
                                e.preventDefault();
                                setActiveNav(targetId);
                                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                                if (history.replaceState) {
                                    history.replaceState(null, '', '#' + targetId);
                                }
                                link.blur();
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
        <footer class="bg-transparent text-[#0F3D4C]">
            <div class="max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0">
                <div class="h-[1px] bg-[#E2E8F0] w-full"></div>
                <div class="py-7 md:h-[108px] flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo-siappik-dark.svg') }}" class="h-[34px] w-auto object-contain shrink-0" alt="Logo SI-APPIK">
                        <div>
                            <span class="font-outfit font-bold text-[15px] text-[#061B44] block leading-tight">SI-APPIK Kabupaten</span>
                            <span class="text-[12px] text-[#475569] block mt-0.5">&copy; 2026 Pemerintah Kabupaten &bull; Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)</span>
                        </div>
                    </div>
                    <div class="hidden md:flex items-center gap-7 text-[12.5px] font-normal text-[#475569]">
                        <a href="{{ url('/') }}" data-home-link="true" class="hover:text-[#0F3D4C] transition">Beranda</a>
                        <a href="{{ url('/') }}#kategori-infrastruktur" class="hover:text-[#0F3D4C] transition">Bidang Layanan</a>
                        <a href="{{ url('/') }}#mapSectionContainer" class="hover:text-[#0F3D4C] transition">Peta Sebaran</a>
                        <a href="{{ url('/') }}#alur-penanganan" class="hover:text-[#0F3D4C] transition">Alur Penanganan</a>
                        <a href="{{ route('login') }}" class="text-[#0F172A] hover:text-[#0F3D4C] font-semibold transition">Masuk Portal</a>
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
                el.classList.toggle('bg-[#1E4FA8]', isMatch);
                el.classList.toggle('text-white', isMatch);
                el.classList.toggle('font-semibold', isMatch);
                el.classList.toggle('text-white/75', !isMatch);
                el.classList.toggle('font-medium', !isMatch);
                el.classList.toggle('hover:bg-white/10', !isMatch);
                el.classList.toggle('hover:text-white', !isMatch);
                const ico = el.querySelector('.sidebar-collapsed-icon');
                if (ico) {
                    ico.classList.toggle('text-white', isMatch);
                    ico.classList.toggle('text-white/75', !isMatch);
                }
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
    <!-- Modal Aktivasi Login Pertama Kali (SI-APPIK Clean Modal System) -->
    <div id="firstLoginModal" class="fixed inset-0 z-[999999] flex items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px] select-none overflow-y-auto overscroll-contain">
        <div class="bg-white rounded-[20px] max-w-lg w-full shadow-[0_24px_64px_rgba(6,27,68,0.22)] overflow-hidden my-auto">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-[#F1F5F9] bg-white flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-tight">
                            Verifikasi Akun Baru
                        </h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[10px] font-bold uppercase tracking-wide">
                            {{ str_replace('_', ' ', auth()->user()->role) }}
                        </span>
                    </div>
                    <p class="text-[11.5px] text-[#64748B] mt-0.5 truncate">
                        Lengkapi identitas dan buat kata sandi baru untuk melanjutkan
                    </p>
                </div>
            </div>

            <!-- Modal Form Body -->
            <form id="firstLoginSetupForm" method="POST" action="{{ route('profile.first-login.setup') }}">
                @csrf
                <div class="p-6 space-y-4 bg-white">
                    @if($errors->any())
                    <div class="p-3 rounded-[8px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-xs space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-[#DC2626]"></i>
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
                        <div>
                            <label class="block text-xs font-bold text-[#0F172A] mb-1.5">
                                Nama Lengkap <span class="text-[#DC2626]">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                                placeholder="Nama sesuai SK / identitas"
                                class="w-full px-3 py-2.5 text-xs font-semibold rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9] focus:bg-white text-[#0F172A] focus:border-[#0F3D4C] focus:outline-none transition">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#0F172A] mb-1.5">
                                Nomor WhatsApp Aktif <span class="text-[#DC2626]">*</span>
                            </label>
                            <div class="relative">
                                <input type="tel" name="phone" id="setupPhoneInput"
                                    value="{{ old('phone', auth()->user()->phone) }}" required
                                    maxlength="13"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full px-3 py-2.5 text-xs font-mono font-semibold rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9] focus:bg-white text-[#0F172A] focus:border-[#0F3D4C] focus:outline-none transition">
                            </div>
                            <p class="text-[11px] text-[#64748B] mt-1">Format standar Indonesia diawali 08 (10–13 digit angka).</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-0.5">
                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">
                                    Sandi Baru <span class="text-[#DC2626]">*</span>
                                </label>
                                <div class="relative">
                                    <input type="password" name="password" id="setupNewPassInput" required minlength="8" autocomplete="new-password"
                                        aria-describedby="setupNewPassHelp setupNewPassError"
                                        placeholder="Min. 8 karakter (A-Z, a-z, 0-9)"
                                        class="w-full pl-3 pr-9 py-2.5 text-xs rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9] focus:bg-white text-[#0F172A] focus:border-[#0F3D4C] focus:outline-none transition">
                                    <button type="button" onclick="toggleSetupPass('setupNewPassInput', 'eyeIconSetup1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                                        <i id="eyeIconSetup1" data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <p id="setupNewPassHelp" class="mt-1 text-[10.5px] leading-relaxed text-[#475569]">Minimal 8 karakter, mengandung huruf besar, huruf kecil, dan angka.</p>
                                <p id="setupNewPassError" class="hidden mt-1 text-[11px] font-semibold text-[#B91C1C]" role="alert"></p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#0F172A] mb-1.5">
                                    Ulangi Sandi <span class="text-[#DC2626]">*</span>
                                </label>
                                <div class="relative">
                                    <input type="password" name="password_confirmation" id="setupConfirmPassInput" required minlength="8" autocomplete="new-password"
                                        aria-describedby="setupConfirmPassError"
                                        placeholder="Ulangi sandi baru"
                                        class="w-full pl-3 pr-9 py-2.5 text-xs rounded-[8px] border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9] focus:bg-white text-[#0F172A] focus:border-[#0F3D4C] focus:outline-none transition">
                                    <button type="button" onclick="toggleSetupPass('setupConfirmPassInput', 'eyeIconSetup2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                                        <i id="eyeIconSetup2" data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <p id="setupConfirmPassError" class="hidden mt-1 text-[11px] font-semibold text-[#B91C1C]" role="alert"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Tombol -->
                <div class="px-6 py-4 bg-white border-t border-[#F1F5F9]">
                    <button type="submit"
                        class="w-full h-[44px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E3A8A]">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Simpan dan lanjutkan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (() => {
            const form = document.getElementById('firstLoginSetupForm');
            const password = document.getElementById('setupNewPassInput');
            const confirmation = document.getElementById('setupConfirmPassInput');
            const passwordError = document.getElementById('setupNewPassError');
            const confirmationError = document.getElementById('setupConfirmPassError');
            if (!form || !password || !confirmation || !passwordError || !confirmationError) return;

            let attemptedSubmit = false;
            const validatePasswords = () => {
                const value = password.value;
                const passwordIssues = [];
                if (value.length < 8) passwordIssues.push('Sandi harus terdiri dari minimal 8 karakter.');
                if (!/[A-Z]/.test(value)) passwordIssues.push('Tambahkan minimal satu huruf besar.');
                if (!/[a-z]/.test(value)) passwordIssues.push('Tambahkan minimal satu huruf kecil.');
                if (!/[0-9]/.test(value)) passwordIssues.push('Tambahkan minimal satu angka.');
                if (value.trim().toLowerCase() === 'password') passwordIssues.push('Sandi baru tidak boleh sama dengan sandi awal.');

                const confirmationIssue = confirmation.value && confirmation.value !== value
                    ? 'Konfirmasi belum sama dengan sandi baru.'
                    : '';
                passwordError.textContent = passwordIssues.join(' ');
                passwordError.classList.toggle('hidden', passwordIssues.length === 0);
                confirmationError.textContent = confirmationIssue;
                confirmationError.classList.toggle('hidden', !confirmationIssue);
                password.setAttribute('aria-invalid', passwordIssues.length ? 'true' : 'false');
                confirmation.setAttribute('aria-invalid', confirmationIssue ? 'true' : 'false');
                return passwordIssues.length === 0 && !confirmationIssue;
            };

            form.addEventListener('submit', event => {
                attemptedSubmit = true;
                if (!validatePasswords()) {
                    event.preventDefault();
                    (passwordError.classList.contains('hidden') ? confirmation : password).focus();
                }
            });
            password.addEventListener('input', () => { if (attemptedSubmit) validatePasswords(); });
            confirmation.addEventListener('input', () => { if (attemptedSubmit) validatePasswords(); });
        })();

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

    @if(!request()->routeIs('login') && (session('success') || session('info') || session('error') || (isset($errors) && $errors->any())))
    <!-- Floating Bottom-Right Toast Notification (V2 Flat Crisp Design, Auto-Dismiss 4s) -->
    <div id="globalToastStack" aria-live="polite" aria-atomic="false" class="fixed bottom-5 right-5 z-[999999] flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none">
        @if(session('success'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#047857] rounded-[12px] px-4 py-3 transition-all duration-300"
             @if(str_contains((string) session('success'), 'Sandi sementara:')) data-persist="1" @endif>
            <div class="w-8 h-8 rounded-full bg-[#ECFDF5] text-[#047857] flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Berhasil</p>
                <p class="text-[11.5px] text-[#475569] mt-0.5 leading-snug">{{ session('success') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(session('info'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#1E4FA8] rounded-[12px] px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center shrink-0">
                <i data-lucide="info" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Informasi</p>
                <p class="text-[11.5px] text-[#475569] mt-0.5 leading-snug">{{ session('info') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(isset($errors) && $errors->any() && !session('error'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#DC2626] rounded-[12px] px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-full bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center shrink-0">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Data belum bisa disimpan</p>
                <ul class="text-[11.5px] text-[#475569] mt-0.5 leading-snug list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        @endif

        @if(session('error'))
        <div class="global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#DC2626] rounded-[12px] px-4 py-3 transition-all duration-300">
            <div class="w-8 h-8 rounded-full bg-[#FEF2F2] text-[#DC2626] flex items-center justify-center shrink-0">
                <i data-lucide="alert-circle" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Perhatian</p>
                <p class="text-[11.5px] text-[#475569] mt-0.5 leading-snug">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast').remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer" aria-label="Tutup">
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

    <!-- Global Custom Form Validation (Menggantikan tooltip default browser "Please fill out this field.") -->
    <style>
        .siappik-field-error {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
            color: #DC2626;
            animation: siappikErrIn 0.16s ease-out;
        }
        .siappik-field-error svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }
        @keyframes siappikErrIn {
            from { opacity: 0; transform: translateY(-2px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .siappik-input-invalid {
            border-color: #DC2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
            background-color: #FEF2F2 !important;
        }
    </style>
    <script>
        (function() {
            const activeBatches = new WeakMap();

            function getValidationMessage(field) {
                if (field.dataset && field.dataset.errorMessage) {
                    return field.dataset.errorMessage;
                }
                const v = field.validity;
                if (!v) return 'Mohon periksa kembali isian ini.';
                if (v.customError && field.validationMessage) {
                    return field.validationMessage;
                }
                if (v.valueMissing) {
                    if (field.tagName === 'SELECT') return 'Silakan pilih salah satu opsi.';
                    if (field.type === 'checkbox' || field.type === 'radio') return 'Harap centang pilihan ini terlebih dahulu.';
                    if (field.type === 'password') return 'Kata sandi wajib diisi.';
                    if (field.type === 'email') return 'Alamat email wajib diisi.';
                    if (field.id === 'email' || field.name === 'email') return 'Email atau username wajib diisi.';
                    return 'Kolom ini wajib diisi.';
                }
                if (v.typeMismatch) {
                    if (field.type === 'email') return 'Format alamat email tidak valid.';
                    if (field.type === 'url') return 'Format tautan URL tidak valid.';
                    return 'Format isian tidak valid.';
                }
                if (v.tooShort) {
                    return `Minimal ${field.minLength} karakter.`;
                }
                if (v.tooLong) {
                    return `Maksimal ${field.maxLength} karakter.`;
                }
                if (v.rangeUnderflow || v.rangeOverflow) {
                    const hasMin = field.min !== '';
                    const hasMax = field.max !== '';
                    if (hasMin && hasMax) return `Nilai harus antara ${field.min} hingga ${field.max}.`;
                    if (hasMin) return `Nilai minimal ${field.min}.`;
                    if (hasMax) return `Nilai maksimal ${field.max}.`;
                    return 'Nilai berada di luar batas yang diizinkan.';
                }
                if (v.stepMismatch) {
                    return 'Nilai tidak sesuai kelipatan yang ditentukan.';
                }
                if (v.patternMismatch) {
                    return field.title ? field.title : 'Format isian tidak sesuai.';
                }
                return 'Mohon lengkapi kolom ini dengan benar.';
            }

            function resolveValidationTargets(field) {
                if (field.classList && field.classList.contains('siappik-native-sr')) {
                    const wrap = field.closest('.siappik-select-wrap');
                    if (wrap) {
                        return {
                            anchor: wrap,
                            visual: wrap.querySelector('.siappik-select-trigger') || wrap,
                            focusEl: wrap.querySelector('.siappik-select-trigger') || wrap
                        };
                    }
                }
                if (field.type === 'checkbox' || field.type === 'radio') {
                    const lbl = field.closest('label');
                    return { anchor: lbl || field, visual: field, focusEl: field };
                }
                const parent = field.parentElement;
                if (parent && parent.tagName === 'DIV') {
                    const pCls = parent.className || '';
                    const hasIconSibling = Boolean(parent.querySelector('svg, i[data-lucide], button'));
                    if ((/\brelative\b/.test(pCls) || /\binline-flex\b/.test(pCls) || /\bflex\b/.test(pCls)) && hasIconSibling) {
                        return { anchor: parent, visual: field, focusEl: field };
                    }
                }
                return { anchor: field, visual: field, focusEl: field };
            }

            function clearFieldError(field) {
                if (!field) return;
                const { anchor, visual } = resolveValidationTargets(field);
                if (visual) visual.classList.remove('siappik-input-invalid');
                if (field.removeAttribute) field.removeAttribute('aria-invalid');
                const next = anchor ? anchor.nextElementSibling : null;
                if (next && next.classList && next.classList.contains('siappik-field-error')) {
                    next.remove();
                }
            }

            function clearFormErrors(form) {
                if (!form) return;
                form.querySelectorAll('.siappik-field-error').forEach(el => el.remove());
                form.querySelectorAll('.siappik-input-invalid').forEach(el => el.classList.remove('siappik-input-invalid'));
                form.querySelectorAll('[aria-invalid="true"]').forEach(el => el.removeAttribute('aria-invalid'));
            }

            function showFieldError(field, message) {
                clearFieldError(field);
                const { anchor, visual } = resolveValidationTargets(field);
                if (visual) visual.classList.add('siappik-input-invalid');
                if (field.setAttribute) field.setAttribute('aria-invalid', 'true');

                const err = document.createElement('p');
                err.className = 'siappik-field-error';
                err.setAttribute('role', 'alert');
                err.innerHTML =
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                    '<circle cx="12" cy="12" r="10"></circle>' +
                    '<line x1="12" y1="8" x2="12" y2="12"></line>' +
                    '<line x1="12" y1="16" x2="12.01" y2="16"></line>' +
                    '</svg><span></span>';
                err.querySelector('span').textContent = message;

                if (anchor && anchor.parentNode) {
                    anchor.insertAdjacentElement('afterend', err);
                }
            }

            document.addEventListener('invalid', function(e) {
                const field = e.target;
                if (!field || !field.validity) return;
                e.preventDefault();

                const form = field.form || document;
                let batch = activeBatches.get(form);
                if (!batch) {
                    clearFormErrors(form);
                    batch = { focused: false };
                    activeBatches.set(form, batch);
                    setTimeout(() => activeBatches.delete(form), 0);
                }

                showFieldError(field, getValidationMessage(field));

                if (!batch.focused) {
                    batch.focused = true;
                    const { focusEl } = resolveValidationTargets(field);
                    if (focusEl && typeof focusEl.focus === 'function') {
                        try {
                            focusEl.focus({ preventScroll: false });
                        } catch (_) {
                            focusEl.focus();
                        }
                    }
                }
            }, true);

            document.addEventListener('input', function(e) {
                if (e.target && e.target.validity) {
                    clearFieldError(e.target);
                }
            }, true);

            document.addEventListener('change', function(e) {
                if (e.target && e.target.validity) {
                    clearFieldError(e.target);
                }
            }, true);

            document.addEventListener('reset', function(e) {
                if (e.target && e.target.tagName === 'FORM') {
                    clearFormErrors(e.target);
                }
            }, true);

            window.clearSiappikFieldError = clearFieldError;
            window.clearSiappikFormErrors = clearFormErrors;
        })();
    </script>

    @if($showSidebar)
    <!-- Global Custom Floating Dropdown (Seragam Landing Page 15-Kecamatan di Semua Halaman Portal) -->
    <style>
        .siappik-native-sr {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
            pointer-events: none !important;
        }
        .siappik-select-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            min-width: 0;
        }
        .siappik-select-wrap.hidden {
            display: none !important;
        }
        .siappik-select-trigger {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            width: 100%;
            text-align: left;
            cursor: pointer;
            outline: none !important;
            user-select: none;
            transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
        }
        .siappik-select-trigger:focus {
            outline: none !important;
        }
        .siappik-select-trigger:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .siappik-select-chevron {
            flex-shrink: 0;
            transition: transform 0.16s ease;
            color: #1E4FA8;
        }
        .siappik-select-trigger[aria-expanded="true"] .siappik-select-chevron {
            transform: rotate(180deg);
        }
        .siappik-select-menu {
            position: fixed;
            z-index: 100050;
            background: #FFFFFF;
            border: 0;
            border-radius: 16px;
            box-shadow: 0 18px 46px rgba(15, 23, 42, 0.16);
            padding: 8px;
            max-height: 280px;
            overflow-y: auto;
            box-sizing: border-box;
            animation: siappikDropIn 0.14s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes siappikDropIn {
            from { opacity: 0; transform: translateY(-4px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .siappik-select-opt {
            width: 100%;
            text-align: left;
            padding: 8px 12px;
            border-radius: 10px;
            border: 0;
            background: transparent;
            color: #0F172A;
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.35;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            cursor: pointer;
            transition: background-color 0.12s ease, color 0.12s ease;
        }
        .siappik-select-opt:hover:not(:disabled) {
            background: #F8FAFC;
            color: #0F172A;
        }
        .siappik-select-opt.is-active {
            background: #EEF3FA;
            color: #1E4FA8;
            font-weight: 600;
        }
        .siappik-select-opt:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .siappik-select-group-label {
            padding: 6px 12px 3px;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748B;
        }
    </style>
    <script>
        (function() {
            const nativeValueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            const nativeIndexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');

            let activeMenu = null;
            let activeTrigger = null;

            function closeActiveSelectMenu() {
                if (activeMenu) {
                    activeMenu.remove();
                    activeMenu = null;
                }
                if (activeTrigger) {
                    activeTrigger.setAttribute('aria-expanded', 'false');
                    activeTrigger = null;
                }
            }

            function detectPrefix(select) {
                const explicit = select.getAttribute('data-prefix');
                if (explicit !== null) return explicit.trim();
                const opts = Array.from(select.options || []);
                for (let i = 0; i < Math.min(opts.length, 2); i++) {
                    const txt = (opts[i].textContent || '').trim();
                    const m = txt.match(/^([^:]{2,24}):\s*(.+)$/);
                    if (m) return m[1].trim();
                }
                return '';
            }

            function stripOptionPrefix(text, prefix) {
                const clean = String(text || '').trim();
                if (!prefix) return clean;
                const esc = prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const re = new RegExp('^' + esc + ':\\s*', 'i');
                return clean.replace(re, '').trim() || clean;
            }

            function formatButtonLabel(select, prefix) {
                const opt = select.options[select.selectedIndex] || select.options[0];
                if (!opt) return '';
                const raw = (opt.textContent || '').trim();
                if (!prefix) return raw;
                const esc = prefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const re = new RegExp('^' + esc + ':\\s*', 'i');
                if (re.test(raw)) return raw;
                if (raw.toLowerCase().startsWith(prefix.toLowerCase() + ' ')) return raw;
                return prefix + ': ' + raw;
            }

            function buildTriggerClasses(select, prefix) {
                const cls = select.className || '';
                const isTransparent = /\bbg-transparent\b/.test(cls);
                const isFormField = !prefix && /\bw-full\b/.test(cls) && Boolean(select.closest('form'));
                const isPill = /\brounded-full\b/.test(cls) || (!isFormField && !isTransparent);

                // Extract height class if specified
                const hMatch = cls.match(/\bh-\[[^\]]+\]|\bh-\d+(?:\.\d+)?\b/);
                const hCls = hMatch ? hMatch[0] : (isTransparent ? 'h-full' : (isFormField ? 'h-[42px]' : 'h-[38px]'));

                // Extract font size class
                const textMatch = cls.match(/\btext-\[[^\]]+\]|\btext-(?:xs|sm|base)\b/);
                const textCls = textMatch ? textMatch[0] : (isFormField ? 'text-[13px]' : 'text-[12.5px]');

                if (isTransparent) {
                    return `siappik-select-trigger bg-transparent border-0 p-0 ${hCls} ${textCls} font-semibold text-[#0F172A] whitespace-nowrap`;
                }
                if (isPill) {
                    return `siappik-select-trigger ${hCls} ${textCls} font-medium text-[#0F172A] rounded-full border-0 bg-[#F1F5F9] hover:bg-[#E2E8F0]/80 pl-4 pr-3.5 whitespace-nowrap`;
                }
                return `siappik-select-trigger ${hCls} ${textCls} font-medium text-[#0F172A] rounded-[10px] border-0 bg-[#F1F5F9] hover:bg-[#E2E8F0]/75 pl-3.5 pr-3 whitespace-nowrap`;
            }

            function buildWrapperClasses(select) {
                const cls = select.className || '';
                const kept = ['siappik-select-wrap'];
                const tokens = cls.split(/\s+/).filter(Boolean);
                tokens.forEach(tok => {
                    if (/^(?:(?:sm|md|lg|xl|2xl):)?(?:w-|min-w-|max-w-|flex-1|flex-auto|shrink-0|col-span-)/.test(tok)) {
                        kept.push(tok);
                    }
                });
                if (select.classList.contains('hidden')) kept.push('hidden');
                return kept.join(' ');
            }

            function positionMenu(menu, trigger) {
                const rect = trigger.getBoundingClientRect();
                const vw = window.innerWidth;
                const vh = window.innerHeight;
                const minW = Math.min(Math.max(rect.width, 185), vw - 24);
                menu.style.minWidth = minW + 'px';
                menu.style.maxWidth = Math.min(Math.max(rect.width + 64, 280), vw - 24) + 'px';

                // Measure rendered size
                const mRect = menu.getBoundingClientRect();
                const spaceBelow = vh - rect.bottom - 12;
                const spaceAbove = rect.top - 12;

                let top = rect.bottom + 6;
                if (spaceBelow < Math.min(mRect.height, 220) && spaceAbove > spaceBelow) {
                    top = Math.max(12, rect.top - mRect.height - 6);
                }

                let left = rect.left;
                if (left + mRect.width > vw - 12) {
                    left = Math.max(12, rect.right - mRect.width);
                }
                if (left < 12) left = 12;

                menu.style.top = top + 'px';
                menu.style.left = left + 'px';
            }

            function upgradeSelect(select) {
                if (!select || select.dataset.siappikUpgraded === '1') return;
                if (select.multiple || select.size > 1) return;
                if (select.dataset.nativeSelect === 'true') return;
                if (select.getAttribute('aria-hidden') === 'true') return;
                if (select.id && /(?:-size|PageSizeSelect)$/i.test(select.id)) return;
                if (select.closest('.leaflet-container')) return;

                select.dataset.siappikUpgraded = '1';
                const prefix = detectPrefix(select);
                const isLocked = select.classList.contains('pointer-events-none');

                const wrap = document.createElement('div');
                wrap.className = buildWrapperClasses(select);

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = buildTriggerClasses(select, prefix) + (isLocked ? ' opacity-75 cursor-not-allowed' : '');
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');
                if (select.getAttribute('aria-label')) {
                    trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
                }
                trigger.disabled = select.disabled || isLocked;

                const labelSpan = document.createElement('span');
                labelSpan.className = 'truncate';

                const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chevron.setAttribute('class', 'siappik-select-chevron w-3.5 h-3.5');
                chevron.setAttribute('viewBox', '0 0 24 24');
                chevron.setAttribute('fill', 'none');
                chevron.setAttribute('stroke', 'currentColor');
                chevron.setAttribute('stroke-width', '2.3');
                chevron.setAttribute('stroke-linecap', 'round');
                chevron.setAttribute('stroke-linejoin', 'round');
                chevron.innerHTML = '<polyline points="6 9 12 15 18 9"></polyline>';

                trigger.appendChild(labelSpan);
                trigger.appendChild(chevron);

                const syncLabel = () => {
                    labelSpan.textContent = formatButtonLabel(select, prefix);
                    trigger.disabled = select.disabled || isLocked;
                };

                // Insert wrapper in DOM and move select inside as sr-only
                const parent = select.parentNode;
                if (!parent) return;
                parent.insertBefore(wrap, select);
                wrap.appendChild(select);
                wrap.appendChild(trigger);

                select.classList.add('siappik-native-sr');
                select.tabIndex = -1;
                syncLabel();

                // Intercept programmatic .value and .selectedIndex writes
                if (nativeValueDesc && nativeValueDesc.set) {
                    Object.defineProperty(select, 'value', {
                        configurable: true,
                        get() { return nativeValueDesc.get.call(this); },
                        set(v) {
                            nativeValueDesc.set.call(this, v);
                            syncLabel();
                        }
                    });
                }
                if (nativeIndexDesc && nativeIndexDesc.set) {
                    Object.defineProperty(select, 'selectedIndex', {
                        configurable: true,
                        get() { return nativeIndexDesc.get.call(this); },
                        set(v) {
                            nativeIndexDesc.set.call(this, v);
                            syncLabel();
                        }
                    });
                }

                select.addEventListener('change', syncLabel);

                // Observe dynamic .hidden, disabled, or <option> mutations
                const mo = new MutationObserver(() => {
                    wrap.classList.toggle('hidden', select.classList.contains('hidden'));
                    syncLabel();
                });
                mo.observe(select, { attributes: true, attributeFilter: ['class', 'disabled'], childList: true, subtree: true });

                const openMenu = () => {
                    if (select.disabled || isLocked) return;
                    const wasSame = activeTrigger === trigger;
                    closeActiveSelectMenu();
                    if (wasSame) return;

                    const menu = document.createElement('div');
                    menu.className = 'siappik-select-menu';
                    menu.setAttribute('role', 'listbox');

                    const appendOptionBtn = (opt) => {
                        if (opt.hidden || opt.classList.contains('hidden')) return;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.setAttribute('role', 'option');
                        const isSelected = opt.index === select.selectedIndex;
                        btn.className = 'siappik-select-opt' + (isSelected ? ' is-active' : '');
                        btn.disabled = opt.disabled;

                        const txt = document.createElement('span');
                        txt.className = 'truncate';
                        txt.textContent = stripOptionPrefix(opt.textContent, prefix);
                        btn.appendChild(txt);

                        if (isSelected) {
                            const check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                            check.setAttribute('class', 'w-3.5 h-3.5 shrink-0 text-[#1E4FA8]');
                            check.setAttribute('viewBox', '0 0 24 24');
                            check.setAttribute('fill', 'none');
                            check.setAttribute('stroke', 'currentColor');
                            check.setAttribute('stroke-width', '2.6');
                            check.setAttribute('stroke-linecap', 'round');
                            check.setAttribute('stroke-linejoin', 'round');
                            check.innerHTML = '<polyline points="20 6 9 17 4 12"></polyline>';
                            btn.appendChild(check);
                        }

                        btn.addEventListener('click', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            if (opt.disabled) return;
                            const prevVal = select.value;
                            select.selectedIndex = opt.index;
                            syncLabel();
                            closeActiveSelectMenu();
                            if (select.value !== prevVal) {
                                select.dispatchEvent(new Event('change', { bubbles: true }));
                                select.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                            trigger.focus();
                        });
                        menu.appendChild(btn);
                    };

                    Array.from(select.children).forEach(child => {
                        if (child.tagName === 'OPTGROUP') {
                            const grpLabel = document.createElement('div');
                            grpLabel.className = 'siappik-select-group-label';
                            grpLabel.textContent = child.label || '';
                            menu.appendChild(grpLabel);
                            Array.from(child.children).forEach(o => {
                                if (o.tagName === 'OPTION') appendOptionBtn(o);
                            });
                        } else if (child.tagName === 'OPTION') {
                            appendOptionBtn(child);
                        }
                    });

                    document.body.appendChild(menu);
                    positionMenu(menu, trigger);
                    activeMenu = menu;
                    activeTrigger = trigger;
                    trigger.setAttribute('aria-expanded', 'true');

                    const activeOpt = menu.querySelector('.siappik-select-opt.is-active');
                    if (activeOpt) {
                        activeOpt.scrollIntoView({ block: 'nearest' });
                    }
                };

                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openMenu();
                });

                trigger.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openMenu();
                    }
                });
            }

            window.initSiappikSelects = function(root) {
                const scope = root || document;
                scope.querySelectorAll('select').forEach(upgradeSelect);
            };

            document.addEventListener('click', (e) => {
                if (!activeMenu) return;
                if (activeMenu.contains(e.target) || (activeTrigger && activeTrigger.contains(e.target))) return;
                closeActiveSelectMenu();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && activeMenu) {
                    closeActiveSelectMenu();
                }
            });

            window.addEventListener('resize', closeActiveSelectMenu);
            window.addEventListener('scroll', (e) => {
                if (!activeMenu) return;
                if (e.target && (e.target === activeMenu || activeMenu.contains(e.target))) return;
                closeActiveSelectMenu();
            }, true);

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => window.initSiappikSelects());
            } else {
                window.initSiappikSelects();
            }
        })();
    </script>
    @endif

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
