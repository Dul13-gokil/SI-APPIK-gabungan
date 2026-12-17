{{-- Operator Petak (1:1 Super Admin Daftar Aduan 3-Column Borderless Soft Cards) --}}
<div id="{{ $containerId }}" class="hidden grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach($items as $c)
        @php
            $beforePhoto = $c->photos->firstWhere('type', 'evidence_before') ?? $c->photos->first();
            $afterPhoto = $c->photos->firstWhere('type', 'resolution_after');
            $displayPhoto = ($tabMode === 'validation' || $tabMode === 'archive') && $afterPhoto ? $afterPhoto : $beforePhoto;
            $photoUrl = $displayPhoto ? ($displayPhoto->url ?? asset('storage/' . ltrim((string) $displayPhoto->storage_key, '/'))) : null;

            $statusUpper = strtoupper((string) ($c->status?->value ?? $c->status));
            $statusBadge = match(true) {
                $tabMode === 'ready' || in_array($statusUpper, ['VERIFIED', 'SUBMITTED'], true) => ['Terverifikasi', 'bg-[#A16207] text-white'],
                $statusUpper === 'DISPATCHED' => ['Ditugaskan', 'bg-[#1E40AF] text-white'],
                $statusUpper === 'IN_PROGRESS' => ['Diproses', 'bg-[#C2410C] text-white'],
                $statusUpper === 'REVISION_REQUIRED' => ['Revisi', 'bg-[#C2410C] text-white'],
                $statusUpper === 'WAITING_VERIFICATION' => ['Validasi', 'bg-[#C2410C] text-white'],
                in_array($statusUpper, ['COMPLETED', 'CLOSED'], true) => ['Selesai', 'bg-[#047857] text-white'],
                $statusUpper === 'REJECTED' => ['Ditolak', 'bg-[#991B1B] text-white'],
                $statusUpper === 'CANCELLED' => ['Dibatalkan', 'bg-[#64748B] text-white'],
                $statusUpper === 'REFERRED' => ['Diteruskan', 'bg-[#061B44] text-white'],
                default => ['Terverifikasi', 'bg-[#A16207] text-white'],
            };

            $dispItem = $c->latestDisposition;
            $teamDisplay = $dispItem?->team?->name
                ?? $dispItem?->assignee?->name
                ?? 'Belum diambil';
            $reporterName = $c->citizen?->name ?? $c->user?->name ?? 'Warga';
            $categoryName = $c->category?->name ?? 'Infrastruktur';
            $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($c->address ?? 'Kabupaten'));
        @endphp

        <div onclick="openOperatorModal({{ $c->id }})"
            class="{{ $cardClass }} rounded-[16px] bg-[#F8FAFC] hover:bg-[#EEF3FA]/55 border-0 overflow-hidden flex flex-col justify-between cursor-pointer transition-colors"
            data-category="{{ $c->category_id }}"
            data-damage-type="{{ $c->damage_type ?? 'minor' }}"
            data-status="{{ $statusUpper }}"
            data-search="{{ strtolower($c->public_code . ' ' . $reporterName . ' ' . $c->title . ' ' . ($c->address ?? '')) }}">

            <div>
                <!-- Full-Bleed Top Photo Header -->
                <div class="relative h-[132px] w-full bg-[#061B44] overflow-hidden">
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ $c->title }}" loading="lazy" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-[#061B44]/18"></div>
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-white/50 gap-1 text-[11px]">
                            <i data-lucide="image-off" class="w-5 h-5"></i>
                            <span>Tanpa Foto</span>
                        </div>
                    @endif

                    <!-- Status Pill (Top Left) -->
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none {{ $statusBadge[1] }}">
                        {{ $statusBadge[0] }}
                    </span>

                    <!-- Ticket Code Pill (Top Right) -->
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#061B44]/85 text-white font-mono text-[10px] font-semibold leading-none">
                        #{{ $c->public_code }}
                    </span>
                </div>

                <!-- Card Body -->
                <div class="p-4 space-y-1.5">
                    <h4 class="font-outfit font-bold text-[14px] text-[#0F172A] leading-snug line-clamp-1" title="{{ $c->title }}">
                        {{ $c->title }}
                    </h4>

                    <p class="text-[11.5px] text-[#64748B] truncate" title="{{ $cleanAddr }}">
                        {{ $cleanAddr }}
                    </p>

                    <p class="text-[11px] text-[#64748B] truncate">
                        {{ $categoryName }} &middot; {{ $reporterName }}
                    </p>

                    <p class="text-[11.5px] font-medium text-[#334155] truncate pt-0.5">
                        Regu: <span class="{{ $teamDisplay === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#0F172A] font-semibold' }}">{{ $teamDisplay }}</span>
                    </p>
                </div>
            </div>

            <!-- Action Footer -->
            <div class="px-4 pb-4 pt-3 border-t border-[#E2E8F0]/70 flex items-center gap-2" onclick="event.stopPropagation()">
                @if($tabMode === 'ready')
                    <button type="button" onclick="openOperatorModal({{ $c->id }})"
                        class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                        <span>Lihat Detail</span>
                    </button>
                    <button type="button" onclick="openDispatchModal({{ $c->id }})"
                        class="flex-1 h-[34px] px-3 rounded-full bg-[#061B44] hover:bg-[#0F2C63] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <span>Tugaskan</span>
                    </button>
                    <button type="button" onclick="confirmRejectComplaint({{ $c->id }}, '{{ $c->public_code }}')"
                        class="w-[34px] h-[34px] rounded-full bg-[#FEF2F2] hover:bg-[#DC2626] border-0 text-[#DC2626] hover:text-white inline-flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        title="Tolak Laporan" aria-label="Tolak Laporan">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                @elseif($tabMode === 'dispatched')
                    <button type="button" onclick="openOperatorModal({{ $c->id }})"
                        class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                        <span>Lihat Detail</span>
                    </button>
                    <button type="button" onclick="openAssignTeamModal({{ $c->id }}, '{{ $c->public_code }}', '{{ addslashes($c->title) }}', '{{ $dispItem?->team_id ?? '' }}', '{{ addslashes($dispItem?->instruction ?? '') }}')"
                        class="flex-1 h-[34px] px-3 rounded-full bg-[#061B44] hover:bg-[#0F2C63] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                        <span>{{ $dispItem?->team_id ? 'Ubah Regu' : 'Tempatkan' }}</span>
                    </button>
                @else
                    <button type="button" onclick="openOperatorModal({{ $c->id }})"
                        class="flex-1 h-[34px] px-3 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white border-0 font-semibold text-[12px] inline-flex items-center justify-center transition-colors cursor-pointer">
                        <span>Lihat Detail</span>
                    </button>
                @endif
            </div>
        </div>
    @endforeach
</div>
