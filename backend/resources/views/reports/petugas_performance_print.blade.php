<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kinerja {{ $mode === 'team' ? 'Regu Lapangan' : 'Personil Lapangan' }} — SI-APPIK</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon-siappik.svg') }}?v=7">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-siappik.png') }}?v=7">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=7">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        outfit: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background-color: #EEF3FA;
            color: #0F172A;
        }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .page-break-inside-avoid { break-inside: avoid; page-break-inside: avoid; }
        @media print {
            .no-print { display: none !important; }
            body { background: #FFFFFF !important; padding: 0 !important; }
            .doc-shell {
                box-shadow: none !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .doc-sheet { padding: 0 !important; }
        }
        @page { size: A4 portrait; margin: 1.4cm; }
    </style>
</head>
@php
    $taskList = $tasks instanceof \Illuminate\Support\Collection ? $tasks : collect($tasks ?? []);
    $totalLaporan = $taskList->count();
    $titikCount = $taskList->where('damage_type', '!=', 'major')->count();
    $ruasCount = $taskList->where('damage_type', 'major')->count();

    $cntDitugaskan = $taskList->where('status', 'DISPATCHED')->count();
    $cntDikerjakan = $taskList->where('status', 'IN_PROGRESS')->count();
    $cntValidasi   = $taskList->where('status', 'WAITING_VERIFICATION')->count();
    $cntRevisi     = $taskList->where('status', 'REVISION_REQUIRED')->count();
    $cntSelesai    = $taskList->whereIn('status', ['COMPLETED', 'CLOSED'])->count();
    $cntOther      = max(0, $totalLaporan - ($cntDitugaskan + $cntDikerjakan + $cntValidasi + $cntRevisi + $cntSelesai));
    $completionRate = $totalLaporan > 0 ? round(($cntSelesai / $totalLaporan) * 100, 1) : 0;
    $statusBase = max(1, $totalLaporan);

    $categoryBreakdown = $taskList
        ->groupBy(fn ($t) => $t->category?->name ?? 'Umum')
        ->map(fn ($items, $name) => ['name' => $name, 'count' => $items->count()])
        ->sortByDesc('count')
        ->values();

    if ($categoryBreakdown->isEmpty()) {
        $categoryBreakdown = collect([
            ['name' => 'Jalan & Jembatan', 'count' => 0],
            ['name' => 'Fasilitas Umum Lainnya', 'count' => 0],
        ]);
    }

    $entityRows = $mode === 'team' ? ($allTeamMetrics ?? []) : ($allOfficerMetrics ?? []);
    $entityCount = count($entityRows);
    $singleMetric = $mode === 'team' ? ($teamMetric ?? null) : ($individualMetric ?? null);

    $avgScore = !empty($isAll)
        ? ($entityCount > 0 ? round(array_sum(array_column($entityRows, 'score')) / $entityCount, 1) : 0)
        : ($singleMetric['score'] ?? 0);

    $respVals = !empty($isAll)
        ? array_values(array_filter(array_column($entityRows, 'avg_response_hours'), fn ($v) => $v !== null))
        : (isset($singleMetric['avg_response_hours']) && $singleMetric['avg_response_hours'] !== null ? [$singleMetric['avg_response_hours']] : []);
    $repVals = !empty($isAll)
        ? array_values(array_filter(array_column($entityRows, 'avg_repair_hours'), fn ($v) => $v !== null))
        : (isset($singleMetric['avg_repair_hours']) && $singleMetric['avg_repair_hours'] !== null ? [$singleMetric['avg_repair_hours']] : []);
    $ratingVals = $taskList->pluck('rating.rating')->filter()->values();

    $avgRespHours = !empty($respVals) ? round(array_sum($respVals) / count($respVals), 1) : null;
    $avgRepHours = !empty($repVals) ? round(array_sum($repVals) / count($repVals), 1) : null;
    $avgRating = $ratingVals->isNotEmpty() ? round($ratingVals->avg(), 1) : null;

    $totalActiveQuota = !empty($isAll) && $mode === 'team'
        ? array_sum(array_column($entityRows, 'active_quota'))
        : ($singleMetric['active_quota'] ?? ($cntDitugaskan + $cntDikerjakan));
    $totalRevisions = !empty($isAll)
        ? array_sum(array_column($entityRows, 'revision_count'))
        : ($singleMetric['revision_count'] ?? 0);

    $firstPassVals = !empty($isAll)
        ? array_values(array_map(fn ($r) => $r['first_pass_rate'] ?? 0, array_filter($entityRows, fn ($r) => ($r['total_tasks'] ?? 0) > 0)))
        : ($singleMetric ? [$singleMetric['first_pass_rate'] ?? 0] : []);
    $avgFirstPass = !empty($firstPassVals) ? round(array_sum($firstPassVals) / count($firstPassVals), 1) : 100.0;

    $displayPrinterName = $printerName ?? (auth()->user()?->name ?? 'Sistem SI-APPIK');
    $displayPrinterRole = $printerRoleLabel ?? 'Pejabat Berwenang';
    $displayDocNumber = $docNumber ?? ('LAP-' . ($mode === 'team' ? 'REGU' : 'PERSONIL') . '/' . now('Asia/Makassar')->format('Y/m') . '/' . str_pad((string) $totalLaporan, 3, '0', STR_PAD_LEFT));
    $printedAt = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i');
    $signedDate = now('Asia/Makassar')->locale('id')->translatedFormat('d F Y');

    $docTitle = match (true) {
        !empty($isAll) && $mode === 'team' => 'Laporan Rekapitulasi Kinerja & Penanganan Seluruh Regu Lapangan',
        !empty($isAll) && $mode !== 'team' => 'Laporan Rekapitulasi Kinerja & Penanganan Seluruh Personil Lapangan',
        $mode === 'team' => 'Laporan Kinerja & Penanganan Regu Lapangan',
        default => 'Laporan Kinerja & Penanganan Personil Lapangan',
    };

    $listSectionNum = !empty($isAll) ? 'VI' : 'V';
    $signSectionRole = !empty($isAll)
        ? 'Penanggung Jawab Rekapitulasi'
        : ($mode === 'team' ? 'Ketua Regu Lapangan' : 'Personil Lapangan');
    $signPersonName = !empty($isAll)
        ? $displayPrinterName
        : ($mode === 'team' ? ($teamMetric['leader_name'] ?? '-') : ($individualMetric['name'] ?? '-'));
@endphp
<body class="py-6 px-3 sm:px-6 text-[#0F172A]">
    <!-- Shell Pratinjau Selaras Modal SI-APPIK -->
    <div class="doc-shell max-w-4xl mx-auto bg-white rounded-[20px] shadow-[0_24px_64px_rgba(6,27,68,0.14)] overflow-hidden">

        <!-- Header Aksi Pratinjau (Hilang Saat Cetak) -->
        <div class="no-print px-6 py-4 border-b border-[#F1F5F9] flex flex-wrap items-center justify-between gap-3 bg-white">
            <div class="min-w-0">
                <h1 class="font-outfit font-bold text-[16px] text-[#0F172A] truncate">
                    Pratinjau Dokumen Laporan Kinerja
                </h1>
                <p class="text-[11.5px] text-[#64748B] truncate mt-0.5">
                    Format Profesional Kedinasan &bull; Kabupaten &bull; {{ $displayDocNumber }}
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                    onclick="window.close(); setTimeout(() => { if (!window.closed) { if (window.history.length > 1) history.back(); else window.location.href = '{{ route('petugas.dashboard', ['tab' => 'performance']) }}'; } }, 120);"
                    class="h-[38px] px-5 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white font-semibold text-xs transition inline-flex items-center justify-center cursor-pointer">
                    Tutup
                </button>
                <button type="button" onclick="window.print()"
                    class="h-[38px] px-5 rounded-full bg-[#1E4FA8] hover:bg-[#173F88] text-white font-bold text-xs transition inline-flex items-center justify-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                        <rect x="6" y="14" width="12" height="8" rx="1"/>
                    </svg>
                    <span>Cetak PDF</span>
                </button>
            </div>
        </div>

        <!-- Isi Dokumen Resmi -->
        <div class="doc-sheet p-5 sm:p-8 space-y-5 text-black text-xs">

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
                    <h3 class="font-outfit font-bold text-sm sm:text-[15px] text-black uppercase leading-snug">
                        {{ $docTitle }}
                    </h3>
                    <p class="text-[11px] text-slate-700">
                        Periode Pelaporan: <strong>{{ $periodLabel ?? 'Semua Periode' }}</strong> &bull;
                        No. Dokumen: <span class="font-mono font-semibold">{{ $displayDocNumber }}</span>
                    </p>
                </div>
                <div class="sm:text-right text-[10.5px] text-slate-700 shrink-0 space-y-0.5">
                    <div>Dicetak: <strong class="font-mono text-black">{{ $printedAt }} WITA</strong></div>
                    <div>Oleh: <strong class="text-black">{{ $displayPrinterName }}</strong> ({{ $displayPrinterRole }})</div>
                </div>
            </div>

            @if(empty($isAll) && (($mode === 'team' && $teamMetric) || ($mode !== 'team' && $individualMetric)))
            <!-- IDENTITAS ENTITAS (MODE 1 REGU / 1 PERSONIL) -->
            <div class="w-full overflow-x-auto">
                <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                    <tbody>
                        @if($mode === 'team' && $teamMetric)
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black w-1/3">Nama &amp; Kode Regu</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 font-semibold text-black">{{ $teamMetric['team_name'] }} ({{ $teamMetric['team_code'] }})</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black">Ketua Regu &amp; Personil</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 text-slate-800">{{ $teamMetric['leader_name'] }} &bull; {{ $teamMetric['members_count'] }} Personil Aktif &bull; Kuota {{ $teamMetric['active_quota'] }}/3</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black">Wilayah Tugas</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 text-slate-800">{{ $teamMetric['district'] }}</td>
                        </tr>
                        @elseif($individualMetric)
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black w-1/3">Nama Personil</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 font-semibold text-black">{{ $individualMetric['name'] }}</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black">Email &amp; Telepon</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 text-slate-800">{{ $individualMetric['email'] }} &bull; {{ $individualMetric['phone'] }}</td>
                        </tr>
                        <tr>
                            <td class="border border-slate-400 bg-slate-100 px-2.5 py-1.5 font-bold text-black">Regu &amp; Jabatan</td>
                            <td class="border border-slate-400 px-2.5 py-1.5 text-slate-800">{{ $individualMetric['team_name'] }} ({{ $individualMetric['team_role'] }})</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @endif

            <!-- I. RINGKASAN EKSEKUTIF & INDIKATOR KINERJA UTAMA (KPI) -->
            <div class="space-y-2">
                <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                    I. Ringkasan Eksekutif &amp; Indikator Kinerja Utama (KPI)
                </h4>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="p-2.5 border border-slate-300 bg-slate-50">
                        <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Total Laporan Ditangani</span>
                        <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $totalLaporan }} Laporan</span>
                        <span class="text-[9.5px] text-slate-500">{{ $titikCount }} Titik &bull; {{ $ruasCount }} Ruas</span>
                    </div>
                    <div class="p-2.5 border border-slate-300 bg-slate-50">
                        <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Tingkat Ketuntasan</span>
                        <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $completionRate }}%</span>
                        <span class="text-[9.5px] text-slate-500">{{ $cntSelesai }} Laporan Selesai</span>
                    </div>
                    <div class="p-2.5 border border-slate-300 bg-slate-50">
                        @if(!empty($isAll))
                            <span class="text-[9.5px] font-bold text-slate-600 uppercase block">{{ $mode === 'team' ? 'Total Regu' : 'Total Personil' }}</span>
                            <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $entityCount }} {{ $mode === 'team' ? 'Regu' : 'Orang' }}</span>
                            <span class="text-[9.5px] text-slate-500">{{ $mode === 'team' ? ($totalActiveQuota . ' Tugas Aktif') : ('Total Revisi: ' . $totalRevisions) }}</span>
                        @else
                            <span class="text-[9.5px] font-bold text-slate-600 uppercase block">Rata-Rata Perbaikan</span>
                            <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $avgRepHours !== null ? $avgRepHours . ' Jam' : '-' }}</span>
                            <span class="text-[9.5px] text-slate-500">Respon: {{ $avgRespHours !== null ? $avgRespHours . ' Jam' : '-' }}</span>
                        @endif
                    </div>
                    <div class="p-2.5 border border-slate-300 bg-slate-50">
                        <span class="text-[9.5px] font-bold text-slate-600 uppercase block">{{ !empty($isAll) ? 'Rata-Rata Skor' : 'Skor Kinerja' }}</span>
                        <span class="font-outfit font-extrabold text-base text-black block mt-0.5">{{ $avgScore }} / 100</span>
                        <span class="text-[9.5px] text-slate-500">Lolos 1x: {{ $avgFirstPass }}% &bull; Rating: {{ $avgRating !== null ? $avgRating . '/5' : '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- II. REKAPITULASI SIKLUS STATUS LAPORAN -->
            <div class="space-y-2">
                <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                    II. Rekapitulasi Siklus Status Laporan Ditangani
                </h4>
                <div class="w-full overflow-x-auto">
                    <table class="w-full text-left border-collapse border border-slate-400 text-[9.5px] sm:text-[11px]">
                        <thead class="bg-slate-100 text-black font-bold uppercase text-[8.5px] sm:text-[10px]">
                            <tr>
                                <th class="border border-slate-400 py-1.5 px-2">Total</th>
                                <th class="border border-slate-400 py-1.5 px-1.5 text-center">Ditugaskan</th>
                                <th class="border border-slate-400 py-1.5 px-1.5 text-center">Dikerjakan</th>
                                <th class="border border-slate-400 py-1.5 px-1.5 text-center">Validasi AI</th>
                                <th class="border border-slate-400 py-1.5 px-1.5 text-center">Revisi</th>
                                <th class="border border-slate-400 py-1.5 px-1.5 text-center">Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-slate-400 py-2 px-2 font-bold text-black">{{ $totalLaporan }} (100%)</td>
                                <td class="border border-slate-400 py-2 px-1.5 text-center font-semibold">{{ $cntDitugaskan }}</td>
                                <td class="border border-slate-400 py-2 px-1.5 text-center font-semibold">{{ $cntDikerjakan }}</td>
                                <td class="border border-slate-400 py-2 px-1.5 text-center font-semibold">{{ $cntValidasi }}</td>
                                <td class="border border-slate-400 py-2 px-1.5 text-center font-semibold">{{ $cntRevisi }}</td>
                                <td class="border border-slate-400 py-2 px-1.5 text-center font-bold">{{ $cntSelesai }} ({{ $completionRate }}%)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @if($cntOther > 0)
                    <p class="text-[10px] text-slate-600">Catatan: Terdapat {{ $cntOther }} laporan berstatus lainnya (mis. dibatalkan/ditolak) dalam riwayat penugasan.</p>
                @endif
            </div>

            <!-- III. SEBARAN KATEGORI & IV. BENTUK KERUSAKAN & WAKTU PENANGANAN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 page-break-inside-avoid">
                <div class="space-y-1.5">
                    <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                        III. Sebaran Kategori Laporan
                    </h4>
                    <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                        <tbody>
                            @foreach($categoryBreakdown as $cat)
                                @php $cp = $totalLaporan > 0 ? round(($cat['count'] / $statusBase) * 100) : 0; @endphp
                                <tr>
                                    <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">{{ $cat['name'] }}</td>
                                    <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold whitespace-nowrap">{{ $cat['count'] }} Laporan ({{ $cp }}%)</td>
                                </tr>
                            @endforeach
                            <tr class="bg-slate-50">
                                <td class="border border-slate-400 py-1.5 px-2.5 font-bold">Total Laporan</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold whitespace-nowrap">{{ $totalLaporan }} Laporan (100%)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="space-y-1.5">
                    <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                        IV. Bentuk Kerusakan &amp; Mutu Penanganan
                    </h4>
                    <table class="w-full text-left border-collapse border border-slate-400 text-[11px]">
                        <tbody>
                            <tr>
                                <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Kerusakan Titik / Ruas</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold whitespace-nowrap">{{ $titikCount }} Titik / {{ $ruasCount }} Ruas</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-400 py-1.5 px-2.5 font-semibold">Rata-Rata Respon / Perbaikan</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold whitespace-nowrap">
                                    {{ $avgRespHours !== null ? $avgRespHours . ' jam' : '-' }} /
                                    {{ $avgRepHours !== null ? $avgRepHours . ' jam' : '-' }}
                                </td>
                            </tr>
                            <tr class="bg-slate-50">
                                <td class="border border-slate-400 py-1.5 px-2.5 font-bold">Lolos 1x Validasi &amp; Rating</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold whitespace-nowrap">{{ $avgFirstPass }}% &bull; {{ $avgRating !== null ? $avgRating . '/5' : '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- V. REKAP KINERJA REGU / PERSONIL (MODE REKAPITULASI SEMUA) -->
            @if(!empty($isAll))
            <div class="space-y-2 page-break-inside-avoid">
                <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black border-b border-slate-300 pb-1">
                    V. {{ $mode === 'team' ? 'Rekapitulasi Kinerja Seluruh Regu Lapangan' : 'Rekapitulasi Kinerja Seluruh Personil Lapangan' }}
                </h4>
                <div class="w-full overflow-x-auto">
                    @if($mode === 'team')
                    <table class="w-full text-left border-collapse border border-slate-400 text-[10.5px] sm:text-[11px]">
                        <thead class="bg-slate-100 text-black font-bold uppercase text-[9px] sm:text-[10px]">
                            <tr>
                                <th class="border border-slate-400 py-1.5 px-2.5">Regu Lapangan</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Tuntas / Total</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Kuota</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Respon / Perbaikan</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Lolos 1x</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Rating</th>
                                <th class="border border-slate-400 py-1.5 px-2.5 text-right">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allTeamMetrics as $tm)
                            <tr class="{{ $loop->even ? 'bg-slate-50' : 'bg-white' }}">
                                <td class="border border-slate-400 py-1.5 px-2.5">
                                    <div class="font-bold text-black">{{ $tm['team_name'] }}</div>
                                    <div class="text-[10px] text-slate-600">{{ $tm['team_code'] }} &bull; Ketua: {{ $tm['leader_name'] }} ({{ $tm['members_count'] }} org)</div>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-bold text-black">
                                    {{ $tm['completed'] }}/{{ $tm['total_tasks'] }}
                                    <span class="block text-[9.5px] font-normal text-slate-600">{{ $tm['completion_rate'] }}%</span>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold">{{ $tm['active_quota'] }}/3</td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center whitespace-nowrap">
                                    {{ $tm['avg_response_hours'] !== null ? $tm['avg_response_hours'] . 'j' : '-' }} /
                                    {{ $tm['avg_repair_hours'] !== null ? $tm['avg_repair_hours'] . 'j' : '-' }}
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold">{{ $tm['first_pass_rate'] }}%</td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold">{{ $tm['avg_rating'] !== null ? $tm['avg_rating'] . '/5' : '-' }}</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold text-black">{{ $tm['score'] }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="border border-slate-400 py-4 px-3 text-center text-slate-500">Belum ada data regu lapangan tercatat.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @else
                    <table class="w-full text-left border-collapse border border-slate-400 text-[10.5px] sm:text-[11px]">
                        <thead class="bg-slate-100 text-black font-bold uppercase text-[9px] sm:text-[10px]">
                            <tr>
                                <th class="border border-slate-400 py-1.5 px-2.5">Nama Personil</th>
                                <th class="border border-slate-400 py-1.5 px-2.5">Regu &amp; Peran</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Tuntas / Total</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Perbaikan</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Revisi</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Rating</th>
                                <th class="border border-slate-400 py-1.5 px-2.5 text-right">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($allOfficerMetrics as $of)
                            <tr class="{{ $loop->even ? 'bg-slate-50' : 'bg-white' }}">
                                <td class="border border-slate-400 py-1.5 px-2.5">
                                    <div class="font-bold text-black">{{ $of['name'] }}</div>
                                    <div class="text-[10px] text-slate-600">{{ $of['email'] }}</div>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2.5">
                                    <div class="font-semibold text-black">{{ $of['team_name'] }}</div>
                                    <div class="text-[10px] text-slate-600">{{ $of['team_role'] }}</div>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-bold">{{ $of['completed'] }}/{{ $of['total_tasks'] }}</td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center whitespace-nowrap">{{ $of['avg_repair_hours'] !== null ? $of['avg_repair_hours'] . ' jam' : '-' }}</td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold">{{ $of['revision_count'] }}</td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold">{{ $of['avg_rating'] !== null ? $of['avg_rating'] . '/5' : '-' }}</td>
                                <td class="border border-slate-400 py-1.5 px-2.5 text-right font-bold text-black">{{ $of['score'] }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="border border-slate-400 py-4 px-3 text-center text-slate-500">Belum ada data personil lapangan tercatat.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
            @endif

            <!-- DAFTAR INTI LAPORAN YANG DITANGANI (TAMPIL DI SEMUA MODE) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2 border-b border-slate-300 pb-1">
                    <h4 class="font-outfit font-bold text-xs uppercase tracking-wider text-black">
                        {{ $listSectionNum }}. Daftar Laporan yang Masuk &amp; Ditangani
                    </h4>
                    <span class="text-[10.5px] font-bold text-slate-700">{{ $totalLaporan }} Laporan</span>
                </div>
                <div class="w-full overflow-x-auto">
                    <table class="w-full text-left border-collapse border border-slate-400 text-[10px] sm:text-[10.5px]">
                        <thead class="bg-slate-100 text-black font-bold uppercase text-[9px] sm:text-[9.5px]">
                            <tr>
                                <th class="border border-slate-400 py-1.5 px-2 text-center w-8">No</th>
                                <th class="border border-slate-400 py-1.5 px-2 whitespace-nowrap">Kode &amp; Masuk</th>
                                <th class="border border-slate-400 py-1.5 px-2.5">Laporan &amp; Lokasi Kerusakan</th>
                                <th class="border border-slate-400 py-1.5 px-2">Kategori</th>
                                <th class="border border-slate-400 py-1.5 px-2">Regu / Pelaksana</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center">Status</th>
                                <th class="border border-slate-400 py-1.5 px-2 text-center whitespace-nowrap">Tuntas / Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($taskList as $t)
                            @php
                                $isMajor = strtolower((string) ($t->damage_type ?? 'minor')) === 'major';
                                $damageLabel = $isMajor ? 'Ruas' : 'Titik';
                                if ($isMajor && !empty($t->road_length)) {
                                    $damageLabel .= ' (' . $t->road_length . ' m)';
                                }
                                $reportedAt = $t->created_at
                                    ? \Carbon\Carbon::parse($t->created_at)->timezone('Asia/Makassar')->format('d/m/Y')
                                    : '-';
                                $doneAtObj = null;
                                if (in_array($t->status, ['COMPLETED', 'CLOSED'], true)) {
                                    $doneAtObj = $t->statusHistories?->last(fn ($h) => $h->to_status === 'COMPLETED')?->created_at ?? $t->updated_at;
                                }
                                $doneAt = $doneAtObj
                                    ? \Carbon\Carbon::parse($doneAtObj)->timezone('Asia/Makassar')->format('d/m/Y')
                                    : '-';
                                $teamLabel = $t->latestDisposition?->team?->name ?? '-';
                                $assigneeLabel = $t->latestDisposition?->assignee?->name
                                    ?? $t->latestDisposition?->team?->leader?->name
                                    ?? null;
                                $cleanAddress = preg_replace('/Kabupaten\s+Kolaka\s+Utara/i', 'Kabupaten', (string) ($t->address ?? '-'));
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-slate-50' : 'bg-white' }}">
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-semibold align-top">{{ $loop->iteration }}</td>
                                <td class="border border-slate-400 py-1.5 px-2 whitespace-nowrap align-top">
                                    <div class="font-mono font-bold text-black">#{{ $t->public_code }}</div>
                                    <div class="text-[9.5px] text-slate-600 mt-0.5">{{ $reportedAt }}</div>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2.5 align-top">
                                    <div class="font-bold text-black leading-snug">{{ $t->title }}</div>
                                    <div class="text-[9.5px] text-slate-600 mt-0.5 leading-snug">{{ $cleanAddress }}</div>
                                    <div class="text-[9.5px] font-semibold text-slate-700 mt-0.5">Tipe: {{ $damageLabel }}</div>
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-slate-800 align-top">
                                    {{ $t->category?->name ?? 'Umum' }}
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 align-top">
                                    <div class="font-semibold text-black leading-snug">{{ $teamLabel }}</div>
                                    @if($assigneeLabel)
                                        <div class="text-[9.5px] text-slate-600 mt-0.5">{{ $assigneeLabel }}</div>
                                    @endif
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center font-bold text-black whitespace-nowrap align-top">
                                    {{ \App\Services\PerformanceMetricsService::statusLabelId($t->status) }}
                                </td>
                                <td class="border border-slate-400 py-1.5 px-2 text-center whitespace-nowrap align-top">
                                    <div class="font-semibold text-black">{{ $doneAt }}</div>
                                    <div class="text-[9.5px] text-slate-600 mt-0.5">{{ $t->rating ? 'Rating ' . $t->rating->rating . '/5' : '-' }}</div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="border border-slate-400 py-5 px-3 text-center text-slate-500">
                                    Belum ada laporan yang masuk atau ditangani pada periode ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PENGESAHAN / TANDA TANGAN RESMI -->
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
                        <p class="text-slate-600">Lasusua, {{ $signedDate }}</p>
                        <p class="font-bold uppercase">{{ $signSectionRole }}</p>
                    </div>
                    <div class="pt-4">
                        <p class="font-bold underline">{{ $signPersonName }}</p>
                        <p class="text-[10px] text-slate-600">SI-APPIK Kabupaten</p>
                    </div>
                </div>
            </div>

        </div>

    </div>
</body>
</html>
