<!-- Modal Detail Pengaduan Publik (Ultra-Clean Editorial Redesign · Borderless · High-Clarity) -->
<div id="landingComplaintDetailModal" role="dialog" aria-modal="true" aria-labelledby="landingModalTitle"
    class="fixed inset-0 z-[9999] hidden flex items-end sm:items-center justify-center p-0 sm:p-6 bg-[#061B44]/62 backdrop-blur-[3px] overscroll-contain transition-opacity duration-250 smooth-ease opacity-0">
    <div id="landingModalCard"
        class="bg-white w-full sm:max-w-[740px] rounded-t-[20px] sm:rounded-[20px] border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden flex flex-col max-h-[92vh] sm:max-h-[88vh] transition-all duration-300 smooth-ease translate-y-5 sm:translate-y-3 sm:scale-[0.98] opacity-0">

        <!-- Subtle Mobile Handle -->
        <div class="sm:hidden flex justify-center pt-2.5 pb-0.5 bg-white shrink-0">
            <span class="w-10 h-1 rounded-full bg-[#E2E8F0]"></span>
        </div>

        <!-- Clean Top Header (Fixed, Crisp, Uncluttered) -->
        <div class="px-5 pt-4 pb-3.5 sm:px-7 sm:pt-6 sm:pb-4 bg-white flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="landingModalStatusBadge" class="shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold bg-[#047857] text-white leading-none">
                        Selesai
                    </span>
                    <span id="landingModalCode" class="font-mono text-[12px] font-semibold text-[#475569] bg-[#F1F5F9] px-2.5 py-1 rounded-full leading-none">
                        #ADU-0000
                    </span>
                </div>
                <h3 id="landingModalTitle" class="font-outfit font-bold text-[19px] sm:text-[22px] text-[#0F172A] leading-snug tracking-[-0.015em]">
                    Judul Pengaduan
                </h3>
                <p class="text-[12.5px] text-[#64748B] flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <span id="landingModalCategoryBadge" class="font-medium text-[#334155]">Infrastruktur</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="landingModalTypeText">Kerusakan Titik</span>
                    <span aria-hidden="true">&middot;</span>
                    <span id="landingModalDate">01 Jan 2026</span>
                </p>
            </div>

            <button type="button" onclick="closeLandingDetailModal()" aria-label="Tutup Rincian Laporan"
                class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.95] text-white border-0 inline-flex items-center justify-center transition-colors duration-200 cursor-pointer shrink-0 outline-none focus:outline-none">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Scrollable Body (Breathable, High Clarity, Zero Visual Clutter) -->
        <div class="px-5 pb-5 sm:px-7 sm:pb-6 overflow-y-auto space-y-5 flex-1 overscroll-contain bg-white" style="-webkit-overflow-scrolling: touch;">

            <!-- 1. Smart Adaptive Photo Stage (1 Wide Photo if Before-Only, 2 Clean Side-by-Side if Before & After) -->
            <div id="landingModalPhotoGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div id="landingModalPhotoContainer" class="space-y-1.5">
                    <div class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="landingModalPhoto" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                            alt="Foto Kondisi Awal" onclick="openLandingImageLightbox(this.src)"
                            class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 smooth-ease group-hover:scale-[1.03]">
                        <span class="absolute bottom-2.5 left-2.5 bg-[#061B44]/85 backdrop-blur-xs text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            Kondisi Awal
                        </span>
                    </div>
                    <div id="landingModalCitizenGallery" class="flex items-center gap-1.5 overflow-x-auto pb-0.5 hidden"></div>
                </div>

                <div id="landingModalCompletionPhotoContainer" class="hidden space-y-1.5">
                    <div class="h-[200px] sm:h-[214px] w-full rounded-[14px] overflow-hidden bg-[#061B44] relative group">
                        <img id="landingModalCompletionPhoto" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                            alt="Foto Hasil Perbaikan" onclick="openLandingImageLightbox(this.src)"
                            class="w-full h-full object-cover cursor-zoom-in transition-transform duration-500 smooth-ease group-hover:scale-[1.03]">
                        <span class="absolute bottom-2.5 left-2.5 bg-[#047857]/95 text-white text-[11px] font-semibold px-2.5 py-1 rounded-full pointer-events-none">
                            Hasil Perbaikan
                        </span>
                    </div>
                    <div id="landingModalOfficerGallery" class="flex items-center gap-1.5 overflow-x-auto pb-0.5 hidden"></div>
                </div>
            </div>

            <!-- 2. Essential Info Strip (Clean Borderless Soft Surface — Lokasi & Penanganan Only) -->
            <div class="bg-[#F8FAFC] rounded-[14px] p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-7 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="text-[11.5px] font-medium text-[#64748B] block">Lokasi Kerusakan</span>
                        <p id="landingModalFullAddress" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                            Alamat lokasi kerusakan...
                        </p>
                    </div>
                </div>

                <div class="sm:col-span-5 flex items-start gap-3 sm:border-l sm:border-[#E2E8F0]/80 sm:pl-4">
                    <span class="w-8 h-8 rounded-full bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <div class="min-w-0">
                        <span class="text-[11.5px] font-medium text-[#64748B] block">Unit Penanganan</span>
                        <p id="landingModalHandledBy" class="text-[13.5px] font-semibold text-[#0F172A] leading-snug mt-0.5">
                            Regu Lapangan, Dinas PUPR
                        </p>
                    </div>
                </div>
            </div>

            <!-- 3. Ruas Panjang Strip (Only Shown for Major Road Reports) -->
            <div id="landingModalMajorRoadBox" class="hidden bg-[#EEF3FA] rounded-[12px] px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-[12.5px]">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#1E4FA8] shrink-0"></span>
                    <span class="text-[#475569]">Kondisi Ruas:</span>
                    <span id="landingModalRoadCondition" class="font-semibold text-[#0F172A]">-</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[#475569]">Estimasi Panjang:</span>
                    <span id="landingModalRoadLength" class="font-bold text-[#1E4FA8]">-</span>
                </div>
            </div>

            <!-- 4. Clean 4-Step Visual Progress Bar (Scannable in 1 Second) -->
            <div class="pt-0.5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[12px] font-semibold text-[#0F172A]">Tahap Penanganan</span>
                    <span id="landingModalProgressHint" class="text-[11.5px] font-medium text-[#64748B]"></span>
                </div>

                <div id="landingModalTimeline" class="relative pt-1">
                    <!-- Horizontal Track (Desktop & Tablet) -->
                    <div class="hidden sm:block absolute top-[11px] left-[10px] right-[10px] h-[2px] bg-[#E2E8F0] rounded-full z-0" aria-hidden="true">
                        <div id="landingProgressFill" class="h-full bg-[#1E4FA8] rounded-full transition-all duration-500 smooth-ease" style="width: 0%;"></div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 relative z-10">
                        <!-- Step 1 -->
                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="1">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#1E4FA8] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-semibold text-[#0F172A] leading-tight">Diterima</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Tercatat</span>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="2">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-medium text-[#64748B] leading-tight">Ditugaskan</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Operator PUPR</span>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="flex sm:flex-col items-center sm:items-start gap-2.5 sm:gap-2" data-step="3">
                            <span class="step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block"></span>
                            <div class="min-w-0">
                                <span class="step-label block text-[12.5px] font-medium text-[#64748B] leading-tight">Diproses</span>
                                <span class="step-sub block text-[11px] text-[#64748B] mt-0.5">Personil Lapangan</span>
                            </div>
                        </div>

                        <!-- Step 4 -->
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
        </div>

        <!-- Clean Minimal Footer (Borderless Pill Actions) -->
        <div class="px-5 py-4 sm:px-7 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5 shrink-0">
            <a id="landingModalFooterMapsLink" href="#" target="_blank" rel="noopener noreferrer"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] active:scale-[0.98] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-2 leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>
                <span>Buka di Peta</span>
            </a>
            <button type="button" onclick="closeLandingDetailModal()"
                class="flex-1 sm:flex-initial px-5 h-[40px] rounded-full bg-[#334155] hover:bg-[#1E293B] active:scale-[0.98] text-white font-semibold text-[12.5px] border-0 inline-flex items-center justify-center leading-none transition-colors duration-200 cursor-pointer outline-none focus:outline-none">
                Tutup
            </button>
        </div>

    </div>
</div>

<script>
(function() {
    let closeModalTimer = null;

    function sanitizePublicAddress(raw) {
        if (!raw) return 'Lokasi tercatat pada titik koordinat peta';
        return String(raw)
            .replace(/Kabupaten\s+Kolaka\s+Utara/gi, 'Kabupaten')
            .replace(/,\s*Sulawesi\s+Tenggara/gi, '')
            .replace(/\s{2,}/g, ' ')
            .trim();
    }

    function updateProgressTracker(status, shortDate) {
        const s = String(status || '').toUpperCase();
        let activeStep = 1;
        let isCompleted = false;
        let hint = 'Menunggu penugasan regu';

        if (s === 'DISPATCHED') {
            activeStep = 2;
            hint = 'Regu telah ditugaskan';
        } else if (s === 'IN_PROGRESS' || s === 'WAITING_VERIFICATION' || s === 'REVISION_REQUIRED') {
            activeStep = 3;
            hint = s === 'WAITING_VERIFICATION' ? 'Tahap validasi mutu' : 'Sedang dikerjakan di lokasi';
        } else if (s === 'COMPLETED' || s === 'CLOSED' || s === 'RESOLVED') {
            activeStep = 4;
            isCompleted = true;
            hint = 'Penanganan tuntas';
        } else if (s === 'REJECTED') {
            activeStep = 1;
            hint = 'Tidak memenuhi kriteria';
        }

        const hintEl = document.getElementById('landingModalProgressHint');
        if (hintEl) hintEl.textContent = hint;

        const fillEl = document.getElementById('landingProgressFill');
        if (fillEl) {
            const widths = { 1: '0%', 2: '33.33%', 3: '66.66%', 4: '100%' };
            fillEl.style.width = widths[activeStep] || '0%';
            fillEl.classList.toggle('bg-[#047857]', isCompleted);
            fillEl.classList.toggle('bg-[#1E4FA8]', !isCompleted);
        }

        document.querySelectorAll('#landingModalTimeline [data-step]').forEach(node => {
            const stepNum = parseInt(node.getAttribute('data-step'), 10);
            const dot = node.querySelector('.step-dot');
            const label = node.querySelector('.step-label');
            const sub = node.querySelector('.step-sub');
            const reached = stepNum <= activeStep;

            if (dot) {
                dot.classList.remove('bg-[#1E4FA8]', 'bg-[#047857]', 'bg-[#E2E8F0]');
                if (reached) {
                    dot.classList.add(isCompleted ? 'bg-[#047857]' : 'bg-[#1E4FA8]');
                } else {
                    dot.classList.add('bg-[#E2E8F0]');
                }
            }
            if (label) {
                label.classList.remove('font-semibold', 'font-medium', 'text-[#0F172A]', 'text-[#047857]', 'text-[#64748B]');
                if (reached) {
                    label.classList.add('font-semibold', (isCompleted && stepNum === 4) ? 'text-[#047857]' : 'text-[#0F172A]');
                } else {
                    label.classList.add('font-medium', 'text-[#64748B]');
                }
            }
            if (sub && stepNum === 1 && shortDate) {
                sub.textContent = shortDate;
            }
        });
    }

    window.openLandingDetailModal = function(dataOrId) {
        if (typeof dataOrId === 'object' && dataOrId !== null) {
            renderLandingModal(dataOrId);
        } else if (typeof dataOrId === 'number' || typeof dataOrId === 'string') {
            if (window.landingComplaintsMap && window.landingComplaintsMap[dataOrId]) {
                renderLandingModal(window.landingComplaintsMap[dataOrId]);
            } else {
                fetch(`/api/v1/complaints/${encodeURIComponent(dataOrId)}`)
                    .then(res => res.json())
                    .then(res => { if (res && res.data) renderLandingModal(res.data); })
                    .catch(err => console.error('[LandingModal] Gagal memuat pengaduan:', err));
            }
        }
    };

    function renderLandingModal(item) {
        if (!item) return;
        const modal = document.getElementById('landingComplaintDetailModal');
        const card = document.getElementById('landingModalCard');
        if (!modal) return;

        if (closeModalTimer) {
            clearTimeout(closeModalTimer);
            closeModalTimer = null;
        }

        const codeEl = document.getElementById('landingModalCode');
        const titleEl = document.getElementById('landingModalTitle');
        const catEl = document.getElementById('landingModalCategoryBadge');
        const dateEl = document.getElementById('landingModalDate');
        const typeText = document.getElementById('landingModalTypeText');

        const formattedDate = item.created_at_formatted || item.created_at || '-';
        const shortDate = formattedDate.includes(',') ? formattedDate.split(',')[0] : formattedDate;

        if (codeEl) codeEl.textContent = item.public_code ? ('#' + item.public_code) : '#ADU-0000';
        if (titleEl) titleEl.textContent = item.title || 'Laporan Kerusakan';
        if (catEl) catEl.textContent = item.category_name || item.category?.name || 'Infrastruktur';
        if (dateEl) dateEl.textContent = shortDate;

        const isMajor = item.damage_type === 'major';
        if (typeText) typeText.textContent = isMajor ? 'Kerusakan Ruas' : 'Kerusakan Titik';

        // Solid High-Contrast White-Text Status Pill (Consistent with Landing & Map Pins)
        const statusBadge = document.getElementById('landingModalStatusBadge');
        const st = String(item.status || '').toUpperCase();
        let statusLabel = 'Terverifikasi';
        let statusBg = 'bg-[#A16207] text-white';

        if (st === 'REJECTED') {
            statusLabel = 'Ditolak';
            statusBg = 'bg-[#991B1B] text-white';
        } else if (st === 'COMPLETED' || st === 'CLOSED' || st === 'RESOLVED') {
            statusLabel = 'Selesai';
            statusBg = 'bg-[#047857] text-white';
        } else if (st === 'IN_PROGRESS' || st === 'WAITING_VERIFICATION' || st === 'REVISION_REQUIRED') {
            statusLabel = 'Diproses';
            statusBg = 'bg-[#C2410C] text-white';
        } else if (st === 'DISPATCHED') {
            statusLabel = 'Ditugaskan';
            statusBg = 'bg-[#1E40AF] text-white';
        }

        if (statusBadge) {
            statusBadge.textContent = statusLabel;
            statusBadge.className = `shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold leading-none ${statusBg}`;
        }

        // Smart Adaptive Photo Stage
        const photoGrid = document.getElementById('landingModalPhotoGrid');
        const photoContainer = document.getElementById('landingModalPhotoContainer');
        const photoImg = document.getElementById('landingModalPhoto');
        const citizenGallery = document.getElementById('landingModalCitizenGallery');

        let citizenPhotos = [];
        if (item.photos && Array.isArray(item.photos)) {
            citizenPhotos = item.photos
                .map(p => (typeof p === 'string' ? p : (p.url || (p.storage_key ? '/storage/' + p.storage_key : ''))))
                .filter(Boolean);
        } else if (item.photo_url) {
            citizenPhotos = [item.photo_url];
        }

        let rawOfficerPhotos = [];
        if (Array.isArray(item.officer_photos) && item.officer_photos.length > 0) {
            rawOfficerPhotos = item.officer_photos;
        } else if (Array.isArray(item.completion_photos) && item.completion_photos.length > 0) {
            rawOfficerPhotos = item.completion_photos
                .map(p => (typeof p === 'string' ? p : (p.url || (p.storage_key ? '/storage/' + p.storage_key : ''))))
                .filter(Boolean);
        } else if (item.completion_photo_url) {
            rawOfficerPhotos = [item.completion_photo_url];
        } else if (item.photo_after_url) {
            rawOfficerPhotos = [item.photo_after_url];
        }

        const isValidatedCompleted = (st === 'COMPLETED' || st === 'CLOSED' || st === 'RESOLVED');
        const officerPhotos = (isValidatedCompleted && rawOfficerPhotos.length > 0)
            ? [rawOfficerPhotos[rawOfficerPhotos.length - 1]]
            : [];

        const compContainer = document.getElementById('landingModalCompletionPhotoContainer');
        const compImg = document.getElementById('landingModalCompletionPhoto');
        const officerGallery = document.getElementById('landingModalOfficerGallery');

        const hasBefore = citizenPhotos.length > 0;
        const hasAfter = officerPhotos.length > 0;

        if (photoGrid) {
            photoGrid.classList.toggle('hidden', !hasBefore && !hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-2', hasBefore && hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-1', !(hasBefore && hasAfter));
        }

        if (hasBefore && photoImg && photoContainer) {
            photoImg.src = citizenPhotos[0];
            photoContainer.classList.remove('hidden');
            if (citizenGallery) {
                if (citizenPhotos.length > 1) {
                    citizenGallery.classList.remove('hidden');
                    citizenGallery.innerHTML = '';
                    citizenPhotos.forEach(url => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-11 h-11 rounded-[8px] overflow-hidden bg-[#F1F5F9] shrink-0 opacity-80 hover:opacity-100 transition cursor-pointer';
                        btn.addEventListener('click', () => { photoImg.src = url; });
                        const img = document.createElement('img');
                        img.src = url;
                        img.alt = 'Foto kondisi kerusakan';
                        img.className = 'w-full h-full object-cover';
                        btn.appendChild(img);
                        citizenGallery.appendChild(btn);
                    });
                } else {
                    citizenGallery.classList.add('hidden');
                    citizenGallery.innerHTML = '';
                }
            }
        } else if (photoContainer) {
            photoContainer.classList.add('hidden');
        }

        if (hasAfter && compImg && compContainer) {
            compImg.src = officerPhotos[0];
            compContainer.classList.remove('hidden');
            if (officerGallery) {
                officerGallery.classList.add('hidden');
                officerGallery.innerHTML = '';
            }
        } else if (compContainer) {
            compContainer.classList.add('hidden');
        }

        // Unit Penanganan
        const handledByEl = document.getElementById('landingModalHandledBy');
        if (handledByEl) {
            const resolvedTeam = item.team_name || item.latest_disposition?.team_name || item.team?.name || null;
            const resolvedDept = item.department_name || 'Dinas PUPR';
            if (resolvedTeam) handledByEl.textContent = `${resolvedTeam}, ${resolvedDept}`;
            else if (item.assignee_name || item.officer_name) handledByEl.textContent = `${item.assignee_name || item.officer_name}, ${resolvedDept}`;
            else if (isValidatedCompleted) handledByEl.textContent = `Tim Penanganan, ${resolvedDept}`;
            else handledByEl.textContent = `Menunggu Penugasan Regu, ${resolvedDept}`;
        }

        // Lokasi + Google Maps Link
        const footerMapsLink = document.getElementById('landingModalFooterMapsLink');
        const addrEl = document.getElementById('landingModalFullAddress');
        const hasCoords = Boolean(item.latitude && item.longitude);
        const mapsHref = hasCoords
            ? `https://www.google.com/maps?q=${encodeURIComponent(item.latitude + ',' + item.longitude)}`
            : '#';

        if (footerMapsLink) {
            footerMapsLink.href = mapsHref;
            footerMapsLink.classList.toggle('pointer-events-none', !hasCoords);
            footerMapsLink.classList.toggle('opacity-50', !hasCoords);
        }
        if (addrEl) addrEl.textContent = sanitizePublicAddress(item.address);

        // Ruas Panjang (Major Road)
        const majorBox = document.getElementById('landingModalMajorRoadBox');
        if (majorBox) {
            if (isMajor) {
                majorBox.classList.remove('hidden');
                const condEl = document.getElementById('landingModalRoadCondition');
                const lenEl = document.getElementById('landingModalRoadLength');
                if (condEl) condEl.textContent = item.road_condition || 'Rusak Parah / Berlubang';
                if (lenEl) {
                    const cleanLen = item.road_length ? item.road_length.toString().replace(/\s*(meter|m)\s*$/i, '').trim() : '';
                    lenEl.textContent = cleanLen ? (cleanLen + ' Meter') : 'Belum diukur';
                }
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // Progress Bar
        updateProgressTracker(item.status, shortDate);

        // Smooth Modal Entrance
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';

        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            if (card) {
                card.classList.remove('translate-y-5', 'sm:translate-y-3', 'sm:scale-[0.98]', 'opacity-0');
                card.classList.add('translate-y-0', 'sm:scale-100', 'opacity-100');
            }
        });
    }

    window.closeLandingDetailModal = function() {
        const modal = document.getElementById('landingComplaintDetailModal');
        const card = document.getElementById('landingModalCard');
        if (!modal || modal.classList.contains('hidden')) return;

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        if (card) {
            card.classList.remove('translate-y-0', 'sm:scale-100', 'opacity-100');
            card.classList.add('translate-y-5', 'sm:translate-y-3', 'sm:scale-[0.98]', 'opacity-0');
        }
        document.body.style.overflow = '';

        closeModalTimer = setTimeout(() => {
            modal.classList.add('hidden');
            closeModalTimer = null;
        }, 240);
    };

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const lightbox = document.getElementById('landingImageLightbox');
            if (lightbox && !lightbox.classList.contains('hidden')) {
                lightbox.classList.add('hidden');
                return;
            }
            window.closeLandingDetailModal();
        }
    });

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('landingComplaintDetailModal');
        if (modal && e.target === modal) window.closeLandingDetailModal();
    });

    window.openDetailModal = window.openLandingDetailModal;
    window.closeDetailModal = window.closeLandingDetailModal;

    window.openLandingImageLightbox = function(src) {
        if (!src || src.startsWith('data:image/gif')) return;
        let overlay = document.getElementById('landingImageLightbox');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'landingImageLightbox';
            overlay.className = 'fixed inset-0 z-[10000] bg-[#061B44]/92 backdrop-blur-[3px] flex items-center justify-center p-4 cursor-zoom-out transition-opacity duration-200 opacity-0';
            overlay.innerHTML = '<img id="landingLightboxImg" src="" alt="Preview Foto" class="max-w-full max-h-[90vh] rounded-[14px] shadow-2xl object-contain transition-transform duration-250 smooth-ease scale-[0.97]">';
            overlay.addEventListener('click', () => {
                overlay.classList.remove('opacity-100');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 180);
            });
            document.body.appendChild(overlay);
        }
        const imgEl = document.getElementById('landingLightboxImg');
        if (imgEl) imgEl.src = src;
        overlay.classList.remove('hidden');
        requestAnimationFrame(() => {
            overlay.classList.remove('opacity-0');
            overlay.classList.add('opacity-100');
            if (imgEl) {
                imgEl.classList.remove('scale-[0.97]');
                imgEl.classList.add('scale-100');
            }
        });
    };
})();
</script>
