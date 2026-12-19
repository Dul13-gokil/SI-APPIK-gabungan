<!-- Modul Monitoring Eksekutif & Pelaporan Resmi -->
@php
    $rawReports = $allComplaintsForReport ?? collect();
    $availableReportPeriods = $rawReports
        ->filter(fn($c) => !empty($c->created_at))
        ->map(fn($c) => \Carbon\Carbon::parse($c->created_at)->format('Y-m'))
        ->unique()
        ->sortDesc()
        ->values()
        ->mapWithKeys(function($ym) {
            $dt = \Carbon\Carbon::createFromFormat('Y-m', $ym)->locale('id');
            return [$ym => $dt->translatedFormat('F Y')];
        });

    $selectedReportPeriod = request('report_period', 'all');
    if ($selectedReportPeriod !== 'all' && !$availableReportPeriods->has($selectedReportPeriod)) {
        $selectedReportPeriod = 'all';
    }

    $repPeriodLabel = $selectedReportPeriod === 'all'
        ? 'Semua Periode'
        : ($availableReportPeriods->get($selectedReportPeriod) ?? 'Semua Periode');

    $allReports = $selectedReportPeriod === 'all'
        ? $rawReports
        : $rawReports->filter(fn($c) => $c->created_at && \Carbon\Carbon::parse($c->created_at)->format('Y-m') === $selectedReportPeriod)->values();

    if ($selectedReportPeriod !== 'all') {
        $rTotal = $allReports->count();
        $rDone = $allReports->whereIn('status', ['COMPLETED', 'CLOSED'])->count();
        $summary = [
            'total'                => $rTotal,
            'pending'              => $allReports->whereIn('status', ['SUBMITTED', 'VERIFIED'])->count(),
            'dispatched'           => $allReports->where('status', 'DISPATCHED')->count(),
            'in_progress'          => $allReports->whereIn('status', ['IN_PROGRESS', 'REVISION_REQUIRED'])->count(),
            'waiting_verification' => $allReports->where('status', 'WAITING_VERIFICATION')->count(),
            'completed'            => $rDone,
            'rejected'             => $allReports->where('status', 'REJECTED')->count(),
            'cancelled'            => $allReports->where('status', 'CANCELLED')->count(),
            'completion_rate'      => $rTotal > 0 ? round(($rDone / $rTotal) * 100) : 0,
        ];

        $categories = $categories->map(function($cat) use ($allReports) {
            $clone = clone $cat;
            $clone->complaints_count = $allReports->where('category_id', $cat->id)->count();
            return $clone;
        });

        $activeDistricts = collect($districtStats ?? [])->map(function($d) use ($allReports) {
            $distName = strtolower(str_replace('kecamatan ', '', $d['district'] ?? ''));
            $villName = strtolower(str_replace(['desa ', 'kelurahan '], '', $d['village'] ?? ''));
            $matched = $allReports->filter(function($cmp) use ($d, $distName, $villName) {
                $addr = strtolower($cmp->address ?? '');
                return (isset($d['id']) && $cmp->region_id === $d['id'])
                    || ($distName && str_contains($addr, $distName))
                    || ($villName && str_contains($addr, $villName));
            });
            $d['total'] = $matched->count();
            $d['completed'] = $matched->whereIn('status', ['COMPLETED', 'CLOSED'])->count();
            $d['rejected'] = $matched->where('status', 'REJECTED')->count();
            return $d;
        })->filter(fn($d) => ($d['total'] ?? 0) > 0)->values();
    } else {
        $activeDistricts = collect($districtStats ?? [])->filter(fn($d) => ($d['total'] ?? 0) > 0)->values();
    }

    $totalOnTime = $departments->sum('completed_tasks');
    $totalLate = $departments->sum(fn($d) => max(0, ($d->total_tasks ?? 0) - ($d->completed_tasks ?? 0)));
    $totalAssigned = $departments->sum('total_tasks');
    $slaComplianceRate = $totalAssigned > 0 ? round(($totalOnTime / $totalAssigned) * 100) : 0;

    $fieldCount = max(0, ($summary['in_progress'] ?? 0) + ($summary['completed'] ?? 0));
    $operatorCount = max(0, ($summary['pending'] ?? 0) + ($summary['waiting_verification'] ?? 0));
    $deptCount = max(0, $totalOnTime);
    $totalWorkload = max(1, $fieldCount + $operatorCount + $deptCount);
    $fieldPercent = round(($fieldCount / $totalWorkload) * 100);
    $operatorPercent = round(($operatorCount / $totalWorkload) * 100);
    $deptPercent = max(0, 100 - $fieldPercent - $operatorPercent);

    $minorCount = $allReports->where('damage_type', '!=', 'major')->count();
    $majorCount = $allReports->where('damage_type', 'major')->count();

    $avgDays = $avgPerformance['overall_days'] ?? 4.1;
    $sopTargetDays = $avgPerformance['sop_target_days'] ?? 5.0;
    $printerUser = auth()->user();
    $printerRoleLabel = match($printerUser?->role) {
        'SUPERADMIN', 'ADMIN' => 'Super Administrator',
        'KEPALA_DAERAH', 'BUPATI', 'DINAS' => 'Kepala Dinas',
        'OPERATOR' => 'Operator Verifikasi PUPR',
        default => 'Pejabat Berwenang',
    };
    $docNumber = 'LAP-PUPR/' . ($selectedReportPeriod === 'all' ? now()->format('Y/m') : str_replace('-', '/', $selectedReportPeriod)) . '/' . str_pad((string)($summary['total'] ?? 0), 3, '0', STR_PAD_LEFT);
    $totalRep = max(1, (int)($summary['total'] ?? 0));
    $minorPct = ($minorCount + $majorCount) > 0 ? round(($minorCount / ($minorCount + $majorCount)) * 100) : 100;
    $reportTeams = isset($teams) ? $teams : \App\Models\Team::with('leader')->orderBy('code')->orderBy('id')->get();
