@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem - SI-APPIK')
@section('header_title', 'Log Aktivitas Sistem')
@section('header_badge', 'Riwayat Audit & Jejak Mutasi Data')

@section('content')
<style>
    #siappikDatePickerPopover button:focus-visible {
        outline: 2px solid #1E3A8A;
        outline-offset: 2px;
    }
</style>
@php
    $todayStr = \Carbon\Carbon::now('Asia/Makassar')->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm:ss') . ' WITA';

    $formatAuditSummary = function ($log): string {
        $action = strtolower((string) ($log->action ?? ''));
        $data = is_array($log->after_json) ? $log->after_json : (json_decode((string) $log->after_json, true) ?: []);
        $reason = !empty($data['reason']) ? ' (Alasan: ' . $data['reason'] . ')' : '';

        return match ($action) {
            'user.created' => 'Mendaftarkan akun baru' . (!empty($data['role']) ? ' dengan peran ' . $data['role'] : ''),
            'user.updated' => 'Memperbarui data akun' . (!empty($data['role']) ? ' (peran: ' . $data['role'] . ')' : ''),
            'user.password_reset' => 'Mereset kata sandi akun pengguna',
            'user.deactivated' => 'Menonaktifkan akun pengguna' . $reason,
            'user.reactivated' => 'Mengaktifkan kembali akun pengguna' . $reason,
            'complaint.submitted' => 'Mengirim laporan pengaduan baru',
            'complaint.verified' => 'Melakukan verifikasi laporan pengaduan',
            'complaint.dispatched' => 'Melakukan penugasan laporan ke regu lapangan',
            'complaint.started' => 'Memulai pengerjaan perbaikan di lapangan',
            'complaint.finished' => 'Mengirim bukti penyelesaian perbaikan lapangan',
            'complaint.completed' => 'Menyatakan perbaikan laporan selesai (validasi tuntas)',
            'complaint.revision_required' => 'Meminta revisi pengerjaan lapangan' . $reason,
            'complaint.rejected' => 'Menolak laporan pengaduan' . $reason,
            'complaint.cancelled' => 'Membatalkan laporan pengaduan' . $reason,
            'settings.updated' => 'Memperbarui pengaturan ambang AI & validasi lokasi',
            'dispatch_mode.updated' => 'Mengubah mode penugasan regu' . (!empty($data['dispatch_mode']) ? ' menjadi ' . $data['dispatch_mode'] : ''),
            'team.created' => 'Membentuk regu lapangan baru',
            'team.updated' => 'Memperbarui informasi regu lapangan',
            'team_member_added_by_pengawas', 'team.member_added' => 'Menambahkan anggota ke regu lapangan',
            'team_member_removed_by_pengawas', 'team.member_removed' => 'Mengeluarkan anggota dari regu lapangan',
            default => (function () use ($action, $data, $reason) {
                if (str_contains($action, 'password')) return 'Melakukan perubahan atau reset kata sandi akun';
                if (str_contains($action, 'user')) return 'Melakukan perubahan pada data akun pengguna' . $reason;
                if (str_contains($action, 'dispatch')) return 'Melakukan validasi dan penugasan regu lapangan';
                if (str_contains($action, 'verif')) return 'Melakukan validasi laporan pengaduan';
                if (str_contains($action, 'complete') || str_contains($action, 'finish')) return 'Menyelesaikan perbaikan laporan di lapangan';
                if (str_contains($action, 'cancel')) return 'Membatalkan laporan pengaduan' . $reason;
                if (str_contains($action, 'reject')) return 'Menolak laporan pengaduan' . $reason;
                if (empty($data)) return 'Aktivitas sistem tercatat';
                $parts = [];
                foreach ($data as $k => $v) {
                    if ($v === null || $v === '') continue;
                    $val = is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v);
                    $parts[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . $val;
                }
                return $parts ? implode(' · ', $parts) : 'Aktivitas sistem tercatat';
            })(),
        };
    };
@endphp

