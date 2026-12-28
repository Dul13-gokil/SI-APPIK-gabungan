@extends('layouts.app')

@section('content')
@php
    $totalActiveCount = (int) ($stats['total'] ?? 0);
    $processingCount = (int) (($stats['submitted'] ?? 0) + ($stats['dispatched'] ?? 0) + ($stats['in_progress'] ?? 0) + ($stats['waiting_validation'] ?? 0));
    $completedCount = (int) ($stats['completed'] ?? 0);

    $landingApkInfo = \App\Http\Controllers\Web\WebAuthController::apkDownloadInfo();
    $landingApkUrl = $landingApkInfo['url'];
    $landingApkQrUrl = $landingApkInfo['qr_url'];

    $featuredComplaint = \App\Models\Complaint::with(['category', 'photos', 'latestDisposition.team'])
        ->whereNotIn('status', ['REJECTED', 'DRAFT', 'CANCELLED'])
        ->where('rejected_by_superadmin', false)
        ->whereRaw('LENGTH(TRIM(title)) >= 10')
        ->whereHas('photos')
        ->latest('created_at')
        ->first()
        ?? \App\Models\Complaint::with(['category', 'photos', 'latestDisposition.team'])
            ->whereNotIn('status', ['REJECTED', 'DRAFT', 'CANCELLED'])
            ->where('rejected_by_superadmin', false)
            ->latest('created_at')
            ->first();
    $featuredBefore = $featuredComplaint?->photos->firstWhere('type', 'evidence_before') ?? $featuredComplaint?->photos->first();
    $featuredBeforeUrl = $featuredBefore
        ? ($featuredBefore->storage_key ? asset('storage/' . ltrim($featuredBefore->storage_key, '/')) : ($featuredBefore->url ?? null))
        : null;
@endphp

