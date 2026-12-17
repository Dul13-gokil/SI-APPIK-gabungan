@extends('layouts.app')

@section('title', 'Regu & Anggota - SI-APPIK')
@section('header_title', 'Portal Personil Lapangan')
@section('header_badge', 'Regu & Anggota Lapangan')

@section('content')
@php
    $canManage = $canManage ?? (auth()->user()->isSuperAdmin() || ($team && (int) $team->leader_id === (int) auth()->id()));
@endphp
<div class="py-5 space-y-5">
    @if(! $team && isset($allTeams) && $allTeams->count() > 1)
        <div class="flex items-center justify-end">
            <form method="GET" action="{{ route('pengawas.team') }}" class="flex items-center gap-2">
                <select name="team_id" onchange="this.form.submit()"
                    class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-white shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[#0F172A] focus:outline-none cursor-pointer">
                    @foreach($allTeams as $tOpt)
                        <option value="{{ $tOpt->id }}" {{ ($team && (int) $team->id === (int) $tOpt->id) ? 'selected' : '' }}>
                            [{{ $tOpt->code }}] {{ $tOpt->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    @endif

    @if(session('success'))
        <div class="rounded-[14px] bg-[#ECFDF5] shadow-[0_4px_16px_rgba(4,120,87,0.08)] px-4 py-3 text-[13px] font-semibold text-[#047857]">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-[14px] bg-[#FEF2F2] shadow-[0_4px_16px_rgba(220,38,38,0.08)] px-4 py-3 text-[13px] font-semibold text-[#DC2626]">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-[14px] bg-[#FEF2F2] shadow-[0_4px_16px_rgba(220,38,38,0.08)] px-4 py-3 text-[13px] font-semibold text-[#DC2626] space-y-1">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if(! $team)
        <div class="rounded-[16px] bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] p-12 text-center space-y-2">
            <div class="w-12 h-12 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
            <h4 class="font-outfit font-bold text-base text-[#0F172A]">Belum Terdaftar di Regu</h4>
            <p class="text-xs text-[#64748B]">Akun Anda belum terdaftar pada regu mana pun. Hubungi Operator PUPR untuk penempatan regu.</p>
        </div>
    @else
        @php
            $memberCount = $members->count();
            $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
            $badgeText = $isIdeal ? 'Ideal (5-10)' : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
        @endphp

        <!-- Baris Ringkasan Regu & Toggle Tampilan (1:1 Super Admin Regu & Tugas) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="h-[34px] px-4 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[12.5px] font-semibold text-[#0F172A] inline-flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                    <span>1 Regu Aktif</span>
                </span>
                <span class="h-[34px] px-4 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[12.5px] font-semibold text-[#0F172A] inline-flex items-center gap-1.5">
                    <i data-lucide="hard-hat" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                    <span>{{ $memberCount }} Personil Aktif</span>
                </span>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap self-start sm:self-auto">
                @if(isset($allTeams) && $allTeams->count() > 1)
                    <form method="GET" action="{{ route('pengawas.team') }}" class="flex items-center">
                        <select name="team_id" onchange="this.form.submit()"
                            class="egov-select h-[38px] text-[12.5px] font-medium rounded-full border-0 pl-4 bg-white shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[#0F172A] focus:outline-none cursor-pointer">
                            @foreach($allTeams as $tOpt)
                                <option value="{{ $tOpt->id }}" {{ ($team && (int) $team->id === (int) $tOpt->id) ? 'selected' : '' }}>
                                    [{{ $tOpt->code }}] {{ $tOpt->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <div class="h-[38px] inline-flex items-center p-1 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] shrink-0" role="group" aria-label="Tata letak regu">
                    <button type="button" id="pgTeamsLayoutBtn-list" onclick="setPgTeamsLayout('list')"
                        class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        <span>Daftar</span>
                    </button>
                    <button type="button" id="pgTeamsLayoutBtn-grid" onclick="setPgTeamsLayout('grid')"
                        class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                        <span>Petak</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Tampilan Daftar (1:1 Super Admin Regu & Tugas) -->
        <div id="pgTeamsTableWrap" class="bg-white rounded-[16px] border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] overflow-hidden">
            <div class="overflow-x-visible md:overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="hidden md:table-header-group">
                        <tr class="border-b border-[#F1F5F9] text-[11px] font-semibold text-[#64748B] uppercase tracking-wider">
                            <th class="px-5 py-3.5 whitespace-nowrap">Kode Regu</th>
                            <th class="px-5 py-3.5">Nama Regu &amp; Wilayah</th>
                            <th class="px-5 py-3.5">Koordinator Regu</th>
                            <th class="px-5 py-3.5 whitespace-nowrap">Personil</th>
                            <th class="px-5 py-3.5 whitespace-nowrap">Status</th>
                            <th class="px-5 py-3.5 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F9] text-[13px]">
                        <tr class="flex md:table-row items-center justify-between gap-3 px-4 py-3.5 md:p-0 hover:bg-[#F8FAFC] transition-colors">
                            <td class="hidden md:table-cell px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center h-[26px] px-3 rounded-full bg-[#061B44] text-white font-mono text-[11px] font-semibold">
                                    {{ $team->code }}
                                </span>
                            </td>
                            <td class="block md:table-cell p-0 md:px-5 md:py-4 min-w-0 flex-1">
                                <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-1">
                                    <span class="px-2 py-0.5 rounded-full bg-[#061B44] text-white font-mono text-[10px] font-semibold">{{ $team->code }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $isIdeal ? 'bg-[#047857] text-white' : 'bg-[#A16207] text-white' }}">{{ $memberCount }} Personil</span>
                                </div>
                                <div class="font-outfit font-bold text-[14px] text-[#0F172A] truncate">{{ $team->name }}</div>
                                <div class="text-[12px] text-[#64748B] flex items-center gap-1 mt-0.5 truncate">
                                    <i data-lucide="map-pin" class="w-3 h-3 text-[#64748B] shrink-0"></i>
                                    <span class="truncate">{{ $team->district ?? $team->coverage_area ?? 'Kecamatan Terkait' }}</span>
                                </div>
                            </td>
                            <td class="hidden md:table-cell px-5 py-4 whitespace-nowrap">
                                <div class="font-semibold text-[13px] text-[#0F172A]">{{ $team->leader?->name ?? 'Belum Ditunjuk' }}</div>
                                @if($team->leader?->phone)
                                    <div class="text-[11.5px] text-[#64748B] font-mono mt-0.5">{{ $team->leader->phone }}</div>
                                @endif
                            </td>
                            <td class="hidden md:table-cell px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center h-[26px] px-3 rounded-full text-[11.5px] font-semibold bg-[#F1F5F9] text-[#334155]">
                                    {{ $memberCount }} Personil
                                </span>
                            </td>
                            <td class="hidden md:table-cell px-5 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold {{ $isIdeal ? 'bg-[#047857] text-white' : 'bg-[#A16207] text-white' }}">
                                    {{ $badgeText }}
                                </span>
                            </td>
                            <td class="block md:table-cell p-0 md:px-5 md:py-4 text-right whitespace-nowrap shrink-0">
                                <button type="button" onclick="setPgTeamsLayout('grid')"
                                    class="h-[34px] px-4 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white text-[12px] font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer border-0">
                                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                    <span>{{ $canManage ? 'Kelola Personil' : 'Lihat Personil' }}</span>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tampilan Petak (1:1 Super Admin Regu & Tugas) -->
        <div id="pgTeamsGrid" class="hidden">
            <div class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-4">
                <!-- Top Header Regu -->
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#061B44] text-white font-mono text-[10.5px] font-semibold">
                                {{ $team->code }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold {{ $isIdeal ? 'bg-[#047857] text-white' : 'bg-[#A16207] text-white' }}">
                                {{ $badgeText }}
                            </span>
                        </div>
                        <h4 class="font-outfit font-bold text-[16px] text-[#0F172A] leading-snug mt-2">
                            {{ $team->name }}
                        </h4>
                        <p class="text-[12px] text-[#64748B] mt-0.5 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#64748B] shrink-0"></i>
                            <span>Wilayah: <strong class="text-[#334155] font-semibold">{{ $team->district ?? $team->coverage_area ?? 'Kecamatan Terkait' }}</strong></span>
                        </p>
                    </div>
                    <span class="h-[26px] px-3 rounded-full text-[11px] font-semibold bg-[#EEF3FA] text-[#1E4FA8] inline-flex items-center shrink-0">
                        {{ $memberCount }}/15 Personil
                    </span>
                </div>

                <!-- Card Koordinator Regu -->
                <div class="p-3.5 rounded-[12px] bg-[#F8FAFC] border-0 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#1E4FA8] text-white flex items-center justify-center shrink-0">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10.5px] text-[#64748B] font-medium block">Koordinator Regu</span>
                            <span class="font-outfit font-bold text-[14px] text-[#0F172A] block truncate">
                                {{ $team->leader?->name ?? 'Belum Ditunjuk' }}
                            </span>
                            @if($team->leader?->phone)
                                <div class="flex items-center gap-1 text-[11px] text-[#64748B] mt-0.5 font-mono">
                                    <span>{{ $team->leader->phone }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <span class="h-[24px] px-2.5 rounded-full bg-white text-[#334155] text-[10.5px] font-semibold inline-flex items-center shrink-0">
                        Penanggung Jawab
                    </span>
                </div>

                <!-- Daftar Anggota Regu -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between text-[12px] font-semibold text-[#0F172A]">
                        <span>Personil Regu</span>
                        <span class="text-[11.5px] text-[#64748B]">{{ $memberCount }} Terdaftar</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        @forelse($members as $member)
                            @php
                                $isLeader = ((int) $team->leader_id === (int) $member->id);
                            @endphp
                            <div class="p-2.5 px-3 rounded-[10px] border-0 bg-[#F8FAFC] hover:bg-[#EEF3FA]/70 transition-colors flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-7 h-7 rounded-full {{ $isLeader ? 'bg-[#1E4FA8] text-white' : 'bg-[#EEF3FA] text-[#1E4FA8]' }} font-semibold flex items-center justify-center font-outfit text-[11px] shrink-0">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[12.5px] font-semibold text-[#0F172A] truncate">{{ $member->name }}</div>
                                        <div class="text-[10.5px] text-[#64748B] font-mono truncate">{{ $member->phone ?? $member->email }}</div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    @if($isLeader)
                                        <span class="px-2 py-0.5 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[10px] font-semibold" title="Koordinator Regu">
                                            Ketua
                                        </span>
                                    @elseif((auth()->user()->isSuperAdmin() || (int) $team->leader_id === (int) auth()->id()) && (int) $member->id !== (int) auth()->id())
                                        <button type="button"
                                            onclick="openPgRemoveMemberModal('{{ route('pengawas.team.members.remove', $member->id) }}', '{{ $team->id }}', '{{ addslashes($member->name) }}', '{{ addslashes($team->name) }}')"
                                            title="Keluarkan dari Regu"
                                            class="w-7 h-7 rounded-full text-[#64748B] hover:text-[#DC2626] hover:bg-[#FEF2F2] inline-flex items-center justify-center transition cursor-pointer">
                                            <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full text-center py-4 text-xs text-[#64748B] bg-[#F8FAFC] rounded-[10px]">
                                Belum ada personil yang dimasukkan ke regu ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if(auth()->user()->isSuperAdmin() || (int) $team->leader_id === (int) auth()->id())
                <!-- Tambah Anggota Regu -->
                <form method="POST" action="{{ route('pengawas.team.members.add') }}" class="pt-1 flex flex-col sm:flex-row items-center gap-2">
                    @csrf
                    <input type="hidden" name="team_id" value="{{ $team->id }}">
                    <div class="w-full sm:flex-1">
                        <select name="user_id" required class="w-full h-[38px] text-[12px] font-medium rounded-full border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:outline-none">
                            @if($candidates->isEmpty())
                                <option value="" disabled selected>Semua Personil Sudah Masuk Regu</option>
                            @else
                                <option value="" disabled selected>Pilih Personil Lapangan...</option>
                                @foreach($candidates as $candidate)
                                    <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->phone ?? $candidate->email }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <button type="submit" @if($candidates->isEmpty() || $memberCount >= 15) disabled class="w-full sm:w-auto h-[38px] px-4 rounded-full bg-[#E2E8F0] text-[#94A3B8] font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 shrink-0 cursor-not-allowed border-0" @else class="w-full sm:w-auto h-[38px] px-4 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition shrink-0 cursor-pointer border-0" @endif>
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Personil</span>
                    </button>
                </form>
                @endif
            </div>
        </div>
    @endif
</div>

<!-- Modal Konfirmasi Keluarkan Personil (1:1 Modal Super Admin) -->
<div id="pgRemoveMemberModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px]">
    <div class="bg-white rounded-[20px] max-w-md w-full border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Keluarkan Personil dari Regu</h3>
                <p class="text-[12px] text-[#64748B] mt-0.5 truncate">Konfirmasi pelepasan dari formasi regu</p>
            </div>
            <button type="button" onclick="closePgRemoveMemberModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form id="pgRemoveMemberForm" method="POST" action="">
            @csrf
            <input type="hidden" name="team_id" id="pgRemoveTeamId" value="">
            <div class="p-6 space-y-4 bg-white">
                <div class="p-4 rounded-[12px] bg-[#F8FAFC] space-y-1.5">
                    <div class="text-[11px] font-medium text-[#64748B]">Nama Personil</div>
                    <div class="font-outfit font-bold text-[15px] text-[#0F172A]" id="pgRemoveMemberName">-</div>
                    <div class="text-[12px] text-[#475569] pt-2 border-t border-[#E2E8F0]/70">
                        Dikeluarkan dari: <strong class="text-[#0F172A]" id="pgRemoveTeamName">-</strong>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                <button type="button" onclick="closePgRemoveMemberModal()" class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer">Batal</button>
                <button type="submit" class="h-[40px] px-5 rounded-full bg-[#DC2626] hover:bg-[#B91C1C] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer">Keluarkan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function setPgTeamsLayout(mode) {
        const tableWrap = document.getElementById('pgTeamsTableWrap');
        const gridWrap = document.getElementById('pgTeamsGrid');
        const listBtn = document.getElementById('pgTeamsLayoutBtn-list');
        const gridBtn = document.getElementById('pgTeamsLayoutBtn-grid');
        if (!tableWrap || !gridWrap) return;

        const isGrid = mode === 'grid';
        tableWrap.classList.toggle('hidden', isGrid);
        gridWrap.classList.toggle('hidden', !isGrid);
        if (listBtn) {
            listBtn.className = !isGrid
                ? 'h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white'
                : 'h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]';
        }
        if (gridBtn) {
            gridBtn.className = isGrid
                ? 'h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white'
                : 'h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]';
        }
    }

    function openPgRemoveMemberModal(actionUrl, teamId, memberName, teamName) {
        const m = document.getElementById('pgRemoveMemberModal');
        const f = document.getElementById('pgRemoveMemberForm');
        const tid = document.getElementById('pgRemoveTeamId');
        const mn = document.getElementById('pgRemoveMemberName');
        const tn = document.getElementById('pgRemoveTeamName');
        if (f) f.action = actionUrl;
        if (tid) tid.value = teamId;
        if (mn) mn.textContent = memberName;
        if (tn) tn.textContent = teamName;
        if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
    }

    function closePgRemoveMemberModal() {
        const m = document.getElementById('pgRemoveMemberModal');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
    }
</script>
@endsection
