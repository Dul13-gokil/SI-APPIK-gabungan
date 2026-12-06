<!-- Modal Detail Pengaduan Terpadu Operator & Personil (1:1 Konsisten Landing Page Blue & Cream V2) -->
<div id="complaintDetailModal" class="fixed inset-0 z-[9999] hidden flex items-end sm:items-center justify-center p-0 sm:p-6 bg-[#183654]/65 backdrop-blur-[3px] overscroll-contain">
    <div class="bg-white w-full sm:max-w-[820px] rounded-t-[14px] sm:rounded-[12px] border-t-[4px] border-t-[#3368A0] shadow-[0_24px_64px_rgba(12,28,46,0.36)] overflow-hidden flex flex-col max-h-[92vh] sm:max-h-[90vh]">

        <!-- Subtle Mobile Bottom Sheet Drag Cue -->
        <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#C8DFDB]"></span>
        </div>

        <!-- Scrollable Main Surface (1:1 Layout Landing Page) -->
        <div class="px-5 pt-4 pb-5 sm:px-8 sm:pt-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

            <!-- Top Row: Solid Status Badge + Code & Date + Close Button -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 min-w-0">
                    <span id="sharedModalStatusBadge" class="shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#047857] text-white leading-none">
                        Selesai
                    </span>
                    <span class="text-[12.5px] sm:text-[13px] text-[#49637A] font-normal">
                        <span id="sharedModalCode" class="font-semibold text-[#183654]">#ADU-0000</span>
                        <span class="mx-1.5">&bull;</span>
                        <span>Dilaporkan <span id="sharedModalDate">01 Jan 2026, 00:00 WITA</span></span>
                    </span>
                </div>

                <button type="button" onclick="closeSharedDetailModal()" aria-label="Tutup Rincian"
                    class="w-10 h-10 sm:w-9 sm:h-9 rounded-[8px] bg-[#F2EFE7] hover:bg-[#E6E2D8] text-[#183654] flex items-center justify-center transition cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Title & Category • Damage Type Subtitle -->
            <div class="space-y-1">
                <h3 id="sharedModalTitle" class="font-outfit font-bold text-[20px] sm:text-[24px] text-[#183654] leading-tight">
                    Judul Pengaduan
                </h3>
                <p class="text-[13px] sm:text-[13.5px] text-[#49637A] flex items-center flex-wrap gap-1.5">
                    <span id="sharedModalCategoryBadge">Infrastruktur</span>
                    <span>&bull;</span>
                    <span id="sharedModalTypeBadge">Kerusakan Titik</span>
                </p>
            </div>

            <!-- 1. Side-by-Side Before & After Photos (1:1 Landing Page + Panah Kiri/Kanan Saat > 1 Foto) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div id="sharedModalPhotoContainer">
                    <div class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#183654] relative flex items-center justify-center group">
                        <img id="sharedModalPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Kondisi Dilaporkan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="sharedPhotoPrevBtn" onclick="event.stopPropagation(); stepSharedCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="sharedPhotoNextBtn" onclick="event.stopPropagation(); stepSharedCitizenPhoto(1)" aria-label="Foto berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="sharedPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                        <div class="absolute bottom-3 left-3 bg-[#183654]/92 text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] pointer-events-none">
                            <span id="sharedModalPhotoCountLabel">Kondisi Dilaporkan</span>
                        </div>
                    </div>
                </div>

                <div id="sharedModalCompletionPhotoContainer">
                    <div id="sharedModalCompletionBox" class="aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group">
                        <img id="sharedModalCompletionPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="sharedOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepSharedOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="sharedOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepSharedOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#183654]/80 hover:bg-[#183654] text-white items-center justify-center shadow-sm transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="sharedOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#183654]/80 text-white text-[10.5px] font-bold px-2 py-0.5 rounded-[6px] pointer-events-none z-10">1/1</span>
                        <div id="sharedModalCompletionPlaceholder" class="hidden inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]">
                            <i id="sharedModalCompletionIcon" data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i>
                            <span id="sharedModalCompletionText" class="text-xs font-bold text-[#183654] leading-tight">Menunggu Dokumentasi Perbaikan</span>
                        </div>
                        <div id="sharedModalCompletionPill" class="absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none">
                            <span>&#10003;</span>
                            <span id="sharedModalCompletionPhotoLabel">Hasil Perbaikan</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Warm Cream #F2EFE7 Info Block (1:1 Landing Page) -->
            <div class="bg-[#F2EFE7] rounded-[8px] p-5 sm:px-6 sm:py-5 space-y-4">
                <div class="space-y-1.5">
                    <span class="text-[12px] font-semibold text-[#49637A] block">Lokasi Kerusakan</span>
                    <p id="sharedModalFullAddress" class="text-[15px] font-bold text-[#183654] leading-snug">
                        Alamat lokasi kerusakan...
                    </p>
                    <span id="sharedModalCoords" class="hidden">-</span>
                </div>

                <div class="h-[1px] bg-[#C8DFDB] w-full"></div>

                <div class="space-y-3.5">
                    <div class="space-y-0.5">
                        <span class="text-[12px] font-semibold text-[#49637A] block">Ditangani oleh</span>
                        <p id="sharedModalHandledBy" class="text-[15px] font-bold text-[#183654] leading-snug">
                            Menunggu Penugasan Regu, Dinas PUPR
                        </p>
                    </div>

                    <div class="space-y-0.5">
                        <span class="text-[12px] font-semibold text-[#49637A] block">Warga Pelapor</span>
                        <div class="flex items-center gap-2 flex-wrap text-[14px] font-medium text-[#2E4A66] leading-snug">
                            <span id="sharedModalReporter" class="font-semibold text-[#183654]">Warga Terdaftar</span>
                            <span id="sharedModalAnonymousBadge" class="hidden text-[10px] font-bold px-1.5 py-0.5 rounded-[4px] bg-[#183654] text-white">Anonim</span>
                            <span id="sharedModalReporterPhoneWrap">
                                <a id="sharedModalReporterPhoneLink" href="#" class="hidden items-center gap-1.5 text-[12.5px] text-[#047857] font-semibold font-mono hover:underline shrink-0">
                                    <span id="sharedModalReporterPhoneText">-</span>
                                </a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. PROGRES PENANGANAN ADUAN (4-Step Connected Tracker — 1:1 Gambar 3) -->
            <div class="pt-1 space-y-3">
                <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">
                    PROGRES PENANGANAN ADUAN
                </span>
                <div id="sharedModalTimeline" class="relative">
                    <div class="hidden sm:block absolute top-[6px] left-[6px] right-[6px] h-[2.5px] bg-[#E6E2D8] rounded-full z-0" aria-hidden="true">
                        <div id="sharedProgressFill" class="h-full bg-[#3368A0] rounded-full transition-all duration-500" style="width: 0%;"></div>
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

            <!-- 4. Koordinasi Regu Lapangan Pelaksana -->
            <div id="sharedModalOfficerCard" class="hidden p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                    <div class="min-w-0">
                        <span class="text-[10.5px] text-[#49637A] font-bold uppercase tracking-wider block">Koordinasi Regu Lapangan</span>
                        <h4 id="sharedModalOfficerName" class="font-outfit font-bold text-[14px] text-[#183654] break-words leading-snug">
                            Regu Aspal 01 - Lasusua
                        </h4>
                        <span id="sharedModalOfficerDept" class="text-[11.5px] font-medium text-[#49637A] block break-words mt-0.5">
                            Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </span>
                    </div>
                    <div id="sharedModalDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                        <span class="text-[10.5px] text-[#49637A] font-medium sm:block">Batas Waktu:</span>
                        <span id="sharedModalOfficerDeadline" class="text-[11.5px] font-bold text-[#3368A0] bg-[#EAF2FA] px-2.5 py-0.5 rounded-[6px] inline-block sm:mt-0.5">-</span>
                    </div>
                </div>

                <div class="p-2.5 rounded-[8px] bg-white border border-[#E6E2D8] flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[10px] text-[#49637A] font-bold block leading-none">Pengawas Lapangan:</span>
                        <span id="sharedModalTeamLeader" class="font-bold text-[#183654] break-words block mt-0.5 text-xs">Pengawas Lapangan</span>
                    </div>
                    <a id="sharedModalOfficerPhone" href="#" class="px-2.5 py-1 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white font-bold font-mono text-xs flex items-center gap-1.5 transition shrink-0">
                        <i data-lucide="phone-call" class="w-3 h-3"></i>
                        <span id="sharedModalOfficerPhoneText">081100000000</span>
                    </a>
                </div>

                <div id="sharedModalInstructionRow" class="pt-1.5 text-xs text-[#49637A] flex items-start gap-1.5 border-t border-[#E6E2D8]">
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#3368A0] shrink-0 mt-0.5"></i>
                    <span>Instruksi: <em id="sharedModalOfficerInstruction" class="text-[#183654] font-medium">Lakukan penanganan fisik sesuai SOP dinas terkait</em></span>
                </div>
            </div>

            <!-- 5. Spesifikasi Ruas Jalan Rusak Panjang -->
            <div id="sharedModalMajorRoadBox" class="hidden bg-[#F2EFE7] border-l-[4px] border-l-[#3368A0] rounded-[8px] px-5 py-3.5 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div>
                    <span class="font-semibold text-[#49637A] block">Kerusakan Ruas Panjang</span>
                    <span id="sharedModalRoadCondition" class="font-bold text-[#183654]">-</span>
                </div>
                <div class="text-right">
                    <span class="font-semibold text-[#49637A] block">Estimasi Panjang</span>
                    <span id="sharedModalRoadLength" class="font-bold text-[#3368A0]">-</span>
                    <span id="sharedModalRoadLengthBadge" class="hidden"></span>
                </div>
            </div>

            <div id="sharedModalMaterialBox" class="hidden">
                <span id="sharedModalMaterialUrgency"></span>
                <span id="sharedModalMaterialArea"></span>
                <span id="sharedModalMaterialTons"></span>
                <span id="sharedModalMaterialSacks"></span>
                <span id="sharedModalMaterialMethod"></span>
            </div>

            <!-- 6. Deskripsi Lengkap Kerusakan -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">Deskripsi Kondisi Kerusakan</span>
                <div id="sharedModalDescription" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] text-[13px] text-[#2E4A66] leading-relaxed whitespace-pre-line font-sans">
                    Kondisi kerusakan infrastruktur...
                </div>
            </div>

            <!-- 7. Hasil Pemeriksaan AI -->
            <div id="sharedModalAiBox" class="p-4 rounded-[8px] bg-[#FAF8F4] border border-[#E6E2D8] space-y-2.5 text-xs">
                <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#49637A] block">Hasil Pemeriksaan AI</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10.5px] text-[#49637A] block font-semibold">Kategori Kerusakan:</span>
                        <span id="sharedModalAiType" class="font-bold text-[#183654] block mt-0.5">-</span>
                    </div>
                    <div class="p-3 rounded-[6px] bg-white border border-[#E6E2D8]">
                        <span class="text-[10.5px] text-[#49637A] block font-semibold">Tingkat Prioritas (SDI PUPR):</span>
                        <span id="sharedModalAiPriority" class="font-bold text-[#183654] block mt-0.5">-</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Clean Warm Cream Footer Bar (1:1 Landing Page — Tanpa Teks Status Samping) -->
        <div class="px-5 py-4 sm:px-8 bg-[#F2EFE7] flex items-center justify-end gap-2.5 flex-wrap shrink-0">
            @auth
                <a id="sharedModalBapBtn" href="#" target="_blank" class="hidden h-[42px] px-4 rounded-[8px] border border-[#C8DFF2] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white font-bold text-[12.5px] transition items-center gap-1.5">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                    <span>Cetak BAP</span>
                </a>
            @endauth

            <button type="button" onclick="const c = (document.getElementById('sharedModalCoords')?.textContent || '').trim(); if(c && c !== '-') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                class="flex-1 sm:flex-initial sm:w-[144px] h-[44px] sm:h-[42px] rounded-[8px] bg-white hover:bg-[#E6E2D8] text-[#183654] font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                Buka di Peta
            </button>

            @if(($role ?? 'public') === 'petugas')
                <a id="sharedModalNavBtn" href="#" target="_blank" class="h-[42px] px-4 rounded-[8px] bg-white hover:bg-[#E6E2D8] text-[#183654] font-bold text-[12.5px] transition flex items-center gap-1.5">
                    <i data-lucide="navigation" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                    <span>Rute Maps</span>
                </a>
            @endif

            <button type="button" onclick="closeSharedDetailModal()" class="flex-1 sm:flex-initial sm:w-[118px] h-[44px] sm:h-[42px] rounded-[8px] bg-[#3368A0] hover:bg-[#275485] text-white font-bold text-[13px] inline-flex items-center justify-center transition cursor-pointer">
                Tutup
            </button>
        </div>

    </div>
</div>
