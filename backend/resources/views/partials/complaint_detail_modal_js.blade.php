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
            dateEl.innerText = item.created_at_full || item.created_at_formatted || (item.time_ago ? `${item.created_at} (${item.time_ago})` : item.created_at) || '-';
        }

        // 3. Status Badge (1:1 Solid Landing Page Blue & Cream)
        const statusBadge = document.getElementById('sharedModalStatusBadge');
        if (statusBadge) {
            const s = (item.status || '').toUpperCase();
            if (s === 'COMPLETED' || s === 'CLOSED') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#047857] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Selesai';
            } else if (s === 'WAITING_VERIFICATION') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#B45309] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Diproses';
            } else if (s === 'IN_PROGRESS') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#B45309] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Dikerjakan';
            } else if (s === 'REVISION_REQUIRED') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#B45309] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Perlu Revisi';
            } else if (s === 'DISPATCHED') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#3368A0] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Ditugaskan';
            } else if (s === 'REJECTED') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#DC2626] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Ditolak';
            } else if (s === 'CANCELLED') {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#49637A] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Dibatalkan';
            } else {
                statusBadge.className = 'shrink-0 px-3.5 py-1.5 rounded-[6px] text-[12px] font-bold bg-[#DC2626] text-white leading-none whitespace-nowrap';
                statusBadge.innerText = 'Verifikasi';
            }
        }

        // Ditangani oleh (Kartu Info Krem 1:1 Landing Page)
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
            if (s === 'DISPATCHED') activeStep = 2;
            else if (s === 'IN_PROGRESS' || s === 'WAITING_VERIFICATION' || s === 'REVISION_REQUIRED') activeStep = 3;
            else if (s === 'COMPLETED' || s === 'CLOSED') { activeStep = 4; isDone = true; }

            const fillEl = document.getElementById('sharedProgressFill');
            if (fillEl) {
                fillEl.style.width = ((activeStep - 1) / 3 * 100) + '%';
                fillEl.style.backgroundColor = '#3368A0';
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
            typeBadge.className = 'font-medium text-[#49637A]';
            typeBadge.textContent = isMajor ? 'Kerusakan Berat' : 'Kerusakan Titik';
        }

        // 5. Kategori Infrastruktur
        const catBadge = document.getElementById('sharedModalCategoryBadge');
        if (catBadge) {
            catBadge.innerText = item.category_name || item.ai_category || 'Jalan & Jembatan';
        }

        // 6. Foto Kondisi Dilaporkan (Carousel Panah Kiri/Kanan jika > 1 foto — 1:1 Landing Page)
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

        if (citizenPhotos.length > 0) {
            photoImg.src = citizenPhotos[0];
            photoContainer.classList.remove('hidden');
            if (photoLabel) photoLabel.innerText = 'Kondisi Dilaporkan';
            const showArrows = citizenPhotos.length > 1;
            if (sPrevBtn) { sPrevBtn.classList.toggle('hidden', !showArrows); sPrevBtn.classList.toggle('flex', showArrows); }
            if (sNextBtn) { sNextBtn.classList.toggle('hidden', !showArrows); sNextBtn.classList.toggle('flex', showArrows); }
            if (sCounter) { sCounter.classList.toggle('hidden', !showArrows); sCounter.textContent = `1/${citizenPhotos.length}`; }
        } else {
            photoContainer.classList.add('hidden');
        }

        // 7. Foto Bukti Hasil Pengerjaan Fisik (Selalu tampil berdampingan)
        const compContainer = document.getElementById('sharedModalCompletionPhotoContainer');
        const compImg = document.getElementById('sharedModalCompletionPhoto');
        const compPlaceholder = document.getElementById('sharedModalCompletionPlaceholder');
        const officerGallery = document.getElementById('sharedModalOfficerGallery');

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

        const compBox = document.getElementById('sharedModalCompletionBox');
        const compPill = document.getElementById('sharedModalCompletionPill');
        const soPrevBtn = document.getElementById('sharedOfficerPhotoPrevBtn');
        const soNextBtn = document.getElementById('sharedOfficerPhotoNextBtn');
        const soCounter = document.getElementById('sharedOfficerPhotoCounter');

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

        if (compContainer) compContainer.classList.remove('hidden');
        if (compBox) compBox.className = 'aspect-[16/10] sm:h-[208px] w-full rounded-[8px] overflow-hidden bg-[#F2EFE7] relative flex items-center justify-center group';

        if (officerPhotos.length > 0) {
            compImg.src = officerPhotos[window._sharedOfficerIdx];
            compImg.classList.remove('hidden');
            if (compPlaceholder) compPlaceholder.classList.add('hidden');
            if (compPill) {
                compPill.classList.remove('hidden');
                compPill.className = 'absolute bottom-3 left-3 bg-[#047857] text-white text-[11.5px] font-semibold px-3 py-1.5 rounded-[6px] inline-flex items-center gap-1 pointer-events-none';
                compPill.innerHTML = '<span>&#10003;</span><span id="sharedModalCompletionPhotoLabel">Hasil Perbaikan</span>';
            }
            const showOArrows = officerPhotos.length > 1;
            if (soPrevBtn) { soPrevBtn.classList.toggle('hidden', !showOArrows); soPrevBtn.classList.toggle('flex', showOArrows); }
            if (soNextBtn) { soNextBtn.classList.toggle('hidden', !showOArrows); soNextBtn.classList.toggle('flex', showOArrows); }
            if (soCounter) { soCounter.classList.toggle('hidden', !showOArrows); soCounter.textContent = `${window._sharedOfficerIdx + 1}/${officerPhotos.length}`; }
            if (window.lucide) window.lucide.createIcons();
        } else {
            compImg.classList.add('hidden');
            if (soPrevBtn) { soPrevBtn.classList.add('hidden'); soPrevBtn.classList.remove('flex'); }
            if (soNextBtn) { soNextBtn.classList.add('hidden'); soNextBtn.classList.remove('flex'); }
            if (soCounter) soCounter.classList.add('hidden');
            if (compPlaceholder) compPlaceholder.classList.remove('hidden');

            const statusUpper = String(item.status || '').toUpperCase();
            if (statusUpper === 'CANCELLED') {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    compPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#49637A]"></i><span class="text-xs font-bold text-[#183654]">Laporan Dibatalkan</span>';
                }
                if (compPill) compPill.classList.add('hidden');
            } else if (statusUpper === 'REJECTED') {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#FEF2F2] text-[#DC2626]';
                    compPlaceholder.innerHTML = '<i data-lucide="x-circle" class="w-5 h-5 mb-1.5 text-[#DC2626]"></i><span class="text-xs font-bold text-[#DC2626]">Laporan Ditolak</span>';
                }
                if (compPill) compPill.classList.add('hidden');
            } else {
                if (compPlaceholder) {
                    compPlaceholder.className = 'inset-0 absolute flex flex-col items-center justify-center text-center p-4 bg-[#F2EFE7] text-[#49637A]';
                    compPlaceholder.innerHTML = '<i data-lucide="clock" class="w-5 h-5 mb-1.5 text-[#3368A0]"></i><span class="text-xs font-bold text-[#183654]">Menunggu Dokumentasi Perbaikan</span><span class="text-[11px] text-[#49637A] mt-0.5">Foto tampil setelah Personil Lapangan selesai</span>';
                }
                if (compPill) compPill.classList.add('hidden');
            }
            if (window.lucide) window.lucide.createIcons();
        }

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
                if (leaderEl) leaderEl.innerText = item.team_leader || item.assignee_name || item.officer_name || 'Pengawas Lapangan';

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
                ? String(item.address).split(',').map(s => s.trim()).filter(p => p && !seenAddr.has(p.toLowerCase()) && seenAddr.add(p.toLowerCase())).join(', ')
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