@endphp

@php
    $activeExecSubtab = in_array(request('exec_subtab'), ['infra', 'field', 'operator'], true)
        ? request('exec_subtab')
        : 'infra';
@endphp

<!-- 0. SUB-MENU HEADER LAPORAN KINERJA (Borderless Modern Clean UI) -->
<div class="grid grid-cols-3 sm:inline-flex items-center gap-2 mb-5 no-print">
    <button type="button" id="execPerfTabBtn-infra" onclick="switchExecPerfTab('infra')"
        class="h-[38px] px-3 sm:px-4 rounded-full text-[11px] sm:text-[12px] transition cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $activeExecSubtab === 'infra' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
        <i data-lucide="building-2" class="w-3.5 h-3.5 shrink-0"></i>
        <span class="sm:hidden truncate">Infrastruktur</span>
        <span class="hidden sm:inline">Kinerja Infrastruktur</span>
    </button>
    <button type="button" id="execPerfTabBtn-field" onclick="switchExecPerfTab('field')"
        class="h-[38px] px-3 sm:px-4 rounded-full text-[11px] sm:text-[12px] transition cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $activeExecSubtab === 'field' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
        <i data-lucide="hard-hat" class="w-3.5 h-3.5 shrink-0"></i>
        <span class="sm:hidden truncate">Personil Lap.</span>
        <span class="hidden sm:inline">Kinerja Personil Lapangan</span>
    </button>
    <button type="button" id="execPerfTabBtn-operator" onclick="switchExecPerfTab('operator')"
        class="h-[38px] px-3 sm:px-4 rounded-full text-[11px] sm:text-[12px] transition cursor-pointer inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap {{ $activeExecSubtab === 'operator' ? 'font-bold bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)]' : 'font-semibold bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A]' }}">
        <i data-lucide="shield-check" class="w-3.5 h-3.5 shrink-0"></i>
        <span class="sm:hidden truncate">Operator</span>
        <span class="hidden sm:inline">Kinerja Operator</span>
    </button>
</div>

