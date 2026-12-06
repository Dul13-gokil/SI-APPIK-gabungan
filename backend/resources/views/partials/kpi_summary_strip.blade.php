{{-- Ringkasan Statistik 6 KPI Utama (SI-APPIK E-Gov Blue & Cream V2 — 1:1 FigCraft) --}}
<div class="rounded-[12px] bg-white border border-[#E6E2D8] shadow-[0_6px_18px_rgba(24,54,84,0.05)] overflow-hidden">
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 lg:divide-x divide-[#E6E2D8]">
        <!-- 1. Total Aduan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#49637A] leading-tight">Total Aduan</span>
            <div class="font-outfit text-[26px] font-bold text-[#183654] leading-none tabular-nums">
                {{ str_pad((string) ($summary['total'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#49637A]">Laporan masuk</span>
        </div>

        <!-- 2. Baru Masuk -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#DC2626] leading-tight">Baru Masuk</span>
            <div class="font-outfit text-[26px] font-bold text-[#183654] leading-none tabular-nums">
                {{ str_pad((string) ($summary['pending'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#49637A]">Menunggu pemeriksaan AI</span>
        </div>

        <!-- 3. Ditugaskan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#3368A0] leading-tight">Ditugaskan</span>
            <div class="font-outfit text-[26px] font-bold text-[#183654] leading-none tabular-nums">
                {{ str_pad((string) ($summary['dispatched'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#49637A]">Ke regu lapangan</span>
        </div>

        <!-- 4. Dikerjakan -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#B45309] leading-tight">Dikerjakan</span>
            <div class="font-outfit text-[26px] font-bold text-[#183654] leading-none tabular-nums">
                {{ str_pad((string) ($summary['in_progress'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#49637A]">Sedang ditangani</span>
        </div>

        <!-- 5. Selesai -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#047857] leading-tight">Selesai</span>
            <div class="font-outfit text-[26px] font-bold text-[#047857] leading-none tabular-nums">
                {{ str_pad((string) ($summary['completed'] ?? 0), 2, '0', STR_PAD_LEFT) }}
            </div>
            <span class="block text-[11px] text-[#49637A]">Tuntas diperbaiki</span>
        </div>

        <!-- 6. Tingkat Tuntas -->
        <div class="px-5 py-4 min-w-0 space-y-1">
            <span class="block text-[10.5px] font-bold uppercase tracking-wider text-[#3368A0] leading-tight">Tingkat Tuntas</span>
            <div class="font-outfit text-[26px] font-bold text-[#183654] leading-none tabular-nums">
                {{ $summary['completion_rate'] ?? 0 }}%
            </div>
            <span class="block text-[11px] text-[#49637A]">Aduan selesai dari total</span>
        </div>
    </div>
</div>
