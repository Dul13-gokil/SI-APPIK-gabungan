@extends('layouts.app')

@section('title', 'SI-APPIK - Login Portal')

@section('content')
<div class="login-page min-h-screen lg:h-screen lg:overflow-hidden grid grid-cols-1 lg:grid-cols-2 bg-[#EEF3FA]">

    <!-- Sisi Kiri Desktop: Panel Visual Kabupaten (Deep Midnight Navy #061B44 Scrim — Selaras Hero Landing) -->
    <aside class="hidden lg:flex flex-col justify-between bg-[#061B44] px-14 py-10 text-white h-full overflow-hidden relative">
        <div id="loginHeroSlideshow" class="absolute inset-0 z-0 pointer-events-none overflow-hidden">
            <img src="{{ asset('images/hero/repair-jalan.webp') }}" alt="Perbaikan Jalan Kabupaten" fetchpriority="high" decoding="async" class="login-slide active-slide absolute inset-0 w-full h-full object-cover brightness-[1.03] saturate-[1.06]">
            <img src="{{ asset('images/hero/repair-pju.webp') }}" alt="Pemeliharaan PJU Kabupaten" loading="lazy" decoding="async" class="login-slide absolute inset-0 w-full h-full object-cover brightness-[1.03] saturate-[1.06]">
            <img src="{{ asset('images/hero/repair-fasum.webp') }}" alt="Perbaikan Fasilitas Umum Kabupaten" loading="lazy" decoding="async" class="login-slide absolute inset-0 w-full h-full object-cover brightness-[1.03] saturate-[1.06]">
            <!-- Sculpted Directional Cinematic Scrim (Selaras Hero Landing) -->
            <div class="absolute inset-0" style="background: linear-gradient(112deg, rgba(5,20,48,0.92) 0%, rgba(6,27,68,0.72) 48%, rgba(6,27,68,0.34) 100%);"></div>
            <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(5,20,48,0.88) 0%, transparent 45%);"></div>

            <!-- Subtle Sky-Blue Topographic Contour Artwork on Left Visual Panel -->
            <svg class="absolute -top-8 -right-8 w-[440px] h-[300px] pointer-events-none select-none" viewBox="0 0 440 300" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="loginLeftContour" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#93C5FD" stop-opacity="0"/>
                        <stop offset="55%" stop-color="#93C5FD" stop-opacity="0.20"/>
                        <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0.06"/>
                    </linearGradient>
                </defs>
                <path d="M40 24C120 72 192 48 264 104C334 158 382 142 454 196" stroke="url(#loginLeftContour)" stroke-width="1.25"/>
                <path d="M84 4C162 52 228 32 296 86C362 138 408 124 468 174" stroke="url(#loginLeftContour)" stroke-width="1.1"/>
                <path d="M12 62C96 112 170 86 244 142C316 196 368 182 442 238" stroke="url(#loginLeftContour)" stroke-width="0.95" stroke-dasharray="5 7"/>
                <g stroke="#93C5FD" stroke-opacity="0.28" stroke-width="1.1">
                    <path d="M332 74v9M327.5 78.5h9"/>
                </g>
            </svg>
        </div>

        <style>
            @keyframes loginCardEnter {
                0%   { opacity: 0; transform: translate3d(0, 18px, 0); }
                100% { opacity: 1; transform: translate3d(0, 0, 0); }
            }
            #loginHeroSlideshow .login-slide {
                opacity: 0;
                transition: opacity 1.2s ease-in-out;
            }
            #loginHeroSlideshow .login-slide.active-slide {
                opacity: 1;
            }
            .login-enter-anim {
                animation: loginCardEnter 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
            }
            .login-page :is(a, button, [tabindex]):focus-visible {
                outline: 2px solid #1E4FA8;
                outline-offset: 2px;
            }
            .login-page input:focus,
            .login-page input:focus-visible {
                outline: none !important;
                box-shadow: none;
            }
            /* Desktop (>= 1024px): kunci 1 layar penuh tanpa scroll maupun scrollbar.
               Mobile (< 1024px): scroll & scrollbar berjalan alami bila tinggi HP tidak cukup. */
            @media (min-width: 1024px) {
                html, body {
                    overflow: hidden !important;
                    height: 100vh !important;
                    overscroll-behavior: none !important;
                    scrollbar-width: none !important;
                    -ms-overflow-style: none !important;
                }
                html::-webkit-scrollbar,
                body::-webkit-scrollbar,
                .login-scroll-hidden::-webkit-scrollbar {
                    display: none !important;
                    width: 0 !important;
                    height: 0 !important;
                }
                .login-scroll-hidden {
                    overflow: hidden !important;
                    overscroll-behavior: none !important;
                    scrollbar-width: none !important;
                    -ms-overflow-style: none !important;
                }
            }
            @media (prefers-reduced-motion: reduce) {
                #loginHeroSlideshow .login-slide,
                .login-enter-anim {
                    animation: none !important;
                    transform: none !important;
                }
                #loginHeroSlideshow .login-slide { transition: none !important; }
            }
        </style>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const slides = document.querySelectorAll('#loginHeroSlideshow .login-slide');
                if (slides.length < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                let current = 0;
                setInterval(() => {
                    slides[current].classList.remove('active-slide');
                    current = (current + 1) % slides.length;
                    slides[current].classList.add('active-slide');
                }, 8000);
            });
        </script>

        <!-- Identitas Atas (Wordmark Logo SI-APPIK) -->
        <div class="relative z-10 flex items-center">
            <img src="{{ asset('images/logo-siappik-white.svg') }}?v=1" class="h-12 w-auto object-contain" alt="Logo SI-APPIK Dinas PUPR">
        </div>

        <!-- Sambutan Utama (Selaras Gaya Editorial Hero Landing) -->
        <div class="relative z-10 space-y-4 max-w-xl my-auto">
            <p class="text-[13px] font-medium text-white/80">
                Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
            </p>
            <div class="flex items-stretch gap-4">
                <span class="w-[5px] rounded-full bg-[#1E4FA8] shrink-0" aria-hidden="true"></span>
                <h1 class="font-outfit font-bold text-[30px] xl:text-[36px] leading-[1.18] tracking-[-0.02em] text-white">
                    Portal Terpadu Monitoring &amp; Penanganan Aduan Infrastruktur
                </h1>
            </div>
        </div>

        <!-- Hak Cipta Tunggal (Desktop) -->
        <div class="relative z-10 text-xs font-medium text-white/65">
            &copy; 2026 Pemerintah Kabupaten &bull; Dinas Pekerjaan Umum dan Penataan Ruang
        </div>
    </aside>

    <!-- Sisi Kanan Desktop & Single-Column Mobile: Area Formulir Login (#EEF3FA + Ornamen Kontur Topografi PUPR) -->
    <main class="login-scroll-hidden relative overflow-x-hidden overflow-y-auto lg:overflow-hidden flex flex-col items-center bg-[#EEF3FA] px-5 py-6 sm:px-10 lg:px-12 lg:py-4 min-h-screen lg:min-h-0 lg:h-full">
        <!-- Original PUPR Topographic Contour Artwork (Top-Right & Bottom-Left — Selaras Landing Page, Zero Circles) -->
        <svg class="pointer-events-none select-none absolute -top-8 -right-8 w-[460px] h-[280px] z-0" viewBox="0 0 460 280" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="loginRightTopGrad" x1="100%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0.12"/>
                    <stop offset="65%" stop-color="#1E4FA8" stop-opacity="0.05"/>
                    <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <path d="M56 18C164 68 228 16 322 82C378 122 418 112 474 146" stroke="#1E4FA8" stroke-opacity="0.045" stroke-width="24" stroke-linecap="round"/>
            <path d="M40 52C152 102 218 52 314 118C372 158 414 148 474 184" stroke="url(#loginRightTopGrad)" stroke-width="1.35"/>
            <path d="M98 -4C202 44 264 -2 354 62C408 100 442 94 484 122" stroke="url(#loginRightTopGrad)" stroke-width="1.1"/>
            <path d="M24 92C138 140 206 94 304 158C364 198 408 190 472 228" stroke="url(#loginRightTopGrad)" stroke-width="1" stroke-dasharray="5 7"/>
            <g stroke="#1E4FA8" stroke-opacity="0.18" stroke-width="1.1">
                <path d="M352 68v9M347.5 72.5h9"/>
            </g>
        </svg>

        <svg class="pointer-events-none select-none absolute -bottom-10 -left-10 w-[480px] h-[280px] z-0" viewBox="0 0 480 280" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="loginRightBottomGrad" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#1E4FA8" stop-opacity="0.12"/>
                    <stop offset="65%" stop-color="#1E4FA8" stop-opacity="0.05"/>
                    <stop offset="100%" stop-color="#1E4FA8" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <path d="M-24 252C76 206 138 238 236 174C316 122 376 144 486 82" stroke="#1E4FA8" stroke-opacity="0.045" stroke-width="24" stroke-linecap="round"/>
            <path d="M-24 218C82 170 146 204 244 138C326 84 384 106 490 44" stroke="url(#loginRightBottomGrad)" stroke-width="1.35"/>
            <path d="M-16 286C94 242 158 272 258 210C338 162 394 182 492 122" stroke="url(#loginRightBottomGrad)" stroke-width="1.1" stroke-dasharray="5 7"/>
            <polygon points="104,196 110,206 98,206" stroke="#1E4FA8" stroke-opacity="0.18" stroke-width="1.1" fill="none"/>
        </svg>

        <div class="relative z-10 login-enter-anim w-full max-w-[440px] flex flex-col gap-4 lg:gap-3.5 my-auto">

            <!-- Header Ringkas Khusus Mobile (Wordmark Logo SI-APPIK) -->
            <div class="lg:hidden flex flex-col items-center text-center pb-1">
                <img src="{{ asset('images/logo-siappik-dark.svg') }}?v=1" class="h-12 w-auto object-contain" alt="Logo SI-APPIK Dinas PUPR">
            </div>

            <!-- Baris Aksi Atas: Tombol Biru Kembali ke Beranda + Ikon Pilih Cepat Akun Petugas -->
            <div class="flex items-center justify-between gap-3 relative z-30">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-5 h-[38px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-xs font-semibold text-white transition-colors duration-200 outline-none focus:outline-none">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5 text-white"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                @if(app()->environment('local', 'development'))
                <div id="quickRolesAnchor" class="relative">
                    <button type="button" id="quickRolesTriggerBtn" onclick="toggleQuickRolesPopover(event)"
                        aria-haspopup="true" aria-expanded="false" aria-controls="quickRolesPopover"
                        title="Pilih Cepat Akun Petugas"
                        class="w-[40px] h-[40px] rounded-full bg-white hover:bg-[#F8FAFC] border-0 shadow-[0_4px_14px_rgba(15,23,42,0.06)] text-[#0F172A] hover:text-[#1E4FA8] active:scale-[0.96] flex items-center justify-center transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                        <i data-lucide="user" class="w-[17px] h-[17px]"></i>
                    </button>

                    <!-- Floating Popover Kartu Pilih Cepat Akun Petugas (Selaras Biru Royal) -->
                    <div id="quickRolesPopover" role="dialog" aria-label="Pilih Cepat Akun Petugas"
                        class="hidden opacity-0 -translate-y-1.5 transition-all duration-200 smooth-ease absolute right-0 top-[calc(100%+10px)] w-[312px] max-w-[calc(100vw-2.5rem)] bg-white rounded-[16px] border border-[#E2E8F0] shadow-[0_18px_42px_rgba(6,27,68,0.16)] z-50 px-5 py-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11.5px] font-medium text-[#64748B]">Akses Cepat Lokal</span>
                            <span class="px-2.5 py-1 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[10.5px] font-semibold leading-none">4 Peran</span>
                        </div>
                        <h3 class="font-outfit font-bold text-[15.5px] text-[#0F172A] leading-snug mt-2">
                            Pilih Akun Petugas
                        </h3>
                        <p class="text-[11.5px] text-[#64748B] leading-snug mt-0.5">
                            Klik peran untuk mengisi email dan sandi otomatis.
                        </p>

                        <div class="h-[1px] bg-[#E2E8F0] my-3"></div>

                        <div class="space-y-1.5">
                            <button type="button" onclick="selectRole('admin@kabupaten.go.id', 'password')"
                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-[10px] hover:bg-[#EEF3FA]/70 active:scale-[0.99] text-left transition-colors cursor-pointer group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-[8px] bg-[#EEF3FA] flex items-center justify-center shrink-0">
                                        <i data-lucide="shield" class="w-4 h-4 text-[#1E4FA8]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[12.5px] font-bold text-[#0F172A] leading-tight truncate">Super Admin</span>
                                        <span class="block text-[10.5px] text-[#64748B] truncate">Kendali Penuh Sistem</span>
                                    </div>
                                </div>
                                <span class="text-[11.5px] font-semibold text-[#1E4FA8] shrink-0">Pilih</span>
                            </button>

                            <button type="button" onclick="selectRole('operator@kabupaten.go.id', 'password')"
                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-[10px] hover:bg-[#EEF3FA]/70 active:scale-[0.99] text-left transition-colors cursor-pointer group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-[8px] bg-[#EEF3FA] flex items-center justify-center shrink-0">
                                        <i data-lucide="clipboard-check" class="w-4 h-4 text-[#1E4FA8]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[12.5px] font-bold text-[#0F172A] leading-tight truncate">Operator</span>
                                        <span class="block text-[10.5px] text-[#64748B] truncate">Verifikasi &amp; Disposisi</span>
                                    </div>
                                </div>
                                <span class="text-[11.5px] font-semibold text-[#1E4FA8] shrink-0">Pilih</span>
                            </button>

                            <button type="button" onclick="selectRole('bupati@kabupaten.go.id', 'password')"
                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-[10px] hover:bg-[#EEF3FA]/70 active:scale-[0.99] text-left transition-colors cursor-pointer group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-[8px] bg-[#EEF3FA] flex items-center justify-center shrink-0">
                                        <i data-lucide="landmark" class="w-4 h-4 text-[#1E4FA8]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[12.5px] font-bold text-[#0F172A] leading-tight truncate">Kepala Dinas</span>
                                        <span class="block text-[10.5px] text-[#64748B] truncate">Monitoring Eksekutif</span>
                                    </div>
                                </div>
                                <span class="text-[11.5px] font-semibold text-[#1E4FA8] shrink-0">Pilih</span>
                            </button>

                            <button type="button" onclick="selectRole('petugas@kabupaten.go.id', 'password')"
                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-[10px] hover:bg-[#EEF3FA]/70 active:scale-[0.99] text-left transition-colors cursor-pointer group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-[8px] bg-[#EEF3FA] flex items-center justify-center shrink-0">
                                        <i data-lucide="wrench" class="w-4 h-4 text-[#1E4FA8]"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[12.5px] font-bold text-[#0F172A] leading-tight truncate">Personil Lapangan</span>
                                        <span class="block text-[10.5px] text-[#64748B] truncate">Pengerjaan Fisik Regu</span>
                                    </div>
                                </div>
                                <span class="text-[11.5px] font-semibold text-[#1E4FA8] shrink-0">Pilih</span>
                            </button>
                        </div>

                        <div class="h-[1px] bg-[#E2E8F0] mt-3 mb-2.5"></div>

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] text-[#64748B]">Dinas PUPR &middot; Akun Uji</span>
                            <button type="button" onclick="closeQuickRolesPopover()"
                                class="text-[11.5px] font-semibold text-[#1E4FA8] hover:underline cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Kartu Login Utama (Modern Minimalis Putih Bersih — Borderless + Soft Shadow) -->
            <div class="bg-white rounded-[16px] border-0 shadow-[0_12px_38px_rgba(15,23,42,0.07)] p-6 lg:p-6 space-y-4">
                <div class="space-y-1">
                    <h2 class="font-outfit font-bold text-[24px] lg:text-[23px] text-[#0F172A] tracking-[-0.02em] leading-tight">
                        Masuk ke Akun
                    </h2>
                    <p class="text-[12.5px] text-[#64748B] leading-relaxed">
                        Gunakan akun Admin, Operator, Kepala Dinas, atau Personil Lapangan Dinas PUPR.
                    </p>
                </div>

                <!-- Form Input Kredensial -->
                <form id="loginForm" method="POST" action="{{ route('login') }}" onsubmit="handleLoginSubmit(event)" class="space-y-3.5">
                    @csrf

                    @if(session('success'))
                        <div class="px-3.5 py-3 rounded-[12px] bg-[#ECFDF5] text-[#047857] text-[12.5px] font-semibold flex items-center gap-2.5">
                            <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    @if($errors->any())
                        <div role="alert" class="px-3.5 py-3 rounded-[12px] bg-[#FEF2F2] text-[#DC2626] flex items-start gap-2.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                            <p class="text-[12.5px] font-semibold leading-snug">{{ $errors->first() }}</p>
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        <label for="email" class="block text-[13px] font-semibold text-[#0F172A]">
                            Email atau Nomor HP
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-[#64748B] group-focus-within:text-[#1E4FA8] transition-colors">
                                <i data-lucide="mail" class="w-4 h-4"></i>
                            </div>
                            <input id="email" name="email" type="text" autocomplete="username" required
                                value="{{ old('email', app()->environment('local', 'development') ? 'operator@kabupaten.go.id' : '') }}"
                                placeholder="Masukkan email atau nomor HP"
                                class="block w-full h-[46px] lg:h-[42px] pl-11 pr-4 text-sm text-[#0F172A] placeholder:text-[#94A3B8] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors duration-200">
                        </div>

                        <!-- Pemberitahuan Ringkas jika Akun Warga Terdeteksi (Borderless Clean) -->
                        <div id="wargaInlineNotice" class="hidden mt-2 px-3.5 py-2.5 rounded-[12px] bg-[#EEF3FA] flex items-center justify-between gap-3">
                            <p class="text-[12px] text-[#334155] leading-snug min-w-0">
                                <strong id="wargaDetectedName" class="text-[#0F172A] font-semibold"></strong> adalah akun warga. Gunakan aplikasi SI-APPIK.
                            </p>
                            <button type="button" onclick="openWargaModal(wargaCurrentDetectedName)"
                                class="shrink-0 h-[28px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white text-[11px] font-semibold whitespace-nowrap transition-colors cursor-pointer border-0 outline-none focus:outline-none">
                                Unduh App
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="password" class="block text-[13px] font-semibold text-[#0F172A]">
                            Kata Sandi
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-[#64748B] group-focus-within:text-[#1E4FA8] transition-colors">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </div>
                            <input id="password" name="password" type="password" required
                                value="{{ app()->environment('local', 'development') ? 'password' : '' }}"
                                placeholder="Masukkan kata sandi Anda"
                                class="block w-full h-[46px] lg:h-[42px] pl-11 pr-12 text-sm text-[#0F172A] placeholder:text-[#94A3B8] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors duration-200">
                            <button type="button" id="togglePasswordBtn" onclick="toggleLoginPasswordVisibility()" aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-[#64748B] hover:text-[#0F172A] transition-colors cursor-pointer">
                                <i id="togglePasswordIcon" data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                    <script>
                        function toggleLoginPasswordVisibility() {
                            const input = document.getElementById('password');
                            const icon = document.getElementById('togglePasswordIcon');
                            const btn = document.getElementById('togglePasswordBtn');
                            if (!input || !icon) return;
                            const isHidden = input.type === 'password';
                            input.type = isHidden ? 'text' : 'password';
                            icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
                            if (window.lucide && btn) lucide.createIcons({ root: btn });
                        }
                    </script>

                    <div class="flex items-center justify-between text-[13px] pt-0.5">
                        <label for="rememberMe" class="siappik-check-label group">
                            <input type="checkbox" id="rememberMe" name="remember" value="1" class="siappik-check-input">
                            <span class="siappik-check-box" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <span class="font-medium text-[#334155] group-hover:text-[#0F172A] transition-colors">Ingat saya</span>
                        </label>
                        <button type="button" onclick="openForgotPasswordModal()" class="font-semibold text-[#1E4FA8] hover:text-[#163E8A] hover:underline cursor-pointer">
                            Lupa kata sandi?
                        </button>
                    </div>

                    <button type="submit" id="submitLoginBtn"
                        class="w-full h-[46px] lg:h-[42px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.99] text-white font-semibold text-[14px] transition-colors duration-200 flex items-center justify-center gap-2 cursor-pointer outline-none focus:outline-none">
                        <span id="submitBtnText">Masuk</span>
                    </button>
                </form>

                <!-- Informasi Ringkas Warga (Borderless Soft Slate) -->
                <div class="bg-[#F8FAFC] rounded-[12px] px-4 py-2.5 text-[11.5px] text-[#475569] leading-relaxed text-center">
                    Akun warga? Pelaporan kerusakan dilakukan melalui aplikasi mobile SI-APPIK.
                </div>
            </div>

            <!-- Catatan Bawah -->
            <div class="text-center space-y-1">
                <p class="text-[11.5px] font-medium text-[#475569]">
                    Belum memiliki akses akun petugas? Hubungi Admin Dinas PUPR Kabupaten.
                </p>
                <p class="lg:hidden text-[11px] text-[#475569]">
                    &copy; 2026 Pemerintah Kabupaten &bull; Dinas PUPR
                </p>
            </div>

        </div>
    </main>
</div>

<!-- Modal Pengalihan Akun Warga ke Mobile (1:1 Standar Modal SI-APPIK) -->
<div id="wargaRedirectModal" class="fixed inset-0 z-50 bg-[#061B44]/60 backdrop-blur-[3px] hidden flex items-center justify-center p-4 overflow-y-auto overscroll-contain w-full h-full">
    <div class="w-full max-w-[440px] bg-white rounded-[20px] border-0 shadow-[0_24px_60px_rgba(6,27,68,0.24)] overflow-hidden relative my-auto">

        <!-- Header Modal (Clean Typography, Tanpa Kotak Ikon) -->
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] bg-white flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 id="modalHeaderTitle" class="font-outfit font-bold text-[17px] text-[#0F172A] tracking-tight leading-snug">
                    Akses Khusus Petugas
                </h3>
                <p id="modalHeaderSub" class="text-[12px] text-[#64748B] mt-0.5 leading-snug">
                    Pelaporan warga dilakukan melalui aplikasi mobile SI-APPIK
                </p>
            </div>
            <button type="button" onclick="dismissWargaModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white inline-flex items-center justify-center transition-colors cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="px-6 py-5 space-y-4">
            <p class="text-[13px] text-[#334155] leading-relaxed">
                Akun <strong id="wargaCitizenName" class="text-[#0F172A] font-semibold">Warga</strong> terdaftar sebagai <strong class="text-[#0F172A] font-semibold">Warga</strong>. Silakan gunakan aplikasi mobile SI-APPIK untuk melapor dan memantau perbaikan.
            </p>

            @php
                $apkInfo = \App\Http\Controllers\Web\WebAuthController::apkDownloadInfo();
                $apkDownloadUrl = $apkInfo['url'];
                $apkQrUrl = $apkInfo['qr_url'];
            @endphp

            <!-- Tampilan Mobile: Tombol Unduh -->
            <div id="viewMobileContainer" class="space-y-2.5">
                <a href="{{ $apkDownloadUrl }}" download="SI-APPIK.apk"
                    class="w-full h-[46px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white text-[13px] font-semibold inline-flex items-center justify-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 shrink-0 fill-white" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4.059 2.046C3.714 2.39 3.5 2.915 3.5 3.612v16.776c0 .697.214 1.222.56 1.566l.08.077 9.4-9.399v-.223l-9.4-9.4-.08.037zM17.067 15.65l-3.427-3.428v-.444l3.427-3.428.077.045 4.062 2.308c1.16.658 1.16 1.737 0 2.396l-4.062 2.307-.077.244zM13.64 11.778L4.208 2.346c.386-.41.986-.445 1.71-.035l11.149 6.335-3.427 3.132zM13.64 12.222l3.427 3.132-11.149 6.335c-.724.41-1.324.375-1.71-.035L13.64 12.222z"/>
                    </svg>
                    <span>Unduh untuk Android (APK)</span>
                </a>

                <a href="https://apps.apple.com" target="_blank" rel="noopener noreferrer"
                    class="w-full h-[46px] px-5 rounded-full bg-[#061B44] hover:bg-[#0F2C63] text-white text-[13px] font-semibold inline-flex items-center justify-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 shrink-0 fill-white" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.62-.75 1.04-1.8 1.01-2.87-.96.04-2.12.64-2.8 1.44-.59.68-1.11 1.77-1 2.82 1.07.08 2.17-.55 2.79-1.39z"/>
                    </svg>
                    <span>Buka di App Store</span>
                </a>
            </div>

            <!-- Tampilan Desktop: QR Code Ringkas -->
            <div id="viewDesktopContainer" class="hidden">
                <div class="flex items-center gap-4 p-4 rounded-[14px] bg-[#F8FAFC]">
                    <div style="width:88px;height:88px;" class="w-[88px] h-[88px] p-1.5 bg-white rounded-[10px] shadow-[0_2px_10px_rgba(15,23,42,0.06)] shrink-0 flex items-center justify-center">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($apkQrUrl) }}"
                             alt="QR Code Unduh Aplikasi SI-APPIK"
                             style="width:76px;height:76px;"
                             class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0 space-y-1">
                        <span class="font-outfit text-[13.5px] font-bold text-[#0F172A] block">Pindai QR dengan Ponsel</span>
                        <p class="text-[12px] text-[#64748B] leading-relaxed">
                            Arahkan kamera ponsel Anda untuk mengunduh aplikasi SI-APPIK.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Modal (1:1 Standar Modal SI-APPIK) -->
        <div class="px-6 py-4 border-t border-[#F1F5F9] bg-white flex items-center justify-end">
            <button type="button" onclick="handleSayaMengerti()"
                class="h-[40px] px-6 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center transition-colors cursor-pointer outline-none focus:outline-none">
                Mengerti
            </button>
        </div>
    </div>
</div>

<!-- MODAL LUPA KATA SANDI - VERIFIKASI OTP RESMI (1:1 Standar Modal SI-APPIK) -->
<div id="forgotPasswordModal" class="fixed inset-0 z-50 bg-[#061B44]/60 backdrop-blur-[3px] hidden flex items-center justify-center p-4 overflow-y-auto overscroll-contain w-full h-full">
    <div class="w-full max-w-[440px] bg-white rounded-[20px] border-0 shadow-[0_24px_60px_rgba(6,27,68,0.24)] overflow-hidden relative my-auto">

        <!-- Header Modal (Clean Typography) -->
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] bg-white flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] tracking-tight leading-snug">
                    Atur Ulang Kata Sandi
                </h3>
                <p class="text-[12px] text-[#64748B] mt-0.5 leading-snug">
                    Verifikasi kode OTP ke email kedinasan Anda
                </p>
            </div>
            <button type="button" onclick="closeForgotPasswordModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white inline-flex items-center justify-center transition-colors cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="px-6 py-5 space-y-4">

            <!-- Alert Notifikasi -->
            <div id="forgotAlertBox" class="hidden px-3.5 py-2.5 rounded-[12px] text-[12px] flex items-start gap-2">
                <i id="forgotAlertIcon" data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                <span id="forgotAlertMsg" class="leading-relaxed"></span>
            </div>

            <!-- TAHAP 1: INPUT ALAMAT EMAIL -->
            <div id="forgotStep1" class="space-y-4">
                <p class="text-[12.5px] text-[#475569] leading-relaxed">
                    Masukkan email kedinasan yang terdaftar. Kode OTP 6 digit akan dikirimkan untuk verifikasi.
                </p>

                <div class="space-y-1.5">
                    <label for="forgotEmailInput" class="block text-[12px] font-semibold text-[#0F172A]">Alamat Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </div>
                        <input id="forgotEmailInput" type="email" placeholder="nama@kabupaten.go.id"
                            class="block w-full h-[42px] pl-10 pr-3.5 text-[13px] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] placeholder:text-[#94A3B8] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors">
                    </div>
                </div>

                <!-- Banner Warga di Modal Lupa Sandi -->
                <div id="forgotWargaInlineNotice" class="hidden px-3.5 py-2.5 rounded-[12px] bg-[#EEF3FA] text-[12px] flex items-center justify-between gap-3">
                    <span class="text-[#334155] leading-snug min-w-0">
                        <strong id="forgotWargaDetectedName" class="text-[#0F172A] font-semibold"></strong> adalah akun warga. Gunakan aplikasi SI-APPIK.
                    </span>
                    <button type="button" onclick="closeForgotPasswordModal(); openWargaModal(forgotWargaCurrentDetectedName);"
                        class="shrink-0 h-[28px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white text-[11px] font-semibold whitespace-nowrap transition-colors cursor-pointer border-0">
                        Unduh App
                    </button>
                </div>

                <div class="pt-4 border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeForgotPasswordModal()"
                        class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                        Batal
                    </button>
                    <button type="button" id="btnSendForgotOtp" onclick="requestForgotOtp()"
                        class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                        <span id="btnSendForgotOtpText">Kirim Kode OTP</span>
                    </button>
                </div>
            </div>

            <!-- TAHAP 2: INPUT KODE OTP & KATA SANDI BARU -->
            <div id="forgotStep2" class="hidden space-y-3.5">
                <div class="px-3.5 py-2.5 rounded-[10px] bg-[#F8FAFC] flex items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <i data-lucide="mail-check" class="w-4 h-4 text-[#1E4FA8] shrink-0"></i>
                        <span id="forgotTargetEmailDisplay" class="font-semibold text-[#0F172A] truncate text-[12px]">email@kabupaten.go.id</span>
                    </div>
                    <button type="button" onclick="switchForgotStep(1)" class="text-[11.5px] text-[#1E4FA8] hover:underline font-semibold shrink-0 cursor-pointer">
                        Ganti
                    </button>
                </div>

                <div class="space-y-1.5">
                    <label for="forgotOtpInput" class="block text-[12px] font-semibold text-[#0F172A]">Kode OTP 6 Digit <span class="text-[#DC2626]">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                            <i data-lucide="key" class="w-4 h-4"></i>
                        </div>
                        <input id="forgotOtpInput" type="text" maxlength="6" placeholder="Contoh: 123456"
                            class="block w-full h-[42px] pl-10 pr-3.5 text-[13px] font-mono tracking-widest font-semibold rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] placeholder:text-[#94A3B8] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="forgotNewPasswordInput" class="block text-[12px] font-semibold text-[#0F172A]">Kata Sandi Baru <span class="text-[#DC2626]">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </div>
                        <input id="forgotNewPasswordInput" type="password" minlength="8" placeholder="Minimal 8 karakter..."
                            class="block w-full h-[42px] pl-10 pr-10 text-[13px] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] placeholder:text-[#94A3B8] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors">
                        <button type="button" onclick="togglePassVisibility('forgotNewPasswordInput', 'iconForgotEye1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                            <i id="iconForgotEye1" data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="forgotConfirmPasswordInput" class="block text-[12px] font-semibold text-[#0F172A]">Konfirmasi Kata Sandi Baru <span class="text-[#DC2626]">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                            <i data-lucide="check-check" class="w-4 h-4"></i>
                        </div>
                        <input id="forgotConfirmPasswordInput" type="password" minlength="8" placeholder="Ulangi kata sandi baru..."
                            class="block w-full h-[42px] pl-10 pr-10 text-[13px] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] text-[#0F172A] placeholder:text-[#94A3B8] focus:bg-white focus:outline-none focus:border-[#1E4FA8] transition-colors">
                        <button type="button" onclick="togglePassVisibility('forgotConfirmPasswordInput', 'iconForgotEye2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                            <i id="iconForgotEye2" data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <p class="text-[11.5px] text-[#64748B] leading-relaxed">
                    Minimal 8 karakter dengan kombinasi huruf besar (A-Z), huruf kecil (a-z), dan angka (0-9).
                </p>

                <div class="pt-4 border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeForgotPasswordModal()"
                        class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                        Batal
                    </button>
                    <button type="button" id="btnResetForgotPass" onclick="submitResetPassword()"
                        class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] inline-flex items-center justify-center leading-none transition-colors cursor-pointer outline-none focus:outline-none">
                        <span id="btnResetForgotPassText">Simpan Kata Sandi</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function toggleQuickRolesPopover(event) {
        if (event) event.stopPropagation();
        const popover = document.getElementById('quickRolesPopover');
        const trigger = document.getElementById('quickRolesTriggerBtn');
        if (!popover) return;

        const isHidden = popover.classList.contains('hidden');
        if (isHidden) {
            popover.classList.remove('hidden');
            requestAnimationFrame(() => {
                popover.classList.remove('opacity-0', '-translate-y-1.5');
                popover.classList.add('opacity-100', 'translate-y-0');
            });
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            if (window.lucide) lucide.createIcons({ root: popover });
        } else {
            closeQuickRolesPopover();
        }
    }

    function closeQuickRolesPopover() {
        const popover = document.getElementById('quickRolesPopover');
        const trigger = document.getElementById('quickRolesTriggerBtn');
        if (!popover || popover.classList.contains('hidden')) return;

        popover.classList.remove('opacity-100', 'translate-y-0');
        popover.classList.add('opacity-0', '-translate-y-1.5');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        setTimeout(() => {
            if (popover.classList.contains('opacity-0')) {
                popover.classList.add('hidden');
            }
        }, 180);
    }

    function isUserOnMobile() {
        const ua = navigator.userAgent || navigator.vendor || window.opera;
        const mobileRegex = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|mobile/i;
        const isTouchScreen = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
        const isSmallScreen = window.innerWidth <= 768;
        return mobileRegex.test(ua) || (isTouchScreen && isSmallScreen);
    }

    function openWargaModal(citizenName) {
        const nameEl = document.getElementById('wargaCitizenName');
        if (nameEl) nameEl.textContent = citizenName || 'Warga';
        const isMobile = isUserOnMobile();

        const viewMobile = document.getElementById('viewMobileContainer');
        const viewDesktop = document.getElementById('viewDesktopContainer');
        const headerTitle = document.getElementById('modalHeaderTitle');
        const headerSub = document.getElementById('modalHeaderSub');

        if (isMobile) {
            if (viewMobile) viewMobile.classList.remove('hidden');
            if (viewDesktop) viewDesktop.classList.add('hidden');
            if (headerTitle) headerTitle.textContent = 'Akses Khusus Petugas';
            if (headerSub) headerSub.textContent = 'Pelaporan warga dilakukan melalui aplikasi mobile SI-APPIK';
        } else {
            if (viewMobile) viewMobile.classList.add('hidden');
            if (viewDesktop) viewDesktop.classList.remove('hidden');
            if (headerTitle) headerTitle.textContent = 'Akses Khusus Petugas';
            if (headerSub) headerSub.textContent = 'Pelaporan warga dilakukan melalui aplikasi mobile SI-APPIK';
        }

        if (window.lucide) lucide.createIcons();

        const modal = document.getElementById('wargaRedirectModal');
        if (modal) modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function dismissWargaModal() {
        const modal = document.getElementById('wargaRedirectModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function handleSayaMengerti() {
        window.location.href = "{{ url('/') }}";
    }

    function closeWargaModal() {
        dismissWargaModal();
    }

    let verifiedForgotEmail = '';
    let forgotWargaCurrentDetectedName = 'Warga';

    function openForgotPasswordModal() {
        const modal = document.getElementById('forgotPasswordModal');
        const emailInput = document.getElementById('email');
        const forgotEmailInput = document.getElementById('forgotEmailInput');

        if (emailInput && forgotEmailInput && emailInput.value && emailInput.value.indexOf('@') !== -1) {
            forgotEmailInput.value = emailInput.value.trim();
        }

        switchForgotStep(1);
        hideForgotAlert();
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        if (window.lucide) lucide.createIcons();
    }

    function closeForgotPasswordModal() {
        const modal = document.getElementById('forgotPasswordModal');
        if (modal) modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function togglePassVisibility(inputId, iconId) {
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

    function switchForgotStep(step) {
        const step1 = document.getElementById('forgotStep1');
        const step2 = document.getElementById('forgotStep2');
        hideForgotAlert();

        if (step === 1) {
            step1.classList.remove('hidden');
            step2.classList.add('hidden');
        } else {
            step1.classList.add('hidden');
            step2.classList.remove('hidden');
            document.getElementById('forgotTargetEmailDisplay').textContent = verifiedForgotEmail;
        }
        if (window.lucide) lucide.createIcons();
    }

    function showForgotAlert(msg, isSuccess = false) {
        const box = document.getElementById('forgotAlertBox');
        const text = document.getElementById('forgotAlertMsg');
        const icon = document.getElementById('forgotAlertIcon');
        if (!box) return;

        box.className = isSuccess
            ? 'px-3.5 py-2.5 rounded-[12px] text-[12px] flex items-start gap-2 bg-[#ECFDF5] text-[#047857] font-semibold'
            : 'px-3.5 py-2.5 rounded-[12px] text-[12px] flex items-start gap-2 bg-[#FEF2F2] text-[#DC2626] font-semibold';

        icon.setAttribute('data-lucide', isSuccess ? 'check-circle' : 'alert-circle');
        text.textContent = msg;
        box.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function hideForgotAlert() {
        const box = document.getElementById('forgotAlertBox');
        if (box) box.classList.add('hidden');
    }

    async function requestForgotOtp() {
        const input = document.getElementById('forgotEmailInput').value.trim();
        if (!input) {
            showForgotAlert('Email atau nomor telepon terdaftar wajib diisi.');
            return;
        }

        const btn = document.getElementById('btnSendForgotOtp');
        const btnText = document.getElementById('btnSendForgotOtpText');
        btn.disabled = true;
        btnText.textContent = 'Mengirim Kode OTP...';
        hideForgotAlert();

        try {
            const token = document.querySelector('input[name="_token"]')?.value;
            const res = await fetch("{{ route('auth.forgot-password.send-otp') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email: input })
            });

            const data = await res.json();
            if (res.ok && data.status === 'success') {
                verifiedForgotEmail = data.email;
                switchForgotStep(2);
                showForgotAlert(data.message, true);
            } else if (data.is_warga) {
                forgotWargaCurrentDetectedName = data.name || 'Warga';
                showForgotAlert(data.message || 'Portal web ini khusus untuk Admin, Operator, Kepala Dinas, dan Personil Lapangan. Akun Warga silakan gunakan aplikasi mobile SI-APPIK.');
                setTimeout(() => {
                    closeForgotPasswordModal();
                    openWargaModal(forgotWargaCurrentDetectedName);
                }, 1800);
            } else {
                showForgotAlert(data.message || 'Gagal mengirim kode OTP. Periksa kembali email Anda.');
            }
        } catch (err) {
            showForgotAlert('Terjadi gangguan jaringan saat menghubungi server.');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Kirim Kode OTP';
        }
    }

    let userGeoLocation = { latitude: null, longitude: null };
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                userGeoLocation.latitude = pos.coords.latitude;
                userGeoLocation.longitude = pos.coords.longitude;
            },
            () => {},
            { timeout: 6000, maximumAge: 300000 }
        );
    }

    async function submitResetPassword() {
        const otp = document.getElementById('forgotOtpInput').value.trim();
        const newPass = document.getElementById('forgotNewPasswordInput').value;
        const confirmPass = document.getElementById('forgotConfirmPasswordInput').value;

        if (!otp || otp.length !== 6) {
            showForgotAlert('Kode OTP harus 6 digit angka.');
            return;
        }
        if (!newPass || newPass.length < 8) {
            showForgotAlert('Kata sandi baru minimal 8 karakter.');
            return;
        }
        if (!/[A-Z]/.test(newPass)) {
            showForgotAlert('Kata sandi baru wajib mengandung minimal satu huruf besar (A-Z).');
            return;
        }
        if (!/[a-z]/.test(newPass)) {
            showForgotAlert('Kata sandi baru wajib mengandung minimal satu huruf kecil (a-z).');
            return;
        }
        if (!/[0-9]/.test(newPass)) {
            showForgotAlert('Kata sandi baru wajib mengandung minimal satu angka (0-9).');
            return;
        }
        if (newPass !== confirmPass) {
            showForgotAlert('Konfirmasi kata sandi baru tidak cocok.');
            return;
        }

        const btn = document.getElementById('btnResetForgotPass');
        const btnText = document.getElementById('btnResetForgotPassText');
        btn.disabled = true;
        btnText.textContent = 'Menyimpan Kata Sandi...';
        hideForgotAlert();

        try {
            const token = document.querySelector('input[name="_token"]')?.value;
            const res = await fetch("{{ route('auth.forgot-password.reset') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email: verifiedForgotEmail,
                    otp: otp,
                    password: newPass,
                    password_confirmation: confirmPass,
                    latitude: userGeoLocation.latitude,
                    longitude: userGeoLocation.longitude
                })
            });

            const data = await res.json();
            if (res.ok && data.status === 'success') {
                showForgotAlert(data.message, true);
                setTimeout(() => {
                    closeForgotPasswordModal();
                    const mainEmailInput = document.getElementById('email');
                    const mainPassInput = document.getElementById('password');
                    if (mainEmailInput) mainEmailInput.value = verifiedForgotEmail;
                    if (mainPassInput) {
                        mainPassInput.value = '';
                        mainPassInput.focus();
                    }
                }, 1500);
            } else {
                showForgotAlert(data.message || 'Gagal mengatur ulang kata sandi.');
            }
        } catch (err) {
            showForgotAlert('Terjadi gangguan jaringan saat menghubungi server.');
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Simpan Kata Sandi Baru';
        }
    }

    async function handleLoginSubmit(event) {
        if (event) event.preventDefault();

        const emailInput = document.getElementById('email');
        const email = emailInput ? emailInput.value.trim() : '';

        const rememberCheckbox = document.getElementById('rememberMe');
        if (rememberCheckbox && rememberCheckbox.checked && email) {
            localStorage.setItem('si_appik_remembered_login', email);
        } else {
            localStorage.removeItem('si_appik_remembered_login');
        }

        if (!email) {
            HTMLFormElement.prototype.submit.call(document.getElementById('loginForm'));
            return;
        }

        const submitBtn = document.getElementById('submitLoginBtn');
        const btnText = document.getElementById('submitBtnText');
        const origText = btnText ? btnText.textContent : 'Masuk';

        if (btnText) btnText.textContent = 'Memeriksa Hak Akses...';
        if (submitBtn) submitBtn.disabled = true;

        try {
            const token = document.querySelector('input[name="_token"]')?.value;
            const res = await fetch("{{ route('auth.check-warga') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email: email })
            });

            if (res.ok) {
                const data = await res.json();
                if (data.is_warga) {
                    if (submitBtn) submitBtn.disabled = false;
                    if (btnText) btnText.textContent = origText;
                    openWargaModal(data.name);
                    return false;
                }
            }
        } catch (err) {
            console.log('Role check fallback to server submit', err);
        }

        if (btnText) btnText.textContent = origText;
        HTMLFormElement.prototype.submit.call(document.getElementById('loginForm'));
    }

    function selectRole(email, password) {
        const emailEl = document.getElementById('email');
        const passEl = document.getElementById('password');
        if (emailEl) {
            emailEl.value = email;
            if (window.clearSiappikFieldError) window.clearSiappikFieldError(emailEl);
        }
        if (passEl) {
            passEl.value = password;
            if (window.clearSiappikFieldError) window.clearSiappikFieldError(passEl);
        }
        closeQuickRolesPopover();
        if (typeof checkWargaLive === 'function') checkWargaLive(email);
    }

    let wargaCurrentDetectedName = 'Warga';
    let checkWargaTimer = null;

    function checkWargaLive(inputVal) {
        clearTimeout(checkWargaTimer);
        const noticeEl = document.getElementById('wargaInlineNotice');
        const nameEl = document.getElementById('wargaDetectedName');
        const val = (inputVal || '').trim();

        if (val.length < 3) {
            if (noticeEl) noticeEl.classList.add('hidden');
            return;
        }

        checkWargaTimer = setTimeout(async () => {
            try {
                const token = document.querySelector('input[name="_token"]')?.value;
                const res = await fetch("{{ route('auth.check-warga') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email: val })
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data.is_warga) {
                        wargaCurrentDetectedName = data.name || 'Warga';
                        if (nameEl) nameEl.textContent = data.name || 'Akun ini';
                        if (noticeEl) {
                            noticeEl.classList.remove('hidden');
                            if (window.lucide) lucide.createIcons();
                        }
                    } else {
                        if (noticeEl) noticeEl.classList.add('hidden');
                    }
                }
            } catch (e) {}
        }, 350);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const rememberedLogin = localStorage.getItem('si_appik_remembered_login');
        const emailInput = document.getElementById('email');
        const rememberCheckbox = document.getElementById('rememberMe');
        if (rememberedLogin && emailInput && rememberCheckbox) {
            emailInput.value = rememberedLogin;
            rememberCheckbox.checked = true;
        }

        if (emailInput) {
            emailInput.addEventListener('input', e => checkWargaLive(e.target.value));
            emailInput.addEventListener('blur', e => checkWargaLive(e.target.value));
            if (emailInput.value) checkWargaLive(emailInput.value);
        }

        document.addEventListener('click', function(e) {
            const anchor = document.getElementById('quickRolesAnchor');
            if (anchor && !anchor.contains(e.target)) {
                closeQuickRolesPopover();
            }
        });

        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeForgotPasswordModal();
                dismissWargaModal();
                closeQuickRolesPopover();
            }
        });

        const wargaModal = document.getElementById('wargaRedirectModal');
        if (wargaModal) {
            wargaModal.addEventListener('click', function(e) {
                if (e.target === wargaModal) dismissWargaModal();
            });
        }

        const forgotModal = document.getElementById('forgotPasswordModal');
        if (forgotModal) {
            forgotModal.addEventListener('click', function(e) {
                if (e.target === forgotModal) closeForgotPasswordModal();
            });
        }

        @if(session('warga_blocked'))
            openWargaModal("{{ session('citizen_name', 'Masyarakat') }}");
        @endif
    });
</script>
@endsection
