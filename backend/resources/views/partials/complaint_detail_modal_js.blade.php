<script>
/**
 * Logika JavaScript Pop-Up Detail Terpadu (Shared Component)
 * Menangani rendering detail untuk Public, Operator, Bupati, Petugas, & Super Admin.
 */
(function() {
    window.openSharedDetailModal = function(dataOrId) {
        let item = null;

        if (typeof dataOrId === 'object' && dataOrId !== null) {
            item = dataOrId;
        } else if (typeof dataOrId === 'number' || typeof dataOrId === 'string') {
            const id = parseInt(dataOrId, 10);
            if (window.bupatiComplaintsMap && window.bupatiComplaintsMap[id]) {
                item = window.bupatiComplaintsMap[id];
            } else if (window.petugasComplaintsMap && window.petugasComplaintsMap[id]) {
                item = window.petugasComplaintsMap[id];
            } else if (window.operatorComplaintsMap && window.operatorComplaintsMap[id]) {
                item = window.operatorComplaintsMap[id];
            } else if (window.allComplaintsMap && window.allComplaintsMap[id]) {
                item = window.allComplaintsMap[id];
            } else if (window.complaintList && Array.isArray(window.complaintList)) {
                item = window.complaintList.find(c => c.id === id);
            }
        }

        if (!item) {
            console.warn('[SharedDetailModal] Data pengaduan tidak ditemukan untuk:', dataOrId);
            return;
        }

        const modal = document.getElementById('complaintDetailModal');
        if (!modal) return;

        // 1. Kode Tiket & Judul
        const codeEl = document.getElementById('sharedModalCode');
        if (codeEl) codeEl.innerText = item.public_code ? (item.public_code.startsWith('#') ? item.public_code : '#' + item.public_code) : '#ADU';

        const titleEl = document.getElementById('sharedModalTitle');
        if (titleEl) titleEl.innerText = item.title || 'Laporan Kerusakan Infrastruktur';

        // 2. Waktu Laporan
        const dateEl = document.getElementById('sharedModalDate');
        if (dateEl) {
            const rawDate = item.created_at_full || item.created_at_formatted || item.created_at || '-';
            dateEl.innerText = String(rawDate).split(',')[0];
        }

        // 3. Status Badge (1:1 Landing Page Solid White-Text Pill)
        const statusBadge = document.getElementById('sharedModalStatusBadge');
        if (statusBadge) {
            const s = (item.status || '').toUpperCase();
            const baseBadge = 'shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold text-white leading-none whitespace-nowrap';
            if (s === 'COMPLETED' || s === 'CLOSED') {
                statusBadge.className = `${baseBadge} bg-[#047857]`;
                statusBadge.innerText = 'Selesai';
            } else if (s === 'WAITING_VERIFICATION') {
                statusBadge.className = `${baseBadge} bg-[#C2410C]`;
                statusBadge.innerText = 'Validasi';
            } else if (s === 'IN_PROGRESS') {
                statusBadge.className = `${baseBadge} bg-[#C2410C]`;
                statusBadge.innerText = 'Diproses';
            } else if (s === 'REVISION_REQUIRED') {
                statusBadge.className = `${baseBadge} bg-[#C2410C]`;
                statusBadge.innerText = 'Revisi';
            } else if (s === 'DISPATCHED') {
                statusBadge.className = `${baseBadge} bg-[#1E40AF]`;
                statusBadge.innerText = 'Ditugaskan';
            } else if (s === 'VERIFIED' || s === 'SUBMITTED') {
                statusBadge.className = `${baseBadge} bg-[#A16207]`;
                statusBadge.innerText = 'Terverifikasi';
            } else if (s === 'REFERRED') {
                statusBadge.className = `${baseBadge} bg-[#061B44]`;
                statusBadge.innerText = 'Diteruskan';
            } else if (s === 'REJECTED') {
                statusBadge.className = `${baseBadge} bg-[#991B1B]`;
                statusBadge.innerText = 'Ditolak';
            } else if (s === 'CANCELLED') {
                statusBadge.className = `${baseBadge} bg-[#64748B]`;
                statusBadge.innerText = 'Dibatalkan';
            } else {
                statusBadge.className = `${baseBadge} bg-[#A16207]`;
                statusBadge.innerText = 'Terverifikasi';
            }
        }

        // Ditangani oleh (1:1 Landing Page)
        const sharedHandledBy = document.getElementById('sharedModalHandledBy');
        if (sharedHandledBy) {
            if (item.team_name) sharedHandledBy.innerText = `${item.team_name}, Dinas PUPR`;
            else if (item.assignee_name || item.officer_name) sharedHandledBy.innerText = `${item.assignee_name || item.officer_name}, Dinas PUPR`;
            else sharedHandledBy.innerText = 'Menunggu Penugasan Regu, Dinas PUPR';
        }

        // Progres Penanganan Aduan 4-Tahap (1:1 Landing Page)
        (function updateSharedProgress(statusStr, shortDateStr) {
            const timeline = document.getElementById('sharedModalTimeline');
            if (!timeline) return;
            const s = String(statusStr || '').toUpperCase();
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

            const hintEl = document.getElementById('sharedModalProgressHint');
            if (hintEl) hintEl.textContent = hint;

            const fillEl = document.getElementById('sharedProgressFill');
            if (fillEl) {
                const widths = { 1: '0%', 2: '33.33%', 3: '66.66%', 4: '100%' };
                fillEl.style.width = widths[activeStep] || '0%';
                fillEl.style.backgroundColor = isDone ? '#047857' : '#1E4FA8';
            }

            timeline.querySelectorAll('[data-step]').forEach(node => {
                const n = parseInt(node.getAttribute('data-step'), 10);
                const dot = node.querySelector('.step-dot');
                const lbl = node.querySelector('.step-label');
                const sub = node.querySelector('.step-sub');

                if (n === 1 && sub) {
                    sub.textContent = (shortDateStr || 'Tercatat').split(',')[0];
                }
                if (n <= activeStep) {
                    const isFinalDone = (n === 4 && isDone);
                    if (dot) dot.className = `step-dot w-3.5 h-3.5 rounded-full ${isDone ? 'bg-[#047857]' : 'bg-[#1E4FA8]'} ring-[3px] ring-white transition-colors duration-300 shrink-0 block`;
                    if (lbl) lbl.className = `step-label block text-[12.5px] font-semibold ${isFinalDone ? 'text-[#047857]' : 'text-[#0F172A]'} leading-tight`;
                } else {
                    if (dot) dot.className = 'step-dot w-3.5 h-3.5 rounded-full bg-[#E2E8F0] ring-[3px] ring-white transition-colors duration-300 shrink-0 block';
                    if (lbl) lbl.className = 'step-label block text-[12.5px] font-medium text-[#64748B] leading-tight';
                }
            });
        })(item.status, item.created_at_full || item.created_at_formatted || item.created_at);

        // Tombol Cetak BAP (khusus laporan COMPLETED / CLOSED)
        const bapBtn = document.getElementById('sharedModalBapBtn');
        if (bapBtn) {
            const st = String(item.status || '').toUpperCase();
            if ((st === 'COMPLETED' || st === 'CLOSED') && item.id) {
                bapBtn.href = `/complaints/${item.id}/bap`;
                bapBtn.classList.remove('hidden');
                bapBtn.classList.add('inline-flex');
            } else {
                bapBtn.classList.add('hidden');
                bapBtn.classList.remove('inline-flex');
            }
        }

        // 4. Tingkat Kerusakan Subtitle (1:1 Landing Page)
        const typeBadge = document.getElementById('sharedModalTypeBadge');
        if (typeBadge) {
            const isMajor = item.damage_type === 'major';
            typeBadge.className = 'font-medium text-[#475569]';
            typeBadge.textContent = isMajor ? 'Kerusakan Ruas' : 'Kerusakan Titik';
        }

        // 5. Kategori Infrastruktur
        const catBadge = document.getElementById('sharedModalCategoryBadge');
        if (catBadge) {
            catBadge.innerText = item.category_name || item.ai_category || 'Jalan & Jembatan';
        }

        // 6 & 7. Smart Adaptive Photo Stage (1:1 Landing Page — 1 Wide Photo if Before-Only, 2 Side-by-Side if Before & After)
        const photoGrid = document.getElementById('sharedModalPhotoGrid');
        const photoContainer = document.getElementById('sharedModalPhotoContainer');
        const photoImg = document.getElementById('sharedModalPhoto');
        const photoLabel = document.getElementById('sharedModalPhotoCountLabel');
        const sPrevBtn = document.getElementById('sharedPhotoPrevBtn');
        const sNextBtn = document.getElementById('sharedPhotoNextBtn');
        const sCounter = document.getElementById('sharedPhotoCounter');

        const citizenPhotos = (item.citizen_photos && item.citizen_photos.length > 0)
            ? item.citizen_photos
            : (item.photo_url ? [item.photo_url] : (item.photos && item.photos.length > 0 ? item.photos.map(p => p.url) : []));

        window._sharedCitizenPhotos = citizenPhotos;
        window._sharedCitizenIdx = 0;

        window.stepSharedCitizenPhoto = function(delta) {
            const list = window._sharedCitizenPhotos || [];
            if (list.length <= 1) return;
            window._sharedCitizenIdx = (window._sharedCitizenIdx + delta + list.length) % list.length;
            const imgEl = document.getElementById('sharedModalPhoto');
            const cntEl = document.getElementById('sharedPhotoCounter');
            if (imgEl) imgEl.src = list[window._sharedCitizenIdx];
            if (cntEl) cntEl.textContent = `${window._sharedCitizenIdx + 1}/${list.length}`;
        };

        const compContainer = document.getElementById('sharedModalCompletionPhotoContainer');
        const compImg = document.getElementById('sharedModalCompletionPhoto');
        const soPrevBtn = document.getElementById('sharedOfficerPhotoPrevBtn');
        const soNextBtn = document.getElementById('sharedOfficerPhotoNextBtn');
        const soCounter = document.getElementById('sharedOfficerPhotoCounter');

        const rawOfficerPhotos = (item.officer_photos && item.officer_photos.length > 0)
            ? item.officer_photos
            : (item.completion_photo_url ? [item.completion_photo_url] : []);
        const isPublicLanding = window.location.pathname === '/' || window.location.pathname === '';
        const stUpperForPhoto = String(item.status || '').toUpperCase();
        const officerPhotos = isPublicLanding
            ? ((stUpperForPhoto === 'COMPLETED' || stUpperForPhoto === 'CLOSED') && rawOfficerPhotos.length > 0
                ? [rawOfficerPhotos[rawOfficerPhotos.length - 1]]
                : [])
            : rawOfficerPhotos;

        window._sharedOfficerPhotos = officerPhotos;
        window._sharedOfficerIdx = Math.max(0, officerPhotos.length - 1);

        window.stepSharedOfficerPhoto = function(delta) {
            const list = window._sharedOfficerPhotos || [];
            if (list.length <= 1) return;
            window._sharedOfficerIdx = (window._sharedOfficerIdx + delta + list.length) % list.length;
            const imgEl = document.getElementById('sharedModalCompletionPhoto');
            const cntEl = document.getElementById('sharedOfficerPhotoCounter');
            if (imgEl) imgEl.src = list[window._sharedOfficerIdx];
            if (cntEl) cntEl.textContent = `${window._sharedOfficerIdx + 1}/${list.length}`;
        };

        const hasBefore = citizenPhotos.length > 0;
        const hasAfter = officerPhotos.length > 0;

        if (photoGrid) {
            photoGrid.classList.toggle('hidden', !hasBefore && !hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-2', hasBefore && hasAfter);
            photoGrid.classList.toggle('sm:grid-cols-1', !(hasBefore && hasAfter));
        }

        if (hasBefore) {
            photoImg.src = citizenPhotos[0];
            photoContainer.classList.remove('hidden');
            if (photoLabel) photoLabel.innerText = 'Kondisi Awal';
            const showArrows = citizenPhotos.length > 1;
            if (sPrevBtn) { sPrevBtn.classList.toggle('hidden', !showArrows); sPrevBtn.classList.toggle('flex', showArrows); }
            if (sNextBtn) { sNextBtn.classList.toggle('hidden', !showArrows); sNextBtn.classList.toggle('flex', showArrows); }
            if (sCounter) { sCounter.classList.toggle('hidden', !showArrows); sCounter.textContent = `1/${citizenPhotos.length}`; }
        } else if (photoContainer) {
            photoContainer.classList.add('hidden');
        }

        if (hasAfter && compImg && compContainer) {
            compImg.src = officerPhotos[window._sharedOfficerIdx];
            compContainer.classList.remove('hidden');
            const showOArrows = officerPhotos.length > 1;
            if (soPrevBtn) { soPrevBtn.classList.toggle('hidden', !showOArrows); soPrevBtn.classList.toggle('flex', showOArrows); }
            if (soNextBtn) { soNextBtn.classList.toggle('hidden', !showOArrows); soNextBtn.classList.toggle('flex', showOArrows); }
            if (soCounter) { soCounter.classList.toggle('hidden', !showOArrows); soCounter.textContent = `${window._sharedOfficerIdx + 1}/${officerPhotos.length}`; }
        } else if (compContainer) {
            compContainer.classList.add('hidden');
        }
        if (window.lucide) window.lucide.createIcons();

        // 8. Identitas Pelapor Aduan
        const reporterEl = document.getElementById('sharedModalReporter');
        const anonBadge = document.getElementById('sharedModalAnonymousBadge');
        if (reporterEl) reporterEl.innerText = item.reporter_name || item.citizen_name || 'Warga Terdaftar';

        if (anonBadge) {
            if (item.is_anonymous) {
                anonBadge.classList.remove('hidden');
            } else {
                anonBadge.classList.add('hidden');
            }
        }

        // Nomor Telepon Pelapor (Hanya tampil jika ada hak internal staf / tidak publik)
        const privacyBadge = document.getElementById('sharedModalPrivacyBadge');
        const phoneLink = document.getElementById('sharedModalReporterPhoneLink');
        const phoneText = document.getElementById('sharedModalReporterPhoneText');
        const citizenPhone = item.reporter_phone || item.citizen_phone;

        if (phoneLink && citizenPhone && citizenPhone !== '-' && !citizenPhone.includes('***')) {
            if (privacyBadge) privacyBadge.classList.add('hidden');
            phoneLink.classList.remove('hidden');
            phoneLink.classList.add('inline-flex');
            phoneLink.href = 'tel:' + citizenPhone.replace(/[^0-9]/g, '');
            if (phoneText) phoneText.innerText = citizenPhone;
        } else {
            if (privacyBadge) privacyBadge.classList.remove('hidden');
            if (phoneLink) phoneLink.classList.add('hidden');
        }

        // 9. Kartu Regu Lapangan Pelaksana
        const officerCard = document.getElementById('sharedModalOfficerCard');
        if (officerCard) {
            const hasOfficer = item.team_name || item.officer_name || item.assignee_name || item.department_name || item.instruction;
            const isInProgressOrHandled = ['IN_PROGRESS', 'DISPATCHED', 'WAITING_VERIFICATION', 'COMPLETED', 'CLOSED'].includes(item.status);

            if (hasOfficer && isInProgressOrHandled) {
                officerCard.classList.remove('hidden');

                const offNameEl = document.getElementById('sharedModalOfficerName');
                const offDeptEl = document.getElementById('sharedModalOfficerDept');
                const leaderEl = document.getElementById('sharedModalTeamLeader');
                const teamPhoneLink = document.getElementById('sharedModalOfficerPhone');
                const teamPhoneText = document.getElementById('sharedModalOfficerPhoneText');
                const deadlineBox = document.getElementById('sharedModalDeadlineBox');
                const deadlineEl = document.getElementById('sharedModalOfficerDeadline');
                const instRow = document.getElementById('sharedModalInstructionRow');
                const instEl = document.getElementById('sharedModalOfficerInstruction');

                const teamNameStr = item.team_name 
                    ? (item.team_code ? `[${item.team_code}] ${item.team_name}` : item.team_name)
                    : (item.assignee_name || 'Regu Lapangan PUPR');
                if (offNameEl) offNameEl.innerText = teamNameStr;

                if (offDeptEl) offDeptEl.innerText = item.department_name || 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)';
                if (leaderEl) leaderEl.innerText = item.team_leader || item.assignee_name || item.officer_name || 'Koordinator Regu';

                const teamPhone = item.team_leader_phone || item.officer_phone || item.assignee_phone || '';
                if (teamPhoneText) teamPhoneText.innerText = teamPhone || '-';
                if (teamPhoneLink) {
                    if (teamPhone) teamPhoneLink.href = 'tel:' + teamPhone.replace(/[^0-9]/g, '');
                    else teamPhoneLink.removeAttribute('href');
                }

                if (deadlineBox) {
                    if (item.deadline) {
                        deadlineBox.classList.remove('hidden');
                        if (deadlineEl) deadlineEl.innerText = item.deadline;
                    } else {
                        deadlineBox.classList.add('hidden');
                    }
                }

                if (instRow) {
                    if (item.instruction) {
                        instRow.classList.remove('hidden');
                        if (instEl) instEl.innerText = item.instruction;
                    } else {
                        instRow.classList.add('hidden');
                    }
                }
            } else {
                officerCard.classList.add('hidden');
            }
        }

        // 10. Lokasi Kerusakan & GIS
        const coordsEl = document.getElementById('sharedModalCoords');
        if (coordsEl) {
            coordsEl.innerText = (item.latitude && item.longitude) ? `${item.latitude}, ${item.longitude}` : '-';
        }

        const fullAddrEl = document.getElementById('sharedModalFullAddress');
        if (fullAddrEl) {
            const seenAddr = new Set();
            fullAddrEl.innerText = item.address
                ? String(item.address)
                    .replace(/Kabupaten\s+Kolaka\s+Utara/gi, 'Kabupaten')
                    .replace(/,\s*Sulawesi\s+Tenggara/gi, '')
                    .split(',').map(s => s.trim()).filter(p => p && !seenAddr.has(p.toLowerCase()) && seenAddr.add(p.toLowerCase())).join(', ')
                : 'Wilayah Kabupaten';
        }

        // Tombol Navigasi Google Maps (khusus Petugas)
        const navBtn = document.getElementById('sharedModalNavBtn');
        if (navBtn) {
            if (item.latitude && item.longitude) {
                navBtn.href = `https://www.google.com/maps/dir/?api=1&destination=${item.latitude},${item.longitude}`;
                navBtn.classList.remove('hidden');
            } else {
                navBtn.classList.add('hidden');
            }
        }

        // 11. Spesifikasi Ruas Jalan Panjang (Major Road)
        const majorBox = document.getElementById('sharedModalMajorRoadBox');
        if (majorBox) {
            if (item.damage_type === 'major') {
                majorBox.classList.remove('hidden');
                const condEl = document.getElementById('sharedModalRoadCondition');
                const lenEl = document.getElementById('sharedModalRoadLength');
                if (condEl) condEl.innerText = item.road_condition || 'Rusak Parah / Berlubang';
                if (lenEl) {
                    const cleanLen = (item.road_length || '').toString().replace(/\s*(meter|m)\s*$/i, '').trim();
                    lenEl.innerText = cleanLen ? cleanLen + ' Meter' : 'Belum diukur';
                }
            } else {
                majorBox.classList.add('hidden');
            }
        }

        // 12. Deskripsi Kerusakan
        const descEl = document.getElementById('sharedModalDescription');
        if (descEl) descEl.innerText = item.description || 'Tidak ada deskripsi rinci.';

        // 12.5. Hasil Pemeriksaan AI (Standar SDI PUPR)
        const aiBox = document.getElementById('sharedModalAiBox');
        if (aiBox) {
            aiBox.classList.remove('hidden');
            const sevRaw = Number(item.severity_level || 0);
            const sevStr = String(item.severity_text || item.ai_severity || '').toUpperCase();
            let sdiLevel = 1;
            if (sevRaw >= 3 || sevStr.includes('BERAT') || sevStr.includes('PARAH')) sdiLevel = 3;
            else if (sevRaw === 2 || sevStr.includes('SEDANG')) sdiLevel = 2;
            else if (item.damage_type === 'major') sdiLevel = 3;
            else sdiLevel = 1;

            const bentukLabel = item.damage_type === 'major' ? 'Ruas Panjang' : 'Kerusakan Titik';
            const kategoriKerusakan = sdiLevel === 3
                ? `Rusak Berat (${bentukLabel})`
                : (sdiLevel === 2 ? `Rusak Sedang (${bentukLabel})` : `Rusak Ringan (${bentukLabel})`);
            const prioritasSdi = sdiLevel === 3
                ? 'Prioritas Tinggi (SDI > 150)'
                : (sdiLevel === 2 ? 'Prioritas Sedang (SDI 100-150)' : 'Prioritas Rendah (SDI 50-100)');

            const aiTypeEl = document.getElementById('sharedModalAiType');
            const aiPrioEl = document.getElementById('sharedModalAiPriority');
            if (aiTypeEl) aiTypeEl.innerText = kategoriKerusakan;
            if (aiPrioEl) aiPrioEl.innerText = prioritasSdi;
        }

        // 13. Estimasi Teknis Kebutuhan Material disembunyikan sementara
        const materialBox = document.getElementById('sharedModalMaterialBox');
        if (materialBox) materialBox.classList.add('hidden');

        // Buka Modal & Render Lucide Icons
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (window.lucide) {
            lucide.createIcons();
        }
    };

    window.closeSharedDetailModal = function() {
        const modal = document.getElementById('complaintDetailModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    };

    // Close on Escape or Backdrop Click
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.closeSharedDetailModal();
        }
    });

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('complaintDetailModal');
        if (modal && e.target === modal) {
            window.closeSharedDetailModal();
        }
    });

    // Alias Global untuk Kompatibilitas Seluruh Halaman Eksisting
    window.openDetailModal        = window.openSharedDetailModal;
    window.closeDetailModal       = window.closeSharedDetailModal;
    window.openOperatorModal      = window.openSharedDetailModal;
    window.closeOperatorModal     = window.closeSharedDetailModal;
    window.openBupatiDetailModal  = window.openSharedDetailModal;
    window.closeBupatiDetailModal = window.closeSharedDetailModal;
    window.openPetugasDetailModal = window.openSharedDetailModal;
    window.closePetugasDetailModal= window.closeSharedDetailModal;
})();
</script>
