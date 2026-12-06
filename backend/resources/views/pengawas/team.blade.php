@extends('layouts.app')

@section('title', 'Regu & Anggota - SI-APPIK')
@section('header_title', 'Portal Personil Lapangan')
@section('header_badge', 'Regu & Anggota Lapangan')

@section('content')
@php
    $canManage = $canManage ?? (auth()->user()->isSuperAdmin() || ($team && (int) $team->leader_id === (int) auth()->id()));
@endphp
<div class="pt-6 pb-4 space-y-5">
    @if(isset($allTeams) && $allTeams->count() > 1)
        <div class="flex items-center justify-end">
            <form method="GET" action="{{ route('pengawas.team') }}" class="flex items-center gap-2">
                <select name="team_id" onchange="this.form.submit()"
                    class="egov-select h-[36px] text-xs font-semibold rounded-[8px] border border-[#E6E2D8] bg-white px-3 pr-8 text-[#183654] focus:outline-none focus:border-[#3368A0]">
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
        <div class="rounded-[10px] border border-[#A7F3D0] bg-[#ECFDF5] px-4 py-3 text-[13px] font-medium text-[#047857]">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-[13px] font-medium text-[#DC2626]">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-[10px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-[13px] font-medium text-[#DC2626]">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if(! $team)
        <div class="rounded-[12px] border border-[#E6E2D8] bg-white p-10 text-center text-xs text-[#49637A]">
            Akun Anda belum terdaftar pada regu mana pun. Hubungi Operator PUPR untuk penempatan regu.
        </div>
    @else
        @php
            $memberCount = $members->count();
            $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
            $badgeText = $isIdeal ? 'Ideal (5-10 Personil)' : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
        @endphp

        <!-- Baris Ringkasan Regu & Toggle Tampilan (1:1 FigCraft Blue & Cream V2) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <span class="h-[32px] px-3.5 rounded-full bg-[#EAF2FA] border border-[#C8DFF2] text-[12px] font-bold text-[#3368A0] inline-flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                    <span>1 Regu Aktif</span>
                </span>
                <span class="h-[32px] px-3.5 rounded-full bg-white border border-[#E6E2D8] text-[12px] font-bold text-[#183654] inline-flex items-center gap-1.5">
                    <i data-lucide="hard-hat" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                    <span>{{ $memberCount }} Personil Aktif</span>
                </span>
            </div>

            <div class="h-[36px] inline-flex items-center p-[3px] rounded-[8px] bg-white border border-[#E6E2D8] shrink-0 self-start sm:self-auto" role="group" aria-label="Tata letak regu">
                <button type="button" id="pgTeamsLayoutBtn-list" onclick="setPgTeamsLayout('list')"
                    class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" id="pgTeamsLayoutBtn-grid" onclick="setPgTeamsLayout('grid')"
                    class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]">
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Petak</span>
                </button>
            </div>
        </div>

        <!-- Tampilan Daftar (Table Mode — 1:1 FigCraft Blue & Cream V2) -->
        <div id="pgTeamsTableWrap" class="bg-white rounded-[12px] border border-[#E6E2D8] p-5 sm:px-6 space-y-4">
            <div class="rounded-[10px] border border-[#E6E2D8] overflow-hidden">
                <div class="overflow-x-visible md:overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="hidden md:table-header-group">
                            <tr class="bg-[#F2EFE7] border-b border-[#E6E2D8] text-[10.5px] font-bold text-[#49637A] uppercase tracking-wider">
                                <th class="px-4 py-3 whitespace-nowrap">KODE REGU</th>
                                <th class="px-4 py-3">NAMA REGU &amp; WILAYAH</th>
                                <th class="px-4 py-3">PENGAWAS LAPANGAN</th>
                                <th class="px-4 py-3 whitespace-nowrap">PERSONIL</th>
                                <th class="px-4 py-3 whitespace-nowrap">STATUS</th>
                                <th class="px-4 py-3 text-right whitespace-nowrap">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E2D8] text-xs">
                            <tr class="flex md:table-row items-center justify-between gap-2.5 px-3.5 py-3 md:p-0 hover:bg-[#FAF8F4] transition">
                                <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center h-[24px] px-2.5 rounded-[6px] bg-[#183654] text-white font-mono text-[10.5px] font-bold">
                                        {{ $team->code }}
                                    </span>
                                </td>
                                <td class="block md:table-cell p-0 md:px-4 md:py-3.5 min-w-0 flex-1">
                                    <div class="md:hidden flex items-center gap-1.5 flex-wrap mb-1">
                                        <span class="px-1.5 py-0.5 rounded-[5px] bg-[#183654] text-white font-mono text-[9.5px] font-bold">{{ $team->code }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold {{ $isIdeal ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#FEF3C7] text-[#B45309]' }}">{{ $memberCount }} Personil</span>
                                    </div>
                                    <div class="font-outfit font-bold text-[13.5px] text-[#183654] truncate">{{ $team->name }}</div>
                                    <div class="text-[11.5px] text-[#49637A] flex items-center gap-1 mt-0.5 truncate">
                                        <i data-lucide="map-pin" class="w-3 h-3 text-[#66A3BF] shrink-0"></i>
                                        <span class="truncate">{{ $team->district ?? $team->coverage_area ?? 'Semua Wilayah' }}</span>
                                    </div>
                                </td>
                                <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-[12.5px] text-[#183654]">{{ $team->leader?->name ?? 'Belum Ditunjuk' }}</div>
                                    @if($team->leader?->phone)
                                        <div class="text-[11px] text-[#49637A] font-mono">{{ $team->leader->phone }}</div>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center h-[26px] px-2.5 rounded-full text-[11px] font-bold bg-[#F2EFE7] text-[#183654]">
                                        {{ $memberCount }} Personil
                                    </span>
                                </td>
                                <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center h-[26px] px-2.5 rounded-full text-[11px] font-bold {{ $isIdeal ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                                        {{ $badgeText }}
                                    </span>
                                </td>
                                <td class="block md:table-cell p-0 md:px-4 md:py-3.5 text-right whitespace-nowrap shrink-0">
                                    <button type="button" onclick="setPgTeamsLayout('grid')"
                                        class="h-[32px] px-3 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white text-[11.5px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                        <span>{{ $canManage ? 'Kelola Personil' : 'Lihat Personil' }}</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tampilan Petak (Detail Regu & Tambah Anggota — 1:1 FigCraft Blue & Cream V2) -->
        <div id="pgTeamsGrid" class="hidden">
            <div class="rounded-[12px] p-5 bg-white border border-[#E6E2D8] space-y-3.5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-[42px] h-[42px] rounded-[10px] bg-[#EAF2FA] text-[#3368A0] flex items-center justify-center font-outfit font-bold text-sm shrink-0">
                            <i data-lucide="hard-hat" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-[5px] bg-[#183654] text-white font-mono text-[10px] font-bold">
                                    {{ $team->code }}
                                </span>
                                <h4 class="font-outfit font-bold text-[15px] text-[#183654] leading-tight">
                                    {{ $team->name }}
                                </h4>
                            </div>
                            <p class="text-[11.5px] text-[#49637A] mt-0.5 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#66A3BF] shrink-0"></i>
                                <span>Wilayah: <strong class="text-[#183654] font-semibold">{{ $team->district ?? $team->coverage_area ?? 'Semua Wilayah' }}</strong></span>
                            </p>
                        </div>
                    </div>
                    <span class="h-[24px] px-2.5 rounded-full text-[10.5px] font-bold bg-[#F2EFE7] text-[#183654] inline-flex items-center shrink-0">
                        {{ $memberCount }}/15 Personil
                    </span>
                </div>

                <!-- Card Pengawas Lapangan -->
                <div class="p-3.5 rounded-[10px] bg-[#FAF8F4] border border-[#E6E2D8] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-[8px] bg-[#3368A0] text-white flex items-center justify-center text-xs font-bold shrink-0">
                            <i data-lucide="crown" class="w-4 h-4 text-white"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] text-[#49637A] font-bold uppercase tracking-wider block">Pengawas Lapangan</span>
                            <span class="font-outfit font-bold text-[14px] text-[#183654] block truncate">
                                {{ $team->leader?->name ?? 'Belum Ditunjuk' }}
                            </span>
                            @if($team->leader?->phone)
                                <div class="flex items-center gap-1.5 text-[11px] text-[#49637A] mt-0.5">
                                    <i data-lucide="phone" class="w-3 h-3 text-[#66A3BF]"></i>
                                    <span class="font-mono">{{ $team->leader->phone }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <span class="h-[24px] px-2.5 rounded-[6px] bg-white border border-[#E6E2D8] text-[#2E4A66] text-[10.5px] font-semibold inline-flex items-center shrink-0">
                        Penanggung Jawab
                    </span>
                </div>

                <!-- Daftar Anggota Regu -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between text-[12px] font-bold text-[#183654]">
                        <span class="flex items-center gap-1.5">
                            <i data-lucide="users" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                            <span>Personil Regu</span>
                        </span>
                        <span class="text-[11.5px] font-bold {{ $isIdeal ? 'text-[#047857]' : 'text-[#B45309]' }}">
                            Status: {{ $badgeText }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @forelse($members as $member)
                            @php
                                $isLeader = ((int) $team->leader_id === (int) $member->id);
                            @endphp
                            <div class="p-2.5 rounded-[8px] border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/60 transition flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-7 h-7 rounded-[7px] {{ $isLeader ? 'bg-[#3368A0] text-white font-bold' : 'bg-[#EAF2FA] text-[#3368A0] font-bold' }} flex items-center justify-center font-outfit text-[11px] shrink-0">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[12px] font-bold text-[#183654] truncate">{{ $member->name }}</div>
                                        <div class="text-[10px] text-[#49637A] font-mono truncate">{{ $member->phone ?? $member->email }}</div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    @if($isLeader)
                                        <span class="flex items-center text-[#D97706] mr-0.5" title="Penanggung Jawab">
                                            <i data-lucide="crown" class="w-4 h-4"></i>
                                        </span>
                                    @elseif((auth()->user()->isSuperAdmin() || (int) $team->leader_id === (int) auth()->id()) && (int) $member->id !== (int) auth()->id())
                                        <form method="POST" action="{{ route('pengawas.team.members.remove', $member->id) }}"
                                            onsubmit="return confirm('Keluarkan {{ addslashes($member->name) }} dari regu ini?')">
                                            @csrf
                                            <input type="hidden" name="team_id" value="{{ $team->id }}">
                                            <button type="submit" title="Keluarkan dari Regu" class="p-1 rounded-md text-[#49637A] hover:text-[#DC2626] hover:bg-[#FEF2F2] transition cursor-pointer">
                                                <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-2 text-center py-3 text-xs text-[#49637A] italic bg-[#FAF8F4] rounded-[8px] border border-dashed border-[#E6E2D8]">
                                Belum ada anggota pada regu ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if(auth()->user()->isSuperAdmin() || (int) $team->leader_id === (int) auth()->id())
                <!-- Tambah Anggota Regu -->
                <form method="POST" action="{{ route('pengawas.team.members.add') }}" class="p-2.5 rounded-[10px] bg-[#F2EFE7] flex flex-col sm:flex-row items-center gap-2">
                    @csrf
                    <input type="hidden" name="team_id" value="{{ $team->id }}">
                    <div class="w-full sm:flex-1">
                        <select name="user_id" required class="egov-select w-full h-[34px] text-[11.5px] rounded-[8px] border border-[#E6E2D8] px-3 pr-8 bg-white text-[#183654] focus:outline-none focus:border-[#3368A0]">
                            @if($candidates->isEmpty())
                                <option value="" disabled selected>Semua Personil Lapangan Sudah Masuk Regu</option>
                            @else
                                <option value="" disabled selected>Pilih Personil Lapangan yang Belum Masuk Regu...</option>
                                @foreach($candidates as $candidate)
                                    <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->phone ?? $candidate->email }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <button type="submit" @if($candidates->isEmpty() || $memberCount >= 15) disabled class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#E6E2D8] text-[#49637A] font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 shrink-0 cursor-not-allowed" @else class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 transition shrink-0 cursor-pointer" @endif>
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Anggota</span>
                    </button>
                </form>
                @endif
            </div>
        </div>
    @endif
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
                ? 'px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white'
                : 'px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]';
        }
        if (gridBtn) {
            gridBtn.className = isGrid
                ? 'px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white'
                : 'px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]';
        }
    }
</script>
@endsection
