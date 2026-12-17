{{-- Ringkasan Statistik 6 KPI Utama (Borderless Floating White Deck · Clean Executive Typography) --}}
<div class="rounded-[16px] bg-white border-0 shadow-[0_6px_26px_rgba(15,23,42,0.05)] overflow-hidden">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 lg:divide-x divide-[#F1F5F9]">
        <!-- 1. Total Aduan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Total Aduan</span>
            <div class="font-outfit text-[26px] font-bold text-[#0F172A] leading-none tabular-nums pt-0.5">
                {{ str_pad((string) ($summary['total'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Laporan masuk</span>
        </div>

        <!-- 2. Terverifikasi -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Terverifikasi</span>
            <div class="font-outfit text-[26px] font-bold text-[#0F172A] leading-none tabular-nums pt-0.5">
                {{ str_pad((string) ($summary['pending'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Menunggu disposisi</span>
        </div>

        <!-- 3. Ditugaskan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Ditugaskan</span>
            <div class="font-outfit text-[26px] font-bold text-[#0F172A] leading-none tabular-nums pt-0.5">
                {{ str_pad((string) ($summary['dispatched'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Ke regu lapangan</span>
        </div>

        <!-- 4. Dikerjakan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Diproses</span>
            <div class="font-outfit text-[26px] font-bold text-[#0F172A] leading-none tabular-nums pt-0.5">
                {{ str_pad((string) ($summary['in_progress'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Sedang ditangani</span>
        </div>

        <!-- 5. Selesai -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Selesai</span>
            <div class="font-outfit text-[26px] font-bold text-[#047857] leading-none tabular-nums pt-0.5">
                {{ str_pad((string) ($summary['completed'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Tuntas diperbaiki</span>
        </div>

        <!-- 6. Tingkat Tuntas -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[11.5px] font-medium text-[#64748B] leading-tight">Tingkat Tuntas</span>
            <div class="font-outfit text-[26px] font-bold text-[#1E4FA8] leading-none tabular-nums pt-0.5">
                {{ $summary['completion_rate'] ?? 0 }}%
            </div>
            <span class="block text-[11px] text-[#94A3B8]">Rasio selesai</span>
        </div>
    </div>
</div>
