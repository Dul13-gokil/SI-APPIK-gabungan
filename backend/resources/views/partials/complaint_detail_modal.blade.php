<!-- Modal Detail Pengaduan Terpadu (1:1 Desain Modal Landing Page) -->
<div id="complaintDetailModal" role="dialog" aria-modal="true" aria-labelledby="sharedModalTitle"
    class="fixed inset-0 z-[99999] hidden flex items-end sm:items-center justify-center p-0 sm:p-6 bg-[#061B44]/62 backdrop-blur-[3px] overscroll-contain">
    <div class="bg-white w-full sm:max-w-[740px] rounded-t-[20px] sm:rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden flex flex-col max-h-[92vh] sm:max-h-[88vh]">

        <!-- Subtle Mobile Handle -->
        <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#E2E8F0]"></span>
        </div>

        <!-- Clean Top Header (1:1 Landing Page) -->
        <div class="px-5 pt-4 pb-3.5 sm:px-7 sm:pt-6 sm:pb-4 bg-white flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="sharedModalStatusBadge" class="shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#047857] text-white leading-none">
                        Selesai
                    </span>
                    <span id="sharedModalCode" class="font-mono text-[12px] font-semibold text-[#475569] bg-[#F1F5F9] px-2.5 py-1 rounded-full leading-none">
                        #ADU-0000
                    </span>
                </div>
                <h3 id="sharedModalTitle" class="font-outfit font-bold text-[19px] sm:text-[22px] text-[#0F172A] leading-snug tracking-[-0.015em]">
                    Judul Pengaduan
                </h3>
                <p class="text-[12.5px] text-[#64748B] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span id="sharedModalCategoryBadge" class="font-medium text-[#334155]">Infrastruktur</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="sharedModalTypeBadge">Kerusakan Titik</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="sharedModalDate">01 Jan 2026</span>
                </p>
            </div>

            <button type="button" onclick="closeSharedDetailModal()" aria-label="Tutup Rincian Laporan"
                class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.95] text-white border-0 inline-flex items-center justify-center transition-colors duration-200 cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Scrollable Body (1:1 Landing Page Editorial Clean) -->
        <div class="px-5 pb-5 sm:px-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

            <!-- 1. Smart Adaptive Photo Stage -->
            <div id="sharedModalPhotoGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div id="sharedModalPhotoContainer" class="space-y-1.5">
                    <div class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="sharedModalPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Kondisi Awal" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="sharedPhotoPrevBtn" onclick="event.stopPropagation(); stepSharedCitizenPhoto(-1)" aria-label="Foto sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="sharedPhotoNextBtn" onclick="event.stopPropagation(); stepSharedCitizenPhoto(1)" aria-label="Foto berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="sharedPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                        <span class="absolute bottom-2.5 left-2.5 bg-[#061B44]/85 backdrop-blur-xs text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            <span id="sharedModalPhotoCountLabel">Kondisi Awal</span>
                        </span>
                    </div>
                </div>

                <div id="sharedModalCompletionPhotoContainer" class="hidden space-y-1.5">
                    <div id="sharedModalCompletionBox" class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="sharedModalCompletionPhoto" onclick="window.openPhotoLightbox(this.src)" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Hasil Perbaikan" class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 group-hover:scale-[1.03]">
                        <button type="button" id="sharedOfficerPhotoPrevBtn" onclick="event.stopPropagation(); stepSharedOfficerPhoto(-1)" aria-label="Foto hasil sebelumnya"
                            class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" id="sharedOfficerPhotoNextBtn" onclick="event.stopPropagation(); stepSharedOfficerPhoto(1)" aria-label="Foto hasil berikutnya"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-[#061B44]/80 hover:bg-[#061B44] text-white items-center justify-center transition cursor-pointer z-10">
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </button>
                        <span id="sharedOfficerPhotoCounter" class="hidden absolute top-2.5 right-2.5 bg-[#061B44]/80 text-white text-[10.5px] font-semibold px-2.5 py-0.5 rounded-full pointer-events-none z-10">1/1</span>
                        <span id="sharedModalCompletionPill" class="absolute bottom-2.5 left-2.5 bg-[#047857]/95 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            <span id="sharedModalCompletionPhotoLabel">Hasil Perbaikan</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 2. Essential Info Strip (1:1 Landing Page) -->
            <div class="bg-[#F8FAFC] rounded-[14px] p-4 sm:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    <div class="sm:col-span-7 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11.5px] font-medium text-[#64748B] block">Lokasi Kerusakan</span>
                            <p id="sharedModalFullAddress" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                Alamat lokasi kerusakan...
                            </p>
                            <span id="sharedModalCoords" class="hidden">-</span>
                        </div>
                    </div>

                    <div class="sm:col-span-5 flex items-start gap-3 sm:border-l sm:border-[#E2E8F0]/80 sm:pl-4">
                        <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[11.5px] font-medium text-[#64748B] block">Unit Penanganan</span>
                            <p id="sharedModalHandledBy" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                                Menunggu Penugasan Regu, Dinas PUPR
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
                                <span id="sharedModalReporter" class="font-semibold text-[#0F172A]">Warga Terdaftar</span>
                                <span id="sharedModalAnonymousBadge" class="hidden text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#334155] text-white">Anonim</span>
                            </div>
                        </div>
                    </div>
                    <span id="sharedModalReporterPhoneWrap" class="shrink-0">
                        <a id="sharedModalReporterPhoneLink" href="#" class="hidden h-[30px] px-3 rounded-full bg-white hover:bg-[#EEF3FA] text-[#1E4FA8] font-semibold font-mono text-[12px] items-center transition-colors">
                            <span id="sharedModalReporterPhoneText">-</span>
                        </a>
                    </span>
                </div>
            </div>

            <!-- 3. Ruas Panjang Strip (1:1 Landing Page) -->
            <div id="sharedModalMajorRoadBox" class="hidden bg-[#EEF3FA] rounded-[12px] px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#1E4FA8] shrink-0"></span>
                    <span class="text-[#475569]">Kondisi Ruas:</span>
                    <span id="sharedModalRoadCondition" class="font-semibold text-[#0F172A]">-</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[#475569]">Estimasi Panjang:</span>
                    <span id="sharedModalRoadLength" class="font-bold text-[#1E4FA8]">-</span>
                    <span id="sharedModalRoadLengthBadge" class="hidden"></span>
                </div>
            </div>

            <!-- 4. Clean 4-Step Visual Progress Bar (1:1 Landing Page) -->
            <div class="pt-0.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] font-semibold text-[#0F172A]">Tahap Penanganan</span>
                    <span id="sharedModalProgressHint" class="text-[11.5px] font-medium text-[#64748B]"></span>
                </div>

                <div id="sharedModalTimeline" class="relative pt-1">
                    <div class="hidden sm:block absolute top-[11px] left-[10px] right-[10px] h-[2px] bg-[#E2E8F0] rounded-full z-0" aria-hidden="true">
                        <div id="sharedProgressFill" class="h-full bg-[#1E4FA8] rounded-full transition-all duration-500" style="width: 0%;"></div>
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

            <!-- 5. Koordinasi Regu Lapangan Pelaksana -->
            <div id="sharedModalOfficerCard" class="hidden p-4 rounded-[14px] bg-[#EEF3FA]/70 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[11px] text-[#1E4FA8] font-semibold block">Koordinasi Regu Lapangan</span>
                        <h4 id="sharedModalOfficerName" class="font-outfit font-bold text-[14px] text-[#0F172A] break-words leading-snug mt-0.5">
                            Regu Lapangan PUPR
                        </h4>
                        <span id="sharedModalOfficerDept" class="text-[11.5px] text-[#64748B] block break-words">
                            Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </span>
                    </div>
                    <div id="sharedModalDeadlineBox" class="flex sm:block items-center justify-between sm:text-right gap-2 shrink-0">
                        <span class="text-[11px] text-[#64748B] sm:block">Batas Waktu</span>
                        <span id="sharedModalOfficerDeadline" class="text-[11.5px] font-semibold text-[#0F172A] bg-white px-2.5 py-0.5 rounded-full inline-block sm:mt-0.5">-</span>
                    </div>
                </div>

                <div class="p-3 rounded-[10px] bg-white flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="text-[10.5px] text-[#64748B] block leading-none">Koordinator Regu</span>
                        <span id="sharedModalTeamLeader" class="font-semibold text-[#0F172A] break-words block mt-1">Koordinator Regu</span>
                    </div>
                    <a id="sharedModalOfficerPhone" href="#" class="h-[30px] px-3 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white font-semibold font-mono text-[11.5px] inline-flex items-center gap-1.5 transition-colors shrink-0">
                        <i data-lucide="phone-call" class="w-3 h-3"></i>
                        <span id="sharedModalOfficerPhoneText">-</span>
                    </a>
                </div>

                <div id="sharedModalInstructionRow" class="hidden text-xs text-[#475569] flex items-start gap-2 pt-1">
                    <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-[#1E4FA8] shrink-0 mt-0.5"></i>
                    <span>Instruksi: <span id="sharedModalOfficerInstruction" class="text-[#0F172A] font-medium">Lakukan penanganan fisik sesuai SOP dinas terkait</span></span>
                </div>
            </div>

            <div id="sharedModalMaterialBox" class="hidden">
                <span id="sharedModalMaterialUrgency"></span>
                <span id="sharedModalMaterialArea"></span>
                <span id="sharedModalMaterialTons"></span>
                <span id="sharedModalMaterialSacks"></span>
                <span id="sharedModalMaterialMethod"></span>
            </div>

            <!-- 6. Deskripsi Kondisi Kerusakan -->
            <div class="space-y-1.5">
                <span class="text-[12px] font-semibold text-[#0F172A] block">Deskripsi Kerusakan</span>
                <div id="sharedModalDescription" class="p-4 rounded-[14px] bg-[#F8FAFC] text-[13px] text-[#334155] leading-relaxed whitespace-pre-line font-sans">
                    Kondisi kerusakan infrastruktur...
                </div>
            </div>

        </div>

        <!-- Clean Minimal Footer (1:1 Landing Page) -->
        <div class="px-5 py-4 sm:px-7 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5 flex-wrap shrink-0">
            @auth
                <a id="sharedModalBapBtn" href="#" target="_blank" class="hidden px-5 h-[40px] rounded-full bg-[#EEF3FA] hover:bg-[#DCE7F7] text-[#1E4FA8] font-semibold text-[12.5px] transition-colors items-center gap-1.5">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                    <span>Cetak BAP</span>
                </a>
            @endauth

            @if(($role ?? 'public') === 'petugas')
                <a id="sharedModalNavBtn" href="#" target="_blank" class="px-5 h-[40px] rounded-full bg-[#EEF3FA] hover:bg-[#DCE7F7] text-[#1E4FA8] font-semibold text-[12.5px] transition-colors inline-flex items-center gap-1.5">
                    <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
                    <span>Rute Maps</span>
                </a>
            @endif

            <button type="button" onclick="const c = (document.getElementById('sharedModalCoords')?.textContent || '').trim(); if(c && c !== '-') window.open('https://www.google.com/maps?q=' + encodeURIComponent(c.replace(/\s+/g,'')), '_blank', 'noopener');"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
                <span>Buka di Peta</span>
            </button>

            <button type="button" onclick="closeSharedDetailModal()"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white font-semibold text-[12.5px] border-0 inline-flex items-center justify-center leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                Tutup
            </button>
        </div>

    </div>
</div>
