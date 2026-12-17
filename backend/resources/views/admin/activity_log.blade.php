@extends('layouts.app')

@section('title', 'Log Aktivitas Sistem - SI-APPIK')
@section('header_title', 'Log Aktivitas Sistem')
@section('header_badge', 'Riwayat Audit & Jejak Mutasi Data')

@section('content')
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
            <input type="date" name="from" value="{{ request('from') }}"
                   class="w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition" />
            <input type="date" name="to" value="{{ request('to') }}"
                   class="w-full h-[38px] text-xs rounded-full border-0 px-4 bg-[#F1F5F9] text-[#0F172A] focus:bg-[#EEF3FA] focus:outline-none transition" />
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

        @if($logs->hasPages())
            <div class="pt-2 border-t border-[#F1F5F9]">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
