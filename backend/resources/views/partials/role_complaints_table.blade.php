{{-- Tabel Daftar Pengaduan Terpadu (Seragam Admin: KODE | JUDUL & LOKASI | TIPE | KATEGORI | PELAPOR | STATUS | PETUGAS | AKSI) --}}
@php
    $isPetugas = str_starts_with($mode ?? '', 'petugas-');
    $isAdmin = str_starts_with($mode ?? '', 'admin-');
    $detailFn = $detailFn ?? ($isPetugas ? 'openPetugasDetailModal' : ($isAdmin ? 'openAdminDetailModal' : 'openOperatorModal'));
    $isFullAdmin = auth()->user()?->hasFullAdminAccess() ?? false;
    $hasAction = in_array($mode ?? '', ['operator-verify', 'operator-ready', 'operator-dispatched', 'petugas-assigned', 'petugas-tasks'])
        && !($isFullAdmin && in_array($mode ?? '', ['petugas-assigned', 'petugas-tasks'], true));
@endphp
<div id="{{ $wrapId }}" class="rounded-xl border border-[#E2E8F0] overflow-hidden bg-white {{ !empty($hidden) ? 'hidden' : '' }}">
    <table class="block md:table md:table-fixed w-full text-left text-xs text-slate-600">
        <thead class="hidden md:table-header-group bg-[#F8FAFC] text-[#475569] font-bold border-b border-[#E2E8F0] uppercase tracking-wider text-[10.5px]">
            <tr>
                <th class="py-3 pl-3.5 pr-2 w-[136px] whitespace-nowrap">Kode</th>
                <th class="py-3 px-2">Judul &amp; Lokasi</th>
                <th class="py-3 px-1.5 w-[68px] whitespace-nowrap">Tipe</th>
                <th class="py-3 px-1.5 w-[142px] whitespace-nowrap">Kategori</th>
                <th class="py-3 px-1.5 w-[112px] whitespace-nowrap">Pelapor</th>
                <th class="py-3 px-1.5 w-[104px] text-center whitespace-nowrap">Status</th>
                <th class="py-3 px-1.5 w-[104px] whitespace-nowrap">Petugas</th>
                @if($hasAction)
                    <th class="py-3 pl-2 pr-4 w-[148px] text-right whitespace-nowrap">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody class="block md:table-row-group divide-y divide-[#E2E8F0]">
            @forelse($items as $item)
                @php
                    $firstPhoto = $item->photos->first()
                        ? ($item->photos->first()->url ?? asset('storage/' . $item->photos->first()->storage_key))
                        : null;
                    $stVal = $item->status?->value ?? $item->status;
                    $stLabel = match($stVal) {
                        'COMPLETED', 'CLOSED' => 'SELESAI',
                        'WAITING_VERIFICATION' => 'VALIDASI',
                        'IN_PROGRESS' => 'DIKERJAKAN',
                        'DISPATCHED' => 'DITUGASKAN',
                        'VERIFIED' => 'PENUGASAN',
                        'REFERRED' => 'DITERUSKAN',
                        'REJECTED' => 'DITOLAK',
                        'CANCELLED' => 'DIBATALKAN',
                        'REVISION_REQUIRED' => 'PERLU REVISI',
                        default => 'VERIFIKASI',
                    };
                    $stClass = match($stVal) {
                        'COMPLETED', 'CLOSED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'WAITING_VERIFICATION' => 'bg-amber-50 text-amber-700 border-amber-300',
                        'IN_PROGRESS', 'REVISION_REQUIRED' => 'bg-amber-50 text-amber-800 border-amber-300',
                        'DISPATCHED' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                        'CANCELLED' => 'bg-slate-100 text-slate-600 border-slate-200',
                        default => 'bg-red-50 text-red-700 border-red-200',
                    };
                    $officerName = $item->latestDisposition?->team?->name
                        ?? $item->latestDisposition?->assignee?->name
                        ?? 'Belum diambil';
                    $searchStr = strtolower(($item->public_code ?? '') . ' ' . ($item->title ?? '') . ' ' . ($item->address ?? '') . ' ' . ($item->citizen?->name ?? ''));
                @endphp
                <tr onclick="{{ $detailFn }}({{ $item->id }})" class="{{ $rowClass }} flex flex-row items-center justify-between md:table-row gap-2.5 px-3.5 py-3 md:p-0 w-full hover:bg-slate-50/80 transition cursor-pointer"
                    data-category="{{ $item->category_id ?? '' }}"
                    data-damage-type="{{ $item->damage_type ?? 'minor' }}"
                    data-search="{{ $searchStr }}"
                    data-status="{{ $stVal }}">
                    <td class="hidden md:table-cell py-3 pl-3.5 pr-2 align-middle whitespace-nowrap">
                        <button type="button" onclick="event.stopPropagation(); {{ $detailFn }}({{ $item->id }})" class="font-mono font-bold text-[#0F172A] hover:underline cursor-pointer text-[11px]">
                            #{{ $item->public_code }}
                        </button>
                        <span class="block text-[10px] text-[#475569]">{{ $item->created_at?->diffForHumans() }}</span>
                    </td>
                    <td class="block md:table-cell p-0 md:py-3 md:px-2.5 align-middle flex-1 md:w-auto min-w-0">
                        <div class="flex items-center gap-2 min-w-0 group">
                            <div class="w-9 h-9 rounded-lg overflow-hidden border border-[#E2E8F0] bg-slate-100 shrink-0">
                                @if($firstPhoto)
                                    <img src="{{ $firstPhoto }}" alt="Foto Aduan" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400 text-[9px]">-</div>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-0.5">
                                    <span class="font-mono font-bold text-[#0F172A] text-[10px]">#{{ $item->public_code }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold border {{ $stClass }}">{{ $stLabel }}</span>
                                </div>
                                <button type="button" onclick="{{ $detailFn }}({{ $item->id }})" class="font-bold text-[#0F172A] hover:text-[#2563EB] truncate block w-full text-left cursor-pointer" title="{{ $item->title }}">
                                    {{ $item->title }}
                                </button>
                                <span class="text-[11px] text-[#475569] truncate block w-full" title="{{ $item->address }}">
                                    {{ $item->address }}
                                </span>
                            </div>
                        </div>
                    </td>
                    <td class="hidden md:table-cell py-3 px-2 align-middle whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-red-50 text-red-700 border border-red-200">
                            {{ ($item->damage_type ?? 'minor') === 'major' ? 'Berat' : 'Titik' }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3 px-2 align-middle whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold bg-slate-100 text-[#0F172A] border border-[#E2E8F0] truncate block max-w-full" title="{{ $item->category?->name ?? 'Infrastruktur' }}">
                            {{ $item->category?->name ?? 'Infrastruktur' }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3 px-2 align-middle font-semibold text-[#0F172A] whitespace-nowrap">
                        <span class="truncate block max-w-full" title="{{ $item->citizen?->name ?? 'Warga' }}">{{ $item->citizen?->name ?? 'Warga' }}</span>
                    </td>
                    <td class="hidden md:table-cell py-3 px-2 align-middle text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-bold border {{ $stClass }}">
                            {{ $stLabel }}
                        </span>
                    </td>
                    <td class="hidden md:table-cell py-3 px-2 align-middle text-[#475569] whitespace-nowrap">
                        <span class="truncate block max-w-full" title="{{ $officerName }}">{{ $officerName }}</span>
                    </td>
                    @if($hasAction)
                        <td onclick="event.stopPropagation();" class="block md:table-cell p-0 md:py-3 md:pl-2 md:pr-4 align-middle text-right shrink-0 cursor-default">
                            <div class="flex md:inline-flex items-center gap-1.5 justify-end flex-nowrap whitespace-nowrap">
                                @if($mode === 'operator-verify')
                                    <button type="button" onclick="openDispatchModal({{ $item->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-[11px] inline-flex items-center gap-1 transition cursor-pointer">
                                        <i data-lucide="send" class="w-3 h-3"></i>
                                        <span>Verifikasi</span>
                                    </button>
                                @elseif($mode === 'operator-ready')
                                    <button type="button" onclick="openDispatchModal({{ $item->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-[11px] inline-flex items-center gap-1 transition cursor-pointer whitespace-nowrap">
                                        <i data-lucide="send" class="w-3 h-3"></i>
                                        <span>Tugaskan</span>
                                    </button>
                                    <button type="button" onclick="confirmRejectComplaint({{ $item->id }}, '{{ $item->public_code }}')"
                                        title="Tolak Laporan" aria-label="Tolak Laporan"
                                        class="w-7 h-7 rounded-lg bg-white hover:bg-red-50 text-red-600 border border-red-200 inline-flex items-center justify-center transition cursor-pointer shrink-0">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                @elseif($mode === 'operator-dispatched')
                                    @if(($dispatchMode ?? 'HYBRID') === 'SELF_CLAIM_ONLY')
                                        <span class="text-[10px] text-slate-400 italic whitespace-nowrap">Klaim Mandiri</span>
                                    @else
                                        @php $dispItem = $item->latestDisposition; @endphp
                                        <button type="button" onclick="openAssignTeamModal({{ $item->id }}, '{{ $item->public_code }}', '{{ addslashes($item->title) }}', '{{ $dispItem?->team_id ?? '' }}', '{{ addslashes($dispItem?->instruction ?? '') }}')"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-[10.5px] inline-flex items-center gap-1 transition cursor-pointer whitespace-nowrap">
                                            <i data-lucide="user-plus" class="w-3 h-3"></i>
                                            <span>{{ $dispItem?->team_id ? 'Ubah Regu' : 'Tempatkan Regu' }}</span>
                                        </button>
                                    @endif
                                @elseif($mode === 'petugas-assigned')
                                    <form method="POST" action="{{ route('petugas.complaints.start', $item->id) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-[11px] inline-flex items-center gap-1 transition cursor-pointer">
                                            <i data-lucide="play" class="w-3 h-3"></i>
                                            <span>Mulai</span>
                                        </button>
                                    </form>
                                @elseif($mode === 'petugas-tasks')
                                    <button type="button" onclick="openPetugasFinishModal({{ $item->id }}, '{{ $item->public_code }}', '{{ addslashes($item->title) }}')"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-semibold text-[11px] inline-flex items-center gap-1 transition cursor-pointer">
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
                    <td colspan="{{ $hasAction ? 8 : 7 }}" class="py-8 text-center text-[#475569] text-xs">
                        Belum ada data pengaduan pada tab ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