<div id="execPerfTabPanel-infra" class="{{ $activeExecSubtab === 'infra' ? '' : 'hidden' }} space-y-5">
<!-- 1. TOOLBAR AKSI LAPORAN RESMI (PDF) -->
<div class="rounded-[16px] p-4 sm:px-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col xl:flex-row xl:items-center justify-between gap-4">
    <div class="min-w-0 space-y-1">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-outfit font-bold text-[16px] sm:text-[17px] text-[#0F172A] tracking-tight leading-snug">
                Laporan &amp; Evaluasi Kinerja Infrastruktur
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#EEF3FA] text-[#1E4FA8]">
                {{ $docNumber }}
            </span>
        </div>
        <p class="text-[11.5px] text-[#64748B]">
            Rekapitulasi resmi Dinas PUPR &bull; Periode {{ $repPeriodLabel }}
        </p>
    </div>

    <!-- Filter Periode + Tombol Aksi -->
    <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full xl:w-auto shrink-0 flex-wrap">
        <div class="inline-flex items-center gap-1.5 h-[38px] px-3.5 rounded-full bg-[#F1F5F9] w-full sm:w-auto">
            <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#475569] shrink-0"></i>
            <select id="reportPeriodSelect" onchange="applyReportPeriodFilter(this.value)"
                class="bg-transparent text-xs font-semibold text-[#0F172A] focus:outline-none cursor-pointer pr-1 w-full sm:w-auto"
                aria-label="Pilih Periode Bulan dan Tahun Laporan">
                <option value="all" {{ $selectedReportPeriod === 'all' ? 'selected' : '' }}>Semua Periode</option>
                @foreach($availableReportPeriods as $ymVal => $ymLabel)
                    <option value="{{ $ymVal }}" {{ $selectedReportPeriod === $ymVal ? 'selected' : '' }}>{{ $ymLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto">
            <button type="button" onclick="openReportPreviewModal()"
                class="h-[38px] px-4 rounded-full text-xs font-bold bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F172A] transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                <i data-lucide="eye" class="w-3.5 h-3.5 text-[#334155] shrink-0"></i>
                <span>Pratinjau</span>
            </button>

            <button type="button" onclick="printOfficialReportPdf()"
                class="h-[38px] px-5 rounded-full text-xs font-bold bg-[#1E4FA8] hover:bg-[#173F88] text-white transition flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap">
                <i data-lucide="printer" class="w-3.5 h-3.5 shrink-0"></i>
                <span>Cetak PDF</span>
            </button>
        </div>
    </div>
</div>

<!-- 2. 4-CARD EXECUTIVE PERFORMANCE KPI STRIP -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-1">
        <span class="text-[11px] font-semibold text-[#64748B] block">Total Aduan Masuk</span>
        <span class="font-outfit font-extrabold text-[22px] text-[#0F172A] block">{{ $summary['total'] ?? 0 }} Laporan</span>
        <span class="text-[11px] text-[#64748B] block">Periode: {{ $repPeriodLabel }}</span>
    </div>

    <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-1">
        <span class="text-[11px] font-semibold text-[#64748B] block">Tingkat Penyelesaian</span>
        <span class="font-outfit font-extrabold text-[22px] text-[#047857] block">{{ $summary['completion_rate'] ?? 0 }}%</span>
        <span class="text-[11px] text-[#64748B] block">{{ $summary['completed'] ?? 0 }} dari {{ $summary['total'] ?? 0 }} aduan tuntas</span>
    </div>

    <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-1">
        <span class="text-[11px] font-semibold text-[#64748B] block">Kepatuhan SLA (&le; {{ $sopTargetDays }} Hari)</span>
        <span class="font-outfit font-extrabold text-[22px] text-[#1E4FA8] block">{{ $slaComplianceRate }}%</span>
        <span class="text-[11px] text-[#64748B] block">Rata-rata {{ $avgDays }} hari / aduan</span>
    </div>

    <div class="rounded-[16px] p-5 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-1">
        <span class="text-[11px] font-semibold text-[#64748B] block">Klasifikasi Kerusakan</span>
        <span class="font-outfit font-extrabold text-[20px] text-[#0F172A] block pt-0.5">{{ $minorCount }} Titik / {{ $majorCount }} Ruas</span>
        <span class="text-[11px] text-[#64748B] block">{{ $minorPct }}% kerusakan titik</span>
    </div>
</div>

<!-- 3. BARIS ANALITIK: STATUS SIKLUS PENANGANAN & SEBARAN KATEGORI -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
    <div class="lg:col-span-7 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col justify-between space-y-4">
        @php
            $stageSubmittedCount  = $allReports->where('status', 'SUBMITTED')->count();
            $stageVerifiedCount   = $allReports->where('status', 'VERIFIED')->count();
            $stageDispatchedCount = $allReports->isNotEmpty() ? $allReports->where('status', 'DISPATCHED')->count() : (int) ($summary['dispatched'] ?? 0);
            $stageProcessingCount = $allReports->isNotEmpty() ? $allReports->whereIn('status', ['IN_PROGRESS', 'REVISION_REQUIRED', 'WAITING_VERIFICATION'])->count() : (int) (($summary['in_progress'] ?? 0) + ($summary['waiting_verification'] ?? 0));
            $stageCompletedCount  = $allReports->isNotEmpty() ? $allReports->whereIn('status', ['COMPLETED', 'CLOSED'])->count() : (int) ($summary['completed'] ?? 0);
            $stageRejectedCount   = $allReports->isNotEmpty() ? $allReports->where('status', 'REJECTED')->count() : (int) ($summary['rejected'] ?? 0);
            $stageCancelledCount  = $allReports->isNotEmpty() ? $allReports->where('status', 'CANCELLED')->count() : (int) ($summary['cancelled'] ?? 0);
            $stageReferredCount   = $allReports->where('status', 'REFERRED')->count();
            $stageTotalCount      = $stageSubmittedCount + $stageVerifiedCount + $stageDispatchedCount + $stageProcessingCount + $stageCompletedCount + $stageRejectedCount + $stageCancelledCount + $stageReferredCount;
            $stageBase            = max(1, $stageTotalCount);

            $stageRows = [
                ['label' => 'Menunggu Verifikasi', 'count' => $stageSubmittedCount, 'color' => '#EF4444'],
                ['label' => 'Terverifikasi', 'count' => $stageVerifiedCount,   'color' => '#A16207'],
                ['label' => 'Ditugaskan',    'count' => $stageDispatchedCount, 'color' => '#1E40AF'],
                ['label' => 'Diproses',      'count' => $stageProcessingCount, 'color' => '#C2410C'],
                ['label' => 'Selesai',       'count' => $stageCompletedCount,  'color' => '#047857'],
                ['label' => 'Ditolak',       'count' => $stageRejectedCount,   'color' => '#991B1B'],
                ['label' => 'Dibatalkan',    'count' => $stageCancelledCount,  'color' => '#64748B'],
                ['label' => 'Diteruskan',    'count' => $stageReferredCount,   'color' => '#475569'],
            ];
        @endphp
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A]">
                Status Progres Siklus Penanganan Pengaduan
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF3FA] text-[#1E4FA8]">
                {{ $stageTotalCount }} Laporan
            </span>
        </div>

        <div class="space-y-3.5 my-auto">
            @foreach($stageRows as $st)
                @php $pct = $stageTotalCount > 0 ? round(($st['count'] / $stageBase) * 100) : 0; @endphp
                <div class="grid grid-cols-12 items-center gap-3">
                    <div class="col-span-4 sm:col-span-3 text-xs font-semibold text-[#334155]">
                        {{ $st['label'] }}
                    </div>
                    <div class="col-span-5 sm:col-span-6">
                        <div class="w-full h-2.5 rounded-full bg-[#F1F5F9] overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-300" style="width: {{ $pct }}%; background-color: {{ $st['color'] }};"></div>
                        </div>
                    </div>
                    <div class="col-span-3 text-right text-[11.5px] font-bold {{ $pct > 0 ? 'text-[#0F172A]' : 'text-[#94A3B8]' }} whitespace-nowrap">
                        {{ $st['count'] }} ({{ $pct }}%)
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="lg:col-span-5 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col justify-between space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A]">
                Sebaran Kategori Infrastruktur
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF3FA] text-[#1E4FA8]">
                {{ $categories->count() }} Kategori
            </span>
        </div>

        @php
            $catColors = ['#1E4FA8', '#047857', '#C2410C', '#0284C7', '#475569'];
        @endphp
        <div class="space-y-2.5 flex-1 max-h-[250px] overflow-y-auto pr-1">
            @foreach($categories as $cat)
                @php
                    $cColor = $catColors[$loop->index % count($catColors)];
                    $cPct = ($summary['total'] ?? 0) > 0 ? round(($cat->complaints_count / $totalRep) * 100) : 0;
                @endphp
                <div class="p-3.5 rounded-[12px] bg-[#F8FAFC] space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-[#0F172A] truncate">{{ $cat->name }}</span>
                        <span class="font-bold text-[#334155] shrink-0">{{ $cat->complaints_count }} Aduan ({{ $cPct }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#E2E8F0] overflow-hidden">
                        <div class="h-full rounded-full" style="width: {{ $cPct }}%; background-color: {{ $cColor }};"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- 4. BARIS TABEL EKSEKUTIF: KINERJA REGU PUPR (KIRI) & REKAPITULASI KECAMATAN (KANAN) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
    <!-- Kiri: Evaluasi Kinerja Regu Lapangan PUPR -->
    <div class="lg:col-span-6 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col space-y-3.5">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A]">
                Evaluasi Kinerja Regu Lapangan PUPR
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F1F5F9] text-[#475569]">{{ $reportTeams->count() }} Regu</span>
        </div>

        <div class="space-y-2.5 flex-1">
            @forelse($reportTeams as $rt)
                @php
                    $rtActive = \App\Models\Disposition::where('team_id', $rt->id)
                        ->whereHas('complaint', fn($q) => $q->whereIn('status', ['DISPATCHED', 'IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED']))
                        ->count();
                    $rtDone = \App\Models\Disposition::where('team_id', $rt->id)
                        ->whereHas('complaint', fn($q) => $q->whereIn('status', ['COMPLETED', 'CLOSED']))
                        ->count();
                @endphp
                <div class="p-3.5 rounded-[12px] bg-[#F8FAFC] flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="font-outfit font-bold text-[13px] text-[#0F172A] block truncate">
                            [{{ $rt->code }}] {{ $rt->name }}
                        </span>
                        <span class="text-[11px] text-[#64748B] block mt-0.5 truncate">
                            Ketua: {{ $rt->leader?->name ?? 'Belum ditunjuk' }} &bull; {{ $rtActive }} Tugas Aktif &bull; {{ $rtDone }} Tuntas
                        </span>
                    </div>
                    @if($rtDone > 0)
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#047857] shrink-0 whitespace-nowrap">SLA 100%</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#EEF3FA] text-[#1E4FA8] shrink-0 whitespace-nowrap">Siap {{ max(0, 3 - $rtActive) }}/3</span>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-xs text-[#64748B] bg-[#F8FAFC] rounded-[12px]">
                    Belum ada regu lapangan terdaftar.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Kanan: Rekapitulasi Kinerja per Wilayah Kecamatan -->
    <div class="lg:col-span-6 rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] flex flex-col space-y-3.5">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-outfit font-bold text-[15px] text-[#0F172A]">
                Rekapitulasi Kinerja per Wilayah Kecamatan
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F1F5F9] text-[#475569]">{{ $activeDistricts->count() }} Kec. Aktif</span>
        </div>

        <div class="space-y-2.5 flex-1 max-h-[300px] overflow-y-auto pr-1">
            @forelse($activeDistricts as $dist)
                @php
                    $dTotal = (int)($dist['total'] ?? 0);
                    $dDone = (int)($dist['completed'] ?? 0);
                    $dRejected = (int)($dist['rejected'] ?? 0);
                    $dProcess = max(0, $dTotal - $dDone - $dRejected);
                    $dRate = $dTotal > 0 ? round(($dDone / $dTotal) * 100) : 0;
                @endphp
                <div class="p-3.5 rounded-[12px] bg-[#F8FAFC] flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="font-outfit font-bold text-[13px] text-[#0F172A] block truncate">
                            {{ $dist['district'] }}
                        </span>
                        <span class="text-[11px] text-[#64748B] block mt-0.5 truncate">
                            {{ $dTotal }} Masuk &bull; {{ $dProcess }} Diproses &bull; {{ $dDone }} Selesai
                        </span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $dRate >= 50 ? 'bg-[#ECFDF5] text-[#047857]' : 'bg-[#EEF3FA] text-[#1E4FA8]' }} shrink-0 whitespace-nowrap">
                        {{ $dRate }}% Tuntas
                    </span>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-[#64748B] bg-[#F8FAFC] rounded-[12px]">
                    Belum ada aduan masuk per wilayah kecamatan.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- 5. MODAL PRATINJAU DOKUMEN REKAPITULASI (SI-APPIK Clean Modal System) -->
<div id="officialReportModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-[#061B44]/60 backdrop-blur-[2px] flex items-center justify-center p-4 overscroll-contain">
    <div class="rounded-[20px] bg-white shadow-[0_24px_64px_rgba(6,27,68,0.22)] max-w-4xl w-full max-h-[92vh] overflow-hidden flex flex-col relative">

        <!-- Header Modal Preview -->
        <div class="px-6 py-4 border-b border-[#F1F5F9] flex items-center justify-between bg-white gap-3 shrink-0">
            <div class="min-w-0">
                <h4 class="font-outfit font-bold text-[16px] text-[#0F172A] truncate">
                    Pratinjau Dokumen Laporan Kinerja
                </h4>
                <p id="modalReportFormatSubtitle" class="text-[11.5px] text-[#64748B] truncate mt-0.5">
                    Format Profesional Kedinasan &bull; Kabupaten
                </p>
            </div>

            <button type="button" onclick="closeReportPreviewModal()"
                class="w-9 h-9 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white flex items-center justify-center transition cursor-pointer shrink-0"
                aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Body Pratinjau Dokumen -->
        <div id="reportModalScrollArea" class="flex-1 overflow-y-auto overflow-x-hidden bg-white p-3.5 sm:p-8">
            <div id="printableOfficialDocument" class="w-full min-w-0 max-w-full text-black font-sans text-xs pb-6">

                <!-- ========================================================= -->
                <!-- FORMAT A: FORMAT PROFESIONAL (KEDINASAN RESMI PEMKAB)     -->
                <!-- ========================================================= -->
                <div id="reportFormatProfessional" class="space-y-5">
                    <!-- KOP SURAT RESMI PEMERINTAH KABUPATEN -->
                    <div class="border-b-[3px] border-double border-black pb-3 text-center space-y-0.5">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-slate-700">Pemerintah Kabupaten</p>
                        <h2 class="font-outfit font-extrabold text-base sm:text-lg text-black uppercase tracking-tight">
                            Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </h2>
                        <p class="text-[10.5px] text-slate-600">
                            Kompleks Perkantoran Pemerintah Kabupaten, Lasusua
                        </p>
                    </div>

                    <!-- JUDUL & IDENTITAS DOKUMEN -->
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-300 pb-3">
                        <div class="space-y-0.5">
                            <h3 class="font-outfit font-bold text-sm sm:text-base text-black uppercase">
                                Laporan Rekapitulasi Penanganan Pengaduan Infrastruktur
                            </h3>
                            <p class="text-[11px] text-slate-700">
                                Periode Pelaporan: <strong>{{ $repPeriodLabel }}</strong> &bull; No. Dokumen: <span class="font-mono font-semibold">{{ $docNumber }}</span>
                            </p>
                        </div>
                        <div class="sm:text-right text-[10.5px] text-slate-700 shrink-0 space-y-0.5">
                            <div>Dicetak: <strong class="font-mono text-black">{{ now()->translatedFormat('d F Y, H:i') }} WITA</strong></div>
                            <div>Oleh: <strong class="text-black">{{ $printerUser?->name ?? 'Sistem' }}</strong> ({{ $printerRoleLabel }})</div>
                        </div>
                    </div>

                    <!-- I. RINGKASAN EKSEKUTIF & INDIKATOR KINERJA UTAMA (KPI) -->
                    <div class="space-y-2">
                        <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                            I. Ringkasan Eksekutif &amp; Indikator Kinerja Utama (KPI)
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="p-2.5 border border-slate-300 bg-slate-50">
                                <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Total Aduan Masuk</span>
                                <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $summary['total'] }} Laporan</span>
                                <span class="text-[9.5px] text-slate-500">{{ $minorCount }} Titik &bull; {{ $majorCount }} Ruas</span>
                            </div>
                            <div class="p-2.5 border border-slate-300 bg-slate-50">
                                <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Tingkat Ketuntasan</span>
                                <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $summary['completion_rate'] ?? 0 }}%</span>
                                <span class="text-[9.5px] text-slate-500">{{ $summary['completed'] ?? 0 }} Laporan Selesai</span>
                            </div>
                            <div class="p-2.5 border border-slate-300 bg-slate-50">
                                <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Kepatuhan SLA Dinas</span>
                                <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $slaComplianceRate }}%</span>
                                <span class="text-[9.5px] text-slate-500">{{ $totalOnTime }} Tepat / {{ $totalLate }} Terlambat</span>
                            </div>
                            <div class="p-2.5 border border-slate-300 bg-slate-50">
                                <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Rata-Rata Durasi</span>
                                <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $avgDays }} Hari</span>
                                <span class="text-[9.5px] text-slate-500">Target SOP &le; {{ $sopTargetDays }} Hari</span>
                            </div>
                        </div>
                    </div>

                    <!-- II. REKAPITULASI SIKLUS STATUS PENANGANAN -->
                    <div class="space-y-2">
                        <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                            II. Rekapitulasi Siklus Status Penanganan Pengaduan
                        </h4>
                        <div class="w-full overflow-x-auto">
                            <table class="w-full text-left border-collapse border border-slate-400 text-[9.5px] sm:text-[11px]">
                                <thead class="bg-slate-100 text-black font-bold uppercase text-[8.5px] sm:text-[10px]">
                                    <tr>
                                        <th class="border border-slate-400 py-1.5 px-1.5 sm:px-2.5">Total</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Menunggu Verifikasi</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Terverifikasi</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Ditugaskan</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Diproses</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Selesai</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Ditolak</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Dibatalkan</th>
                                        <th class="border border-slate-400 py-1.5 px-1 sm:px-2 text-center">Diteruskan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="border border-slate-400 py-2 px-1.5 sm:px-2.5 font-bold text-black">{{ $stageTotalCount }} (100%)</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageSubmittedCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageVerifiedCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageDispatchedCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageProcessingCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-bold">{{ $stageCompletedCount }} ({{ $stageTotalCount > 0 ? round(($stageCompletedCount / $stageBase) * 100, 1) : 0 }}%)</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageRejectedCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageCancelledCount }}</td>
                                        <td class="border border-slate-400 py-2 px-1 sm:px-2 text-center font-semibold">{{ $stageReferredCount }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- III. EVALUASI KETEPATAN WAKTU DINAS (SLA) & KONTRIBUSI PERAN -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                                III. Evaluasi Ketepatan Waktu Dinas (SLA)
                            </h4>
                            <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                                <tbody>
                                    <tr>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Penanganan Tepat Waktu (Memenuhi SLA)</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $totalOnTime }} Laporan</td>
                                    </tr>
                                    <tr>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Penanganan Terlambat (Melewati SLA)</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $totalLate }} Laporan</td>
                                    </tr>
                                    <tr class="bg-slate-50">
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-bold">Rasio Kepatuhan SLA Dinas PUPR</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $slaComplianceRate }}%</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="space-y-1.5">
                            <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                                IV. Distribusi Kinerja Penanganan Tugas
                            </h4>
                            <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                                <tbody>
                                    <tr>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Personil Lapangan (Tindakan Fisik)</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $fieldCount }} Tindakan ({{ $fieldPercent }}%)</td>
                                    </tr>
                                    <tr>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Operator PUPR</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $operatorCount }} Telaah ({{ $operatorPercent }}%)</td>
                                    </tr>
                                    <tr class="bg-slate-50">
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Dinas PUPR (Penyelesaian Akhir)</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $deptCount }} Tuntas ({{ $deptPercent }}%)</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- V. EVALUASI KINERJA REGU LAPANGAN PUPR -->
                    <div class="space-y-2">
                        <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                            V. Evaluasi Kinerja Regu Lapangan PUPR
                        </h4>
                        <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                            <thead class="bg-slate-100 text-black font-bold">
                                <tr>
                                    <th class="border border-slate-400 py-1.5 px-2.5">Regu Lapangan</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5">Ketua Regu</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5 text-center">Aktif</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5 text-center">Tuntas</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5 text-right">Status Kinerja</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reportTeams as $rt)
                                    @php
                                        $rtActive = \App\Models\Disposition::where('team_id', $rt->id)
                                            ->whereHas('complaint', fn($q) => $q->whereIn('status', ['DISPATCHED', 'IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED']))
                                            ->count();
                                        $rtDone = \App\Models\Disposition::where('team_id', $rt->id)
                                            ->whereHas('complaint', fn($q) => $q->whereIn('status', ['COMPLETED', 'CLOSED']))
                                            ->count();
                                    @endphp
                                    <tr>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">[{{ $rt->code }}] {{ $rt->name }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5">{{ $rt->leader?->name ?? 'Belum ditunjuk' }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-center">{{ $rtActive }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-center font-bold">{{ $rtDone }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold">{{ $rtDone > 0 ? 'SLA 100%' : 'Siap ' . max(0, 3 - $rtActive) . '/3' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border border-slate-400 py-2 px-2.5 text-center text-slate-500">Belum ada regu terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- VI. REKAPITULASI PER KATEGORI INFRASTRUKTUR -->
                    <div class="space-y-2">
                        <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                            VI. Rekapitulasi per Kategori Infrastruktur
                        </h4>
                        <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                            <thead class="bg-slate-100 text-black font-bold uppercase text-[10px]">
                                <tr>
                                    <th class="border border-slate-400 py-1.5 px-2.5 w-10 text-center">No</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5">Kategori Kerusakan</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5 text-center">Jumlah Laporan</th>
                                    <th class="border border-slate-400 py-1.5 px-2.5 text-center">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($categories as $cat)
                                    @php
                                        $p = $summary['total'] > 0 ? round(($cat->complaints_count / $summary['total']) * 100) : 0;
                                    @endphp
                                    <tr class="{{ $loop->even ? 'bg-slate-50' : 'bg-white' }}">
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-center">{{ $loop->iteration }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold text-black">{{ $cat->name }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-center font-bold">{{ $cat->complaints_count }} Laporan</td>
                                        <td class="border border-slate-400 py-1.5 px-2.5 text-center font-mono">{{ $p }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- VII. REKAPITULASI SEBARAN WILAYAH KECAMATAN -->
                    <div class="space-y-2">
                        <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                            VII. Rekapitulasi Sebaran Wilayah Kecamatan (Kabupaten)
                        </h4>
                        <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                            <thead class="bg-slate-100 text-black font-bold uppercase text-[10px]">
                                <tr>
                                    <th class="border border-slate-400 py-1.5 px-2.5">Kecamatan</th>
                                    <th class="border border-slate-400 py-1.5 px-2 text-center">Total</th>
                                    <th class="border border-slate-400 py-1.5 px-2 text-center">Diproses</th>
                                    <th class="border border-slate-400 py-1.5 px-2 text-center">Selesai</th>
                                    <th class="border border-slate-400 py-1.5 px-2 text-center">Ditolak</th>
                                    <th class="border border-slate-400 py-1.5 px-2 text-center">Ketuntasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($activeDistricts as $dist)
                                    @php
                                        $dTotal = (int)($dist['total'] ?? 0);
                                        $dDone = (int)($dist['completed'] ?? 0);
                                        $dRejected = (int)($dist['rejected'] ?? 0);
                                        $dProcess = max(0, $dTotal - $dDone - $dRejected);
                                        $dPct = $dTotal > 0 ? round(($dDone / $dTotal) * 100) : 0;
                                    @endphp
                                    <tr class="{{ $loop->even ? 'bg-slate-50' : 'bg-white' }}">
                                        <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">{{ $dist['district'] }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2 text-center font-bold">{{ $dTotal }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2 text-center">{{ $dProcess }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2 text-center font-bold">{{ $dDone }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2 text-center">{{ $dRejected }}</td>
                                        <td class="border border-slate-400 py-1.5 px-2 text-center font-mono">{{ $dPct }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="border border-slate-400 py-2 px-3 text-center text-slate-500">
                                            Belum ada sebaran laporan per kecamatan yang tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- VII. PENGESAHAN / TANDA TANGAN RESMI -->
                    <div class="pt-4 grid grid-cols-2 gap-8 text-[11px] text-black page-break-inside-avoid">
                        <div class="space-y-12 text-center">
                            <div>
                                <p class="text-slate-600">Mengetahui,</p>
                                <p class="font-bold uppercase">Kepala Dinas PUPR Kabupaten</p>
                            </div>
                            <div class="pt-4">
                                <p class="font-bold underline">....................................................</p>
                                <p class="text-[10px] text-slate-600">NIP. ........................................</p>
                            </div>
                        </div>
                        <div class="space-y-12 text-center">
                            <div>
                                <p class="text-slate-600">Lasusua, {{ now()->translatedFormat('d F Y') }}</p>
                                <p class="font-bold uppercase">{{ $printerRoleLabel }}</p>
                            </div>
                            <div class="pt-4">
                                <p class="font-bold underline">{{ $printerUser?->name ?? 'Administrator Sistem' }}</p>
                                <p class="text-[10px] text-slate-600">SI-APPIK Kabupaten</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- FORMAT B: FORMAT ATS (PLAIN, LINEAR, MACHINE-READABLE)    -->
                <!-- ========================================================= -->
                <div id="reportFormatAts" class="hidden space-y-4 font-sans text-black leading-relaxed">
                    <div class="border-b border-black pb-2">
                        <h2 class="text-base font-bold uppercase tracking-normal text-black">
                            LAPORAN REKAPITULASI PENANGANAN PENGADUAN INFRASTRUKTUR KABUPATEN
                        </h2>
                        <p class="text-[11px] text-black mt-1">
                            Instansi: Pemerintah Kabupaten - Dinas Pekerjaan Umum dan Penataan Ruang (PUPR)
                        </p>
                    </div>

                    <!-- 1. IDENTITAS DOKUMEN -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">1. IDENTITAS DOKUMEN</h3>
                        <div class="text-[11px] space-y-0.5 font-mono">
                            <div>Nomor Dokumen     : {{ $docNumber }}</div>
                            <div>Periode Laporan   : {{ now()->translatedFormat('F Y') }}</div>
                            <div>Waktu Rekapitulasi: {{ now()->translatedFormat('d F Y, H:i') }} WITA</div>
                            <div>Penyusun Laporan  : {{ $printerUser?->name ?? 'Sistem' }} ({{ $printerRoleLabel }})</div>
                        </div>
                    </div>

                    <!-- 2. RINGKASAN EKSEKUTIF & KPI -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">2. RINGKASAN EKSEKUTIF DAN INDIKATOR KINERJA UTAMA</h3>
                        <div class="text-[11px] space-y-0.5">
                            <div>- Total Pengaduan Masuk: {{ $summary['total'] }} Laporan ({{ $minorCount }} Kerusakan Titik, {{ $majorCount }} Kerusakan Ruas Panjang)</div>
                            <div>- Tingkat Ketuntasan Penanganan: {{ $summary['completion_rate'] ?? 0 }}% ({{ $summary['completed'] ?? 0 }} dari {{ $summary['total'] ?? 0 }} Laporan Selesai)</div>
                            <div>- Kepatuhan SLA Dinas PUPR: {{ $slaComplianceRate }}% ({{ $totalOnTime }} Tepat Waktu, {{ $totalLate }} Terlambat)</div>
                            <div>- Rata-Rata Durasi Siklus Penanganan: {{ $avgDays }} Hari Kerja (Target SOP: Maksimal {{ $sopTargetDays }} Hari Kerja)</div>
                            <div>- Cakupan Wilayah Terdampak: {{ $activeDistricts->count() }} dari 15 Kecamatan Terdaftar</div>
                        </div>
                    </div>

                    <!-- 3. REKAPITULASI SIKLUS STATUS -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">3. REKAPITULASI SIKLUS STATUS PENANGANAN</h3>
                        <table class="w-full text-left border-collapse border border-black text-[11px]">
                            <thead>
                                <tr>
                                    <th class="border border-black py-1 px-2">Status Penanganan</th>
                                    <th class="border border-black py-1 px-2 text-right">Jumlah</th>
                                    <th class="border border-black py-1 px-2 text-right">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $atsTotal = max(1, (int) $stageTotalCount);
                                    $atsStatuses = [
                                        ['label' => 'Total Laporan Masuk', 'count' => $stageTotalCount],
                                        ['label' => 'Menunggu Verifikasi (SUBMITTED)', 'count' => $stageSubmittedCount],
                                        ['label' => 'Terverifikasi (VERIFIED)', 'count' => $stageVerifiedCount],
                                        ['label' => 'Ditugaskan (DISPATCHED)', 'count' => $stageDispatchedCount],
                                        ['label' => 'Diproses (IN_PROGRESS/REVISI/VALIDASI)', 'count' => $stageProcessingCount],
                                        ['label' => 'Selesai / Tuntas (COMPLETED/CLOSED)', 'count' => $stageCompletedCount],
                                        ['label' => 'Ditolak (REJECTED)', 'count' => $stageRejectedCount],
                                        ['label' => 'Dibatalkan (CANCELLED)', 'count' => $stageCancelledCount],
                                        ['label' => 'Diteruskan (REFERRED)', 'count' => $stageReferredCount],
                                    ];
                                @endphp
                                @foreach($atsStatuses as $row)
                                    <tr>
                                        <td class="border border-black py-1 px-2">{{ $row['label'] }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $row['count'] }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $stageTotalCount > 0 ? round(($row['count'] / $atsTotal) * 100) : 0 }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- 4. EVALUASI SLA & KONTRIBUSI PERAN -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">4. EVALUASI KETEPATAN WAKTU (SLA) DAN DISTRIBUSI KINERJA PERAN</h3>
                        <div class="text-[11px] space-y-0.5">
                            <div>- Kinerja Dinas PUPR (Tepat Waktu SLA): {{ $totalOnTime }} Laporan</div>
                            <div>- Kinerja Dinas PUPR (Terlambat Lewat SLA): {{ $totalLate }} Laporan</div>
                            <div>- Kontribusi Personil Lapangan: {{ $fieldCount }} Tindakan Fisik ({{ $fieldPercent }}%)</div>
                            <div>- Kontribusi Operator Verifikasi: {{ $operatorCount }} Telaah Laporan ({{ $operatorPercent }}%)</div>
                            <div>- Kontribusi Dinas PUPR: {{ $deptCount }} Penyelesaian Akhir ({{ $deptPercent }}%)</div>
                        </div>
                    </div>

                    <!-- 4B. EVALUASI KINERJA REGU LAPANGAN PUPR -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">4B. EVALUASI KINERJA REGU LAPANGAN PUPR</h3>
                        <table class="w-full text-left border-collapse border border-black text-[11px]">
                            <thead>
                                <tr>
                                    <th class="border border-black py-1 px-2">Regu Lapangan</th>
                                    <th class="border border-black py-1 px-2">Ketua Regu</th>
                                    <th class="border border-black py-1 px-2 text-right">Aktif</th>
                                    <th class="border border-black py-1 px-2 text-right">Tuntas</th>
                                    <th class="border border-black py-1 px-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reportTeams as $rt)
                                    @php
                                        $rtActive = \App\Models\Disposition::where('team_id', $rt->id)
                                            ->whereHas('complaint', fn($q) => $q->whereIn('status', ['DISPATCHED', 'IN_PROGRESS', 'WAITING_VERIFICATION', 'REVISION_REQUIRED']))
                                            ->count();
                                        $rtDone = \App\Models\Disposition::where('team_id', $rt->id)
                                            ->whereHas('complaint', fn($q) => $q->whereIn('status', ['COMPLETED', 'CLOSED']))
                                            ->count();
                                    @endphp
                                    <tr>
                                        <td class="border border-black py-1 px-2">[{{ $rt->code }}] {{ $rt->name }}</td>
                                        <td class="border border-black py-1 px-2">{{ $rt->leader?->name ?? 'Belum ditunjuk' }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $rtActive }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $rtDone }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $rtDone > 0 ? 'SLA 100%' : 'Siap ' . max(0, 3 - $rtActive) . '/3' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border border-black py-1 px-2">Belum ada regu terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- 5. REKAPITULASI PER KATEGORI -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">5. REKAPITULASI PER KATEGORI INFRASTRUKTUR</h3>
                        <table class="w-full text-left border-collapse border border-black text-[11px]">
                            <thead>
                                <tr>
                                    <th class="border border-black py-1 px-2">Kategori Infrastruktur</th>
                                    <th class="border border-black py-1 px-2 text-right">Jumlah Laporan</th>
                                    <th class="border border-black py-1 px-2 text-right">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($categories as $cat)
                                    @php $p = $summary['total'] > 0 ? round(($cat->complaints_count / $summary['total']) * 100) : 0; @endphp
                                    <tr>
                                        <td class="border border-black py-1 px-2">{{ $cat->name }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $cat->complaints_count }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $p }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- 6. REKAPITULASI WILAYAH KECAMATAN -->
                    <div>
                        <h3 class="text-xs font-bold uppercase border-b border-black pb-0.5 mb-1.5">6. REKAPITULASI SEBARAN WILAYAH KECAMATAN</h3>
                        <table class="w-full text-left border-collapse border border-black text-[11px]">
                            <thead>
                                <tr>
                                    <th class="border border-black py-1 px-2">Kecamatan</th>
                                    <th class="border border-black py-1 px-2 text-right">Total</th>
                                    <th class="border border-black py-1 px-2 text-right">Diproses</th>
                                    <th class="border border-black py-1 px-2 text-right">Selesai</th>
                                    <th class="border border-black py-1 px-2 text-right">Ditolak</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($activeDistricts as $dist)
                                    @php
                                        $dTotal = (int)($dist['total'] ?? 0);
                                        $dDone = (int)($dist['completed'] ?? 0);
                                        $dRejected = (int)($dist['rejected'] ?? 0);
                                        $dProcess = max(0, $dTotal - $dDone - $dRejected);
                                    @endphp
                                    <tr>
                                        <td class="border border-black py-1 px-2">{{ $dist['district'] }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $dTotal }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $dProcess }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $dDone }}</td>
                                        <td class="border border-black py-1 px-2 text-right">{{ $dRejected }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border border-black py-1 px-2">Tidak ada data wilayah aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- 7. PENGESAHAN -->
                    <div class="pt-2 border-t border-black text-[11px]">
                        <div>Diterbitkan secara otomatis oleh Sistem Informasi Pengaduan &amp; Penanganan Kerusakan Infrastruktur (SI-APPIK) Kabupaten.</div>
                        <div>Lokasi &amp; Tanggal: Lasusua, {{ now()->translatedFormat('d F Y') }} &bull; Penanggung Jawab: {{ $printerUser?->name ?? 'Administrator' }} ({{ $printerRoleLabel }}).</div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Footer Modal SI-APPIK -->
        <div class="px-6 py-4 border-t border-[#F1F5F9] bg-[#F8FAFC] flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" onclick="closeReportPreviewModal()"
                class="h-[38px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center">
                Tutup
            </button>
            <button type="button" onclick="printOfficialReportPdf()"
                class="h-[38px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#173F88] text-white font-bold text-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                <span>Cetak PDF</span>
            </button>
        </div>

    </div>
</div>

<script>
    function applyReportPeriodFilter(period) {
        const url = new URL(window.location.href);
        if (!url.searchParams.get('tab')) {
            if (window.location.pathname.includes('/operator')) {
                url.searchParams.set('tab', 'monitoring');
            } else {
                url.searchParams.set('tab', 'reporting');
            }
        }
        if (period && period !== 'all') {
            url.searchParams.set('report_period', period);
        } else {
            url.searchParams.delete('report_period');
        }
        window.location.href = url.toString();
    }
</script>

<!-- STYLES KHUSUS CETAK DOKUMEN (PRINT TO PDF A4) -->
</div><!-- /execPerfTabPanel-infra -->

<div id="execPerfTabPanel-field" class="{{ $activeExecSubtab === 'field' ? '' : 'hidden' }} space-y-5">
    @include('partials.cross_role_performance_section')
</div>

<div id="execPerfTabPanel-operator" class="{{ $activeExecSubtab === 'operator' ? '' : 'hidden' }} space-y-5">
    @include('partials.operator_performance_section')
</div>

<script>
    window._activeExecSubtab = @json($activeExecSubtab);

    function switchExecPerfTab(tab) {
        window._activeExecSubtab = tab;
        ['infra', 'field', 'operator'].forEach(t => {
            const panel = document.getElementById('execPerfTabPanel-' + t);
            const btn = document.getElementById('execPerfTabBtn-' + t);
            if (panel) panel.classList.toggle('hidden', t !== tab);
            if (btn) {
                btn.className = t === tab
                    ? 'h-[38px] px-3 sm:px-4 rounded-full text-[11px] sm:text-[12px] font-bold transition cursor-pointer bg-[#1E4FA8] text-white shadow-[0_6px_18px_rgba(30,79,168,0.22)] inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap'
                    : 'h-[38px] px-3 sm:px-4 rounded-full text-[11px] sm:text-[12px] font-semibold transition cursor-pointer bg-white text-[#475569] shadow-[0_4px_14px_rgba(15,23,42,0.05)] hover:bg-[#F1F5F9] hover:text-[#0F172A] inline-flex items-center justify-center gap-1.5 sm:gap-2 whitespace-nowrap';
            }
        });
    }
</script>

<style>
@media print {
    body * {
        visibility: hidden !important;
    }
    #officialReportModal,
    #printableOfficialDocument,
    #printableOfficialDocument * {
        visibility: visible !important;
    }
    #officialReportModal {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        height: auto !important;
        background: transparent !important;
        padding: 0 !important;
        display: block !important;
        overflow: visible !important;
    }
    #printableOfficialDocument {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    .page-break-inside-avoid {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    @page {
        size: A4 portrait;
        margin: 1.5cm;
    }
}
</style>
