@extends('layouts.app')

@section('title', 'Pengelolaan Regu Lapangan & Penugasan - Operator PUPR')
@section('header_title', 'Portal Operator PUPR')
@section('header_badge', 'Pengelolaan Regu Lapangan & Penugasan')

@section('content')
@php
    $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';
    $puprDept = $departments->first(fn ($d) => str_contains(strtoupper($d->name), 'PUPR')) ?? $departments->first();
    $maxTeamNum = 0;
    foreach ($teams as $t) {
        if (preg_match('/REGU-(\d+)/', $t->code, $m)) {
            $maxTeamNum = max($maxTeamNum, (int) $m[1]);
        }
    }
    $nextTeamNum = max($maxTeamNum + 1, $teams->count() + 1);
    $autoTeamNumStr = str_pad((string) $nextTeamNum, 2, '0', STR_PAD_LEFT);
    $autoTeamCode = 'REGU-' . $autoTeamNumStr;
@endphp

<div class="pt-6 pb-4 space-y-5">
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

    <!-- Kotak Pengaturan Mode Penugasan Regu Lapangan (1:1 FigCraft Blue & Cream V2) -->
    <div class="rounded-[12px] p-5 sm:px-6 bg-white border border-[#E6E2D8] space-y-4">
        <form method="POST" action="{{ route('operator.settings.dispatch-mode') }}" class="space-y-4">
            @csrf
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="font-outfit font-bold text-[16px] text-[#183654]">
                        Mode Penugasan Regu Lapangan
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-[#EAF2FA] text-[#3368A0] border-[#C8DFF2]">
                        AKTIF: {{ $dispatchMode ?? 'HYBRID' }}
                    </span>
                </div>
                <button type="submit" class="self-start sm:self-auto h-[34px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[12px] inline-flex items-center gap-1.5 transition cursor-pointer shrink-0">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Terapkan Mode</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'HYBRID' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Mode Hybrid &bull; Direkomendasikan</span>
                        <p class="text-[11.5px] text-[#49637A] leading-snug">
                            Operator menugaskan langsung atau klaim mandiri regu.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="HYBRID" {{ $dispatchMode === 'HYBRID' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                </label>

                <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'OPERATOR_ONLY' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Operator Saja &bull; Komando Terpusat</span>
                        <p class="text-[11.5px] text-[#49637A] leading-snug">
                            Wajib ditunjuk manual oleh Operator Dinas PUPR.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="OPERATOR_ONLY" {{ $dispatchMode === 'OPERATOR_ONLY' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                </label>

                <label class="relative flex items-start justify-between gap-3 p-3.5 sm:px-4 rounded-[10px] cursor-pointer transition {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'border-[1.5px] border-[#3368A0] bg-[#EAF2FA]' : 'border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/50' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#183654] block">Klaim Mandiri &bull; Klaim Bebas</span>
                        <p class="text-[11.5px] text-[#49637A] leading-snug">
                            Regu lapangan mengambil tugas siap tangani sendiri.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="SELF_CLAIM_ONLY" {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'checked' : '' }} class="w-4 h-4 mt-0.5 accent-[#3368A0] shrink-0">
                </label>
            </div>
        </form>
    </div>

    <!-- Baris Ringkasan Regu & Aksi (1:1 FigCraft Blue & Cream V2) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <span class="h-[32px] px-3.5 rounded-full bg-[#EAF2FA] border border-[#C8DFF2] text-[12px] font-bold text-[#3368A0] inline-flex items-center gap-1.5">
                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                <span>{{ $teams->count() }} Regu Aktif</span>
            </span>
            <span class="h-[32px] px-3.5 rounded-full bg-white border border-[#E6E2D8] text-[12px] font-bold text-[#183654] inline-flex items-center gap-1.5">
                <i data-lucide="hard-hat" class="w-3.5 h-3.5 text-[#3368A0]"></i>
                <span>{{ $availableOfficers->count() }} Personil Aktif</span>
            </span>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap justify-between sm:justify-end">
            <button type="button" onclick="openOpCreateTeamModal()"
                class="h-[36px] px-4 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[12px] inline-flex items-center justify-center gap-1.5 transition cursor-pointer shrink-0">
                <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                <span>+ Bentuk Regu Baru</span>
            </button>

            <div class="h-[36px] inline-flex items-center p-[3px] rounded-[8px] bg-white border border-[#E6E2D8] shrink-0" role="group" aria-label="Tata letak regu">
                <button type="button" id="opTeamsLayoutBtn-list" onclick="setOpTeamsLayout('list')"
                    class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer bg-[#3368A0] text-white">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" id="opTeamsLayoutBtn-grid" onclick="setOpTeamsLayout('grid')"
                    class="px-3 py-1 rounded-[6px] text-[12px] font-semibold flex items-center gap-1.5 transition cursor-pointer text-[#49637A] hover:text-[#183654]">
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Petak</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Daftar Regu (Table Mode — 1:1 FigCraft Blue & Cream V2) -->
    <div id="opTeamsTableWrap" class="bg-white rounded-[12px] border border-[#E6E2D8] p-5 sm:px-6 space-y-4">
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
                        @forelse($teams as $team)
                            @php
                                $memberCount = $team->members->count();
                                $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                                $badgeText = $isIdeal ? 'Ideal (5-10 Personil)' : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
                            @endphp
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
                                    <button type="button" onclick="setOpTeamsLayout('grid'); document.getElementById('op-team-card-{{ $team->id }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                                        class="h-[32px] px-3 rounded-[6px] bg-[#EAF2FA] hover:bg-[#3368A0] text-[#3368A0] hover:text-white text-[11.5px] font-bold inline-flex items-center gap-1.5 transition cursor-pointer">
                                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                        <span>Kelola Personil</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-[#49637A]">
                                    Belum ada regu lapangan yang dibentuk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="pt-1 flex items-center justify-between text-[12px] text-[#49637A]">
            <span>Menampilkan {{ $teams->count() > 0 ? '1–' . $teams->count() : '0' }} dari {{ $teams->count() }} regu aktif</span>
        </div>
    </div>

    <!-- Petak Regu (Grid Mode — 1:1 FigCraft Blue & Cream V2) -->
    <div id="opTeamsGrid" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
        @forelse($teams as $team)
            @php
                $memberCount = $team->members->count();
                $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                $badgeText = $isIdeal
                    ? 'Ideal (5-10 Personil)'
                    : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
            @endphp
            <div id="op-team-card-{{ $team->id }}" class="rounded-[12px] p-5 bg-white border border-[#E6E2D8] hover:border-[#3368A0] transition space-y-3.5 flex flex-col justify-between">
                <div class="space-y-3.5">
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
                            {{ $memberCount }} Personil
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
                            @forelse($team->members as $member)
                                @php
                                    $isLeader = ($member->role === 'LEADER' || $member->role_in_team === 'LEADER');
                                @endphp
                                <div class="p-2.5 rounded-[8px] border border-[#E6E2D8] bg-[#FAF8F4] hover:border-[#3368A0]/60 transition flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-[7px] {{ $isLeader ? 'bg-[#3368A0] text-white font-bold' : 'bg-[#EAF2FA] text-[#3368A0] font-bold' }} flex items-center justify-center font-outfit text-[11px] shrink-0">
                                            {{ strtoupper(substr($member->user?->name ?? 'P', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[12px] font-bold text-[#183654] truncate">
                                                {{ $member->user?->name ?? 'Petugas' }}
                                            </div>
                                            <div class="text-[10px] text-[#49637A] font-mono truncate">
                                                {{ $member->user?->phone ?? '-' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        @if($isLeader)
                                            <span class="flex items-center text-[#D97706] mr-0.5" title="Pengawas Lapangan">
                                                <i data-lucide="crown" class="w-4 h-4"></i>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('operator.teams.leader', [$team->id, $member->user_id]) }}" class="inline">
                                                @csrf
                                                <button type="submit" title="Jadikan Pengawas Lapangan" class="p-1 rounded-md text-[#49637A] hover:text-[#183654] hover:bg-[#EAF2FA] transition cursor-pointer">
                                                    <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('operator.teams.members.remove', [$team->id, $member->user_id]) }}"
                                                onsubmit="return confirm('Keluarkan {{ addslashes($member->user?->name ?? 'Petugas') }} dari regu ini?')" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" title="Keluarkan dari Regu" class="p-1 rounded-md text-[#49637A] hover:text-[#DC2626] hover:bg-[#FEF2F2] transition cursor-pointer">
                                                    <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-2 text-center py-3 text-xs text-[#49637A] italic bg-[#FAF8F4] rounded-[8px] border border-dashed border-[#E6E2D8]">
                                    Belum ada personil yang dimasukkan ke regu ini.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Form Tambah Personil ke Regu Ini -->
                    <form method="POST" action="{{ route('operator.teams.members.add', $team->id) }}" class="p-2.5 rounded-[10px] bg-[#F2EFE7] flex flex-col sm:flex-row items-center gap-2">
                        @csrf
                        <div class="w-full sm:flex-1">
                            <select name="user_id" required class="egov-select w-full h-[34px] text-[11.5px] rounded-[8px] border border-[#E6E2D8] px-3 pr-8 bg-white text-[#183654] focus:outline-none focus:border-[#3368A0]">
                                @if($unassignedOfficers->isEmpty())
                                    <option value="" disabled selected>Semua Personil Lapangan Sudah Masuk Regu</option>
                                @else
                                    <option value="" disabled selected>Pilih Personil Lapangan (Belum Ada Regu)...</option>
                                    @foreach($unassignedOfficers as $officer)
                                        <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? 'Tanpa No. HP' }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <input type="hidden" name="role" value="MEMBER">
                        <button type="submit" @if($unassignedOfficers->isEmpty()) disabled class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#E6E2D8] text-[#49637A] font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 shrink-0 cursor-not-allowed" @else class="w-full sm:w-auto h-[34px] px-3.5 rounded-[8px] bg-[#3368A0] hover:bg-[#183654] text-white font-bold text-[11.5px] inline-flex items-center justify-center gap-1.5 transition shrink-0 cursor-pointer" @endif>
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Personil</span>
                        </button>
                    </form>
                </div>

                <!-- Footer Kartu Regu (Edit & Hapus) -->
                <div class="pt-3 border-t border-[#E6E2D8] flex items-center justify-end gap-2">
                    <button type="button"
                        onclick="openOpEditTeamModal({
                            id: {{ $team->id }},
                            name: '{{ addslashes($team->name) }}',
                            code: '{{ $team->code }}',
                            coverage_area: '{{ addslashes($team->district ?? $team->coverage_area ?? '') }}',
                            leader_id: '{{ $team->leader_id ?? '' }}'
                        })"
                        class="h-[32px] px-3.5 rounded-[6px] bg-white border border-[#E6E2D8] hover:border-[#3368A0] text-[#183654] font-semibold text-[11.5px] transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        <span>Edit Regu</span>
                    </button>
                    <form method="POST" action="{{ route('operator.teams.delete', $team->id) }}"
                        onsubmit="return confirm('Hapus regu {{ addslashes($team->name) }}?')" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="h-[32px] px-3.5 rounded-[6px] bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white font-semibold text-[11.5px] transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-[12px] p-12 text-center bg-white border border-dashed border-[#E6E2D8] space-y-2">
                <i data-lucide="users" class="w-10 h-10 text-[#66A3BF] mx-auto"></i>
                <h4 class="font-outfit font-bold text-base text-[#183654]">Belum Ada Regu Lapangan</h4>
                <p class="text-xs text-[#49637A]">Klik tombol "+ Bentuk Regu Baru" di atas untuk membuat regu pertama.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- Modal Bentuk Regu Baru (Desain & Workflow Seragam dengan Super Admin) -->
<div id="opCreateTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65 transition-opacity duration-200">
    <div id="opCreateTeamCard" class="bg-white rounded-[24px] max-w-lg w-full shadow-[0_20px_50px_rgba(15,23,42,0.22)] border border-[#E2E8F0] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between bg-white">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] border border-[#BFDBFE] flex items-center justify-center shrink-0">
                    <i data-lucide="users-2" class="w-4 h-4"></i>
                </div>
                <h3 class="font-outfit font-bold text-base text-[#0F172A]">
                    Bentuk Regu Lapangan Baru
                </h3>
            </div>
            <button type="button" onclick="closeOpCreateTeamModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] hover:bg-slate-100 text-[#475569] hover:text-[#0F172A] border border-[#E2E8F0] flex items-center justify-center transition cursor-pointer shrink-0">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="p-6">
            <form method="POST" action="{{ route('operator.teams.store') }}" onsubmit="const inp = document.getElementById('opCreateTeamNameInput'); const cov = document.getElementById('opCreateTeamCoverageSelect'); if (inp && cov) { const formatted = formatOpAutoTeamName(inp.value, '{{ $autoTeamNumStr }}', cov.value); if (formatted) inp.value = formatted; }" class="space-y-4">
                @csrf
                <div class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Nama / Jenis Regu Lapangan <span class="text-red-500">*</span></label>
                        <input type="text" id="opCreateTeamNameInput" name="name" required placeholder="Cukup ketik jenis regu, misal: Combat"
                            oninput="updateOpCreateTeamPreview('{{ $autoTeamNumStr }}')"
                            class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                        <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-[#64748B]">
                            <span>Hasil otomatis:</span>
                            <span id="opCreateTeamNamePreview" class="font-bold text-[#2563EB] bg-[#EFF6FF] border border-[#BFDBFE] px-2 py-0.5 rounded-md">Regu Combat {{ $autoTeamNumStr }} - Semua Wilayah</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Kode Regu (Otomatis) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <input type="text" name="code" value="{{ $autoTeamCode }}" readonly required tabindex="-1"
                                    class="w-full text-xs font-mono font-bold pl-3 pr-9 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#2563EB] cursor-not-allowed select-none">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#334155] mb-1">Dinas Teknis Terkait</label>
                            <div class="relative">
                                <input type="text" value="{{ $puprDept?->name ?? 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)' }}" readonly tabindex="-1"
                                    class="w-full text-xs font-semibold pl-3 pr-9 py-2.5 rounded-xl border border-[#E2E8F0] bg-slate-100 text-[#475569] cursor-not-allowed select-none truncate">
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                </div>
                                <input type="hidden" name="department_id" value="{{ $puprDept?->id ?? 1 }}">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Wilayah Cakupan Kerja / Kecamatan</label>
                        <select id="opCreateTeamCoverageSelect" name="coverage_area" onchange="updateOpCreateTeamPreview('{{ $autoTeamNumStr }}')"
                            class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                            <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                            @foreach($districts as $d)
                                <option value="{{ $d }}">{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#334155] mb-1">Pengawas Lapangan</label>
                        <select name="leader_id" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition">
                            <option value="">Tentukan Nanti / Belum Ada</option>
                            @foreach($unassignedOfficers as $officer)
                                <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeOpCreateTeamModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] hover:bg-slate-200 text-[#334155] font-bold text-xs transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Bentuk Regu Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Regu -->
<div id="opEditTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-slate-900/65">
    <div class="bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
            <h3 class="font-outfit font-bold text-base text-[#0F172A]">Edit Regu</h3>
            <button type="button" onclick="closeOpEditTeamModal()" class="w-9 h-9 rounded-[10px] bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-center text-[#475569]">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="p-6">
            <form id="opEditTeamForm" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-[#334155] mb-1">Nama Regu *</label>
                    <input type="text" id="opEditTeamName" name="name" required
                        class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#334155] mb-1">Wilayah Cakupan Kerja / Kecamatan</label>
                    <select id="opEditTeamCoverage" name="coverage_area" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]">
                        <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                        @foreach($districts as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#334155] mb-1">Pengawas Lapangan</label>
                    <select id="opEditTeamLeaderId" name="leader_id" class="w-full text-xs font-medium px-3 py-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]">
                        <option value="">Belum Ditunjuk / Kosongkan</option>
                        @foreach($availableOfficers as $officer)
                            <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#E2E8F0]">
                    <button type="button" onclick="closeOpEditTeamModal()" class="px-5 py-2.5 rounded-xl bg-[#F1F5F9] text-[#334155] font-bold text-xs">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white font-bold text-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function setOpTeamsLayout(mode) {
        const tableWrap = document.getElementById('opTeamsTableWrap');
        const gridWrap = document.getElementById('opTeamsGrid');
        const listBtn = document.getElementById('opTeamsLayoutBtn-list');
        const gridBtn = document.getElementById('opTeamsLayoutBtn-grid');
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

    function formatOpAutoTeamName(rawInput, numStr, coverageArea) {
        const clean = (rawInput || '').trim();
        if (!clean) return '';
        const loc = (coverageArea || 'Semua Wilayah').replace(/^Kecamatan\s+/i, '').trim();
        if (/^Regu\s+.+\s+\d{2}\s*-\s*.+$/i.test(clean)) {
            return clean.replace(/\s*-\s*.+$/, ' - ' + loc);
        }
        const stripped = clean.replace(/^Regu\s+/i, '').replace(/\s+\d{2}$/, '').trim();
        const titled = stripped.replace(/\b\w/g, c => c.toUpperCase());
        return `Regu ${titled} ${numStr} - ${loc}`;
    }

    function updateOpCreateTeamPreview(numStr) {
        const inp = document.getElementById('opCreateTeamNameInput');
        const cov = document.getElementById('opCreateTeamCoverageSelect');
        const preview = document.getElementById('opCreateTeamNamePreview');
        if (!preview || !cov) return;
        const val = inp && inp.value.trim() ? inp.value.trim() : 'Combat';
        preview.textContent = formatOpAutoTeamName(val, numStr, cov.value);
    }

    function openOpCreateTeamModal() {
        const modal = document.getElementById('opCreateTeamModal');
        const card = document.getElementById('opCreateTeamCard');
        if (modal && card) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            requestAnimationFrame(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            });
            if (window.lucide) lucide.createIcons({ root: modal });
        }
    }

    function closeOpCreateTeamModal() {
        const modal = document.getElementById('opCreateTeamModal');
        const card = document.getElementById('opCreateTeamCard');
        if (modal && card) {
            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 180);
        }
    }
    function openOpEditTeamModal(team) {
        const form = document.getElementById('opEditTeamForm');
        form.action = '{{ url("/operator/regu") }}/' + team.id;
        document.getElementById('opEditTeamName').value = team.name || '';
        document.getElementById('opEditTeamCoverage').value = team.coverage_area || 'Semua Wilayah';
        document.getElementById('opEditTeamLeaderId').value = team.leader_id || '';
        const m = document.getElementById('opEditTeamModal');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }
    function closeOpEditTeamModal() {
        const m = document.getElementById('opEditTeamModal');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }
</script>
@endsection
