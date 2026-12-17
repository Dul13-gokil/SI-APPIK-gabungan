@php
    $activeDistrictCount = collect($districtStats)->where('total', '>', 0)->count();
    $safeDistrictCount = max(0, count($districtStats) - $activeDistrictCount);
@endphp

<!-- Split GIS Workspace (Borderless Modern Clean UI — Operator, Kepala Dinas & Personil) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">

    <!-- Kolom Kiri: Peta Spasial -->
    <div class="xl:col-span-7 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col gap-4 h-full">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A] flex items-center gap-2 whitespace-nowrap shrink-0">
                <i data-lucide="map-pin" class="w-4 h-4 text-[#1E4FA8] shrink-0"></i>
                <span>{{ ($mapTitle ?? 'Peta Spasial Kabupaten') === 'Peta Spasial 15 Kecamatan' ? 'Peta Spasial Kabupaten' : ($mapTitle ?? 'Peta Spasial Kabupaten') }}</span>
            </h3>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="{{ $prefix }}HeatmapToggleBtn" onclick="toggleRoleHeatmap('{{ $prefix }}')"
                    class="h-[32px] px-3.5 rounded-full text-[11px] font-bold bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] flex items-center gap-1.5 transition cursor-pointer shrink-0">
                    <i data-lucide="flame" class="w-3.5 h-3.5 text-[#C2410C]"></i>
                    <span id="{{ $prefix }}HeatmapBtnText">Heatmap</span>
                </button>
                <div class="flex items-center gap-2.5 text-[11px] font-semibold text-[#64748B] flex-wrap">
                    <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#A16207]"></span> Terverifikasi</span>
                    <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#1E40AF]"></span> Ditugaskan</span>
                    <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#C2410C]"></span> Dikerjakan</span>
                    <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#047857]"></span> Selesai</span>
                    <span class="inline-flex items-center gap-1 shrink-0"><span class="w-2 h-2 rounded-full bg-[#991B1B]"></span> Ditolak</span>
                </div>
            </div>
        </div>

        <div class="relative w-full flex-1 min-h-[460px] xl:min-h-[580px] rounded-[14px] overflow-hidden bg-[#DCE8F2]">
            <div id="{{ $mapId }}" class="w-full h-full z-0"></div>
        </div>
    </div>

    <!-- Kolom Kanan: Direktori 15 Kecamatan -->
    <div class="xl:col-span-5 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col gap-4 h-full">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A]">
                Direktori 15 Kecamatan
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF3FA] text-[#1E4FA8]">
                {{ count($districtStats) }} Wilayah
            </span>
        </div>

        <!-- Search & Filter Chips -->
        <div class="space-y-2.5">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                </div>
                <input type="text" id="{{ $prefix }}RegionSearch" oninput="filterRoleRegions('{{ $prefix }}')"
                    placeholder="Cari nama kecamatan atau kelurahan/desa..."
                    class="w-full h-[38px] pl-9 pr-4 text-xs rounded-full border-0 bg-[#F1F5F9] text-[#0F172A] placeholder:text-[#64748B] focus:bg-[#EEF3FA] focus:outline-none transition">
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" onclick="setRoleRegionFilter('{{ $prefix }}', 'all', this)" class="{{ $prefix }}-region-filter-btn h-[30px] px-3.5 rounded-full text-[11px] font-bold bg-[#1E4FA8] text-white transition cursor-pointer">
                    Semua ({{ count($districtStats) }})
                </button>
                <button type="button" onclick="setRoleRegionFilter('{{ $prefix }}', 'active', this)" class="{{ $prefix }}-region-filter-btn h-[30px] px-3.5 rounded-full text-[11px] font-semibold bg-[#F1F5F9] text-[#475569] hover:bg-[#E2E8F0] hover:text-[#0F172A] transition cursor-pointer">
                    Ada Aduan ({{ $activeDistrictCount }})
                </button>
                <button type="button" onclick="setRoleRegionFilter('{{ $prefix }}', 'safe', this)" class="{{ $prefix }}-region-filter-btn h-[30px] px-3.5 rounded-full text-[11px] font-semibold bg-[#F1F5F9] text-[#475569] hover:bg-[#E2E8F0] hover:text-[#0F172A] transition cursor-pointer">
                    Aman ({{ $safeDistrictCount }})
                </button>
            </div>
        </div>

        <!-- Scrollable District List -->
        <div class="flex-1 max-h-[490px] overflow-y-auto pr-1 space-y-2.5">
            @foreach($districtStats as $ds)
                @php $isLasusua = str_contains(strtolower($ds['district']), 'lasusua'); @endphp
                <div data-name="{{ strtolower($ds['district'] . ' ' . $ds['village']) }}"
                     data-total="{{ $ds['total'] }}"
                     class="{{ $prefix }}-region-item p-3.5 rounded-[12px] {{ $isLasusua ? 'bg-[#EEF3FA]/75' : 'bg-[#F8FAFC]' }} hover:bg-[#EEF3FA] transition space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-outfit font-bold text-[13.5px] text-[#0F172A] truncate">{{ $ds['district'] }}</span>
                                @if($isLasusua)
                                    <span class="px-2 py-0.5 rounded-full bg-white text-[#1E4FA8] text-[9.5px] font-bold uppercase">Ibukota</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-[#64748B] flex items-center gap-1.5 mt-0.5 flex-wrap">
                                <span>Pusat: {{ $ds['village'] }}</span>
                                <span>&bull;</span>
                                <span class="font-mono text-[10px] font-semibold text-[#475569]">
                                    {{ number_format($ds['latitude'], 4) }}, {{ number_format($ds['longitude'], 4) }}
                                </span>
                            </div>
                        </div>
                        @if($ds['total'] > 0)
                            <span class="h-[22px] px-2.5 rounded-full text-[10.5px] font-bold bg-[#1E4FA8] text-white inline-flex items-center shrink-0 whitespace-nowrap">
                                {{ $ds['total'] }} Aduan
                            </span>
                        @else
                            <span class="h-[22px] px-2.5 rounded-full text-[10.5px] font-bold bg-white text-[#64748B] inline-flex items-center shrink-0 whitespace-nowrap">
                                0 Aduan
                            </span>
                        @endif
                    </div>

                    @if($ds['total'] > 0)
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if(($ds['pending'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#A16207] text-white text-[10px] font-bold">{{ $ds['pending'] }} Terverifikasi</span>
                            @endif
                            @if(($ds['dispatched'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#1E40AF] text-white text-[10px] font-bold">{{ $ds['dispatched'] }} Ditugaskan</span>
                            @endif
                            @if(($ds['in_progress'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#C2410C] text-white text-[10px] font-bold">{{ $ds['in_progress'] }} Dikerjakan</span>
                            @endif
                            @if(($ds['waiting_verification'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#C2410C] text-white text-[10px] font-bold">{{ $ds['waiting_verification'] }} Validasi</span>
                            @endif
                            @if(($ds['completed'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#047857] text-white text-[10px] font-bold">{{ $ds['completed'] }} Selesai</span>
                            @endif
                            @if(($ds['rejected'] ?? 0) > 0)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#991B1B] text-white text-[10px] font-bold">{{ $ds['rejected'] }} Ditolak</span>
                            @endif
                        </div>
                    @endif

                    <div class="pt-0.5 flex items-center gap-3 text-[11px] font-bold">
                        <button type="button" onclick="{{ $focusFn }}({{ $ds['latitude'] }}, {{ $ds['longitude'] }}, '{{ $ds['district'] }}')"
                            class="text-[#1E4FA8] hover:underline inline-flex items-center gap-1 cursor-pointer">
                            <i data-lucide="crosshair" class="w-3 h-3"></i>
                            <span>Fokus Peta</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-3 border-t border-[#F1F5F9] text-[11px] font-medium text-[#64748B]">
            Menampilkan <span id="{{ $prefix }}RegionVisibleCount" class="font-bold text-[#0F172A]">{{ count($districtStats) }}</span> dari {{ count($districtStats) }} kecamatan &bull; Gulir untuk melihat lainnya
        </div>
    </div>

</div>

<script>
    window.__roleRegionFilters = window.__roleRegionFilters || {};
    function setRoleRegionFilter(prefix, mode, btn) {
        window.__roleRegionFilters[prefix] = mode;
        document.querySelectorAll(`.${prefix}-region-filter-btn`).forEach(b => {
            b.className = `${prefix}-region-filter-btn h-[30px] px-3.5 rounded-full text-[11px] font-semibold bg-[#F1F5F9] text-[#475569] hover:bg-[#E2E8F0] hover:text-[#0F172A] transition cursor-pointer`;
        });
        if (btn) {
            btn.className = `${prefix}-region-filter-btn h-[30px] px-3.5 rounded-full text-[11px] font-bold bg-[#1E4FA8] text-white transition cursor-pointer`;
        }
        filterRoleRegions(prefix);
    }
    function filterRoleRegions(prefix) {
        const mode = window.__roleRegionFilters[prefix] || 'all';
        const q = (document.getElementById(`${prefix}RegionSearch`)?.value || '').toLowerCase().trim();
        let visible = 0;
        document.querySelectorAll(`.${prefix}-region-item`).forEach(el => {
            const name = el.getAttribute('data-name') || '';
            const total = parseInt(el.getAttribute('data-total') || '0', 10);
            const matchQuery = !q || name.includes(q);
            const matchFilter = mode === 'all'
                || (mode === 'active' && total > 0)
                || (mode === 'safe' && total === 0);
            if (matchQuery && matchFilter) {
                el.classList.remove('hidden');
                visible++;
            } else {
                el.classList.add('hidden');
            }
        });
        const countEl = document.getElementById(`${prefix}RegionVisibleCount`);
        if (countEl) countEl.textContent = visible;
    }

    // Heatmap Layer Control untuk Web GIS
    window.__roleHeatLayers = window.__roleHeatLayers || {};
    window.__roleMarkerLayers = window.__roleMarkerLayers || {};
    window.__roleIsHeatmap = window.__roleIsHeatmap || {};

    function toggleRoleHeatmap(prefix) {
        const map = (prefix === 'operator' && window.opMap)
            || (prefix === 'bupati' && window.bupatiMap)
            || (prefix === 'petugas' && window.petugasMap)
            || window[prefix + 'Map'];
        if (!map) {
            console.warn('Peta belum siap untuk:', prefix);
            return;
        }

        if (typeof L === 'undefined' || typeof L.heatLayer !== 'function') {
            console.warn('Pustaka Leaflet.heat sedang diunduh...');
            return;
        }

        const isHeat = !!window.__roleIsHeatmap[prefix];
        const btnText = document.getElementById(prefix + 'HeatmapBtnText');

        if (!isHeat) {
            // Sembunyikan layer marker pin biasa
            if (window.__roleMarkerLayers[prefix]) {
                map.removeLayer(window.__roleMarkerLayers[prefix]);
            }

            // Bangun layer panas jika belum dibuat
            if (!window.__roleHeatLayers[prefix]) {
                const points = (prefix === 'operator' ? (window.operatorComplaintsList || window.mapPoints) : null)
                    || window[prefix + 'ComplaintsList']
                    || window.mapPoints
                    || [];
                const heatData = [];
                points.forEach(p => {
                    const lat = parseFloat(p.latitude);
                    const lng = parseFloat(p.longitude);
                    if (!isNaN(lat) && !isNaN(lng)) {
                        let intensity = ((p.severity_level || 3) / 5.0) * 0.75 + 0.25;
                        if (p.damage_type === 'major') intensity = 1.0;
                        heatData.push([lat, lng, intensity]);
                    }
                });

                window.__roleHeatLayers[prefix] = L.heatLayer(heatData, {
                    radius: 30,
                    blur: 18,
                    maxZoom: 16,
                    gradient: {
                        0.2: '#3B82F6',
                        0.4: '#10B981',
                        0.6: '#F59E0B',
                        0.8: '#EF4444',
                        1.0: '#991B1B'
                    }
                });
            }

            map.addLayer(window.__roleHeatLayers[prefix]);
            window.__roleIsHeatmap[prefix] = true;
            if (btnText) btnText.textContent = 'Mode Pin Normal';
        } else {
            // Matikan Heatmap, kembalikan ke layer pin marker
            if (window.__roleHeatLayers[prefix]) {
                map.removeLayer(window.__roleHeatLayers[prefix]);
            }
            if (window.__roleMarkerLayers[prefix]) {
                map.addLayer(window.__roleMarkerLayers[prefix]);
            }
            window.__roleIsHeatmap[prefix] = false;
            if (btnText) btnText.textContent = 'Mode Heatmap';
        }

        if (window.lucide) lucide.createIcons();
    }
</script>