<div class="pt-6 pb-4 space-y-5">
    <!-- Kartu Terpadu Filter & Tabel Log Aktivitas (Borderless Modern Clean UI) -->
    <div class="rounded-[16px] p-5 sm:p-6 bg-white shadow-[0_6px_26px_rgba(15,23,42,0.05)] space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h3 class="font-outfit font-bold text-[17px] text-[#0F172A] leading-tight">Riwayat Audit Aktivitas</h3>
                <span class="h-[24px] px-3 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[11px] font-bold inline-flex items-center">
                    {{ method_exists($logs, 'total') ? $logs->total() : $logs->count() }} Catatan
                </span>
            </div>
            @if(request()->hasAny(['action', 'actor', 'from', 'to']))
                <a href="{{ route('admin.activity') }}"
                   class="self-start sm:self-auto h-[36px] px-4 rounded-full bg-[#334155] hover:bg-[#1E293B] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset Filter</span>
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.activity') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <input type="text" name="action" value="{{ request('action') }}" placeholder="Aksi (mis. VERIFY, WORK_FINISHED)..."
                   class="w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] text-[#0F172A] placeholder:text-[#64748B] focus:bg-[#EEF3FA] focus:outline-none transition" />
            <input type="text" name="actor" value="{{ request('actor') }}" placeholder="Nama aktor / petugas..."
                   class="w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] text-[#0F172A] placeholder:text-[#64748B] focus:bg-[#EEF3FA] focus:outline-none transition" />
            <div class="relative w-full" data-siappik-datepicker data-placeholder="Dari tanggal" data-role="from">
                <input type="hidden" name="from" value="{{ request('from') }}">
                <button type="button"
                        aria-haspopup="dialog" aria-expanded="false" aria-controls="siappikDatePickerPopover"
                        class="dp-trigger w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] hover:bg-[#E2E8F0] focus:bg-[#EEF3FA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2 text-left flex items-center justify-between gap-2 transition cursor-pointer">
                    <span class="dp-label truncate {{ request('from') ? 'text-[#0F172A] font-semibold' : 'text-[#64748B] font-normal' }}">
                        {{ request('from') ? \Carbon\Carbon::parse(request('from'))->format('d/m/Y') : 'Dari tanggal' }}
                    </span>
                    <span class="flex items-center gap-1 shrink-0">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                    </span>
                </button>
            </div>
            <div class="relative w-full" data-siappik-datepicker data-placeholder="Sampai tanggal" data-role="to">
                <input type="hidden" name="to" value="{{ request('to') }}">
                <button type="button"
                        aria-haspopup="dialog" aria-expanded="false" aria-controls="siappikDatePickerPopover"
                        class="dp-trigger w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] hover:bg-[#E2E8F0] focus:bg-[#EEF3FA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E3A8A] focus-visible:ring-offset-2 text-left flex items-center justify-between gap-2 transition cursor-pointer">
                    <span class="dp-label truncate {{ request('to') ? 'text-[#0F172A] font-semibold' : 'text-[#64748B] font-normal' }}">
                        {{ request('to') ? \Carbon\Carbon::parse(request('to'))->format('d/m/Y') : 'Sampai tanggal' }}
                    </span>
                    <span class="flex items-center gap-1 shrink-0">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#1E4FA8]"></i>
                    </span>
                </button>
            </div>
            <button type="submit"
                    class="w-full h-[38px] rounded-full bg-[#1E4FA8] hover:bg-[#173F88] px-4 text-xs font-bold text-white flex items-center justify-center gap-1.5 transition cursor-pointer">
                <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                <span>Saring Data</span>
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-[#F8FAFC] text-[11px] font-bold text-[#64748B] uppercase tracking-wider">
                        <th class="px-4 py-3 whitespace-nowrap rounded-l-[10px]">Waktu</th>
                        <th class="px-4 py-3 whitespace-nowrap">Aktor</th>
                        <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                        <th class="px-4 py-3 whitespace-nowrap">Objek</th>
                        <th class="px-4 py-3">Keterangan Aktivitas</th>
                        <th class="px-4 py-3 whitespace-nowrap text-right rounded-r-[10px]">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F1F5F9]">
                    @forelse($logs as $log)
                        @php
                            $actUpper = strtoupper((string) ($log->action ?? ''));
                            $actBadgeClass = str_contains($actUpper, 'REJECT') || str_contains($actUpper, 'DELETE') || str_contains($actUpper, 'DEACTIVATE')
                                ? 'bg-[#FEF2F2] text-[#DC2626]'
                                : (str_contains($actUpper, 'VALIDATED') || str_contains($actUpper, 'COMPLETE') || str_contains($actUpper, 'REACTIVATE')
                                    ? 'bg-[#ECFDF5] text-[#047857]'
                                    : 'bg-[#EEF3FA] text-[#1E4FA8]');
                        @endphp
                        <tr class="hover:bg-[#F8FAFC] transition">
                            <td class="px-4 py-3.5 whitespace-nowrap font-mono text-[11px] text-[#64748B]">
                                {{ $log->created_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-[#0F172A] whitespace-nowrap">
                                {{ $log->actor?->name ?? 'Sistem' }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center h-[24px] px-2.5 rounded-full font-mono text-[10px] font-bold {{ $actBadgeClass }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap font-semibold text-[#0F172A]">
                                {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                            </td>
                            <td class="px-4 py-3.5 text-[#334155] font-normal max-w-[420px] leading-relaxed">
                                {{ $formatAuditSummary($log) }}
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono text-[11px] text-[#64748B] whitespace-nowrap">
                                {{ $log->ip ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-xs text-[#64748B]">
                                Belum ada aktivitas tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->total() > 0)
            @php
                $curPage = $logs->currentPage();
                $lastPage = $logs->lastPage();
                $btnBase = 'h-8 min-w-[32px] px-3 rounded-full border-0 text-[12px] font-semibold transition-colors inline-flex items-center justify-center';
                $btnIdle = $btnBase . ' bg-[#F1F5F9] text-[#334155] hover:bg-[#E2E8F0]';
                $btnActive = $btnBase . ' bg-[#1E4FA8] text-white';
                $btnDisabled = 'h-8 px-3 rounded-full border-0 bg-[#F8FAFC] text-[#94A3B8] text-[12px] font-medium cursor-not-allowed inline-flex items-center justify-center';
            @endphp
            <div class="pt-3 border-t border-[#F1F5F9] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px]">
                <span class="font-medium text-[#64748B]">
                    Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} catatan aktivitas
                </span>
                @if($lastPage > 1)
                    <nav class="flex items-center gap-1.5 flex-wrap" aria-label="Navigasi halaman log aktivitas">
                        @if($logs->onFirstPage())
                            <span class="{{ $btnDisabled }}" aria-disabled="true">Sebelumnya</span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="{{ $btnIdle }}">Sebelumnya</a>
                        @endif

                        @for($p = 1; $p <= $lastPage; $p++)
                            @if($lastPage > 7 && $p > 2 && $p < $lastPage - 1 && abs($p - $curPage) > 1)
                                @if($p === 3 || $p === $lastPage - 2)
                                    <span class="px-1.5 text-[#475569]">…</span>
                                @endif
                                @continue
                            @endif

                            @if($p === $curPage)
                                <span class="{{ $btnActive }}" aria-current="page">{{ $p }}</span>
                            @else
                                <a href="{{ $logs->url($p) }}" class="{{ $btnIdle }}">{{ $p }}</a>
                            @endif
                        @endfor

                        @if($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="{{ $btnIdle }}">Berikutnya</a>
                        @else
                            <span class="{{ $btnDisabled }}" aria-disabled="true">Berikutnya</span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    const pad = (n) => String(n).padStart(2, '0');
    const toIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
    const toDisplay = (iso) => {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
        const [y, m, d] = iso.split('-');
        return `${d}/${m}/${y}`;
    };
    const parseIso = (iso) => {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
        const [y, m, d] = iso.split('-').map(Number);
        return { y, m: m - 1, d };
    };

    const todayObj = new Date();
    const todayIso = toIso(todayObj.getFullYear(), todayObj.getMonth(), todayObj.getDate());

    const popover = document.createElement('div');
    popover.id = 'siappikDatePickerPopover';
    popover.className = 'fixed z-[999999] hidden w-[288px] rounded-[18px] bg-white shadow-[0_20px_50px_rgba(6,27,68,0.16)] p-4 select-none transition-all duration-150 opacity-0 scale-95';
    popover.style.border = '0';
    popover.setAttribute('role', 'dialog');
    popover.setAttribute('aria-label', 'Pilih tanggal');
    popover.setAttribute('aria-modal', 'true');
    popover.setAttribute('tabindex', '-1');
    document.body.appendChild(popover);

    let activeWrap = null;
    let activeView = 'days'; // 'days' | 'months'
    let viewYear = todayObj.getFullYear();
    let viewMonth = todayObj.getMonth();

    function getRangeValues() {
        const fromInput = document.querySelector('[data-siappik-datepicker][data-role="from"] input[type="hidden"]');
        const toInput = document.querySelector('[data-siappik-datepicker][data-role="to"] input[type="hidden"]');
        return {
            from: fromInput ? fromInput.value : '',
            to: toInput ? toInput.value : '',
        };
    }

    function updateTriggerVisual(wrap) {
        const input = wrap.querySelector('input[type="hidden"]');
        const label = wrap.querySelector('.dp-label');
        const placeholder = wrap.getAttribute('data-placeholder') || 'Pilih tanggal';
        if (input && input.value) {
            label.textContent = toDisplay(input.value);
            label.classList.remove('text-[#64748B]', 'font-normal');
            label.classList.add('text-[#0F172A]', 'font-semibold');
        } else {
            label.textContent = placeholder;
            label.classList.remove('text-[#0F172A]', 'font-semibold');
            label.classList.add('text-[#64748B]', 'font-normal');
        }
    }

    function positionPopover() {
        if (!activeWrap) return;
        const trigger = activeWrap.querySelector('.dp-trigger');
        const rect = trigger.getBoundingClientRect();
        const popW = 288;
        const popH = popover.offsetHeight || 336;
        const vw = window.innerWidth;
        const vh = window.innerHeight;

        let left = rect.left;
        if (left + popW > vw - 12) {
            left = Math.max(12, vw - popW - 12);
        }
        let top = rect.bottom + 8;
        if (top + popH > vh - 12 && rect.top > popH + 12) {
            top = rect.top - popH - 8;
        }
        popover.style.left = `${left}px`;
        popover.style.top = `${top}px`;
    }

    function renderPopover(focusSelector = null) {
        if (!activeWrap) return;
        const input = activeWrap.querySelector('input[type="hidden"]');
        const selectedIso = input ? input.value : '';
        const { from, to } = getRangeValues();
        const hasValidRange = from && to && from <= to;

        if (activeView === 'months') {
            popover.innerHTML = `
                <div class="flex items-center justify-between gap-2 mb-3">
                    <button type="button" data-dp-action="prev-year" aria-label="Tahun sebelumnya"
                        class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] inline-flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button type="button" data-dp-action="toggle-view"
                        class="h-8 px-3 rounded-full bg-[#EEF3FA] text-[#1E4FA8] text-[13px] font-bold hover:bg-[#E0EBF9] transition cursor-pointer">
                        ${viewYear}
                    </button>
                    <button type="button" data-dp-action="next-year" aria-label="Tahun berikutnya"
                        class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] inline-flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-1.5 mb-3">
                    ${MONTHS_SHORT.map((mName, idx) => {
                        const isCur = idx === viewMonth;
                        return `<button type="button" data-dp-month="${idx}"
                            class="h-9 rounded-[10px] text-xs transition cursor-pointer ${isCur ? 'bg-[#1E4FA8] text-white font-bold' : 'bg-[#F8FAFC] hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] font-medium'}">${mName}</button>`;
                    }).join('')}
                </div>
                <div class="pt-2.5 border-t border-[#F1F5F9] flex items-center justify-between gap-2">
                    <button type="button" data-dp-action="clear"
                        class="h-8 px-3 rounded-full text-xs font-semibold text-[#64748B] hover:text-[#DC2626] hover:bg-[#FEF2F2] transition cursor-pointer">
                        Hapus
                    </button>
                    <button type="button" data-dp-action="today"
                        class="h-8 px-3.5 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white text-xs font-bold transition cursor-pointer">
                        Hari Ini
                    </button>
                </div>
            `;
            positionPopover();
            if (focusSelector) popover.querySelector(focusSelector)?.focus();
            return;
        }

        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

        const cells = [];
        for (let i = firstDay - 1; i >= 0; i--) {
            const d = prevMonthDays - i;
            const prevM = viewMonth === 0 ? 11 : viewMonth - 1;
            const prevY = viewMonth === 0 ? viewYear - 1 : viewYear;
            cells.push({ iso: toIso(prevY, prevM, d), d, muted: true });
        }
        for (let d = 1; d <= daysInMonth; d++) {
            cells.push({ iso: toIso(viewYear, viewMonth, d), d, muted: false });
        }
        let nextDay = 1;
        while (cells.length % 7 !== 0 || cells.length < 42) {
            const nextM = viewMonth === 11 ? 0 : viewMonth + 1;
            const nextY = viewMonth === 11 ? viewYear + 1 : viewYear;
            cells.push({ iso: toIso(nextY, nextM, nextDay), d: nextDay, muted: true });
            nextDay++;
        }

        const gridHtml = cells.map((cell) => {
            const isSelected = cell.iso === selectedIso;
            const isToday = cell.iso === todayIso;
            const isEndpoint = hasValidRange && (cell.iso === from || cell.iso === to);
            const inRange = hasValidRange && cell.iso > from && cell.iso < to;

            let cls = 'w-9 h-9 mx-auto rounded-full text-xs inline-flex items-center justify-center transition cursor-pointer ';
            if (isSelected) {
                cls += 'bg-[#1E4FA8] text-white font-bold shadow-[0_4px_12px_rgba(30,79,168,0.28)]';
            } else if (isEndpoint) {
                cls += 'bg-[#1E4FA8]/15 text-[#1E4FA8] font-bold hover:bg-[#1E4FA8]/25';
            } else if (inRange) {
                cls += 'bg-[#EEF3FA] text-[#0F172A] font-medium hover:bg-[#DDE7F6]';
            } else if (isToday) {
                cls += 'bg-[#EEF3FA] text-[#1E4FA8] font-bold hover:bg-[#DDE7F6]';
            } else if (cell.muted) {
                cls += 'text-[#64748B] font-normal hover:bg-[#F8FAFC] hover:text-[#0F172A]';
            } else {
                cls += 'text-[#0F172A] font-medium hover:bg-[#F1F5F9] hover:text-[#1E4FA8]';
            }
            const cellDate = parseIso(cell.iso);
            const dateLabel = `${DAYS[new Date(cellDate.y, cellDate.m, cellDate.d).getDay()]} ${cellDate.d} ${MONTHS[cellDate.m]} ${cellDate.y}`;
            return `<button type="button" data-dp-date="${cell.iso}" aria-label="${dateLabel}" aria-pressed="${isSelected}"${isToday ? ' aria-current="date"' : ''} class="${cls}">${cell.d}</button>`;
        }).join('');

        popover.innerHTML = `
            <div class="flex items-center justify-between gap-2 mb-3">
                <button type="button" data-dp-action="prev-month" aria-label="Bulan sebelumnya"
                    class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] inline-flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button type="button" data-dp-action="toggle-view"
                    class="h-8 px-3 rounded-full hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] text-[13px] font-bold inline-flex items-center gap-1 transition cursor-pointer">
                    <span>${MONTHS[viewMonth]} ${viewYear}</span>
                    <svg class="w-3.5 h-3.5 text-[#1E4FA8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <button type="button" data-dp-action="next-month" aria-label="Bulan berikutnya"
                    class="w-8 h-8 rounded-full bg-[#F1F5F9] hover:bg-[#EEF3FA] text-[#0F172A] hover:text-[#1E4FA8] inline-flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
            <div class="grid grid-cols-7 gap-y-1 mb-1.5 text-center">
                ${DAYS.map((d) => `<div class="text-[10.5px] font-semibold text-[#64748B] py-1">${d}</div>`).join('')}
            </div>
            <div class="grid grid-cols-7 gap-y-0.5 text-center">
                ${gridHtml}
            </div>
            <div class="mt-3 pt-2.5 border-t border-[#F1F5F9] flex items-center justify-between gap-2">
                <button type="button" data-dp-action="clear"
                    class="h-8 px-3 rounded-full text-xs font-semibold text-[#64748B] hover:text-[#DC2626] hover:bg-[#FEF2F2] transition cursor-pointer">
                    Hapus
                </button>
                <button type="button" data-dp-action="today"
                    class="h-8 px-3.5 rounded-full bg-[#EEF3FA] hover:bg-[#1E4FA8] text-[#1E4FA8] hover:text-white text-xs font-bold transition cursor-pointer">
                    Hari Ini
                </button>
            </div>
        `;
        positionPopover();
        if (focusSelector) popover.querySelector(focusSelector)?.focus();
    }

    function openPicker(wrap) {
        if (activeWrap === wrap && !popover.classList.contains('hidden')) {
            closePicker();
            return;
        }
        if (activeWrap) {
            activeWrap.querySelector('.dp-trigger')?.classList.remove('bg-[#EEF3FA]');
            activeWrap.querySelector('.dp-trigger')?.setAttribute('aria-expanded', 'false');
        }
        activeWrap = wrap;
        wrap.querySelector('.dp-trigger')?.setAttribute('aria-expanded', 'true');
        activeView = 'days';
        const input = wrap.querySelector('input[type="hidden"]');
        const parsed = parseIso(input ? input.value : '');
        if (parsed) {
            viewYear = parsed.y;
            viewMonth = parsed.m;
        } else {
            viewYear = todayObj.getFullYear();
            viewMonth = todayObj.getMonth();
        }

        wrap.querySelector('.dp-trigger')?.classList.add('bg-[#EEF3FA]');
        popover.classList.remove('hidden');
        renderPopover();
        requestAnimationFrame(() => {
            const selectedIso = input?.value;
            const focusIso = selectedIso && parseIso(selectedIso) ? selectedIso : todayIso;
            (popover.querySelector(`[data-dp-date="${focusIso}"]`) ?? popover.querySelector('[data-dp-date]'))?.focus();
            popover.classList.remove('opacity-0', 'scale-95');
            popover.classList.add('opacity-100', 'scale-100');
        });
    }

    function closePicker(restoreFocus = false) {
        if (!activeWrap) return;
        activeWrap.querySelector('.dp-trigger')?.classList.remove('bg-[#EEF3FA]');
        activeWrap.querySelector('.dp-trigger')?.setAttribute('aria-expanded', 'false');
        popover.classList.remove('opacity-100', 'scale-100');
        popover.classList.add('opacity-0', 'scale-95');
        const closingWrap = activeWrap;
        activeWrap = null;
        setTimeout(() => {
            if (!activeWrap) popover.classList.add('hidden');
            closingWrap.querySelector('.dp-trigger')?.classList.remove('bg-[#EEF3FA]');
        }, 140);
        if (restoreFocus) closingWrap.querySelector('.dp-trigger')?.focus();
    }

    popover.addEventListener('click', (e) => {
        e.stopPropagation();
        const btn = e.target.closest('button');
        if (!btn || !activeWrap) return;
        const input = activeWrap.querySelector('input[type="hidden"]');

        const dateIso = btn.getAttribute('data-dp-date');
        if (dateIso) {
            input.value = dateIso;
            updateTriggerVisual(activeWrap);
            closePicker(true);
            return;
        }

        const monthIdx = btn.getAttribute('data-dp-month');
        if (monthIdx !== null) {
            viewMonth = Number(monthIdx);
            activeView = 'days';
            renderPopover('[data-dp-action="toggle-view"]');
            return;
        }

        const action = btn.getAttribute('data-dp-action');
        if (action === 'prev-month') {
            if (viewMonth === 0) { viewMonth = 11; viewYear--; } else { viewMonth--; }
            renderPopover(`[data-dp-action="${action}"]`);
        } else if (action === 'next-month') {
            if (viewMonth === 11) { viewMonth = 0; viewYear++; } else { viewMonth++; }
            renderPopover(`[data-dp-action="${action}"]`);
        } else if (action === 'prev-year') {
            viewYear--;
            renderPopover(`[data-dp-action="${action}"]`);
        } else if (action === 'next-year') {
            viewYear++;
            renderPopover(`[data-dp-action="${action}"]`);
        } else if (action === 'toggle-view') {
            activeView = activeView === 'days' ? 'months' : 'days';
            renderPopover(`[data-dp-action="${action}"]`);
        } else if (action === 'today') {
            input.value = todayIso;
            updateTriggerVisual(activeWrap);
            closePicker(true);
        } else if (action === 'clear') {
            input.value = '';
            updateTriggerVisual(activeWrap);
            closePicker(true);
        }
    });

    document.querySelectorAll('[data-siappik-datepicker]').forEach((wrap) => {
        updateTriggerVisual(wrap);
        wrap.querySelector('.dp-trigger')?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openPicker(wrap);
        });
    });

    document.addEventListener('click', (e) => {
        if (!activeWrap) return;
        if (!e.target || !e.target.isConnected) return;
        if (!popover.contains(e.target) && !activeWrap.contains(e.target)) {
            closePicker();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!activeWrap) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closePicker(true);
            return;
        }
        if (e.key === 'Tab') {
            const controls = [...popover.querySelectorAll('button:not([disabled])')];
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last?.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first?.focus();
            }
        }
    });

    window.addEventListener('resize', positionPopover);
    window.addEventListener('scroll', positionPopover, { passive: true });
})();
</script>
@endpush