<!-- SECTION 1: CINEMATIC EDITORIAL HERO (Directional Light Scrim + Interactive Scene Switcher + Rolling KPI Dock) -->
<section id="top" class="relative z-30 w-full bg-[#061B44] {{ auth()->check() ? 'pt-14 pb-9 md:pb-11' : 'pt-[96px] md:pt-[112px] pb-9 md:pb-11' }} min-h-screen supports-[height:100svh]:min-h-[100svh] flex flex-col justify-between overflow-hidden">
    <!-- Hero Atmospheric Background Slideshow (Cinematic Focus-Reveal + Directional Daylight Scrim) -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none z-0">
        <div id="landingHeroSlideshow" class="absolute inset-0 will-change-transform">
            <img src="{{ asset('images/hero/hero-1.webp') }}" alt="Pemandangan Pesisir dan Infrastruktur Kabupaten" fetchpriority="high" decoding="async" class="landing-hero-slide active-slide absolute inset-0 w-full h-full object-cover object-center brightness-[1.04] saturate-[1.08]">
            <img data-src="{{ asset('images/hero/repair-jalan.webp') }}" alt="Pekerja Lapangan Dinas PUPR Memperbaiki Jalan" decoding="async" class="landing-hero-slide absolute inset-0 w-full h-full object-cover object-center brightness-[1.03] saturate-[1.06]">
            <img data-src="{{ asset('images/hero/repair-pju.webp') }}" alt="Pemeliharaan Penerangan Jalan Umum Kabupaten" decoding="async" class="landing-hero-slide absolute inset-0 w-full h-full object-cover object-center brightness-[1.03] saturate-[1.06]">
            <img data-src="{{ asset('images/hero/repair-fasum.webp') }}" alt="Perbaikan Fasilitas Umum dan Drainase Kabupaten" decoding="async" class="landing-hero-slide absolute inset-0 w-full h-full object-cover object-center brightness-[1.03] saturate-[1.06]">
        </div>

        <!-- Sculpted Directional Scrim: Deep Navy Contrast on Left/Bottom, Vivid Daylight Photo on Right -->
        <div class="absolute inset-0" style="background: linear-gradient(102deg, rgba(5,20,48,0.92) 0%, rgba(6,27,68,0.74) 37%, rgba(6,27,68,0.26) 68%, rgba(6,27,68,0.14) 100%);"></div>
        <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(5,20,48,0.62) 0%, rgba(5,20,48,0.12) 22%, transparent 44%);"></div>
        <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(5,20,48,0.94) 0%, rgba(6,27,68,0.52) 28%, transparent 58%);"></div>

        <!-- Subtle Topographic Contour Motif (Upper-Right Sky Depth) -->
        <svg class="hidden md:block absolute -top-10 -right-12 w-[560px] h-[360px] pointer-events-none select-none" viewBox="0 0 560 360" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="heroContourStroke" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0"/>
                    <stop offset="48%" stop-color="#93C5FD" stop-opacity="0.18"/>
                    <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0.06"/>
                </linearGradient>
            </defs>
            <path d="M58 18C145 72 228 46 312 108C392 167 458 148 548 212" stroke="url(#heroContourStroke)" stroke-width="1.25"/>
            <path d="M98 2C186 58 265 36 346 96C424 154 484 134 568 192" stroke="url(#heroContourStroke)" stroke-width="1.15"/>
            <path d="M142 -12C228 44 304 28 382 86C456 141 510 124 584 176" stroke="url(#heroContourStroke)" stroke-width="1"/>
            <path d="M24 52C116 112 204 82 292 146C374 206 444 190 532 256" stroke="url(#heroContourStroke)" stroke-width="0.9" stroke-dasharray="5 7"/>
            <g stroke="#93C5FD" stroke-opacity="0.24" stroke-width="1">
                <path d="M412 72v10M407 77h10"/>
                <path d="M492 162v10M487 167h10"/>
            </g>
        </svg>
    </div>

    <style>
        /* Cinematic Hero Slide Transition (Blur-to-Sharp Settle + Slow Drift) */
        @keyframes landingHeroCinematicDrift {
            0%   { transform: scale(1.065) translate3d(0, 0, 0); }
            50%  { transform: scale(1.015) translate3d(-0.9%, -0.4%, 0); }
            100% { transform: scale(1.065) translate3d(0, 0, 0); }
        }
        #landingHeroSlideshow .landing-hero-slide {
            opacity: 0;
            transform: scale(1.09);
            filter: blur(5px);
            transition: opacity 1.15s cubic-bezier(0.22, 1, 0.36, 1),
                        filter 1.15s cubic-bezier(0.22, 1, 0.36, 1),
                        transform 1.15s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform, filter;
        }
        #landingHeroSlideshow .landing-hero-slide.active-slide {
            opacity: 1;
            filter: blur(0px);
            animation: landingHeroCinematicDrift 13s ease-in-out infinite;
        }

        /* First-Load Staggered Hero Entrance Choreography */
        @keyframes heroFadeRise {
            0%   { opacity: 0; transform: translate3d(0, 24px, 0); }
            100% { opacity: 1; transform: translate3d(0, 0, 0); }
        }
        @keyframes heroBarGrowY {
            0%   { opacity: 0; transform: scaleY(0); }
            100% { opacity: 1; transform: scaleY(1); }
        }
        @keyframes heroBarGrowX {
            0%   { opacity: 0; transform: scaleX(0); }
            100% { opacity: 1; transform: scaleX(1); }
        }
        .hero-anim-eyebrow {
            opacity: 0;
            animation: heroFadeRise 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.06s forwards;
        }
        .hero-anim-pillar {
            opacity: 0;
            transform-origin: center center;
            animation: heroBarGrowX 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.14s forwards;
        }
        @media (min-width: 768px) {
            .hero-anim-pillar {
                transform-origin: top center;
                animation-name: heroBarGrowY;
            }
        }
        .hero-anim-title {
            opacity: 0;
            animation: heroFadeRise 0.78s cubic-bezier(0.22, 1, 0.36, 1) 0.18s forwards;
        }
        .hero-anim-dock {
            opacity: 0;
            animation: heroFadeRise 0.78s cubic-bezier(0.22, 1, 0.36, 1) 0.30s forwards;
        }

        /* Subtle Bobbing Cue on Pantau Peta Sebaran Arrow */
        @keyframes ctaArrowBob {
            0%, 100% { transform: translateY(-1.5px); }
            50%      { transform: translateY(2.5px); }
        }
        .cta-arrow-bob {
            animation: ctaArrowBob 2.1s ease-in-out infinite;
        }

        /* Rolling Odometer Digits with Motion Blur & Multi-Bounce Spring Landing */
        .kpi-roller {
            display: inline-flex;
            align-items: baseline;
            font-variant-numeric: tabular-nums;
            line-height: 1.08;
        }
        .kpi-digit-window {
            display: inline-block;
            height: 1.08em;
            line-height: 1.08em;
            padding: 0 0.04em;
            margin: 0 -0.04em;
            overflow: hidden;
            vertical-align: bottom;
            position: relative;
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 12%, #000 88%, transparent 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, #000 12%, #000 88%, transparent 100%);
        }
        .kpi-digit-strip {
            display: flex;
            flex-direction: column;
            align-items: center;
            will-change: transform, filter;
            transform: translate3d(0, 0, 0);
        }
        .kpi-digit-cell {
            display: block;
            height: 1.08em;
            line-height: 1.08em;
        }
        @keyframes kpiOdometerRollBounce {
            0% {
                transform: translate3d(0, 0, 0);
                filter: blur(0px);
                animation-timing-function: cubic-bezier(0.32, 0, 0.67, 0);
            }
            16% {
                transform: translate3d(0, calc(var(--kpi-end) * 0.16), 0);
                filter: blur(2.3px);
                animation-timing-function: linear;
            }
            58% {
                transform: translate3d(0, calc(var(--kpi-end) * 0.80), 0);
                filter: blur(2.8px);
                animation-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
            }
            76% {
                transform: translate3d(0, calc(var(--kpi-end) - 0.28em), 0);
                filter: blur(0.65px);
                animation-timing-function: cubic-bezier(0.34, 1.35, 0.64, 1);
            }
            84% {
                transform: translate3d(0, calc(var(--kpi-end) + 0.14em), 0);
                filter: blur(0.15px);
                animation-timing-function: ease-in-out;
            }
            91% {
                transform: translate3d(0, calc(var(--kpi-end) - 0.06em), 0);
                filter: blur(0px);
                animation-timing-function: ease-in-out;
            }
            96% {
                transform: translate3d(0, calc(var(--kpi-end) + 0.025em), 0);
                filter: blur(0px);
                animation-timing-function: ease-out;
            }
            100% {
                transform: translate3d(0, var(--kpi-end), 0);
                filter: blur(0px);
            }
        }
        .kpi-digit-strip.is-rolling {
            animation-name: kpiOdometerRollBounce;
            animation-duration: var(--kpi-dur, 1.55s);
            animation-delay: var(--kpi-delay, 0.35s);
            animation-fill-mode: both;
        }

        /* Scroll-Reveal Animations Across Landing Page Sections */
        .js-reveal-ready [data-reveal] {
            opacity: 0;
            transform: translate3d(0, 26px, 0);
            transition: opacity 0.72s cubic-bezier(0.22, 1, 0.36, 1),
                        transform 0.72s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        .js-reveal-ready [data-reveal="scale"] {
            transform: translate3d(0, 22px, 0) scale(0.978);
        }
        .js-reveal-ready [data-reveal].is-revealed {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
        .js-reveal-ready [data-reveal-delay="80"]  { transition-delay: 80ms; }
        .js-reveal-ready [data-reveal-delay="140"] { transition-delay: 140ms; }
        .js-reveal-ready [data-reveal-delay="180"] { transition-delay: 180ms; }
        .js-reveal-ready [data-reveal-delay="220"] { transition-delay: 220ms; }
        .js-reveal-ready [data-reveal-delay="260"] { transition-delay: 260ms; }
        .js-reveal-ready [data-reveal-delay="320"] { transition-delay: 320ms; }

        @media (prefers-reduced-motion: reduce) {
            #landingHeroSlideshow .landing-hero-slide,
            #landingHeroSlideshow .landing-hero-slide.active-slide {
                animation: none !important;
                filter: none !important;
                transform: none !important;
                transition: opacity 0.3s ease !important;
            }
            .hero-anim-eyebrow,
            .hero-anim-pillar,
            .hero-anim-title,
            .hero-anim-dock,
            .cta-arrow-bob,
            .kpi-digit-strip.is-rolling {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
                filter: none !important;
            }
            .js-reveal-ready [data-reveal] {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
        }
    </style>

    <!-- Upper-Middle Editorial Headline (Centered on Mobile with Accent Bar Below, Left-Aligned on Desktop) -->
    <div class="relative z-10 max-w-[1280px] w-full mx-auto px-5 sm:px-6 xl:px-0 my-auto pt-4 pb-8 md:pt-4 md:pb-14">
        <div class="max-w-[680px] mx-auto md:mx-0 text-center md:text-left">
            <p class="hero-anim-eyebrow text-[13px] sm:text-[13.5px] font-medium text-[#BFDBFE] tracking-[0.015em]">
                Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
            </p>

            <div class="mt-3.5 flex flex-col-reverse items-center gap-4 md:flex-row md:items-stretch md:gap-5">
                <span class="hero-anim-pillar h-[4px] w-[72px] rounded-full bg-[#3B82F6] shrink-0 md:h-auto md:w-[5px]" aria-hidden="true"></span>
                <h1 class="hero-anim-title font-outfit font-bold text-[30px] leading-[1.16] sm:text-[42px] lg:text-[52px] lg:leading-[1.12] tracking-[-0.025em] text-white drop-shadow-[0_4px_24px_rgba(5,20,48,0.45)]">
                    Layanan Pengaduan<br>Infrastruktur Kabupaten
                </h1>
            </div>
        </div>
    </div>

    <!-- Clean Typographic Rolling KPI Strip + Compact Crisp Pantau Peta Sebaran Pill -->
    <div class="hero-anim-dock relative z-10 max-w-[1280px] w-full mx-auto px-5 sm:px-6 xl:px-0">
        <div class="pt-5 border-t border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="grid grid-cols-3 sm:flex sm:items-center gap-3 sm:gap-11">
                <button type="button" onclick="filterMapByStatus('ALL')" data-status="ALL"
                    class="kpi-filter-box group flex flex-col items-center sm:items-start text-center sm:text-left cursor-pointer border-0 outline-none focus:outline-none">
                    <span class="kpi-roller font-outfit font-bold text-[24px] sm:text-[28px] lg:text-[30px] tracking-[-0.02em] text-white group-hover:text-[#93C5FD] transition-colors block"
                        data-kpi-target="{{ str_pad((string) $totalActiveCount, 2, '0', STR_PAD_LEFT) }}"
                        data-kpi-order="0">{{ str_pad((string) $totalActiveCount, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="text-[11px] sm:text-[12px] font-medium text-white/80 group-hover:text-white transition-colors block mt-1 leading-snug">Laporan Masuk</span>
                </button>

                <button type="button" onclick="filterMapByStatus('PROCESSING')" data-status="PROCESSING"
                    class="kpi-filter-box group flex flex-col items-center sm:items-start text-center sm:text-left cursor-pointer border-0 outline-none focus:outline-none">
                    <span class="kpi-roller font-outfit font-bold text-[24px] sm:text-[28px] lg:text-[30px] tracking-[-0.02em] text-white group-hover:text-[#93C5FD] transition-colors block"
                        data-kpi-target="{{ str_pad((string) $processingCount, 2, '0', STR_PAD_LEFT) }}"
                        data-kpi-order="1">{{ str_pad((string) $processingCount, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="text-[11px] sm:text-[12px] font-medium text-white/80 group-hover:text-white transition-colors block mt-1 leading-snug">Sedang Ditangani</span>
                </button>

                <button type="button" onclick="filterMapByStatus('COMPLETED')" data-status="COMPLETED"
                    class="kpi-filter-box group flex flex-col items-center sm:items-start text-center sm:text-left cursor-pointer border-0 outline-none focus:outline-none">
                    <span class="kpi-roller font-outfit font-bold text-[24px] sm:text-[28px] lg:text-[30px] tracking-[-0.02em] text-white group-hover:text-[#93C5FD] transition-colors block"
                        data-kpi-target="{{ str_pad((string) $completedCount, 2, '0', STR_PAD_LEFT) }}"
                        data-kpi-order="2">{{ str_pad((string) $completedCount, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="text-[11px] sm:text-[12px] font-medium text-white/80 group-hover:text-white transition-colors block mt-1 leading-snug">Selesai Diperbaiki</span>
                </button>
            </div>

            <a href="#mapSectionContainer"
                class="group self-center sm:self-auto inline-flex items-center justify-center gap-2 h-[38px] px-4 rounded-full bg-[#1E4FA8] hover:bg-[#2563EB] active:scale-[0.98] text-white text-[12.5px] font-semibold transition-colors duration-200 shrink-0 outline-none focus:outline-none">
                <span>Pantau Peta Sebaran</span>
                <svg class="cta-arrow-bob w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
            </a>
        </div>
    </div>
</section>

<!-- NAVBAR-TRIGGERED SEARCH OVERLAY (Ultra-Clean Minimalist Search Modal — High-Contrast Reset & Close) -->
<div id="landingSearchOverlay" role="dialog" aria-modal="true" aria-label="Pencarian Aduan Infrastruktur"
    class="hidden fixed inset-0 z-50 bg-[#061B44]/60 backdrop-blur-[2px] flex items-start justify-center px-4 pt-20 sm:pt-28"
    onclick="if(event.target === this) closeLandingSearchOverlay()">
    <div id="searchContainer" class="w-full max-w-[600px] relative text-left">
        <div class="bg-white rounded-[16px] shadow-[0_24px_60px_rgba(6,27,68,0.28)] overflow-hidden">
            <form id="trackForm" class="flex items-center border-b border-[#EEF3FA] px-5 h-[60px] gap-3">
                <i data-lucide="search" class="w-4 h-4 text-[#1E4FA8] shrink-0"></i>
                <input type="text" id="trackCodeInput" autocomplete="off"
                    placeholder="Cari nomor tiket, lokasi, atau jenis kerusakan..."
                    aria-label="Cari nomor tiket, lokasi, atau jenis kerusakan"
                    class="w-full bg-transparent border-0 text-[14px] text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none">
                <button type="button" id="clearSearchBtn" aria-label="Reset pencarian"
                    class="hidden h-[34px] px-3.5 rounded-full bg-[#EEF3FA] hover:bg-[#DBEAFE] text-[#1E4FA8] text-[12px] font-semibold transition-colors cursor-pointer items-center justify-center gap-1.5 leading-none shrink-0 outline-none focus:outline-none">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span class="leading-none">Reset</span>
                </button>
                <button type="button" onclick="closeLandingSearchOverlay()" aria-label="Tutup pencarian"
                    class="w-[34px] h-[34px] rounded-full bg-[#334155] hover:bg-[#1E293B] text-white inline-flex items-center justify-center transition-colors cursor-pointer shrink-0 outline-none focus:outline-none">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </form>

            <!-- Live Search Results Panel -->
            <div id="searchSuggestions" role="region" aria-label="Hasil Pencarian Aduan"
                class="hidden text-left text-[#0F172A] transition-all duration-200 opacity-0 -translate-y-1.5">
                <div class="px-5 py-2.5 bg-[#F8FAFC] flex items-center justify-between">
                    <span id="searchResultCount" class="text-[12px] font-medium text-[#64748B]"></span>
                </div>
                <div id="searchSuggestionsList" class="divide-y divide-[#F1F5F9] max-h-[380px] overflow-y-auto overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;"></div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2: BIDANG LAYANAN (Pure White Canvas + Original PUPR Topographic Contours + Borderless Cards) -->
<section id="kategori-infrastruktur" class="relative z-20 w-full bg-white py-14 md:py-20 scroll-mt-[80px] overflow-hidden">
    <!-- Original Architectural Topographic Contour Artwork (Top-Right Flowing Elevation Waves — Zero Circles) -->
    <svg class="pointer-events-none select-none absolute -top-6 right-0 w-[640px] md:w-[780px] h-[360px] z-0" viewBox="0 0 780 360" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="bidangContourGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0"/>
                <stop offset="55%" stop-color="#1E4FA8" stop-opacity="0.09"/>
                <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0.04"/>
            </linearGradient>
            <linearGradient id="bidangRibbonGrad" x1="15%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0"/>
                <stop offset="65%" stop-color="#1E4FA8" stop-opacity="0.045"/>
                <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0.015"/>
            </linearGradient>
        </defs>
        <path d="M120 30C240 10 305 112 430 96C552 80 612 18 790 78" stroke="url(#bidangRibbonGrad)" stroke-width="26" stroke-linecap="round"/>
        <path d="M90 66C218 42 292 146 420 128C548 110 615 48 792 114" stroke="url(#bidangContourGrad)" stroke-width="1.35"/>
        <path d="M148 104C266 86 336 184 462 164C582 145 642 88 798 152" stroke="url(#bidangContourGrad)" stroke-width="1.2"/>
        <path d="M212 148C322 132 386 220 506 202C620 184 676 132 802 194" stroke="url(#bidangContourGrad)" stroke-width="1.05"/>
        <path d="M286 196C386 184 446 258 558 242C662 227 710 180 806 236" stroke="url(#bidangContourGrad)" stroke-width="0.95" stroke-dasharray="6 8"/>
        <g stroke="#1E4FA8" stroke-opacity="0.14" stroke-width="1.15">
            <path d="M542 62v10M537 67h10"/>
            <path d="M684 148v10M679 153h10"/>
        </g>
    </svg>

    <div class="relative z-10 max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0">
        <!-- Minimal Header -->
        <div data-reveal class="space-y-1.5 pb-8 md:pb-10">
            <p class="text-[13px] font-semibold text-[#1E4FA8]">
                Bidang Penanganan Dinas PUPR Kabupaten
            </p>
            <h2 class="font-outfit font-bold text-[24px] md:text-[30px] tracking-[-0.02em] text-[#0F172A] leading-tight">
                Infrastruktur yang Dapat Anda Laporkan
            </h2>
        </div>

        <!-- 2 Borderless Clean White Cards (Soft Diffused Shadow, Zero Border/Outline) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Card 1: Jalan & Jembatan -->
            <button type="button" onclick="filterMapByCategory(1)" data-reveal data-reveal-delay="80"
                class="group w-full text-left bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_42px_rgba(15,23,42,0.11)] p-4 sm:p-5 flex flex-col sm:flex-row items-stretch gap-5 transition-shadow duration-250 cursor-pointer outline-none focus:outline-none">
                <div class="relative w-full sm:w-[220px] h-[168px] sm:h-auto sm:min-h-[156px] rounded-[12px] overflow-hidden bg-[#061B44] shrink-0">
                    <img src="{{ asset('images/hero/repair-jalan.webp') }}" alt="Jalan dan Jembatan Kabupaten" loading="lazy" decoding="async"
                        class="w-full h-full object-cover object-center group-hover:scale-[1.04] transition-transform duration-500">
                    <span id="catCountJalan" class="absolute top-2.5 left-2.5 px-3 py-1 rounded-full bg-[#1E4FA8] text-white text-[11px] font-semibold">
                        {{ $categoryStats['jalan'] ?? 0 }} Laporan Aktif
                    </span>
                </div>
                <div class="flex-1 flex flex-col justify-center space-y-2 py-1 min-w-0">
                    <h3 class="font-outfit font-bold text-[19px] sm:text-[21px] text-[#0F172A] group-hover:text-[#1E4FA8] transition-colors leading-snug">
                        Jalan &amp; Jembatan
                    </h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Aspal berlubang, jalan retak, bahu jalan longsor, kerusakan ruas panjang, dan jembatan daerah.
                    </p>
                    <span class="pt-1 text-[12.5px] font-semibold text-[#1E4FA8] inline-flex items-center gap-1.5">
                        <span>Lihat di Peta</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform"></i>
                    </span>
                </div>
            </button>

            <!-- Card 2: Fasilitas Umum Lainnya -->
            <button type="button" onclick="filterMapByCategory(3)" data-reveal data-reveal-delay="180"
                class="group w-full text-left bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_42px_rgba(15,23,42,0.11)] p-4 sm:p-5 flex flex-col sm:flex-row items-stretch gap-5 transition-shadow duration-250 cursor-pointer outline-none focus:outline-none">
                <div class="relative w-full sm:w-[220px] h-[168px] sm:h-auto sm:min-h-[156px] rounded-[12px] overflow-hidden bg-[#061B44] shrink-0">
                    <img src="{{ asset('images/hero/repair-fasum.webp') }}" alt="Fasilitas Umum Lainnya Kabupaten" loading="lazy" decoding="async"
                        class="w-full h-full object-cover object-center group-hover:scale-[1.04] transition-transform duration-500">
                    <span id="catCountFasilitas" class="absolute top-2.5 left-2.5 px-3 py-1 rounded-full bg-[#1E4FA8] text-white text-[11px] font-semibold">
                        {{ ($categoryStats['fasilitas'] ?? 0) + ($categoryStats['pju'] ?? 0) }} Laporan Aktif
                    </span>
                </div>
                <div class="flex-1 flex flex-col justify-center space-y-2 py-1 min-w-0">
                    <h3 class="font-outfit font-bold text-[19px] sm:text-[21px] text-[#0F172A] group-hover:text-[#1E4FA8] transition-colors leading-snug">
                        Fasilitas Umum Lainnya
                    </h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Saluran drainase tersumbat, trotoar, lampu penerangan jalan (PJU), taman kota, dan prasarana publik.
                    </p>
                    <span class="pt-1 text-[12.5px] font-semibold text-[#1E4FA8] inline-flex items-center gap-1.5">
                        <span>Lihat di Peta</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform"></i>
                    </span>
                </div>
            </button>
        </div>
    </div>
</section>

<!-- SECTION 3: PETA SEBARAN INTERAKTIF GIS (Soft Ice Band #EEF3FA + Cartographic Isopleth Ribbons) -->
<section id="mapSectionContainer" class="relative z-20 w-full bg-[#EEF3FA] py-14 md:py-20 scroll-mt-[80px] overflow-hidden">
    <!-- Original Cartographic Terrain Isopleth Artwork (Bottom-Left & Top-Right Architectural Depth) -->
    <svg class="pointer-events-none select-none absolute -bottom-10 -left-10 w-[560px] h-[340px] z-0" viewBox="0 0 560 340" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="mapLeftContour" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0.11"/>
                <stop offset="65%" stop-color="#1E4FA8" stop-opacity="0.06"/>
                <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <path d="M-20 300C90 250 154 282 262 214C348 160 412 184 540 112" stroke="#1E4FA8" stroke-opacity="0.045" stroke-width="28" stroke-linecap="round"/>
        <path d="M-20 264C96 210 162 246 270 176C358 119 422 142 548 72" stroke="url(#mapLeftContour)" stroke-width="1.4"/>
        <path d="M-20 226C102 172 170 208 280 138C368 82 430 104 552 34" stroke="url(#mapLeftContour)" stroke-width="1.15"/>
        <path d="M-12 332C110 286 178 314 288 250C374 200 436 222 556 154" stroke="url(#mapLeftContour)" stroke-width="1.1" stroke-dasharray="5 7"/>
        <polygon points="118,224 124,234 112,234" stroke="#1E4FA8" stroke-opacity="0.18" stroke-width="1.1" fill="none"/>
    </svg>

    <svg class="hidden md:block pointer-events-none select-none absolute -top-8 -right-8 w-[420px] h-[240px] z-0" viewBox="0 0 420 240" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="mapTopRightContour" x1="100%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0.11"/>
                <stop offset="70%" stop-color="#1E4FA8" stop-opacity="0.04"/>
                <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <path d="M44 26C146 66 206 18 294 76C348 112 384 104 432 132" stroke="url(#mapTopRightContour)" stroke-width="1.3"/>
        <path d="M88 4C186 44 242 -2 326 54C376 88 408 82 446 106" stroke="url(#mapTopRightContour)" stroke-width="1.1"/>
        <g stroke="#1E4FA8" stroke-opacity="0.16" stroke-width="1.1">
            <path d="M312 58v9M307.5 62.5h9"/>
        </g>
    </svg>

    <div class="relative z-10 max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0 space-y-6">
        <!-- Header Row -->
        <div data-reveal class="space-y-1.5">
            <p class="text-[13px] font-semibold text-[#1E4FA8]">
                Pantauan Wilayah Kabupaten
            </p>
            <h2 class="font-outfit font-bold text-[24px] md:text-[30px] text-[#0F172A] tracking-[-0.02em] leading-tight">
                <span class="md:hidden">Peta Sebaran Kerusakan</span>
                <span class="hidden md:inline">Peta Sebaran Titik &amp; Ruas Kerusakan</span>
            </h2>
        </div>

        <!-- Unified Filter Row (High Stacking z-40 So Dropdown Always Floats Above Map & Drawer) -->
        <div class="relative z-40 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div id="mapStatusTabs" class="flex flex-nowrap lg:flex-wrap items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <button type="button" data-map-status="ALL" onclick="filterMapByStatus('ALL', false)"
                    class="map-status-tab h-[44px] px-3.5 sm:px-4 rounded-full text-[12px] sm:text-[12.5px] font-semibold transition-all duration-200 cursor-pointer bg-[#1E4FA8] text-white shadow-[0_4px_12px_rgba(30,79,168,0.22)] inline-flex items-center justify-center whitespace-nowrap shrink-0 focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                    Semua
                </button>
                <button type="button" data-map-status="SUBMITTED" onclick="filterMapByStatus('SUBMITTED', false)"
                    class="map-status-tab h-[44px] inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 rounded-full text-[12px] sm:text-[12.5px] font-medium transition-all duration-200 cursor-pointer bg-white text-[#0F172A] shadow-[0_2px_10px_rgba(15,23,42,0.05)] hover:bg-[#F8FAFC] whitespace-nowrap shrink-0 focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                    <span class="w-2 h-2 rounded-full bg-[#A16207] shrink-0"></span>Terverifikasi
                </button>
                <button type="button" data-map-status="DISPATCHED" onclick="filterMapByStatus('DISPATCHED', false)"
                    class="map-status-tab h-[44px] inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 rounded-full text-[12px] sm:text-[12.5px] font-medium transition-all duration-200 cursor-pointer bg-white text-[#0F172A] shadow-[0_2px_10px_rgba(15,23,42,0.05)] hover:bg-[#F8FAFC] whitespace-nowrap shrink-0 focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                    <span class="w-2 h-2 rounded-full bg-[#1E40AF] shrink-0"></span>Ditugaskan
                </button>
                <button type="button" data-map-status="PROCESSING" onclick="filterMapByStatus('PROCESSING', false)"
                    class="map-status-tab h-[44px] inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 rounded-full text-[12px] sm:text-[12.5px] font-medium transition-all duration-200 cursor-pointer bg-white text-[#0F172A] shadow-[0_2px_10px_rgba(15,23,42,0.05)] hover:bg-[#F8FAFC] whitespace-nowrap shrink-0 focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                    <span class="w-2 h-2 rounded-full bg-[#C2410C] shrink-0"></span>Diproses
                </button>
                <button type="button" data-map-status="COMPLETED" onclick="filterMapByStatus('COMPLETED', false)"
                    class="map-status-tab h-[44px] inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 rounded-full text-[12px] sm:text-[12.5px] font-medium transition-all duration-200 cursor-pointer bg-white text-[#0F172A] shadow-[0_2px_10px_rgba(15,23,42,0.05)] hover:bg-[#F8FAFC] whitespace-nowrap shrink-0 focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                    <span class="w-2 h-2 rounded-full bg-[#047857] shrink-0"></span>Selesai
                </button>

                <!-- Active Category Pill -->
                <div id="activeCategoryBanner" class="hidden h-[36px] sm:h-[40px] items-center gap-2 px-3.5 rounded-full bg-[#334155] text-white text-[12px] font-semibold shrink-0">
                    <span id="activeCategoryLabel" class="truncate">Bidang: Semua</span>
                    <button type="button" onclick="clearCategoryFilter()" aria-label="Hapus filter bidang"
                        class="w-5 h-5 rounded-full bg-white/15 hover:bg-white/25 text-white inline-flex items-center justify-center cursor-pointer shrink-0">
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            </div>

            <!-- Custom Borderless Floating District Dropdown + High-Contrast Dark Gray Reset (Same Row) -->
            <div class="flex items-center gap-2.5 w-full lg:w-auto shrink-0">
                <input type="hidden" id="districtFilterSelect" value="ALL">
                <div id="districtDropdownWrap" class="relative z-50 flex-1 lg:flex-initial lg:min-w-[248px]">
                    <button type="button" id="districtDropdownTrigger" onclick="toggleDistrictDropdown()" aria-haspopup="listbox" aria-expanded="false"
                        class="w-full h-[44px] px-4 rounded-full bg-white border-0 shadow-[0_2px_10px_rgba(15,23,42,0.05)] text-[13px] font-semibold text-[#0F172A] flex items-center justify-between gap-3 transition-shadow duration-200 cursor-pointer focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2">
                        <span id="districtDropdownLabel" class="truncate">Semua Kecamatan (15)</span>
                        <i id="districtDropdownChevron" data-lucide="chevron-down" class="w-4 h-4 text-[#1E4FA8] shrink-0 transition-transform duration-200"></i>
                    </button>

                    <div id="districtDropdownMenu" role="listbox"
                        class="hidden absolute right-0 top-[calc(100%+8px)] w-full min-w-[250px] bg-white rounded-[16px] border-0 shadow-[0_18px_46px_rgba(15,23,42,0.16)] p-2 z-[70] max-h-[296px] overflow-y-auto custom-dropdown-scroll">
                        <button type="button" data-district-value="ALL" onclick="selectDistrictOption('ALL', 'Semua Kecamatan (15)')"
                            class="district-option-item w-full text-left px-3.5 py-2.5 rounded-[10px] text-[13px] font-semibold bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-between gap-2 transition-colors cursor-pointer">
                            <span class="truncate">Semua Kecamatan (15)</span>
                            <svg class="district-option-check w-4 h-4 text-[#1E4FA8] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </button>
                        @foreach($districts as $d)
                            @php $dLabel = str_starts_with($d, 'Kecamatan ') ? $d : 'Kecamatan ' . $d; @endphp
                            <button type="button" data-district-value="{{ $d }}" onclick="selectDistrictOption('{{ addslashes($d) }}', '{{ addslashes($dLabel) }}')"
                                class="district-option-item w-full text-left px-3.5 py-2.5 rounded-[10px] text-[13px] font-medium text-[#0F172A] hover:bg-[#F8FAFC] flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                <span class="truncate">{{ $dLabel }}</span>
                                <svg class="district-option-check hidden w-4 h-4 text-[#1E4FA8] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </button>
                        @endforeach
                    </div>
                </div>
                <button type="button" id="resetFilterBtn" onclick="resetAllFilters()"
                    class="hidden h-[40px] px-4 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white text-[12.5px] font-semibold shadow-[0_4px_14px_rgba(15,23,42,0.14)] items-center justify-center gap-1.5 leading-none transition-colors duration-200 cursor-pointer shrink-0 outline-none focus:outline-none">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                    <span class="leading-none">Reset</span>
                </button>
            </div>
        </div>

        <style>
            .custom-dropdown-scroll {
                scrollbar-width: thin;
                scrollbar-color: #CBD5E1 transparent;
            }
            .custom-dropdown-scroll::-webkit-scrollbar {
                width: 5px;
            }
            .custom-dropdown-scroll::-webkit-scrollbar-track {
                background: transparent;
                margin: 8px 0;
            }
            .custom-dropdown-scroll::-webkit-scrollbar-thumb {
                background-color: #CBD5E1;
                border-radius: 9999px;
            }
        </style>

        <!-- Airy Split GIS Workspace: Clean Map Card (Left) + Paginated Report List Card (Right, 5 per Page) -->
        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8 flex min-w-0 flex-col gap-3">
                <!-- Panel Kiri: Clean Cartographic Map Canvas -->
                <div data-reveal="scale" data-reveal-delay="140" class="relative h-[380px] sm:h-[440px] lg:h-[520px] rounded-[16px] overflow-hidden bg-white shadow-[0_8px_30px_rgba(15,23,42,0.06)]">
                    <div id="gisMap" class="w-full h-full relative z-10"></div>

                    <div id="mapLoading" class="absolute inset-0 bg-[#061B44]/10 flex items-center justify-center z-30 pointer-events-none transition-opacity duration-300">
                        <div class="bg-white px-5 py-3 rounded-full shadow-[0_6px_20px_rgba(15,23,42,0.10)] flex items-center gap-2.5 text-xs font-semibold text-[#0F172A]">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin text-[#1E4FA8]"></i>
                            <span>Memuat titik persebaran laporan...</span>
                        </div>
                    </div>
                    <div id="mapLoadError" class="hidden absolute inset-x-3 bottom-3 z-30 rounded-xl bg-white p-3 shadow-lg text-sm text-[#334155]" role="status">
                        Peta belum dapat memuat data. <button type="button" onclick="loadMapData()" class="ml-1 font-semibold text-[#1E3A8A] underline underline-offset-2">Coba lagi</button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 px-1 text-[12px] text-[#334155]" aria-label="Legenda peta">
                    <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#A16207] ring-2 ring-white shadow" aria-hidden="true"></span>Titik kerusakan</span>
                    <span class="inline-flex items-center gap-2"><span class="w-7 border-t-2 border-dashed border-[#1E40AF]" aria-hidden="true"></span>Ruas kerusakan</span>
                    <span class="text-[#475569]">Warna penanda mengikuti status pada filter di atas.</span>
                </div>
            </div>

            <!-- Panel Kanan: Daftar Aduan Aktif (Borderless Pure White Card, 5 Item/Halaman + Clean Pagination) -->
            <div id="reportDrawer" data-reveal="scale" data-reveal-delay="220" class="lg:col-span-4 lg:h-[560px] rounded-[16px] bg-white shadow-[0_8px_30px_rgba(15,23,42,0.06)] overflow-hidden flex flex-col">
                <!-- Clean Pure White Header (No Heavy Dark Block) -->
                <div class="px-5 pt-4 pb-3 bg-white flex items-center justify-between gap-2 shrink-0">
                    <button type="button" id="filterCollapseBtn" onclick="toggleFilterPanelBody()" aria-expanded="true" aria-controls="filterDrawerBody"
                        class="flex-1 flex items-center justify-between gap-2 text-left cursor-pointer lg:cursor-default outline-none focus:outline-none">
                        <span class="font-outfit font-bold text-[16px] text-[#0F172A] truncate">Daftar Aduan Aktif</span>
                        <i id="filterCollapseChevron" data-lucide="chevron-up" class="w-4 h-4 text-[#475569] shrink-0 transition-transform duration-300 lg:hidden"></i>
                    </button>
                    <span id="drawerTotalText" class="text-[11.5px] font-semibold px-3 py-1 bg-[#EEF3FA] text-[#1E4FA8] rounded-full shrink-0">
                        {{ $totalActiveCount }} Aduan
                    </span>
                </div>

                <!-- Drawer Body (5 Items + Clean Pagination Bar) -->
                <div id="filterDrawerBody" class="flex flex-col flex-1 min-h-0 overflow-hidden transition-[max-height,opacity] duration-350 smooth-ease">
                    <div id="drawerListContainer" class="px-3 pb-2 space-y-1.5 flex-1 bg-white"></div>
                    <div id="drawerPagination" class="hidden px-4 py-3 border-t border-[#F1F5F9] bg-white flex items-center justify-between gap-2 shrink-0"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 4: ALUR PENANGANAN ADUAN (Pure White Canvas + Infrastructure Elevation Contours + Staggered Step Cards) -->
<section id="alur-penanganan" class="relative z-20 w-full bg-white py-14 md:py-20 scroll-mt-[80px] overflow-hidden">
    <!-- Original Architectural Blueprint Contour Curves (Bottom-Right & Subtle Left Elevation Accent) -->
    <svg class="pointer-events-none select-none absolute -bottom-8 -right-8 w-[620px] h-[300px] z-0" viewBox="0 0 620 300" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="alurContourGrad" x1="100%" y1="100%" x2="0%" y2="0%">
                <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0.11"/>
                <stop offset="60%" stop-color="#1E4FA8" stop-opacity="0.05"/>
                <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0"/>
            </linearGradient>
        </defs>
        <path d="M640 24C520 76 472 170 342 184C224 196 172 252 38 302" stroke="#1E4FA8" stroke-opacity="0.04" stroke-width="24" stroke-linecap="round"/>
        <path d="M642 66C526 116 480 206 352 218C236 230 184 282 64 322" stroke="url(#alurContourGrad)" stroke-width="1.35"/>
        <path d="M642 108C536 154 494 238 370 250C264 260 218 304 112 332" stroke="url(#alurContourGrad)" stroke-width="1.15"/>
        <path d="M636 -14C512 42 462 138 326 154C204 168 150 226 12 276" stroke="url(#alurContourGrad)" stroke-width="1" stroke-dasharray="6 8"/>
        <g stroke="#1E4FA8" stroke-opacity="0.15" stroke-width="1.15">
            <path d="M472 134v10M467 139h10"/>
            <path d="M294 218v10M289 223h10"/>
        </g>
    </svg>

    <div class="relative z-10 max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0">
        <!-- Minimal Header -->
        <div data-reveal class="space-y-1.5">
            <p class="text-[13px] font-semibold text-[#1E4FA8]">
                Transparansi Layanan Publik
            </p>
            <h2 class="font-outfit font-bold text-[24px] md:text-[30px] text-[#0F172A] tracking-[-0.02em] leading-tight">
                Bagaimana Laporan Anda Ditangani
            </h2>
        </div>

        <div class="relative mt-9 md:mt-10">
            <!-- Subtle Flowing Route Connector Line Behind 4 Step Cards (Desktop Only) -->
            <svg class="hidden lg:block pointer-events-none select-none absolute left-10 right-10 top-[42px] w-[calc(100%-80px)] h-[36px] z-0" viewBox="0 0 1120 36" fill="none" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 18 C160 2, 220 34, 375 18 C530 2, 590 34, 745 18 C900 2, 960 34, 1120 18" stroke="#1E4FA8" stroke-opacity="0.16" stroke-width="1.5" stroke-dasharray="6 6"/>
            </svg>

            <div class="relative z-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Tahap 01 -->
                <div data-reveal data-reveal-delay="80" class="bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_40px_rgba(15,23,42,0.11)] transition-shadow duration-250 p-6 space-y-3.5">
                    <span class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white font-outfit font-bold text-[13px] inline-flex items-center justify-center shadow-[0_6px_16px_rgba(30,79,168,0.28)]">01</span>
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-snug">Laporkan dari Lokasi</h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Kirim foto kondisi kerusakan beserta titik GPS atau rute ruas jalan lewat aplikasi mobile.
                    </p>
                </div>

                <!-- Tahap 02 -->
                <div data-reveal data-reveal-delay="140" class="bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_40px_rgba(15,23,42,0.11)] transition-shadow duration-250 p-6 space-y-3.5">
                    <span class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white font-outfit font-bold text-[13px] inline-flex items-center justify-center shadow-[0_6px_16px_rgba(30,79,168,0.28)]">02</span>
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-snug">Diverifikasi &amp; Ditugaskan</h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Sistem AI dan Operator Dinas PUPR memeriksa laporan lalu menugaskan regu yang bertanggung jawab.
                    </p>
                </div>

                <!-- Tahap 03 -->
                <div data-reveal data-reveal-delay="220" class="bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_40px_rgba(15,23,42,0.11)] transition-shadow duration-250 p-6 space-y-3.5">
                    <span class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white font-outfit font-bold text-[13px] inline-flex items-center justify-center shadow-[0_6px_16px_rgba(30,79,168,0.28)]">03</span>
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-snug">Ditangani Personil Lapangan</h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Personil Lapangan turun memperbaiki kerusakan fisik dan mengunggah dokumentasi bukti.
                    </p>
                </div>

                <!-- Tahap 04 -->
                <div data-reveal data-reveal-delay="320" class="bg-white rounded-[16px] border-0 shadow-[0_8px_30px_rgba(15,23,42,0.06)] hover:shadow-[0_16px_40px_rgba(15,23,42,0.11)] transition-shadow duration-250 p-6 space-y-3.5">
                    <span class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white font-outfit font-bold text-[13px] inline-flex items-center justify-center shadow-[0_6px_16px_rgba(30,79,168,0.28)]">04</span>
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-snug">Validasi Mutu &amp; Selesai</h3>
                    <p class="text-[13.5px] leading-[21px] text-[#64748B]">
                        Hasil perbaikan divalidasi mutunya hingga tuntas dan statusnya diperbarui secara terbuka di peta.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 5: APLIKASI MOBILE (Deep Midnight Navy Banner #061B44 + Luminous Topographic Contours) -->
<section id="download-app" class="relative z-20 w-full bg-[#061B44] py-14 md:py-20 scroll-mt-[80px] overflow-hidden">
    <div class="absolute inset-0 pointer-events-none">
        <img src="{{ asset('images/hero/hero-1.webp') }}" alt="" decoding="async" class="w-full h-full object-cover object-center opacity-16">
        <div class="absolute inset-0" style="background: linear-gradient(108deg, rgba(5,20,48,0.92) 0%, rgba(6,27,68,0.82) 55%, rgba(30,79,168,0.34) 100%);"></div>
    </div>

    <!-- Luminous Sky-Blue Topographic Contour Waves Behind QR Card -->
    <svg class="pointer-events-none select-none absolute -top-12 right-0 w-[680px] h-[420px] z-0" viewBox="0 0 680 420" fill="none" aria-hidden="true">
        <defs>
            <linearGradient id="mobileContourGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#60A5FA" stop-opacity="0"/>
                <stop offset="50%" stop-color="#60A5FA" stop-opacity="0.18"/>
                <stop offset="100%" stop-color="#93C5FD" stop-opacity="0.06"/>
            </linearGradient>
        </defs>
        <path d="M54 340C188 308 242 198 378 182C504 167 568 88 704 42" stroke="#60A5FA" stroke-opacity="0.06" stroke-width="30" stroke-linecap="round"/>
        <path d="M32 376C174 342 232 232 368 214C496 198 566 122 708 76" stroke="url(#mobileContourGrad)" stroke-width="1.35"/>
        <path d="M96 408C228 374 282 268 416 250C540 234 606 162 716 118" stroke="url(#mobileContourGrad)" stroke-width="1.15"/>
        <path d="M12 302C154 270 212 162 346 146C472 132 544 56 694 10" stroke="url(#mobileContourGrad)" stroke-width="1" stroke-dasharray="6 8"/>
        <g stroke="#93C5FD" stroke-opacity="0.28" stroke-width="1.1">
            <path d="M372 132v10M367 137h10"/>
            <path d="M244 268v10M239 273h10"/>
        </g>
    </svg>

    <div class="relative z-10 max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-10">
            <!-- Kiri: Clean Heading + 2 White Store Buttons -->
            <div data-reveal class="w-full lg:max-w-[540px] space-y-7">
                <div class="space-y-3">
                    <p class="text-[13px] font-medium text-[#93C5FD]">
                        Aplikasi Resmi &bull; Android &amp; iOS
                    </p>
                    <div class="flex items-stretch gap-4">
                        <span class="w-[5px] rounded-full bg-[#3B82F6] shrink-0" aria-hidden="true"></span>
                        <h2 class="font-outfit font-bold text-[28px] leading-[1.18] sm:text-[38px] tracking-[-0.02em] text-white">
                            Laporkan Kerusakan<br>di Sekitar Anda
                        </h2>
                    </div>
                </div>

                <!-- 2 Pure White Solid Store Buttons (Dark Navy Icons — Clean Hover Without Lift) -->
                <div class="grid grid-cols-2 sm:flex sm:flex-row items-center gap-3 sm:gap-4">
                    <a href="{{ $landingApkUrl }}" download="SI-APPIK.apk"
                        class="flex items-center justify-center sm:justify-start gap-3.5 bg-white hover:bg-[#EEF3FA] active:scale-[0.98] text-[#061B44] px-4 sm:px-5 sm:w-[208px] h-[54px] rounded-[10px] shadow-[0_10px_26px_rgba(2,10,28,0.22)] transition-colors duration-200 outline-none focus:outline-none">
                        <svg class="w-5 h-5 fill-[#061B44] shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3,20.5V3.5C3,2.91 3.34,2.39 3.84,2.15L13.69,12L3.84,21.85C3.34,21.6 3,21.09 3,20.5M16.81,15.12L6.05,21.34L14.54,12.85L16.81,15.12M20.16,10.81C20.5,11.08 20.75,11.5 20.75,12C20.75,12.5 20.5,12.92 20.16,13.19L17.89,14.5L15.39,12L17.89,9.5L20.16,10.81M6.05,2.66L16.81,8.88L14.54,11.15L6.05,2.66Z" />
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="text-[10px] uppercase tracking-[0.4px] text-[#64748B] block font-semibold">TERSEDIA DI</span>
                            <span class="font-outfit font-bold text-[15px] text-[#061B44] block">Google Play</span>
                        </div>
                    </a>

                    <a href="https://apps.apple.com" target="_blank" rel="noopener noreferrer"
                        class="flex items-center justify-center sm:justify-start gap-3.5 bg-white hover:bg-[#EEF3FA] active:scale-[0.98] text-[#061B44] px-4 sm:px-5 sm:w-[208px] h-[54px] rounded-[10px] shadow-[0_10px_26px_rgba(2,10,28,0.22)] transition-colors duration-200 outline-none focus:outline-none">
                        <svg class="w-5 h-5 fill-[#061B44] shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.62-.75 1.04-1.8 1.01-2.87-.96.04-2.12.64-2.8 1.44-.59.68-1.11 1.77-1 2.82 1.07.08 2.17-.55 2.79-1.39z"/>
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="text-[10px] uppercase tracking-[0.4px] text-[#64748B] block font-semibold">TERSEDIA DI</span>
                            <span class="font-outfit font-bold text-[15px] text-[#061B44] block">App Store</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Kanan: Minimal Borderless White QR Card -->
            <div data-reveal="scale" data-reveal-delay="140" class="hidden lg:flex w-[300px] bg-white rounded-[16px] shadow-[0_20px_50px_rgba(0,0,0,0.28)] p-6 flex-col items-center justify-center text-center shrink-0">
                <div style="width:140px;height:140px;" class="w-[140px] h-[140px] p-2.5 bg-[#F8FAFC] rounded-[12px] flex items-center justify-center shrink-0">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($landingApkQrUrl) }}"
                        alt="QR Code Unduh Aplikasi SI-APPIK Android"
                        style="width:120px;height:120px;"
                        class="w-full h-full object-contain">
                </div>
                <h3 class="mt-4 font-outfit font-bold text-[15.5px] text-[#061B44]">
                    Pindai QR Kamera Ponsel
                </h3>
                <p class="mt-1 text-[12px] leading-[18px] text-[#64748B]">
                    Unduh langsung aplikasi resmi SI-APPIK.
                </p>
            </div>
        </div>
    </div>
</section>

@if(!auth()->check())
<!-- FOOTER PUBLIK TERSTRUKTUR (Deep Midnight Navy #051430 — Call PUPR, Email & Ikon Media Sosial) -->
<footer class="relative z-20 w-full bg-[#051430] text-white border-t border-white/10">
    <div data-reveal class="max-w-[1280px] mx-auto px-5 sm:px-6 xl:px-0 py-12 md:py-14">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b border-white/10">
            <!-- Kolom 1: Wordmark SI-APPIK & Instansi -->
            <div class="md:col-span-5 space-y-4">
                <img src="{{ asset('images/logo-siappik-white.svg') }}?v=1" class="h-11 w-auto object-contain" alt="Logo SI-APPIK Dinas PUPR">
                <p class="text-[12.5px] font-bold tracking-[0.04em] uppercase text-white">
                    DINAS PEKERJAAN UMUM DAN PENATAAN RUANG (PUPR)
                </p>
                <p class="text-[13px] leading-[21px] text-white/70 max-w-[360px]">
                    Sistem Informasi Pengaduan &amp; Penanganan Kerusakan Infrastruktur Pemerintah Kabupaten.
                </p>
            </div>

            <!-- Kolom 2: Navigasi -->
            <div class="md:col-span-3 space-y-3.5">
                <h4 class="font-outfit font-semibold text-[13.5px] text-white">Navigasi</h4>
                <ul class="space-y-2.5 text-[13px] text-white/75">
                    <li><a href="{{ url('/') }}#top" class="hover:text-[#60A5FA] transition">Beranda</a></li>
                    <li><a href="{{ url('/') }}#kategori-infrastruktur" class="hover:text-[#60A5FA] transition">Bidang Layanan</a></li>
                    <li><a href="{{ url('/') }}#mapSectionContainer" class="hover:text-[#60A5FA] transition">Peta Sebaran</a></li>
                    <li><a href="{{ url('/') }}#alur-penanganan" class="hover:text-[#60A5FA] transition">Alur Penanganan</a></li>
                    <li><a href="{{ route('login') }}" class="text-[#60A5FA] hover:text-white font-semibold transition">Masuk Portal</a></li>
                </ul>
            </div>

            <!-- Kolom 3: Layanan Resmi (Call PUPR & Email) -->
            <div class="md:col-span-4 space-y-3.5">
                <h4 class="font-outfit font-semibold text-[13.5px] text-white">Layanan Resmi</h4>
                <div class="space-y-3.5">
                    <button type="button" onclick="openLandingContactModal('phone')" class="flex items-center gap-3.5 group text-left cursor-pointer">
                        <span class="w-9 h-9 rounded-full bg-[#1E4FA8] group-hover:bg-[#2563EB] text-white inline-flex items-center justify-center shrink-0 transition-colors">
                            <i data-lucide="phone" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <span class="block text-[12px] font-semibold text-white">Call PUPR</span>
                            <span class="block text-[12.5px] text-white/75 group-hover:text-white transition-colors">(0405) 2321-118</span>
                        </div>
                    </button>
                    <button type="button" onclick="openLandingContactModal('email')" class="flex items-center gap-3.5 group text-left cursor-pointer">
                        <span class="w-9 h-9 rounded-full bg-[#1E4FA8] group-hover:bg-[#2563EB] text-white inline-flex items-center justify-center shrink-0 transition-colors">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <span class="block text-[12px] font-semibold text-white">Email</span>
                            <span class="block text-[12.5px] text-white/75 group-hover:text-white transition-colors">pupr@kabupaten.go.id</span>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left text-[12px] text-white/65">
            <span>Copyright &copy; 2026 Dinas Pekerjaan Umum dan Penataan Ruang (PUPR) Kabupaten</span>
            <!-- Media Sosial (Instagram, Facebook, YouTube — Center di Mobile) -->
            <div class="flex items-center justify-center gap-2.5" aria-label="Media Sosial Dinas PUPR">
                <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram Dinas PUPR"
                    class="w-9 h-9 rounded-full bg-[#1E4FA8] hover:bg-[#2563EB] text-white inline-flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z"/></svg>
                </a>
                <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook Dinas PUPR"
                    class="w-9 h-9 rounded-full bg-[#1E4FA8] hover:bg-[#2563EB] text-white inline-flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
                </a>
                <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube Dinas PUPR"
                    class="w-9 h-9 rounded-full bg-[#1E4FA8] hover:bg-[#2563EB] text-white inline-flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                </a>
            </div>
        </div>
    </div>
</footer>
@endif

<!-- Modal Detail Pengaduan Publik -->
@include('partials.modals.landing_complaint_detail_modal')

<!-- Modal Kontak Layanan Resmi PUPR (Sederhana & Borderless — Pengganti Dialog Protokol Browser) -->
<div id="landingContactModal" role="dialog" aria-modal="true" aria-labelledby="landingContactTitle"
    class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 bg-[#061B44]/62 backdrop-blur-[3px] overscroll-contain transition-opacity duration-200 opacity-0">
    <div id="landingContactCard"
        class="bg-white w-full max-w-[420px] rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden transition-all duration-200 scale-[0.97] opacity-0">

        <div class="px-6 pt-6 pb-4 flex items-start justify-between gap-3 bg-white">
            <div class="flex items-center gap-3 min-w-0">
                <span id="landingContactIconWrap" class="w-10 h-10 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0"></span>
                <div class="min-w-0">
                    <h3 id="landingContactTitle" class="font-outfit font-bold text-[18px] text-[#0F172A] leading-tight">Call PUPR</h3>
                    <p class="text-[12px] text-[#64748B] mt-0.5">Dinas PUPR Kabupaten</p>
                </div>
            </div>
            <button type="button" onclick="closeLandingContactModal()" aria-label="Tutup"
                class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.95] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="px-6 pb-5 bg-white">
            <div class="rounded-[14px] bg-[#F8FAFC] p-4 space-y-1">
                <span id="landingContactLabel" class="text-[11.5px] font-medium text-[#64748B] block">Nomor Telepon Layanan</span>
                <p id="landingContactValue" class="font-outfit font-bold text-[20px] text-[#0F172A] tracking-[-0.01em] select-all break-all">(0405) 2321-118</p>
                <p id="landingContactNote" class="text-[12px] text-[#64748B] pt-0.5">Senin – Jumat, 08.00 – 16.00 WITA</p>
            </div>
        </div>

        <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
            <button type="button" id="landingContactCopyBtn" onclick="copyLandingContactValue()"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                <span id="landingContactCopyText">Salin Nomor</span>
            </button>
            <button type="button" onclick="closeLandingContactModal()"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white font-semibold text-[12.5px] border-0 inline-flex items-center justify-center leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    let contactCloseTimer = null;
    let contactCopyResetTimer = null;
    let activeContactRaw = '';
    let activeCopyDefaultLabel = 'Salin';

    const CONTACT_ITEMS = {
        phone: {
            title: 'Call PUPR',
            label: 'Nomor Telepon Layanan',
            value: '(0405) 2321-118',
            copyValue: '04052321118',
            copyLabel: 'Salin Nomor',
            note: 'Senin – Jumat, 08.00 – 16.00 WITA',
            icon: '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>'
        },
        email: {
            title: 'Email Resmi PUPR',
            label: 'Alamat Email Resmi',
            value: 'pupr@kabupaten.go.id',
            copyValue: 'pupr@kabupaten.go.id',
            copyLabel: 'Salin Email',
            note: 'Korespondensi & layanan informasi resmi',
            icon: '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>'
        }
    };

    window.openLandingContactModal = function(type) {
        const cfg = CONTACT_ITEMS[type] || CONTACT_ITEMS.phone;
        const modal = document.getElementById('landingContactModal');
        const card = document.getElementById('landingContactCard');
        if (!modal || !card) return;

        if (contactCloseTimer) { clearTimeout(contactCloseTimer); contactCloseTimer = null; }
        if (contactCopyResetTimer) { clearTimeout(contactCopyResetTimer); contactCopyResetTimer = null; }

        activeContactRaw = cfg.copyValue;
        activeCopyDefaultLabel = cfg.copyLabel;

        const iconWrap = document.getElementById('landingContactIconWrap');
        const titleEl = document.getElementById('landingContactTitle');
        const labelEl = document.getElementById('landingContactLabel');
        const valueEl = document.getElementById('landingContactValue');
        const noteEl = document.getElementById('landingContactNote');
        const copyBtn = document.getElementById('landingContactCopyBtn');
        const copyText = document.getElementById('landingContactCopyText');

        if (iconWrap) iconWrap.innerHTML = cfg.icon;
        if (titleEl) titleEl.textContent = cfg.title;
        if (labelEl) labelEl.textContent = cfg.label;
        if (valueEl) valueEl.textContent = cfg.value;
        if (noteEl) noteEl.textContent = cfg.note;
        if (copyText) copyText.textContent = cfg.copyLabel;
        if (copyBtn) {
            copyBtn.classList.remove('bg-[#047857]', 'hover:bg-[#065F46]');
            copyBtn.classList.add('bg-[#1E4FA8]', 'hover:bg-[#163E8A]');
        }

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            card.classList.remove('scale-[0.97]', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
        });
    };

    window.closeLandingContactModal = function() {
        const modal = document.getElementById('landingContactModal');
        const card = document.getElementById('landingContactCard');
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        if (card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-[0.97]', 'opacity-0');
        }
        document.body.style.overflow = '';
        contactCloseTimer = setTimeout(() => {
            modal.classList.add('hidden');
            contactCloseTimer = null;
        }, 200);
    };

    window.copyLandingContactValue = function() {
        if (!activeContactRaw) return;
        const done = () => {
            const copyBtn = document.getElementById('landingContactCopyBtn');
            const copyText = document.getElementById('landingContactCopyText');
            if (copyText) copyText.textContent = 'Tersalin';
            if (copyBtn) {
                copyBtn.classList.remove('bg-[#1E4FA8]', 'hover:bg-[#163E8A]');
                copyBtn.classList.add('bg-[#047857]', 'hover:bg-[#065F46]');
            }
            if (contactCopyResetTimer) clearTimeout(contactCopyResetTimer);
            contactCopyResetTimer = setTimeout(() => {
                if (copyText) copyText.textContent = activeCopyDefaultLabel;
                if (copyBtn) {
                    copyBtn.classList.remove('bg-[#047857]', 'hover:bg-[#065F46]');
                    copyBtn.classList.add('bg-[#1E4FA8]', 'hover:bg-[#163E8A]');
                }
            }, 2000);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(activeContactRaw).then(done).catch(() => {
                const ta = document.createElement('textarea');
                ta.value = activeContactRaw;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (_) {}
                ta.remove();
                done();
            });
        } else {
            const ta = document.createElement('textarea');
            ta.value = activeContactRaw;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (_) {}
            ta.remove();
            done();
        }
    };

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('landingContactModal');
        if (modal && e.target === modal) window.closeLandingContactModal();
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') window.closeLandingContactModal();
    });
})();
</script>

@push('scripts')
<style>
    .custom-map-tooltip {
        background-color: #061B44 !important;
        color: #FFFFFF !important;
        font-weight: 600 !important;
        font-size: 11px !important;
        border-radius: 8px !important;
        padding: 6px 10px !important;
        border: none !important;
        box-shadow: 0 8px 20px rgba(6, 27, 68, 0.28) !important;
    }
    .custom-map-tooltip::before {
        border-top-color: #061B44 !important;
    }
    .landing-map-popup .leaflet-popup-content-wrapper {
        background: #FFFFFF !important;
        border-radius: 14px !important;
        padding: 0 !important;
        box-shadow: 0 16px 38px rgba(6, 27, 68, 0.18) !important;
        overflow: hidden;
        border: none !important;
    }
    .landing-map-popup .leaflet-popup-content {
        margin: 0 !important;
        width: 320px !important;
        line-height: 1.4;
    }
    .landing-map-popup .leaflet-popup-tip {
        background: #FFFFFF !important;
        box-shadow: 0 6px 14px rgba(24, 54, 84, 0.16) !important;
    }
</style>

<script>
    let map;
    let markersLayer;
    let markersMap = {};
    let reportsData = @json($mapPoints ?? []);
    let isReportsLoaded = Array.isArray(reportsData) && reportsData.length > 0;
    let currentStatusFilter = 'ALL';
    let currentDistrictFilter = 'ALL';
    let currentCategoryFilter = null;
    let selectedReportId = null;
    let isFilterBodyOpen = window.innerWidth >= 768;
    let currentDrawerPage = 1;
    const DRAWER_PAGE_SIZE = 5;
    let lastFilteredReports = [];

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getSolidStatusMeta(status) {
        const s = String(status || '').toUpperCase();
        if (s === 'DISPATCHED') {
            return { label: 'Ditugaskan', bgClass: 'bg-[#1E40AF] text-white', pinColor: '#1E40AF', group: 'DISPATCHED' };
        }
        if (s === 'IN_PROGRESS' || s === 'WAITING_VERIFICATION' || s === 'REVISION_REQUIRED') {
            return { label: 'Diproses', bgClass: 'bg-[#C2410C] text-white', pinColor: '#C2410C', group: 'PROCESSING' };
        }
        if (s === 'COMPLETED' || s === 'CLOSED' || s === 'RESOLVED') {
            return { label: 'Selesai', bgClass: 'bg-[#047857] text-white', pinColor: '#047857', group: 'COMPLETED' };
        }
        if (s === 'REJECTED') {
            return { label: 'Ditolak', bgClass: 'bg-[#991B1B] text-white', pinColor: '#991B1B', group: 'REJECTED' };
        }
        return { label: 'Terverifikasi', bgClass: 'bg-[#A16207] text-white', pinColor: '#A16207', group: 'SUBMITTED' };
    }

    function hideMapLoading() {
        const el = document.getElementById('mapLoading');
        if (el) {
            el.style.display = 'none';
            el.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncFilterPanelBodyState();
        setupSearch();
        const mapSection = document.getElementById('mapSectionContainer');
        let mapStarted = false;
        const startMap = () => {
            if (mapStarted) return;
            mapStarted = true;
            initMap();
            if (isReportsLoaded) {
                window.landingComplaintsMap = {};
                reportsData.forEach(r => { window.landingComplaintsMap[r.id] = r; });
                applyFilters(false);
                hideMapLoading();
            } else {
                loadMapData();
            }
        };
        if (mapSection && 'IntersectionObserver' in window) {
            const mapObserver = new IntersectionObserver(entries => {
                if (entries.some(entry => entry.isIntersecting)) {
                    startMap();
                    mapObserver.disconnect();
                }
            }, { rootMargin: '320px 0px' });
            mapObserver.observe(mapSection);
        } else {
            startMap();
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768 && !isFilterBodyOpen) {
                isFilterBodyOpen = true;
                syncFilterPanelBodyState();
            }
            if (map) map.invalidateSize();
        });
    });

    function initMap() {
        const mapContainer = document.getElementById('gisMap');
        if (!mapContainer || mapContainer._leaflet_id || typeof L === 'undefined') return;

        map = L.map('gisMap', {
            zoomControl: false,
            scrollWheelZoom: false,
        }).setView([-3.26, 121.15], 9);

        L.control.zoom({ position: 'topleft' }).addTo(map);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap kontributor | SI-APPIK Kabupaten'
        }).addTo(map);

        markersLayer = L.layerGroup().addTo(map);

        fetch('{{ asset("geojson/kolaka_utara.geojson") }}')
            .then(res => res.json())
            .then(geoJsonData => {
                const boundaryLayer = L.geoJSON(geoJsonData, {
                    interactive: false,
                    style: {
                        color: '#1E4FA8',
                        weight: 2,
                        dashArray: '6, 6',
                        fillColor: '#3B82F6',
                        fillOpacity: 0.06
                    }
                }).addTo(map);

                const districtBounds = boundaryLayer.getBounds();
                if (districtBounds.isValid()) {
                    map.fitBounds(districtBounds, { padding: [32, 32], maxZoom: 10 });
                }
            })
            .catch(() => {});

        setTimeout(() => {
            if (map) map.invalidateSize();
        }, 250);

        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(() => {
                if (map) map.invalidateSize();
            });
            ro.observe(mapContainer);
        }
    }

    async function loadMapData() {
        const errorEl = document.getElementById('mapLoadError');
        if (errorEl) errorEl.classList.add('hidden');
        try {
            const resp = await fetch('{{ url("/api/v1/dashboard/map") }}');
            if (resp.ok) {
                const json = await resp.json();
                if (json && Array.isArray(json.data)) {
                    reportsData = json.data;
                    isReportsLoaded = true;
                    window.landingComplaintsMap = {};
                    reportsData.forEach(r => { window.landingComplaintsMap[r.id] = r; });
                    updateCategoryCounts(reportsData);
                    applyFilters(false);
                    if (typeof window._refreshActiveSearch === 'function') {
                        window._refreshActiveSearch();
                    }
                }
            } else {
                throw new Error(`HTTP ${resp.status}`);
            }
        } catch (err) {
            console.error('Gagal memuat data titik peta:', err);
            if (errorEl) errorEl.classList.remove('hidden');
        } finally {
            isReportsLoaded = true;
            hideMapLoading();
        }
    }

    function updateCategoryCounts(data) {
        if (!Array.isArray(data)) return;
        const counts = { jalan: 0, fasilitas: 0 };
        data.forEach(item => {
            if (['REJECTED', 'DRAFT', 'CANCELLED'].includes(String(item.status || '').toUpperCase())) return;
            const catId = Number(item.category_id || 0);
            if (catId === 1) counts.jalan++;
            else if (catId === 3 || catId === 2) counts.fasilitas++;
            else {
                const catName = (item.category_name || '').toLowerCase();
                if (catName.includes('jalan') || catName.includes('jembatan')) counts.jalan++;
                else counts.fasilitas++;
            }
        });
        const mapIds = {
            catCountJalan: counts.jalan,
            catCountFasilitas: counts.fasilitas
        };
        Object.entries(mapIds).forEach(([id, val]) => {
            const el = document.getElementById(id);
            if (el) el.textContent = `${val} Laporan Aktif`;
        });
    }

    function syncFilterPanelBodyState() {
        const body = document.getElementById('filterDrawerBody');
        const chevron = document.getElementById('filterCollapseChevron');
        const btn = document.getElementById('filterCollapseBtn');
        if (!body) return;

        if (window.innerWidth >= 768 || isFilterBodyOpen) {
            body.style.maxHeight = window.innerWidth >= 768 ? 'none' : '640px';
            body.style.opacity = '1';
            if (chevron) chevron.style.transform = 'rotate(0deg)';
            if (btn) btn.setAttribute('aria-expanded', 'true');
        } else {
            body.style.maxHeight = '0px';
            body.style.opacity = '0';
            if (chevron) chevron.style.transform = 'rotate(180deg)';
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    }

    function toggleFilterPanelBody() {
        if (window.innerWidth >= 768) return;
        isFilterBodyOpen = !isFilterBodyOpen;
        syncFilterPanelBodyState();
        setTimeout(() => { if (map) map.invalidateSize(); }, 320);
    }

    function setDistrictDropdownOpen(isOpen) {
        const menu = document.getElementById('districtDropdownMenu');
        const trigger = document.getElementById('districtDropdownTrigger');
        const chevron = document.getElementById('districtDropdownChevron');
        if (!menu || !trigger) return;
        menu.classList.toggle('hidden', !isOpen);
        trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        trigger.classList.toggle('shadow-[0_8px_24px_rgba(30,79,168,0.16)]', isOpen);
        trigger.classList.toggle('shadow-[0_4px_16px_rgba(15,23,42,0.06)]', !isOpen);
        if (chevron) chevron.style.transform = isOpen ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function toggleDistrictDropdown() {
        const menu = document.getElementById('districtDropdownMenu');
        if (!menu) return;
        setDistrictDropdownOpen(menu.classList.contains('hidden'));
    }

    function syncDistrictDropdownUI(val, labelText) {
        const hiddenInput = document.getElementById('districtFilterSelect');
        const labelEl = document.getElementById('districtDropdownLabel');
        if (hiddenInput) hiddenInput.value = val || 'ALL';
        if (labelEl) labelEl.textContent = labelText || (val === 'ALL' ? 'Semua Kecamatan (15)' : val);

        document.querySelectorAll('.district-option-item').forEach(btn => {
            const isMatch = (btn.getAttribute('data-district-value') || 'ALL') === (val || 'ALL');
            btn.classList.toggle('bg-[#EEF3FA]', isMatch);
            btn.classList.toggle('text-[#1E4FA8]', isMatch);
            btn.classList.toggle('font-semibold', isMatch);
            btn.classList.toggle('text-[#0F172A]', !isMatch);
            btn.classList.toggle('hover:bg-[#F8FAFC]', !isMatch);
            btn.classList.toggle('font-medium', !isMatch);
            const checkIcon = btn.querySelector('.district-option-check');
            if (checkIcon) checkIcon.classList.toggle('hidden', !isMatch);
        });
    }

    function selectDistrictOption(district, labelText) {
        syncDistrictDropdownUI(district, labelText);
        setDistrictDropdownOpen(false);
        onDistrictFilterChange(district);
    }

    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('districtDropdownWrap');
        if (wrap && !wrap.contains(e.target)) {
            setDistrictDropdownOpen(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setDistrictDropdownOpen(false);
    });

    function onDistrictFilterChange(district) {
        currentDistrictFilter = district || 'ALL';
        applyFilters(true);
    }

    function filterMapByStatus(status, shouldScroll = true) {
        currentStatusFilter = status || 'ALL';
        if (!isFilterBodyOpen) {
            isFilterBodyOpen = true;
            syncFilterPanelBodyState();
        }
        applyFilters(true);

        if (shouldScroll) {
            const mapSection = document.getElementById('mapSectionContainer');
            if (mapSection) mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function filterMapByCategory(categoryId) {
        currentCategoryFilter = Number(categoryId) || null;
        if (!isFilterBodyOpen) {
            isFilterBodyOpen = true;
            syncFilterPanelBodyState();
        }
        applyFilters(true);
        const mapSection = document.getElementById('mapSectionContainer');
        if (mapSection) mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function clearCategoryFilter() {
        currentCategoryFilter = null;
        applyFilters(true);
    }

    function resetAllFilters() {
        currentStatusFilter = 'ALL';
        currentDistrictFilter = 'ALL';
        currentCategoryFilter = null;
        syncDistrictDropdownUI('ALL', 'Semua Kecamatan (15)');
        applyFilters(true);
    }

    function openFeaturedComplaint(id) {
        const found = reportsData.find(r => Number(r.id) === Number(id));
        if (found) {
            if (typeof openLandingDetailModal === 'function') openLandingDetailModal(found);
        } else if (typeof openLandingDetailModal === 'function') {
            openLandingDetailModal(id);
        }
    }

    function getDistrictDisplayName(rawAddress) {
        if (!rawAddress) return 'Kabupaten';
        const parts = rawAddress.split(',').map(s => s.trim());
        for (const p of parts) {
            if (p.toLowerCase().startsWith('kec.') || p.toLowerCase().startsWith('kecamatan')) {
                return p.replace(/^kecamatan\s*/i, 'Kec. ');
            }
        }
        return 'Kabupaten';
    }

    function showMapToast(message) {
        let stack = document.getElementById('globalToastStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'globalToastStack';
            stack.setAttribute('aria-live', 'polite');
            stack.setAttribute('aria-atomic', 'false');
            stack.className = 'fixed bottom-5 right-5 z-[999999] flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none';
            document.body.appendChild(stack);
        }

        let toast = document.getElementById('mapToast');
        if (toast) {
            toast.remove();
        }

        toast = document.createElement('div');
        toast.id = 'mapToast';
        toast.className = 'global-toast pointer-events-auto flex items-start gap-3 bg-white border-0 shadow-[0_14px_38px_rgba(6,27,68,0.16)] border-l-[4px] border-l-[#1E4FA8] rounded-[12px] px-4 py-3 transition-all duration-300 opacity-0 translate-y-2';
        toast.setAttribute('role', 'status');
        toast.innerHTML = `
            <div class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M12 16v-4"></path>
                    <path d="M12 8h.01"></path>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-[12.5px] font-bold text-[#0F172A]">Informasi</p>
                <p class="text-[11.5px] text-[#475569] mt-0.5 leading-snug">${escapeHtml(message)}</p>
            </div>
            <button type="button" onclick="this.closest('.global-toast')?.remove()" class="w-6 h-6 rounded-full text-[#64748B] hover:text-[#0F172A] hover:bg-[#F1F5F9] flex items-center justify-center shrink-0 cursor-pointer transition-colors" aria-label="Tutup">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        `;
        stack.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-y-2');
            toast.classList.add('opacity-100', 'translate-y-0');
        });

        clearTimeout(window._mapToastTimer);
        window._mapToastTimer = setTimeout(() => {
            if (!toast) return;
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function applyFilters(shouldZoom = true, preservePage = false) {
        document.querySelectorAll('.map-status-tab').forEach(btn => {
            const isMatch = btn.getAttribute('data-map-status') === currentStatusFilter;
            if (isMatch) {
                btn.classList.add('bg-[#1E4FA8]', 'text-white', 'font-semibold', 'shadow-[0_4px_12px_rgba(30,79,168,0.22)]');
                btn.classList.remove('bg-white', 'text-[#0F172A]', 'hover:bg-[#F8FAFC]', 'shadow-[0_2px_10px_rgba(15,23,42,0.05)]', 'font-medium');
            } else {
                btn.classList.remove('bg-[#1E4FA8]', 'text-white', 'font-semibold', 'shadow-[0_4px_12px_rgba(30,79,168,0.22)]');
                btn.classList.add('bg-white', 'text-[#0F172A]', 'hover:bg-[#F8FAFC]', 'shadow-[0_2px_10px_rgba(15,23,42,0.05)]', 'font-medium');
            }
        });

        const catBanner = document.getElementById('activeCategoryBanner');
        const catLabel = document.getElementById('activeCategoryLabel');
        const catNames = { 1: 'Jalan & Jembatan', 3: 'Fasilitas Umum Lainnya' };
        if (catBanner && catLabel) {
            if (currentCategoryFilter) {
                catLabel.textContent = `Bidang: ${catNames[currentCategoryFilter] || 'Infrastruktur'}`;
                catBanner.classList.remove('hidden');
                catBanner.classList.add('flex');
            } else {
                catBanner.classList.add('hidden');
                catBanner.classList.remove('flex');
            }
        }

        const resetBtn = document.getElementById('resetFilterBtn');
        const hasAnyFilter = currentStatusFilter !== 'ALL' || currentDistrictFilter !== 'ALL' || currentCategoryFilter !== null;
        if (resetBtn) {
            resetBtn.classList.toggle('hidden', !hasAnyFilter);
            resetBtn.classList.toggle('inline-flex', hasAnyFilter);
        }

        let filtered = (reportsData || []).filter(r => !['REJECTED', 'DRAFT', 'CANCELLED'].includes(String(r.status || '').toUpperCase()));

        if (currentStatusFilter === 'PROCESSING') {
            filtered = filtered.filter(r => ['SUBMITTED', 'VERIFICATION', 'VERIFIED', 'DISPATCHED', 'IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(r.status));
        } else if (currentStatusFilter === 'SUBMITTED') {
            filtered = filtered.filter(r => ['SUBMITTED', 'VERIFICATION', 'VERIFIED'].includes(r.status));
        } else if (currentStatusFilter === 'DISPATCHED') {
            filtered = filtered.filter(r => r.status === 'DISPATCHED');
        } else if (currentStatusFilter === 'COMPLETED') {
            filtered = filtered.filter(r => ['COMPLETED', 'CLOSED'].includes(r.status));
        }

        if (currentCategoryFilter) {
            filtered = filtered.filter(r => Number(r.category_id || 0) === currentCategoryFilter);
        }

        if (currentDistrictFilter && currentDistrictFilter !== 'ALL') {
            const cleanDist = currentDistrictFilter.replace(/^(Kecamatan|Kec\.)\s*/i, '').trim().toLowerCase();
            filtered = filtered.filter(r => r.address && r.address.toLowerCase().includes(cleanDist));
        }

        const drawerTotalText = document.getElementById('drawerTotalText');
        if (drawerTotalText) drawerTotalText.textContent = `${filtered.length} Aduan`;

        lastFilteredReports = filtered;
        if (!preservePage) {
            currentDrawerPage = 1;
        }
        const totalPages = Math.max(1, Math.ceil(filtered.length / DRAWER_PAGE_SIZE));
        if (currentDrawerPage > totalPages) currentDrawerPage = totalPages;

        renderDrawerList(filtered);

        if (shouldZoom && filtered.length === 0) {
            if (currentDistrictFilter && currentDistrictFilter !== 'ALL') {
                showMapToast(`Belum ada laporan di ${currentDistrictFilter.replace(/^Kecamatan\s*/i, 'Kecamatan ')} untuk filter ini.`);
            } else {
                showMapToast('Belum ada laporan untuk kombinasi filter yang dipilih.');
            }
        }

        renderMarkers(filtered, shouldZoom);
    }

    window.goToDrawerPage = function(page) {
        const totalPages = Math.max(1, Math.ceil((lastFilteredReports || []).length / DRAWER_PAGE_SIZE));
        const next = Math.min(Math.max(1, Number(page) || 1), totalPages);
        if (next === currentDrawerPage) return;
        currentDrawerPage = next;
        renderDrawerList(lastFilteredReports);
    };

    function renderDrawerPagination(totalItems) {
        const pager = document.getElementById('drawerPagination');
        if (!pager) return;
        const totalPages = Math.ceil(totalItems / DRAWER_PAGE_SIZE);
        if (totalPages <= 1) {
            pager.classList.add('hidden');
            pager.innerHTML = '';
            return;
        }

        pager.classList.remove('hidden');

        // Build compact page number list (handles 2..N pages cleanly)
        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (totalPages <= 5 || p === 1 || p === totalPages || Math.abs(p - currentDrawerPage) <= 1) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }

        const prevDisabled = currentDrawerPage <= 1;
        const nextDisabled = currentDrawerPage >= totalPages;

        const pageButtonsHtml = pages.map(p => {
            if (p === '...') {
                return `<span class="px-1 text-[12px] text-[#94A3B8] select-none">&hellip;</span>`;
            }
            const active = p === currentDrawerPage;
            return `
                <button type="button" onclick="goToDrawerPage(${p})" aria-label="Halaman ${p}" ${active ? 'aria-current="page"' : ''}
                    class="w-8 h-8 rounded-full text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer border-0 outline-none focus:outline-none ${active ? 'bg-[#1E4FA8] text-white font-semibold' : 'bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] font-medium'}">
                    ${p}
                </button>
            `;
        }).join('');

        pager.innerHTML = `
            <span class="text-[11.5px] font-medium text-[#64748B]">Hal. ${currentDrawerPage} dari ${totalPages}</span>
            <div class="flex items-center gap-1.5">
                <button type="button" onclick="goToDrawerPage(${currentDrawerPage - 1})" aria-label="Halaman sebelumnya" ${prevDisabled ? 'disabled' : ''}
                    class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] inline-flex items-center justify-center transition-colors cursor-pointer border-0 outline-none focus:outline-none ${prevDisabled ? 'opacity-35 pointer-events-none' : ''}">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                ${pageButtonsHtml}
                <button type="button" onclick="goToDrawerPage(${currentDrawerPage + 1})" aria-label="Halaman berikutnya" ${nextDisabled ? 'disabled' : ''}
                    class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#334155] inline-flex items-center justify-center transition-colors cursor-pointer border-0 outline-none focus:outline-none ${nextDisabled ? 'opacity-35 pointer-events-none' : ''}">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        `;
    }

    function renderDrawerList(items) {
        const container = document.getElementById('drawerListContainer');
        if (!container) return;

        if (!items || items.length === 0) {
            renderDrawerPagination(0);
            const hasActiveFilters = currentStatusFilter !== 'ALL'
                || currentDistrictFilter !== 'ALL'
                || currentCategoryFilter !== null;
            const emptyTitle = hasActiveFilters ? 'Tidak ada aduan yang cocok' : 'Belum ada aduan aktif';
            const emptyMessage = hasActiveFilters
                ? 'Ubah filter wilayah, bidang, atau status untuk melihat aduan lainnya.'
                : 'Aduan aktif di Kabupaten Kolaka Utara akan muncul di peta ini.';
            container.innerHTML = `
                <div class="h-full min-h-[260px] lg:min-h-0 px-6 py-8 flex flex-col items-center justify-center text-center bg-white">
                    <div class="relative mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EEF3FA] text-[#1E4FA8]" aria-hidden="true">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 10.2c0 5.1-8 11.3-8 11.3S4 15.3 4 10.2a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                            <path d="M18.5 4.5h3M20 3v3"/>
                        </svg>
                    </div>
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#1E4FA8]">Peta Aduan Kolaka Utara</p>
                    <h4 class="font-outfit font-bold text-[15px] text-[#0F172A]">${emptyTitle}</h4>
                    <p class="mt-2 max-w-[260px] text-[12px] leading-relaxed text-[#475569]">${emptyMessage}</p>
                    ${hasActiveFilters ? `
                        <button type="button" onclick="resetAllFilters()"
                            class="mt-5 min-h-11 px-4 rounded-xl bg-[#1E4FA8] hover:bg-[#163E8A] text-white text-xs font-semibold transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E4FA8]">
                            Hapus semua filter
                        </button>
                    ` : ''}
                </div>
            `;
            return;
        }

        const startIdx = (currentDrawerPage - 1) * DRAWER_PAGE_SIZE;
        const pageItems = items.slice(startIdx, startIdx + DRAWER_PAGE_SIZE);

        let html = '';
        pageItems.forEach((item, idxOnPage) => {
            const adm = parseAdministrativeAddress(item.address);
            const districtText = getDistrictDisplayName(item.address);
            const villageText = adm.village && adm.village !== 'Desa Wilayah'
                ? adm.village.replace(/^Desa\/Kel\.\s*/i, 'Kel. ')
                : (adm.road && adm.road !== 'Jalan / Area Kerusakan' ? adm.road : '');
            const locStr = villageText && villageText !== districtText ? `${villageText}, ${districtText}` : districtText;
            const badge = getSolidStatusMeta(item.status);
            const dateShort = item.created_at_formatted ? item.created_at_formatted.split(',')[0] : '';

            const safeTitle = escapeHtml(item.title || 'Laporan Kerusakan');
            const safeCode = escapeHtml(item.public_code || 'ADU-0000');
            const safeDate = escapeHtml(dateShort);
            const safeLoc = escapeHtml(locStr);
            const safeCat = escapeHtml(item.category_name || 'Infrastruktur');

            const isSelected = selectedReportId ? Number(selectedReportId) === Number(item.id) : (startIdx === 0 && idxOnPage === 0);
            const rowClass = isSelected
                ? 'bg-[#EEF3FA]'
                : 'bg-white hover:bg-[#F8FAFC]';

            html += `
                <div onclick="focusReportOnMap(${Number(item.id)})" role="button" tabindex="0"
                    onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();focusReportOnMap(${Number(item.id)});}"
                    class="px-3.5 py-2.5 rounded-[12px] ${rowClass} cursor-pointer transition-colors space-y-1 group outline-none focus:outline-none">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-medium text-[#475569] truncate">
                            #${safeCode}${safeDate ? ' &bull; ' + safeDate : ''}
                        </span>
                        <span class="text-[10.5px] font-semibold px-2.5 py-0.5 rounded-[6px] shrink-0 ${badge.bgClass}">
                            ${badge.label}
                        </span>
                    </div>
                    <h4 class="font-outfit font-bold text-[13.5px] text-[#0F172A] truncate transition-colors leading-snug">
                        ${safeTitle}
                    </h4>
                    <p class="text-[11.5px] text-[#475569] truncate">
                        ${safeLoc} &bull; ${safeCat}
                    </p>
                </div>
            `;
        });

        container.innerHTML = html;
        renderDrawerPagination(items.length);
    }

    function buildMapPopupHtml(item) {
        const adm = parseAdministrativeAddress(item.address);
        const districtText = getDistrictDisplayName(item.address);
        const villageText = adm.village && adm.village !== 'Desa Wilayah'
            ? adm.village.replace(/^Desa\/Kel\.\s*/i, 'Kel. ')
            : (adm.road && adm.road !== 'Jalan / Area Kerusakan' ? adm.road : '');
        const locParts = [];
        if (villageText && villageText !== districtText) locParts.push(villageText);
        if (districtText && districtText !== 'Kabupaten') locParts.push(districtText);
        locParts.push('Kabupaten');

        const badge = getSolidStatusMeta(item.status);
        const safeCode = escapeHtml(item.public_code || 'ADU-0000');
        const safeTitle = escapeHtml(item.title || 'Laporan Kerusakan');
        const safeLoc = escapeHtml(locParts.join(', '));

        const rawTeam = item.team_name || item.assigned_team_name || (item.assigned_team && item.assigned_team.name) || (item.team && item.team.name) || '';
        const catId = Number(item.category_id || 0);
        const fallbackUnit = catId === 1 ? 'Regu Jalan' : (catId === 2 ? 'Regu PJU' : (catId === 3 ? 'Regu Fasum' : 'Dinas PUPR'));
        const safeTeam = escapeHtml(rawTeam || fallbackUnit);

        return `
            <div class="bg-white rounded-[14px] px-5 py-4 text-left">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-mono text-[12px] font-semibold text-[#64748B] truncate">#${safeCode}</span>
                    <span class="shrink-0 px-3 py-[5px] rounded-full text-[11px] font-bold uppercase tracking-[0.03em] leading-none ${badge.bgClass}">
                        ${badge.label}
                    </span>
                </div>
                <h4 class="font-outfit font-bold text-[15.5px] text-[#0F172A] leading-[1.32] mt-2.5">
                    ${safeTitle}
                </h4>
                <p class="text-[12.5px] text-[#64748B] leading-snug mt-1.5">
                    ${safeLoc}
                </p>
                <div class="h-[1px] bg-[#F1F5F9] my-3"></div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[12px] text-[#475569] truncate">Personil &middot; ${safeTeam}</span>
                    <button type="button" onclick="openLandingDetailModal(${Number(item.id)})"
                        class="shrink-0 h-[32px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white text-[11.5px] font-semibold inline-flex items-center justify-center leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                        Lihat Detail
                    </button>
                </div>
            </div>
        `;
    }

    function focusReportOnMap(id) {
        selectedReportId = Number(id);
        const item = reportsData.find(r => Number(r.id) === Number(id));
        if (!item) return;

        const matchIdx = (lastFilteredReports || []).findIndex(r => Number(r.id) === Number(id));
        if (matchIdx >= 0) {
            currentDrawerPage = Math.floor(matchIdx / DRAWER_PAGE_SIZE) + 1;
        }
        applyFilters(false, true);

        if (map && item.latitude && item.longitude) {
            map.flyTo([item.latitude, item.longitude], 16, {
                animate: true,
                duration: 0.75
            });
        }

        const isMobileViewport = window.innerWidth < 768;
        if (isMobileViewport) {
            if (typeof openLandingDetailModal === 'function') {
                openLandingDetailModal(item);
            } else if (typeof openDetailModal === 'function') {
                openDetailModal(item);
            }
            return;
        }

        setTimeout(() => {
            const targetMarker = markersMap[item.id];
            if (targetMarker) {
                targetMarker.openPopup();
            }
        }, 350);
    }

    function renderMarkers(items, shouldZoom = true) {
        if (!markersLayer || typeof L === 'undefined') return;
        markersLayer.clearLayers();
        markersMap = {};
        if (!items || items.length === 0) return;

        const bounds = [];

        items.forEach(item => {
            if (!item.latitude || !item.longitude) return;
            if (['REJECTED', 'DRAFT', 'CANCELLED'].includes(String(item.status || '').toUpperCase())) return;

            const latLng = [item.latitude, item.longitude];
            bounds.push(latLng);

            const meta = getSolidStatusMeta(item.status);
            const pinColor = meta.pinColor;
            const statusText = meta.label;
            let iconSvg = `
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            `;
            if (meta.group === 'COMPLETED') {
                iconSvg = `
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                `;
            } else if (meta.group === 'PROCESSING') {
                iconSvg = `
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                    </svg>
                `;
            } else if (meta.group === 'DISPATCHED') {
                iconSvg = `
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="22" y1="2" x2="11" y2="13"/>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                    </svg>
                `;
            } else if (meta.group === 'REJECTED') {
                iconSvg = `
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                `;
            }

            const customIcon = L.divIcon({
                className: 'custom-pin',
                html: `
                    <div style="
                        background-color: ${pinColor};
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
                        ${iconSvg}
                    </div>
                `,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -13]
            });

            const marker = L.marker(latLng, { icon: customIcon }).addTo(markersLayer);
            markersMap[item.id] = marker;

            marker.bindPopup(buildMapPopupHtml(item), {
                maxWidth: 340,
                minWidth: 300,
                closeButton: false,
                className: 'landing-map-popup',
                offset: [0, -2]
            });

            if (item.damage_type === 'major' && item.end_latitude && item.end_longitude) {
                let lineCoords = [latLng, [item.end_latitude, item.end_longitude]];
                if (Array.isArray(item.route_coordinates) && item.route_coordinates.length > 1) {
                    lineCoords = item.route_coordinates;
                }
                const polyline = L.polyline(lineCoords, {
                    color: pinColor,
                    weight: 5,
                    opacity: 0.9,
                    dashArray: '6, 8',
                    lineCap: 'butt'
                }).addTo(markersLayer);

                polyline.bindTooltip(`Ruas Jalan Rusak: ${escapeHtml(item.road_length || 'Panjang')} · ${statusText}`, {
                    direction: 'top',
                    className: 'custom-map-tooltip'
                });

                polyline.on('click', () => {
                    selectedReportId = Number(item.id);
                    if (window.innerWidth < 768) {
                        if (typeof openLandingDetailModal === 'function') openLandingDetailModal(item);
                    } else if (markersMap[item.id]) {
                        markersMap[item.id].openPopup();
                    }
                });

                bounds.push([item.end_latitude, item.end_longitude]);
            }

            marker.on('click', () => {
                selectedReportId = Number(item.id);
                if (window.innerWidth < 768) {
                    marker.closePopup();
                    if (typeof openLandingDetailModal === 'function') openLandingDetailModal(item);
                } else {
                    marker.openPopup();
                }
            });
        });

        if (shouldZoom && bounds.length > 0 && map) {
            if (bounds.length === 1) {
                map.flyTo(bounds[0], 15, { animate: true, duration: 0.85 });
            } else {
                map.fitBounds(bounds, { padding: [50, 50], maxZoom: 15 });
            }
        }
    }

    function parseAdministrativeAddress(rawAddress) {
        let road = 'Jalan / Area Kerusakan';
        let village = 'Desa Wilayah';
        let district = 'Kecamatan Terkait';
        let regency = 'Kabupaten';

        if (!rawAddress) return { road, village, district, regency };

        const parts = rawAddress.split(',').map(s => s.trim());
        parts.forEach(p => {
            const lower = p.toLowerCase();
            if (lower.startsWith('desa') || lower.startsWith('kel.')) village = p;
            else if (lower.startsWith('kec.')) district = p;
            else if (lower.startsWith('kab.') || lower.startsWith('kota') || lower === 'kabupaten') regency = p;
            else if (!lower.includes('titik koordinat') && road === 'Jalan / Area Kerusakan') road = p;
        });

        if (parts.length === 1 && !rawAddress.toLowerCase().includes('titik koordinat')) {
            road = rawAddress;
        }
        return { road, village, district, regency };
    }

    window.openDetailModal = function(item) {
        if (typeof openLandingDetailModal === 'function') openLandingDetailModal(item);
    };
    window.closeDetailModal = function() {
        if (typeof closeLandingDetailModal === 'function') closeLandingDetailModal();
    };

    function setupSearch() {
        const form = document.getElementById('trackForm');
        const input = document.getElementById('trackCodeInput');
        const clearBtn = document.getElementById('clearSearchBtn');
        const suggestionsBox = document.getElementById('searchSuggestions');
        const suggestionsList = document.getElementById('searchSuggestionsList');
        const countSpan = document.getElementById('searchResultCount');
        const container = document.getElementById('searchContainer');
        const chipsContainer = document.getElementById('searchStatusChips');

        if (!form || !input || !suggestionsBox || !suggestionsList) return;

        let currentMatches = [];
        let displayMatches = [];
        let highlightedIndex = -1;
        let searchStatusFilter = 'ALL';

        function normalizeText(text) {
            return (text || '').toLowerCase().trim();
        }

        function updateClearButton() {
            if (!clearBtn) return;
            const hasVal = input.value.trim().length > 0;
            clearBtn.classList.toggle('hidden', !hasVal);
            clearBtn.classList.toggle('inline-flex', hasVal);
        }

        function filterByStatusChip(list, chipStatus) {
            if (chipStatus === 'ALL') return list;
            if (chipStatus === 'SUBMITTED') return list.filter(r => ['SUBMITTED', 'VERIFICATION', 'VERIFIED'].includes(r.status));
            if (chipStatus === 'DISPATCHED') return list.filter(r => r.status === 'DISPATCHED');
            if (chipStatus === 'PROCESSING') return list.filter(r => ['IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED'].includes(r.status));
            if (chipStatus === 'COMPLETED') return list.filter(r => ['COMPLETED', 'CLOSED'].includes(r.status));
            return list;
        }

        function syncSearchChipCountsAndStyles(queryMatched) {
            if (!chipsContainer) return;
            const counts = {
                ALL: queryMatched.length,
                SUBMITTED: filterByStatusChip(queryMatched, 'SUBMITTED').length,
                DISPATCHED: filterByStatusChip(queryMatched, 'DISPATCHED').length,
                PROCESSING: filterByStatusChip(queryMatched, 'PROCESSING').length,
                COMPLETED: filterByStatusChip(queryMatched, 'COMPLETED').length
            };
            const labels = {
                ALL: 'Semua',
                SUBMITTED: 'Terverifikasi',
                DISPATCHED: 'Ditugaskan',
                PROCESSING: 'Diproses',
                COMPLETED: 'Selesai'
            };

            chipsContainer.querySelectorAll('.search-status-chip').forEach(btn => {
                const key = btn.getAttribute('data-search-status') || 'ALL';
                const isMatch = key === searchStatusFilter;
                btn.textContent = `${labels[key]} (${counts[key]})`;
                if (isMatch) {
                    btn.classList.add('bg-[#1E4FA8]', 'text-white', 'font-semibold');
                    btn.classList.remove('bg-transparent', 'text-[#0F172A]', 'text-[#334155]', 'hover:bg-white', 'font-medium');
                } else {
                    btn.classList.remove('bg-[#1E4FA8]', 'text-white', 'font-semibold');
                    btn.classList.add('bg-transparent', 'text-[#0F172A]', 'hover:bg-white', 'font-medium');
                }
            });
        }

        function showSuggestionsPanel() {
            if (suggestionsBox.classList.contains('hidden')) {
                suggestionsBox.classList.remove('hidden');
                requestAnimationFrame(() => {
                    suggestionsBox.classList.remove('opacity-0', '-translate-y-1.5');
                    suggestionsBox.classList.add('opacity-100', 'translate-y-0');
                });
            } else {
                suggestionsBox.classList.remove('opacity-0', '-translate-y-1.5');
                suggestionsBox.classList.add('opacity-100', 'translate-y-0');
            }
        }

        function hideSuggestionsPanel() {
            suggestionsBox.classList.add('hidden', 'opacity-0', '-translate-y-1.5');
            suggestionsBox.classList.remove('opacity-100', 'translate-y-0');
            highlightedIndex = -1;
        }

        function doSearch(query, allowEmptyBrowse = false) {
            updateClearButton();
            const q = normalizeText(query);

            if (!q && !allowEmptyBrowse) {
                hideSuggestionsPanel();
                currentMatches = [];
                displayMatches = [];
                return;
            }

            if (!isReportsLoaded && reportsData.length === 0) {
                if (countSpan) countSpan.textContent = 'Memuat data...';
                suggestionsList.innerHTML = `
                    <div class="p-6 text-center text-xs font-semibold text-[#475569] flex items-center justify-center gap-2">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin text-[#1E4FA8]"></i>
                        <span>Memuat basis data aduan...</span>
                    </div>
                `;
                showSuggestionsPanel();
                if (window.lucide) lucide.createIcons({ root: suggestionsBox });
                return;
            }

            const qClean = q.replace(/[^a-z0-9]/g, '');
            const activeReports = (reportsData || []).filter(r => !['REJECTED', 'DRAFT', 'CANCELLED'].includes(String(r.status || '').toUpperCase()));

            const queryMatched = q
                ? activeReports.filter(r => {
                    const title = normalizeText(r.title);
                    const code = normalizeText(r.public_code);
                    const cleanCode = code.replace(/[^a-z0-9]/g, '');
                    const reporter = normalizeText(r.reporter_name || r.citizen_name);
                    const address = normalizeText(r.address);
                    const category = normalizeText(r.category_name);
                    const team = normalizeText(r.team_name);
                    const desc = normalizeText(r.description);

                    return title.includes(q) ||
                           code.includes(q) ||
                           (qClean && cleanCode.includes(qClean)) ||
                           reporter.includes(q) ||
                           address.includes(q) ||
                           category.includes(q) ||
                           team.includes(q) ||
                           desc.includes(q);
                })
                : activeReports.slice();

            if (q) {
                queryMatched.sort((a, b) => {
                    const aStarts = normalizeText(a.title).startsWith(q) || normalizeText(a.public_code).startsWith(q);
                    const bStarts = normalizeText(b.title).startsWith(q) || normalizeText(b.public_code).startsWith(q);
                    if (aStarts && !bStarts) return -1;
                    if (!aStarts && bStarts) return 1;
                    return 0;
                });
            }

            syncSearchChipCountsAndStyles(queryMatched);
            currentMatches = filterByStatusChip(queryMatched, searchStatusFilter);
            displayMatches = currentMatches.slice(0, 8);
            highlightedIndex = -1;

            if (countSpan) {
                const rawTrim = query.trim();
                countSpan.textContent = rawTrim
                    ? `${currentMatches.length} aduan ditemukan untuk "${rawTrim}"`
                    : `${currentMatches.length} aduan ditemukan`;
            }

            if (displayMatches.length === 0) {
                const safeQ = escapeHtml(query.trim());
                suggestionsList.innerHTML = `
                    <div class="p-7 text-center space-y-2">
                        <p class="font-outfit font-bold text-sm text-[#0F3D4C]">
                            ${safeQ ? `Tidak ada aduan cocok untuk "${safeQ}"` : 'Tidak ada aduan pada status ini'}
                        </p>
                        <p class="text-xs text-[#475569] max-w-sm mx-auto leading-relaxed">
                            Coba kata kunci lain seperti <strong class="text-[#0F3D4C]">Lasusua</strong>, <strong class="text-[#0F3D4C]">PJU</strong>, <strong class="text-[#0F3D4C]">aspal</strong>, atau ubah filter status di atas.
                        </p>
                    </div>
                `;
            } else {
                suggestionsList.innerHTML = displayMatches.map((r, idx) => {
                    const badge = getSolidStatusMeta(r.status);
                    const adm = parseAdministrativeAddress(r.address);
                    const districtText = getDistrictDisplayName(r.address);
                    const roadSnippet = adm.road && adm.road !== 'Jalan / Area Kerusakan' ? adm.road : districtText;

                    const safeTitle = escapeHtml(r.title || 'Laporan Kerusakan');
                    const safeCode = escapeHtml(r.public_code || 'ADU-0000');
                    const safeCat = escapeHtml(r.category_name || 'Infrastruktur');
                    const safeLoc = escapeHtml(roadSnippet !== districtText ? `${roadSnippet}, ${districtText}` : districtText);

                    return `
                        <div class="suggestion-item px-5 py-3.5 bg-white hover:bg-[#EEF3FA]/55 transition-colors flex items-center justify-between gap-4 cursor-pointer group" data-index="${idx}">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="font-outfit font-bold text-[15px] text-[#0F3D4C] truncate leading-snug">
                                    ${safeTitle}
                                </div>
                                <div class="text-[12.5px] text-[#475569] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span class="font-medium text-[#475569]">#${safeCode}</span>
                                    <span class="text-[#E2E8F0]">&bull;</span>
                                    <span>${safeCat}</span>
                                    <span class="text-[#E2E8F0]">&bull;</span>
                                    <span class="truncate max-w-[260px]">${safeLoc}</span>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1.5 shrink-0">
                                <span class="px-3 py-1 rounded-[6px] text-[11px] font-semibold ${badge.bgClass}">
                                    ${badge.label}
                                </span>
                                <span class="hidden sm:inline text-[11.5px] font-semibold text-[#0F172A] opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                    Lihat Detail &rarr;
                                </span>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            showSuggestionsPanel();

            suggestionsList.querySelectorAll('.suggestion-item').forEach(el => {
                el.addEventListener('click', () => {
                    const idx = parseInt(el.getAttribute('data-index'), 10);
                    if (displayMatches[idx]) selectReport(displayMatches[idx]);
                });
            });
        }

        window._refreshActiveSearch = function() {
            if (!suggestionsBox.classList.contains('hidden')) {
                doSearch(input.value, true);
            }
        };

        function updateHighlight() {
            const items = suggestionsList.querySelectorAll('.suggestion-item');
            items.forEach((el, idx) => {
                const isSelected = idx === highlightedIndex;
                el.classList.toggle('bg-[#F8FAFC]', isSelected);
                el.classList.toggle('bg-white', !isSelected);
                el.classList.toggle('border-l-[#1E4FA8]', isSelected);
                el.classList.toggle('border-l-transparent', !isSelected);
                if (isSelected) el.scrollIntoView({ block: 'nearest' });
            });
        }

        function selectReport(item) {
            input.value = item.title ? `${item.public_code} - ${item.title}` : (item.public_code || '');
            updateClearButton();
            hideSuggestionsPanel();
            if (typeof window.closeLandingSearchOverlay === 'function') window.closeLandingSearchOverlay();

            const mapSection = document.getElementById('mapSectionContainer');
            if (mapSection) mapSection.scrollIntoView({ behavior: 'smooth', block: 'start' });

            if (map && item.latitude && item.longitude) {
                map.flyTo([item.latitude, item.longitude], 16, { animate: true, duration: 0.85 });
            }

            setTimeout(() => {
                if (typeof openLandingDetailModal === 'function') openLandingDetailModal(item);
                else if (typeof openDetailModal === 'function') openDetailModal(item);
            }, 420);
        }

        if (chipsContainer) {
            chipsContainer.querySelectorAll('.search-status-chip').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    searchStatusFilter = btn.getAttribute('data-search-status') || 'ALL';
                    doSearch(input.value, true);
                    input.focus();
                });
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                input.value = '';
                searchStatusFilter = 'ALL';
                doSearch('', true);
                input.focus();
            });
        }

        input.addEventListener('input', (e) => doSearch(e.target.value, false));
        input.addEventListener('focus', () => {
            if (input.value.trim()) doSearch(input.value, false);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                hideSuggestionsPanel();
                if (typeof window.closeLandingSearchOverlay === 'function') window.closeLandingSearchOverlay();
                return;
            }
            if (suggestionsBox.classList.contains('hidden') || displayMatches.length === 0) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightedIndex = (highlightedIndex + 1) % displayMatches.length;
                updateHighlight();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightedIndex = (highlightedIndex - 1 + displayMatches.length) % displayMatches.length;
                updateHighlight();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (highlightedIndex >= 0 && displayMatches[highlightedIndex]) selectReport(displayMatches[highlightedIndex]);
                else if (displayMatches.length > 0) selectReport(displayMatches[0]);
            }
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!input.value.trim()) {
                doSearch('', true);
                input.focus();
                return;
            }
            if (suggestionsBox.classList.contains('hidden')) {
                doSearch(input.value, false);
                return;
            }
            if (highlightedIndex >= 0 && displayMatches[highlightedIndex]) selectReport(displayMatches[highlightedIndex]);
            else if (displayMatches.length > 0) selectReport(displayMatches[0]);
            else doSearch(input.value, false);
        });

        window.openLandingSearchOverlay = function() {
            const overlay = document.getElementById('landingSearchOverlay');
            if (!overlay) return;
            overlay.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            doSearch(input.value, true);
            setTimeout(() => input.focus(), 40);
            if (window.lucide) lucide.createIcons({ root: overlay });
        };

        window.closeLandingSearchOverlay = function() {
            const overlay = document.getElementById('landingSearchOverlay');
            if (!overlay) return;
            overlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            hideSuggestionsPanel();
        };

        document.addEventListener('keydown', (e) => {
            const overlay = document.getElementById('landingSearchOverlay');
            if (!overlay) return;
            if (e.key === 'Escape' && !overlay.classList.contains('hidden')) {
                window.closeLandingSearchOverlay();
                return;
            }
            const tag = (document.activeElement?.tagName || '').toUpperCase();
            const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);
            if ((e.key === '/' && !isTyping) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
                e.preventDefault();
                window.openLandingSearchOverlay();
            }
        });

        document.addEventListener('click', (e) => {
            if (container && !container.contains(e.target)) {
                hideSuggestionsPanel();
            }
        });
    }

    // Hero Background Slideshow with Cinematic Blur-to-Sharp Transitions & Scroll Parallax
    (function initHeroSlideshow() {
        const bgWrapper = document.getElementById('landingHeroSlideshow');
        const slides = Array.from(document.querySelectorAll('#landingHeroSlideshow .landing-hero-slide'));
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let currentSlide = 0;
        let slideTimer = null;

        function ensureSlideLoaded(slide) {
            if (slide && slide.dataset && slide.dataset.src && !slide.getAttribute('src')) {
                slide.src = slide.dataset.src;
            }
        }

        function syncSlideUI(idx) {
            slides.forEach((s, i) => {
                if (i === idx) {
                    ensureSlideLoaded(s);
                    s.classList.add('active-slide');
                } else {
                    s.classList.remove('active-slide');
                }
            });
        }

        function startTimer() {
            if (slideTimer) clearInterval(slideTimer);
            if (slides.length > 1 && !reduced) {
                slideTimer = setInterval(() => {
                    currentSlide = (currentSlide + 1) % slides.length;
                    syncSlideUI(currentSlide);
                }, 5500);
            }
        }

        if (slides.length > 1) {
            window.addEventListener('load', () => {
                setTimeout(() => slides.forEach(ensureSlideLoaded), 1200);
            }, { once: true });
            syncSlideUI(0);
            startTimer();
        }

        if (bgWrapper && !reduced) {
            let ticking = false;
            window.addEventListener('scroll', () => {
                if (ticking) return;
                ticking = true;
                window.requestAnimationFrame(() => {
                    const y = Math.min(window.scrollY || 0, 520);
                    bgWrapper.style.transform = `translate3d(0, ${y * 0.14}px, 0)`;
                    ticking = false;
                });
            }, { passive: true });
        }
    })();

    // Rolling Odometer Counter Animation (Upward Spin + Vertical Motion Blur + Damped Spring Bounce)
    (function initKpiRollers() {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const rollers = Array.from(document.querySelectorAll('.kpi-roller[data-kpi-target]'));
        if (!rollers.length || reduced) return;

        const CELL_EM = 1.08;

        function buildRoller(el, extraDelaySec = 0) {
            const raw = String(el.dataset.kpiTarget || el.textContent || '00').trim();
            const order = parseInt(el.dataset.kpiOrder || '0', 10);
            const chars = raw.split('');

            el.setAttribute('aria-label', raw);
            el.innerHTML = '';

            chars.forEach((ch, digitIdx) => {
                if (!/^\d$/.test(ch)) {
                    const staticSpan = document.createElement('span');
                    staticSpan.textContent = ch;
                    el.appendChild(staticSpan);
                    return;
                }

                const target = parseInt(ch, 10);
                // Rightmost digits spin slightly more cycles for authentic odometer cadence
                const fullCycles = (digitIdx === chars.length - 1) ? 2 : 1;
                const startDigit = (target + 3) % 10;
                const sequence = [];

                for (let c = 0; c < fullCycles; c++) {
                    for (let step = 0; step < 10; step++) {
                        sequence.push((startDigit + step) % 10);
                    }
                }
                for (let step = 0; step <= 10; step++) {
                    const val = (startDigit + step) % 10;
                    sequence.push(val);
                    if (val === target && step > 0) break;
                }
                if (sequence[sequence.length - 1] !== target) {
                    sequence.push(target);
                }

                const finalIndex = sequence.length - 1;
                const win = document.createElement('span');
                win.className = 'kpi-digit-window';
                win.setAttribute('aria-hidden', 'true');

                const strip = document.createElement('span');
                strip.className = 'kpi-digit-strip';
                strip.style.setProperty('--kpi-end', `${-(finalIndex * CELL_EM).toFixed(3)}em`);
                strip.style.setProperty('--kpi-dur', `${(1.38 + digitIdx * 0.24 + order * 0.08).toFixed(2)}s`);
                strip.style.setProperty('--kpi-delay', `${(0.40 + order * 0.14 + digitIdx * 0.09 + extraDelaySec).toFixed(2)}s`);

                sequence.forEach((d) => {
                    const cell = document.createElement('span');
                    cell.className = 'kpi-digit-cell';
                    cell.textContent = String(d);
                    strip.appendChild(cell);
                });

                win.appendChild(strip);
                el.appendChild(win);

                window.requestAnimationFrame(() => {
                    window.requestAnimationFrame(() => {
                        strip.classList.add('is-rolling');
                    });
                });
            });
        }

        const startAll = () => rollers.forEach((el) => buildRoller(el, 0));
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startAll, { once: true });
        } else {
            startAll();
        }
    })();

    // Smooth Scroll-Reveal Animations for Below-the-Fold Landing Sections
    (function initScrollReveal() {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const targets = Array.from(document.querySelectorAll('[data-reveal]'));
        if (!targets.length || reduced || !('IntersectionObserver' in window)) {
            targets.forEach((el) => el.classList.add('is-revealed'));
            return;
        }

        document.documentElement.classList.add('js-reveal-ready');

        const revealEl = (el) => el.classList.add('is-revealed');

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealEl(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08,
            rootMargin: '0px 0px -36px 0px'
        });

        targets.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.94) {
                revealEl(el);
            } else {
                observer.observe(el);
            }
        });
    })();
</script>
@endpush
@endsection
