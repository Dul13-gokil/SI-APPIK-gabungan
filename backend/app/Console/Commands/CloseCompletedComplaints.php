<?php

namespace App\Console\Commands;

use App\Domain\Complaints\Services\ComplaintStateMachine;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Arsipkan laporan yang sudah selesai. Keputusan rapat: COMPLETED lebih tua dari
 * 14 hari dipindah ke CLOSED supaya daftar aktif dan peta tidak menumpuk laporan lama.
 */
class CloseCompletedComplaints extends Command
{
    protected $signature = 'complaints:auto-close {--days=14 : Umur minimum (hari) sejak pembaruan terakhir}';

    protected $description = 'Ubah laporan COMPLETED yang sudah lewat N hari menjadi CLOSED (arsip)';

    public function handle(): int
    {
        $days   = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $ids    = Complaint::where('status', 'COMPLETED')->where('updated_at', '<=', $cutoff)->pluck('id');
        $closed = 0;

        foreach ($ids as $id) {
            $done = DB::transaction(function () use ($id, $days) {
                $complaint = Complaint::whereKey($id)->lockForUpdate()->first();

                if (! $complaint || $complaint->status !== 'COMPLETED') {
                    return false;
                }

                ComplaintStateMachine::validateTransition('COMPLETED', 'CLOSED');

                // Update bersyarat: bila operator mengubah status di tengah proses, jangan ditimpa.
                $affected = Complaint::whereKey($complaint->id)
                    ->where('status', 'COMPLETED')
                    ->update(['status' => 'CLOSED']);

                if ($affected === 0) {
                    return false;
                }

                ComplaintStatusHistory::create([
                    'complaint_id' => $complaint->id,
                    'from_status'  => 'COMPLETED',
                    'to_status'    => 'CLOSED',
                    'note'         => "Diarsipkan otomatis: laporan selesai lebih dari {$days} hari.",
                    'changed_by'   => null,
                ]);

                AuditLog::create([
                    'actor_id'    => null,
                    'action'      => 'AUTO_CLOSED',
                    'entity_type' => Complaint::class,
                    'entity_id'   => $complaint->id,
                    'before_json' => ['status' => 'COMPLETED'],
                    'after_json'  => ['status' => 'CLOSED', 'days' => $days],
                    'ip'          => null,
                ]);

                return true;
            });

            $closed += $done ? 1 : 0;
        }

        $this->info("Laporan diarsipkan: {$closed} (batas {$days} hari).");

        return self::SUCCESS;
    }
}