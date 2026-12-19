{{-- Tabel Daftar Pengaduan Terpadu (1:1 Super Admin Daftar Aduan: KODE | JUDUL & LOKASI | TIPE | KATEGORI | PELAPOR | STATUS | REGU | AKSI) --}}
@php
    $isPetugas = str_starts_with($mode ?? '', 'petugas-');
    $isAdmin = str_starts_with($mode ?? '', 'admin-');
    $detailFn = $detailFn ?? ($isPetugas ? 'openPetugasDetailModal' : ($isAdmin ? 'openAdminDetailModal' : 'openOperatorModal'));
    $isFullAdmin = auth()->user()?->hasFullAdminAccess() ?? false;
    $hasAction = in_array($mode ?? '', [
        'operator-verify',
        'operator-ready',
        'operator-dispatched',
        'petugas-assigned',
        'petugas-tasks',
    ], true) && !($isFullAdmin && in_array($mode ?? '', ['petugas-assigned', 'petugas-tasks'], true));
@endphp
<div id="{{ $wrapId }}" class="overflow-hidden md:overflow-x-auto {{ !empty($hidden) ? 'hidden' : '' }}">
    <table class="block md:table w-full text-left text-xs text-[#334155]">
        <thead class="hidden md:table-header-group text-[#64748B] font-semibold border-b border-[#F1F5F9] text-[11.5px]">
            <tr>
                <th class="py-3 pr-3 pl-2 w-32 whitespace-nowrap">Kode</th>
                <th class="py-3 px-3">Judul &amp; Lokasi</th>
                <th class="py-3 px-3 w-20 whitespace-nowrap">Tipe</th>
                <th class="py-3 px-3 w-36 whitespace-nowrap">Kategori</th>
                <th class="py-3 px-3 w-32 whitespace-nowrap">Pelapor</th>
                <th class="py-3 px-3 w-28 text-center whitespace-nowrap">Status</th>
                <th class="py-3 px-3 w-36 whitespace-nowrap">Regu</th>
                @if($hasAction)
                    <th class="py-3 pl-3 pr-2 text-right whitespace-nowrap">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody class="block md:table-row-group divide-y divide-[#F1F5F9]">
            @forelse($items as $item)
                @php
                    $firstPhoto = $item->photos->first()
                        ? ($item->photos->first()->url ?? asset('storage/' . $item->photos->first()->storage_key))
                        : null;
                    $stVal = strtoupper((string) ($item->status?->value ?? $item->status));
                    $stLabel = match($stVal) {
                        'COMPLETED', 'CLOSED' => 'Selesai',
                        'WAITING_VERIFICATION' => 'Validasi',
                        'IN_PROGRESS' => 'Diproses',
                        'DISPATCHED' => 'Ditugaskan',
                        'VERIFIED', 'SUBMITTED' => 'Terverifikasi',
                        'REFERRED' => 'Diteruskan',
                        'REJECTED' => 'Ditolak',
                        'CANCELLED' => 'Dibatalkan',
                        'REVISION_REQUIRED' => 'Revisi',
                        default => 'Terverifikasi',
                    };
                    $stClass = match($stVal) {
                        'COMPLETED', 'CLOSED' => 'bg-[#047857] text-white',
                        'WAITING_VERIFICATION', 'IN_PROGRESS', 'REVISION_REQUIRED' => 'bg-[#C2410C] text-white',
                        'DISPATCHED' => 'bg-[#1E40AF] text-white',
                        'VERIFIED', 'SUBMITTED' => 'bg-[#A16207] text-white',
                        'REFERRED' => 'bg-[#061B44] text-white',
                        'CANCELLED' => 'bg-[#64748B] text-white',
                        'REJECTED' => 'bg-[#991B1B] text-white',
                        default => 'bg-[#A16207] text-white',
                    };
                    $isMajor = ($item->damage_type ?? 'minor') === 'major';
                    $officerName = $item->latestDisposition?->team?->name
                        ?? $item->latestDisposition?->assignee?->name
                        ?? 'Belum diambil';
                    $cleanAddr = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($item->address ?? 'Kabupaten'));
                    $reporterName = $item->citizen?->name ?? $item->user?->name ?? 'Warga Terdaftar';
                    $searchStr = strtolower(($item->public_code ?? '') . ' ' . ($item->title ?? '') . ' ' . ($item->address ?? '') . ' ' . $reporterName);
                @endphp
                <tr onclick="{{ $detailFn }}({{ $item->id }})" class="{{ $rowClass }} flex flex-row items-center justify-between md:table-row gap-2.5 px-3 py-3 md:p-0 w-full bg-white hover:bg-[#F8FAFC] transition-colors cursor-pointer"
                    data-category="{{ $item->category_id ?? '' }}"
                    data-damage-type="{{ $item->damage_type ?? 'minor' }}"
                    data-search="{{ $searchStr }}"
                    data-status="{{ $stVal }}">
                    <td class="hidden md:table-cell py-3.5 pr-3 pl-2 font-mono font-semibold text-[#334155] text-[11.5px] whitespace-nowrap">
                        <button type="button" onclick="event.stopPropagation(); {{ $detailFn }}({{ $item->id }})" class="hover:text-[#1E4FA8] text-left cursor-pointer transition-colors">
                            #{{ $item->public_code }}
                        </button>
                        <div class="text-[10.5px] text-[#94A3B8] font-sans font-normal mt-0.5">{{ $item->created_at?->diffForHumans() }}</div>
                    </td>
                    <td class="block md:table-cell p-0 md:py-3.5 md:px-3 flex-1 md:w-auto min-w-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative w-[44px] h-[44px] rounded-[10px] overflow-hidden bg-[#F1F5F9] shrink-0" title="Lihat Foto & Detail">
                                @if($firstPhoto)
                                    <img src="{{ $firstPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-[#94A3B8]">
                                        <i data-lucide="image" class="w-4 h-4"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                    <span class="font-mono font-semibold text-[#475569] text-[10.5px]">#{{ $item->public_code }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[9.5px] font-semibold {{ $stClass }}">{{ $stLabel }}</span>
                                </div>
                                <button type="button" onclick="{{ $detailFn }}({{ $item->id }})" class="font-semibold text-[#0F172A] hover:text-[#1E4FA8] text-[13px] truncate block text-left cursor-pointer max-w-full md:max-w-[250px] transition-colors" title="{{ $item->title }}">
                                    {{ $item->title }}
                                </button>
                                <div class="text-[11.5px] text-[#64748B] truncate max-w-full md:max-w-[260px] mt-0.5" title="{{ $cleanAddr }}">
                                    {{ $cleanAddr }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $isMajor ? 'bg-[#EEF3FA] text-[#1E4FA8]' : 'bg-[#F1F5F9] text-[#475569]' }}">
                            {{ $isMajor ? 'Ruas' : 'Titik' }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                        <span class="text-[#334155] text-[12px] font-medium truncate block max-w-[145px]" title="{{ $item->category?->name ?? 'Infrastruktur' }}">
                            {{ $item->category?->name ?? 'Infrastruktur' }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3.5 px-3 whitespace-nowrap">
                        <div class="font-medium text-[#334155] text-[12px] truncate max-w-[130px]" title="{{ $reporterName }}">{{ $reporterName }}</div>
                    </td>
                    <td class="hidden md:table-cell py-3.5 px-3 text-center whitespace-nowrap">
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[10.5px] font-semibold leading-none {{ $stClass }}">
                            {{ $stLabel }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3.5 px-3 text-[12px] whitespace-nowrap">
                        <span class="truncate max-w-[145px] block {{ $officerName === 'Belum diambil' ? 'text-[#94A3B8]' : 'text-[#334155] font-medium' }}" title="{{ $officerName }}">{{ $officerName }}</span>
                    </td>
                    @if($hasAction)
                        <td onclick="event.stopPropagation();" class="block md:table-cell p-0 md:py-3.5 md:pl-3 md:pr-2 text-right whitespace-nowrap shrink-0 md:w-auto cursor-default">
                            <div class="flex md:inline-flex items-center gap-1.5 justify-end flex-nowrap whitespace-nowrap">
                                @if($mode === 'operator-verify')
                                    <button type="button" onclick="openDispatchModal({{ $item->id }})"
                                        class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center gap-1 transition-colors cursor-pointer border-0">
                                        <span>Verifikasi</span>
                                    </button>
                                @elseif($mode === 'operator-ready')
                                    <button type="button" onclick="openDispatchModal({{ $item->id }})"
                                        class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap border-0">
                                        <span>Tugaskan</span>
                                    </button>
                                    <button type="button" onclick="confirmRejectComplaint({{ $item->id }}, '{{ $item->public_code }}')"
                                        title="Tolak Laporan" aria-label="Tolak Laporan"
                                        class="w-[30px] h-[30px] rounded-full bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                @elseif($mode === 'operator-dispatched')
                                    @if(!in_array(($dispatchMode ?? 'HYBRID'), ['CLAIM', 'SELF_CLAIM_ONLY'], true))
                                        @php $dispItem = $item->latestDisposition; @endphp
                                        <button type="button" onclick="openAssignTeamModal({{ $item->id }}, '{{ $item->public_code }}', '{{ addslashes($item->title) }}', '{{ $dispItem?->team_id ?? '' }}', '{{ addslashes($dispItem?->instruction ?? '') }}')"
                                            class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center transition-colors cursor-pointer whitespace-nowrap border-0">
                                            <span>{{ $dispItem?->team_id ? 'Ubah Regu' : 'Tempatkan' }}</span>
                                        </button>
                                    @endif
                                @elseif($mode === 'operator-inprogress')
                                    <button type="button" onclick="openOperatorModal({{ $item->id }})"
                                        class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center transition-colors cursor-pointer border-0">
                                        <span>Pantau</span>
                                    </button>
                                @elseif($mode === 'operator-validation')
                                    <button type="button" onclick="openOperatorModal({{ $item->id }})"
                                        class="h-[30px] px-3.5 rounded-full bg-[#047857] hover:bg-[#065F46] text-white font-semibold text-[11.5px] inline-flex items-center transition-colors cursor-pointer border-0">
                                        <span>Setujui</span>
                                    </button>
                                @elseif($mode === 'petugas-assigned')
                                    <form method="POST" action="{{ route('petugas.complaints.start', $item->id) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center gap-1 transition-colors cursor-pointer border-0">
                                            <i data-lucide="play" class="w-3 h-3"></i>
                                            <span>Mulai</span>
                                        </button>
                                    </form>
                                @elseif($mode === 'petugas-tasks')
                                    <button type="button" onclick="openPetugasFinishModal({{ $item->id }}, '{{ $item->public_code }}', '{{ addslashes($item->title) }}')"
                                        class="h-[30px] px-3.5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[11.5px] inline-flex items-center gap-1 transition-colors cursor-pointer border-0">
                                        <i data-lucide="upload-cloud" class="w-3 h-3"></i>
                                        <span>Selesai</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $hasAction ? 8 : 7 }}" class="py-12 px-4 text-center">
                        <p class="text-sm font-semibold text-[#0F172A]">Belum ada data pengaduan pada tab ini</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
