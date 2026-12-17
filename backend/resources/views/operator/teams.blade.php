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

<div class="py-5 space-y-5">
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

    <!-- 1. PENGATURAN MODE PENUGASAN SISTEM (1:1 Super Admin) -->
    <div class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-4">
        <form method="POST" action="{{ route('operator.settings.dispatch-mode') }}" class="space-y-4">
            @csrf
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="font-outfit font-bold text-[16px] text-[#0F172A]">
                        Mode Penugasan Regu Lapangan
                    </h3>
                    <span class="px-3 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF3FA] text-[#1E4FA8]">
                        Aktif: {{ $dispatchMode ?? 'HYBRID' }}
                    </span>
                </div>
                <button type="submit" class="self-start sm:self-auto h-[38px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[12.5px] inline-flex items-center gap-1.5 transition cursor-pointer shrink-0 border-0">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Terapkan Mode</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <label class="op-dispatch-mode-card relative flex items-start justify-between gap-3 p-4 rounded-[14px] border-0 cursor-pointer transition-colors {{ $dispatchMode === 'HYBRID' ? 'bg-[#EEF3FA]' : 'bg-[#F8FAFC] hover:bg-[#F1F5F9]' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#0F172A] block">Mode Hybrid &bull; Rekomendasi</span>
                        <p class="text-[12px] text-[#475569] leading-relaxed">
                            Operator menugaskan langsung atau regu melakukan klaim mandiri.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="HYBRID" {{ $dispatchMode === 'HYBRID' ? 'checked' : '' }} onchange="syncOpDispatchModeCards()" class="sr-only peer">
                    <span class="w-4 h-4 mt-0.5 rounded-full border-2 border-[#CBD5E1] bg-white peer-checked:border-[#1E4FA8] peer-checked:bg-[#1E4FA8] flex items-center justify-center shrink-0 transition" aria-hidden="true">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                    </span>
                </label>

                <label class="op-dispatch-mode-card relative flex items-start justify-between gap-3 p-4 rounded-[14px] border-0 cursor-pointer transition-colors {{ $dispatchMode === 'OPERATOR_ONLY' ? 'bg-[#EEF3FA]' : 'bg-[#F8FAFC] hover:bg-[#F1F5F9]' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#0F172A] block">Operator Saja &bull; Terpusat</span>
                        <p class="text-[12px] text-[#475569] leading-relaxed">
                            Setiap laporan wajib ditunjuk manual oleh Operator Dinas PUPR.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="OPERATOR_ONLY" {{ $dispatchMode === 'OPERATOR_ONLY' ? 'checked' : '' }} onchange="syncOpDispatchModeCards()" class="sr-only peer">
                    <span class="w-4 h-4 mt-0.5 rounded-full border-2 border-[#CBD5E1] bg-white peer-checked:border-[#1E4FA8] peer-checked:bg-[#1E4FA8] flex items-center justify-center shrink-0 transition" aria-hidden="true">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                    </span>
                </label>

                <label class="op-dispatch-mode-card relative flex items-start justify-between gap-3 p-4 rounded-[14px] border-0 cursor-pointer transition-colors {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'bg-[#EEF3FA]' : 'bg-[#F8FAFC] hover:bg-[#F1F5F9]' }}">
                    <div class="space-y-1 min-w-0">
                        <span class="font-outfit font-bold text-[13.5px] text-[#0F172A] block">Klaim Mandiri &bull; Terbuka</span>
                        <p class="text-[12px] text-[#475569] leading-relaxed">
                            Regu lapangan mengambil tugas siap tangani secara mandiri.
                        </p>
                    </div>
                    <input type="radio" name="dispatch_mode" value="SELF_CLAIM_ONLY" {{ $dispatchMode === 'SELF_CLAIM_ONLY' ? 'checked' : '' }} onchange="syncOpDispatchModeCards()" class="sr-only peer">
                    <span class="w-4 h-4 mt-0.5 rounded-full border-2 border-[#CBD5E1] bg-white peer-checked:border-[#1E4FA8] peer-checked:bg-[#1E4FA8] flex items-center justify-center shrink-0 transition" aria-hidden="true">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                    </span>
                </label>
            </div>
        </form>
    </div>

    <!-- 2. BARIS RINGKASAN REGU & AKSI (1:1 Super Admin) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <span class="h-[34px] px-4 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[12.5px] font-semibold text-[#0F172A] inline-flex items-center gap-1.5">
                <i data-lucide="users" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                <span>{{ $teams->count() }} Regu Aktif</span>
            </span>
            <span class="h-[34px] px-4 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] text-[12.5px] font-semibold text-[#0F172A] inline-flex items-center gap-1.5">
                <i data-lucide="hard-hat" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                <span>{{ $availableOfficers->count() }} Personil Aktif</span>
            </span>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap justify-between sm:justify-end">
            <button type="button" onclick="openOpCreateTeamModal()"
                class="h-[38px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[12.5px] inline-flex items-center justify-center gap-1.5 transition cursor-pointer shrink-0 border-0">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Bentuk Regu Baru</span>
            </button>

            <div class="h-[38px] inline-flex items-center p-1 rounded-full bg-white border-0 shadow-[0_4px_14px_rgba(15,23,42,0.05)] shrink-0" role="group" aria-label="Tata letak regu">
                <button type="button" id="opTeamsLayoutBtn-list" onclick="setOpTeamsLayout('list')"
                    class="h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" id="opTeamsLayoutBtn-grid" onclick="setOpTeamsLayout('grid')"
                    class="h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]">
                    <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i>
                    <span>Petak</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 3. TATA LETAK DAFTAR (1:1 Super Admin) -->
    <div id="opTeamsTableWrap" class="bg-white rounded-[16px] border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] overflow-hidden">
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
                    @forelse($teams as $team)
                        @php
                            $memberCount = $team->members->count();
                            $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                            $badgeText = $isIdeal ? 'Ideal (5-10)' : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
                        @endphp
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
                                <button type="button" onclick="setOpTeamsLayout('grid'); document.getElementById('op-team-card-{{ $team->id }}')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                                    class="h-[34px] px-4 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white text-[12px] font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer border-0">
                                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                    <span>Kelola Personil</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-[13px] text-[#64748B]">
                                Belum ada regu lapangan yang dibentuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. TATA LETAK PETAK (1:1 Super Admin) -->
    <div id="opTeamsGrid" class="hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
        @forelse($teams as $team)
            @php
                $memberCount = $team->members->count();
                $isIdeal = ($memberCount >= 5 && $memberCount <= 10);
                $badgeText = $isIdeal
                    ? 'Ideal (5-10)'
                    : ($memberCount < 5 ? 'Di bawah 5 Personil' : 'Regu Besar');
            @endphp
            <div id="op-team-card-{{ $team->id }}" class="rounded-[16px] p-5 sm:p-6 bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-4 flex flex-col justify-between">
                <div class="space-y-4">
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
                            {{ $memberCount }} Personil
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

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @forelse($team->members as $member)
                                @php
                                    $isLeader = ($member->role === 'LEADER' || $member->role_in_team === 'LEADER');
                                @endphp
                                <div class="p-2.5 px-3 rounded-[10px] border-0 bg-[#F8FAFC] hover:bg-[#EEF3FA]/70 transition-colors flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-full {{ $isLeader ? 'bg-[#1E4FA8] text-white' : 'bg-[#EEF3FA] text-[#1E4FA8]' }} font-semibold flex items-center justify-center font-outfit text-[11px] shrink-0">
                                            {{ strtoupper(substr($member->user?->name ?? 'P', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[12.5px] font-semibold text-[#0F172A] truncate">
                                                {{ $member->user?->name ?? 'Personil' }}
                                            </div>
                                            <div class="text-[10.5px] text-[#64748B] font-mono truncate">
                                                {{ $member->user?->phone ?? '-' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        @if($isLeader)
                                            <span class="px-2 py-0.5 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[10px] font-semibold" title="Koordinator Regu">
                                                Ketua
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('operator.teams.leader', [$team->id, $member->user_id]) }}" class="inline">
                                                @csrf
                                                <button type="submit" title="Jadikan Koordinator Regu" class="w-7 h-7 rounded-full text-[#64748B] hover:text-[#1E4FA8] hover:bg-white inline-flex items-center justify-center transition cursor-pointer">
                                                    <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                onclick="openOpConfirmModal('Keluarkan Personil', 'Keluarkan {{ addslashes($member->user?->name ?? 'Personil') }} dari regu {{ addslashes($team->name) }}?', '{{ route('operator.teams.members.remove', [$team->id, $member->user_id]) }}', 'DELETE', 'Keluarkan')"
                                                title="Keluarkan dari Regu"
                                                class="w-7 h-7 rounded-full text-[#64748B] hover:text-[#DC2626] hover:bg-[#FEF2F2] inline-flex items-center justify-center transition cursor-pointer">
                                                <i data-lucide="user-minus" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-2 text-center py-4 text-xs text-[#64748B] bg-[#F8FAFC] rounded-[10px]">
                                    Belum ada personil yang dimasukkan ke regu ini.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Form Tambah Personil ke Regu Ini -->
                    <form method="POST" action="{{ route('operator.teams.members.add', $team->id) }}" class="pt-1 flex flex-col sm:flex-row items-center gap-2">
                        @csrf
                        <div class="w-full sm:flex-1">
                            <select name="user_id" required class="w-full h-[38px] text-[12px] font-medium rounded-full border-0 px-3.5 bg-[#F1F5F9] text-[#0F172A] focus:outline-none">
                                @if($unassignedOfficers->isEmpty())
                                    <option value="" disabled selected>Semua Personil Sudah Masuk Regu</option>
                                @else
                                    <option value="" disabled selected>Pilih Personil Lapangan...</option>
                                    @foreach($unassignedOfficers as $officer)
                                        <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? 'Tanpa No. HP' }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <input type="hidden" name="role" value="MEMBER">
                        <button type="submit" @if($unassignedOfficers->isEmpty()) disabled class="w-full sm:w-auto h-[38px] px-4 rounded-full bg-[#E2E8F0] text-[#94A3B8] font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 shrink-0 cursor-not-allowed border-0" @else class="w-full sm:w-auto h-[38px] px-4 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] text-white font-semibold text-[12px] inline-flex items-center justify-center gap-1.5 transition shrink-0 cursor-pointer border-0" @endif>
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Personil</span>
                        </button>
                    </form>
                </div>

                <!-- Footer Kartu Regu (Edit & Hapus) -->
                <div class="pt-3.5 border-t border-[#F1F5F9] flex items-center justify-end gap-2">
                    <button type="button"
                        onclick="openOpEditTeamModal({
                            id: {{ $team->id }},
                            name: '{{ addslashes($team->name) }}',
                            code: '{{ $team->code }}',
                            coverage_area: '{{ addslashes($team->district ?? $team->coverage_area ?? '') }}',
                            leader_id: '{{ $team->leader_id ?? '' }}'
                        })"
                        class="h-[34px] px-4 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white border-0 font-semibold text-[12px] transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        <span>Edit Regu</span>
                    </button>
                    <button type="button"
                        onclick="openOpConfirmModal('Hapus Regu Lapangan', 'Apakah Anda yakin ingin menghapus regu {{ addslashes($team->name) }}? Semua personil akan dilepaskan dari regu ini.', '{{ route('operator.teams.delete', $team->id) }}', 'DELETE', 'Hapus Regu')"
                        class="h-[34px] px-4 rounded-full bg-[#FEF2F2] hover:bg-[#DC2626] text-[#DC2626] hover:text-white border-0 font-semibold text-[12px] transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-[16px] p-12 text-center bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-3">
                <div class="w-12 h-12 rounded-full bg-[#EEF3FA] text-[#1E4FA8] flex items-center justify-center mx-auto">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <h4 class="font-outfit font-bold text-base text-[#0F172A]">Belum Ada Regu Lapangan</h4>
                <p class="text-xs text-[#64748B]">Klik tombol "Bentuk Regu Baru" di atas untuk membuat regu pertama.</p>
            </div>
        @endforelse
    </div>
</div>

<!-- Modal Bentuk Regu Baru (1:1 Super Admin) -->
<div id="opCreateTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px] transition-opacity duration-200">
    <div id="opCreateTeamCard" class="bg-white rounded-[20px] max-w-lg w-full border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden transform scale-95 opacity-0 transition-all duration-200">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Bentuk Regu Lapangan Baru</h3>
                <p class="text-[12px] text-[#64748B] mt-0.5 truncate">Tambahkan tim operasional lapangan Dinas PUPR</p>
            </div>
            <button type="button" onclick="closeOpCreateTeamModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('operator.teams.store') }}" onsubmit="const inp = document.getElementById('opCreateTeamNameInput'); const cov = document.getElementById('opCreateTeamCoverageSelect'); if (inp && cov) { const formatted = formatOpAutoTeamName(inp.value, '{{ $autoTeamNumStr }}', cov.value); if (formatted) inp.value = formatted; }">
            @csrf
            <div class="p-6 space-y-4 bg-white">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Nama / Jenis Regu Lapangan <span class="text-[#DC2626]">*</span></label>
                    <input type="text" id="opCreateTeamNameInput" name="name" required placeholder="Cukup ketik jenis regu, misal: Combat"
                        oninput="updateOpCreateTeamPreview('{{ $autoTeamNumStr }}')"
                        class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                    <div class="flex items-center gap-1.5 text-[11.5px] text-[#64748B] flex-wrap pt-0.5">
                        <span>Hasil otomatis:</span>
                        <span id="opCreateTeamNamePreview" class="font-semibold text-[#1E4FA8] bg-[#EEF3FA] px-2.5 py-0.5 rounded-full">Regu Combat {{ $autoTeamNumStr }} - Semua Wilayah</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Kode Regu (Otomatis)</label>
                        <div class="relative">
                            <input type="text" name="code" value="{{ $autoTeamCode }}" readonly required tabindex="-1"
                                class="w-full h-[42px] text-[13px] font-mono font-bold pl-3.5 pr-9 rounded-[10px] border border-[#E2E8F0] bg-[#F1F5F9] text-[#0F172A] cursor-not-allowed select-none">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-semibold text-[#0F172A]">Dinas Teknis</label>
                        <div class="relative">
                            <input type="text" value="{{ $puprDept?->name ?? 'Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)' }}" readonly tabindex="-1"
                                class="w-full h-[42px] text-[12.5px] font-medium pl-3.5 pr-9 rounded-[10px] border border-[#E2E8F0] bg-[#F1F5F9] text-[#475569] cursor-not-allowed select-none truncate">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#64748B]">
                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                            </div>
                            <input type="hidden" name="department_id" value="{{ $puprDept?->id ?? 1 }}">
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Wilayah Cakupan Kerja / Kecamatan</label>
                    <select id="opCreateTeamCoverageSelect" name="coverage_area" onchange="updateOpCreateTeamPreview('{{ $autoTeamNumStr }}')"
                        class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                        <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                        @foreach($districts as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Koordinator Regu</label>
                    <select name="leader_id" class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                        <option value="">Tentukan Nanti / Belum Ada</option>
                        @foreach($unassignedOfficers as $officer)
                            <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeOpCreateTeamModal()"
                    class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                    Batal
                </button>
                <button type="submit"
                    class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors inline-flex items-center justify-center cursor-pointer">
                    <span>Bentuk Regu</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Regu (1:1 Super Admin) -->
<div id="opEditTeamModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px]">
    <div class="bg-white rounded-[20px] max-w-lg w-full border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Edit Regu Lapangan</h3>
                <p class="text-[12px] text-[#64748B] mt-0.5 truncate">Perbarui nama, wilayah cakupan, atau koordinator regu</p>
            </div>
            <button type="button" onclick="closeOpEditTeamModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form id="opEditTeamForm" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="p-6 space-y-4 bg-white">
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Nama Regu Lapangan <span class="text-[#DC2626]">*</span></label>
                    <input type="text" id="opEditTeamName" name="name" required
                        class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] focus:outline-none text-[#0F172A] transition-colors">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Wilayah Cakupan Kerja / Kecamatan</label>
                    <select id="opEditTeamCoverage" name="coverage_area" class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] text-[#0F172A] focus:outline-none transition-colors">
                        <option value="Semua Wilayah">Semua Wilayah (Kabupaten)</option>
                        @foreach($districts as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold text-[#0F172A]">Koordinator Regu</label>
                    <select id="opEditTeamLeaderId" name="leader_id" class="w-full h-[42px] text-[13px] font-medium px-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#1E4FA8] text-[#0F172A] focus:outline-none transition-colors">
                        <option value="">Belum Ditunjuk / Kosongkan</option>
                        @foreach($availableOfficers as $officer)
                            <option value="{{ $officer->id }}">{{ $officer->name }} ({{ $officer->phone ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeOpEditTeamModal()" class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">Batal</button>
                <button type="submit" class="h-[40px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#163E8A] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center justify-center">
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Aksi Hapus / Keluarkan Personil (1:1 Super Admin) -->
<div id="opConfirmActionModal" class="fixed inset-0 z-[99999] hidden items-center justify-center p-4 bg-[#061B44]/60 backdrop-blur-[2px]">
    <div class="bg-white rounded-[20px] max-w-md w-full border-0 shadow-[0_28px_70px_rgba(6,27,68,0.28)] overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#F1F5F9] flex items-start justify-between gap-3 bg-white">
            <h3 id="opConfirmActionTitle" class="font-outfit font-bold text-[17px] text-[#0F172A] truncate">Konfirmasi Tindakan</h3>
            <button type="button" onclick="closeOpConfirmModal()" aria-label="Tutup"
                class="w-8 h-8 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white border-0 inline-flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form id="opConfirmActionForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="opConfirmActionMethod" value="DELETE">
            <div class="p-6 bg-white">
                <p id="opConfirmActionBody" class="text-[13px] text-[#475569] leading-relaxed">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
            </div>
            <div class="px-6 py-4 bg-white border-t border-[#F1F5F9] flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeOpConfirmModal()" class="h-[40px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer">Batal</button>
                <button type="submit" id="opConfirmActionBtn" class="h-[40px] px-5 rounded-full bg-[#DC2626] hover:bg-[#B91C1C] border-0 text-white font-semibold text-[12.5px] transition-colors cursor-pointer">Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function syncOpDispatchModeCards() {
        document.querySelectorAll('.op-dispatch-mode-card').forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            const checked = radio && radio.checked;
            card.classList.toggle('bg-[#EEF3FA]', checked);
            card.classList.toggle('bg-[#F8FAFC]', !checked);
            card.classList.toggle('hover:bg-[#F1F5F9]', !checked);
        });
    }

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
                ? 'h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white'
                : 'h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]';
        }
        if (gridBtn) {
            gridBtn.className = isGrid
                ? 'h-[30px] px-3.5 rounded-full text-[12px] font-semibold flex items-center gap-1.5 transition-colors cursor-pointer bg-[#1E4FA8] text-white'
                : 'h-[30px] px-3.5 rounded-full text-[12px] font-medium flex items-center gap-1.5 transition-colors cursor-pointer text-[#475569] hover:text-[#0F172A]';
        }
    }

    function openOpConfirmModal(title, body, actionUrl, method, btnLabel) {
        const m = document.getElementById('opConfirmActionModal');
        const f = document.getElementById('opConfirmActionForm');
        const t = document.getElementById('opConfirmActionTitle');
        const b = document.getElementById('opConfirmActionBody');
        const mth = document.getElementById('opConfirmActionMethod');
        const btn = document.getElementById('opConfirmActionBtn');
        if (f) f.action = actionUrl;
        if (t) t.textContent = title;
        if (b) b.textContent = body;
        if (mth) mth.value = method || 'DELETE';
        if (btn) btn.textContent = btnLabel || 'Konfirmasi';
        if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
            if (window.lucide) lucide.createIcons({ root: m });
        }
    }

    function closeOpConfirmModal() {
        const m = document.getElementById('opConfirmActionModal');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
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
        const covEl = document.getElementById('opEditTeamCoverage');
        if (covEl) { covEl.value = team.coverage_area || 'Semua Wilayah'; covEl.dispatchEvent(new Event('change')); }
        const leadEl = document.getElementById('opEditTeamLeaderId');
        if (leadEl) { leadEl.value = team.leader_id || ''; leadEl.dispatchEvent(new Event('change')); }
        const m = document.getElementById('opEditTeamModal');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); if (window.lucide) lucide.createIcons({ root: m }); }
    }
    function closeOpEditTeamModal() {
        const m = document.getElementById('opEditTeamModal');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }
</script>
@endsection
