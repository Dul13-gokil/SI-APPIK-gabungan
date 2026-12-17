@php
    $opPerfService = app(\App\Services\PerformanceMetricsService::class);
    $opAvailablePeriods = \App\Services\PerformanceMetricsService::getAvailablePeriods();
    $opSelectedPeriod = request('perf_period', 'ALL');
    [$opPerfFrom, $opPerfTo, $opSelectedPeriodLabel] = \App\Services\PerformanceMetricsService::resolvePeriodBounds($opSelectedPeriod);
    $operatorMetricsList = $opPerfService->getOperatorMetrics($opPerfFrom, $opPerfTo);

    $totalOps = count($operatorMetricsList);
    $sumOpVerified = array_sum(array_column($operatorMetricsList, 'verified_dispatched'));
    $sumOpRejected = array_sum(array_column($operatorMetricsList, 'rejected'));
    $sumOpApproved = array_sum(array_column($operatorMetricsList, 'validated_approved'));
    $sumOpRevision = array_sum(array_column($operatorMetricsList, 'validated_revision'));
@endphp

<!-- Tab Khusus: Pemantauan Kinerja Operator PUPR -->
<div class="space-y-5">
    <!-- Header 1 Baris Rapi + Filter Periode + Toggle Daftar/Petak -->
    <div class="rounded-[16px] p-4 sm:px-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)]">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <h3 class="font-outfit font-bold text-[16px] text-[#0F172A] truncate">Pemantauan Kinerja Operator PUPR</h3>
                <p class="text-[11.5px] font-medium text-[#64748B] mt-0.5">Periode: {{ $opSelectedPeriodLabel }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Filter Periode -->
                <div class="inline-flex items-center gap-1.5 h-[36px] px-3.5 rounded-full bg-[#F1F5F9] flex-1 sm:flex-initial">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#475569] shrink-0"></i>
                    <select onchange="changeExecPerfPeriod(this.value, 'operator')"
                        class="bg-transparent text-xs font-semibold text-[#0F172A] focus:outline-none cursor-pointer pr-1 w-full sm:w-auto"
                        aria-label="Pilih Periode Kinerja Operator">
                        @foreach($opAvailablePeriods as $per)
                            <option value="{{ $per['value'] }}" {{ $opSelectedPeriod === $per['value'] ? 'selected' : '' }}>
                                {{ $per['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Toggle Tata Letak Daftar / Petak -->
                <div class="inline-flex items-center h-[36px] p-1 rounded-full bg-[#F1F5F9] shrink-0" role="group">
                    <button type="button" onclick="setExecPerfLayout('list')"
                        class="exec-layout-btn-list h-full px-3 rounded-full text-[11px] font-bold transition cursor-pointer inline-flex items-center gap-1.5 bg-[#1E4FA8] text-white">
                        <i data-lucide="list" class="w-3.5 h-3.5"></i><span>Daftar</span>
                    </button>
                    <button type="button" onclick="setExecPerfLayout('grid')"
                        class="exec-layout-btn-grid h-full px-3 rounded-full text-[11px] font-semibold transition cursor-pointer inline-flex items-center gap-1.5 text-[#475569] hover:text-[#0F172A]">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5"></i><span>Petak</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan KPI Operator -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold text-[#64748B]">Total Operator</p>
            <p class="font-outfit font-bold text-2xl text-[#0F172A] mt-1">{{ $totalOps }}</p>
            <p class="text-[11px] text-[#64748B] mt-0.5">Akun Operator PUPR</p>
        </div>
        <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold text-[#64748B]">Verifikasi &amp; Disposisi</p>
            <p class="font-outfit font-bold text-2xl text-[#1E4FA8] mt-1">{{ $sumOpVerified }}</p>
            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $sumOpRejected }} laporan ditolak</p>
        </div>
        <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold text-[#64748B]">Pemeriksaan AI Disetujui</p>
            <p class="font-outfit font-bold text-2xl text-[#047857] mt-1">{{ $sumOpApproved }}</p>
            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $sumOpRevision }} diminta revisi</p>
        </div>
        <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold text-[#64748B]">Periode Aktif</p>
            <p class="font-outfit font-bold text-base text-[#0F172A] mt-2 truncate">{{ $opSelectedPeriodLabel }}</p>
            <p class="text-[11px] text-[#64748B] mt-0.5">Data real-time</p>
        </div>
    </div>

    <!-- Tabel Daftar & Kartu Petak Operator -->
    <div class="rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h4 class="font-outfit font-bold text-[15px] text-[#0F172A]">Rincian Kinerja Operator</h4>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF3FA] text-[#1E4FA8]">{{ $totalOps }} Akun</span>
        </div>

        <!-- Tampilan Daftar -->
        <div class="exec-layout-list overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-[#F8FAFC] text-[#64748B] text-[11px] uppercase tracking-wider">
                    <tr>
                        <th class="text-left py-3 px-3 font-bold rounded-l-[10px]">Nama Operator</th>
                        <th class="text-center py-3 px-3 font-bold">Verifikasi &amp; Disposisi</th>
                        <th class="text-center py-3 px-3 font-bold">Ditolak</th>
                        <th class="text-center py-3 px-3 font-bold">Pemeriksaan AI</th>
                        <th class="text-center py-3 px-3 font-bold">Rata-rata Verifikasi</th>
                        <th class="text-right py-3 px-3 font-bold rounded-r-[10px]">Rata-rata Pemeriksaan AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F1F5F9]">
                    @forelse($operatorMetricsList as $op)
                    <tr class="exec-op-row hover:bg-[#F8FAFC] transition">
                        <td class="py-3 px-3">
                            <div class="font-bold text-[#0F172A]">{{ $op['name'] }}</div>
                            <div class="text-[11px] text-[#64748B]">{{ $op['email'] }}</div>
                        </td>
                        <td class="py-3 px-3 text-center font-bold text-[#0F172A]">{{ $op['verified_dispatched'] }}</td>
                        <td class="py-3 px-3 text-center font-semibold text-[#DC2626]">{{ $op['rejected'] }}</td>
                        <td class="py-3 px-3 text-center">
                            <span class="font-bold text-[#047857]">{{ $op['validated_approved'] }}</span>
                            <span class="text-[#94A3B8] mx-0.5">/</span>
                            <span class="font-semibold text-[#475569]">{{ $op['validated_revision'] }}</span>
                        </td>
                        <td class="py-3 px-3 text-center text-[#475569]">{{ $op['avg_verify_hours'] !== null ? $op['avg_verify_hours'] . ' jam' : '-' }}</td>
                        <td class="py-3 px-3 text-right font-bold text-[#0F172A]">{{ $op['avg_validate_hours'] !== null ? $op['avg_validate_hours'] . ' jam' : '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-[#64748B]">Belum ada data aktivitas Operator pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tampilan Petak (Zero Scroll Horizontal di Mobile) -->
        <div class="exec-layout-grid hidden grid-cols-1 md:grid-cols-2 gap-3.5">
            @forelse($operatorMetricsList as $op)
            <div class="exec-op-card p-4 rounded-[14px] bg-[#F8FAFC] space-y-3">
                <div>
                    <h5 class="font-outfit font-bold text-sm text-[#0F172A]">{{ $op['name'] }}</h5>
                    <p class="text-[11px] text-[#64748B]">{{ $op['email'] }}</p>
                </div>
                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="p-3 rounded-[10px] bg-white">
                        <span class="block text-[10.5px] text-[#64748B]">Verifikasi &amp; Disposisi</span>
                        <strong class="text-[#0F172A]">{{ $op['verified_dispatched'] }}</strong>
                        <span class="text-[10.5px] text-[#DC2626] font-semibold ml-1">({{ $op['rejected'] }} ditolak)</span>
                    </div>
                    <div class="p-3 rounded-[10px] bg-white">
                        <span class="block text-[10.5px] text-[#64748B]">Pemeriksaan AI</span>
                        <strong class="text-[#047857]">{{ $op['validated_approved'] }}</strong> /
                        <strong class="text-[#475569]">{{ $op['validated_revision'] }}</strong>
                    </div>
                    <div class="p-3 rounded-[10px] bg-white">
                        <span class="block text-[10.5px] text-[#64748B]">Rata-rata Verifikasi</span>
                        <strong class="text-[#0F172A]">{{ $op['avg_verify_hours'] !== null ? $op['avg_verify_hours'] . ' jam' : '-' }}</strong>
                    </div>
                    <div class="p-3 rounded-[10px] bg-white">
                        <span class="block text-[10.5px] text-[#64748B]">Rata-rata Pemeriksaan AI</span>
                        <strong class="text-[#0F172A]">{{ $op['avg_validate_hours'] !== null ? $op['avg_validate_hours'] . ' jam' : '-' }}</strong>
                    </div>
                </div>
            </div>
            @empty
            <p class="py-8 text-center text-xs text-[#64748B] col-span-full">Belum ada data aktivitas Operator pada periode ini.</p>
            @endforelse
        </div>

        @include('partials.perf_pagination_bar', ['pagerId' => 'execOperatorPager', 'unitLabel' => 'operator'])
    </div>
</div>
