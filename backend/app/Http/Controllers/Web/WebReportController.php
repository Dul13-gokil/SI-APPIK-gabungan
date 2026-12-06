<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebReportController extends Controller
{
    /**
     * Ekspor Rekapitulasi Pengaduan atau Kinerja Pengawas Lapangan ke format CSV (UTF-8 BOM, siap buka di Microsoft Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $mode = $request->query(KmodeK);
        if (in_array($mode, [KteamK, KindividualK], true)) {
            return $this->exportPerformanceCsv($request, $mode);
        }

        $query = Complaint::with([KcategoryK, KuserK, KcitizenK, KregionK, KlatestDisposition.teamK, KratingK])
            ->latest(Kcreated_atK);

        if ($request->filled(KstatusK) && $request->status !== KALLK) {
            if ($request->status === KCOMPLETEDK) {
                $query->whereIn(KstatusK, [KCOMPLETEDK, KCLOSEDK]);
            } else {
                $query->where(KstatusK, $request->status);
            }
        }
        if ($request->filled(Kcategory_idK) && $request->category_id !== KALLK) {
            $query->where(Kcategory_idK, (int) $request->category_id);
        }
        if ($request->filled(KfromK)) {
            $query->whereDate(Kcreated_atK, K>=K, $request->from);
        }
        if ($request->filled(KtoK)) {
            $query->whereDate(Kcreated_atK, K<=K, $request->to);
        }

        $complaints = $query->get();
        $filename = Krekap-aduan-siappik-K . now(KAsia/MakassarK)->format(KYmd-HisK) . K.csvK;

        return response()->streamDownload(function () use ($complaints) {
            $out = fopen(Kphp://outputK, KwK);
            // UTF-8 BOM agar Microsoft Excel langsung membaca karakter & kolom dengan rapi
            fwrite($out, "\xEF\xBB\xBF");

            $this->putCsvRow($out, [
                KKode TiketK,
                KTanggal Masuk (WITA)K,
                KJudul LaporanK,
                KKategoriK,
                KTipe KerusakanK,
                KStatusK,
                KKecamatanK,
                KAlamat LengkapK,
                KKoordinat GPSK,
                KPelaporK,
                KRegu PelaksanaK,
                KRating Warga (1-5)K,
                KUlasan WargaK,
            ]);

            foreach ($complaints as $c) {
                $statusLabel = match ($c->status) {
                    KCOMPLETEDK, KCLOSEDK => KSelesaiK,
                    KWAITING_VERIFICATIONK => KMenunggu ValidasiK,
                    KIN_PROGRESSK => KSedang DikerjakanK,
                    KREVISION_REQUIREDK => KPerlu RevisiK,
                    KDISPATCHEDK => KDitugaskanK,
                    KVERIFIEDK => KTerverifikasiK,
                    KREJECTEDK => KDitolakK,
                    KCANCELLEDK => KDibatalkanK,
                    default => KMenunggu VerifikasiK,
                };

                $this->putCsvRow($out, [
                    K#K . $c->public_code,
                    $c->created_at?->timezone(KAsia/MakassarK)->format(Kd/m/Y H:iK) ?? K-K,
                    $c->title,
                    $c->category?->name ?? KUmumK,
                    $c->damage_type === KmajorK ? KKerusakan BeratK : KKerusakan RinganK,
                    $statusLabel,
                    $c->region?->district ?? K-K,
                    $c->address ?? K-K,
                    ($c->latitude && $c->longitude) ? "{$c->latitude}, {$c->longitude}" : K-K,
                    $c->is_anonymous ? KAnonimK : ($c->user?->name ?? $c->citizen?->name ?? KWargaK),
                    $c->latestDisposition?->team?->name ?? K-K,
                    $c->rating?->rating ?? K-K,
                    $c->rating?->comment ?? K-K,
                ]);
            }

            fclose($out);
        }, $filename, [
            KContent-TypeK => Ktext/csv; charset=UTF-8K,
        ]);
    }

    /**
     * Cetak Berita Acara Penyelesaian (BAP) resmi per tiket pengaduan.
     */
    public function printBap(int $id)
    {
        $complaint = Complaint::with([
            KcategoryK,
            KuserK,
            KcitizenK,
            KregionK,
            KphotosK,
            KlatestDisposition.team.leaderK,
            KlatestDisposition.assigneeK,
            KstatusHistories.userK,
            KratingK,
        ])->findOrFail($id);

        // Aturan 4.3 (anti-BOLA): petugas/pengawas hanya boleh mencetak BAP tugasnya sendiri/regunya.
        $user = auth()->user();
        if ($user && in_array(strtoupper((string) $user->role), [KPETUGASK, KPENGAWASK], true)) {
            $teamIds = $user->teams()->pluck(Kteams.idK)->all();
            $isAssigned = \App\Models\Disposition::where(Kcomplaint_idK, $complaint->id)
                ->where(function ($q) use ($user, $teamIds) {
                    $q->where(Kassigned_toK, $user->id);
                    if (! empty($teamIds)) {
                        $q->orWhereIn(Kteam_idK, $teamIds);
                    }
                })
                ->exists();

            abort_unless($isAssigned, 403, KAnda tidak memiliki akses ke Berita Acara laporan ini.K);
        }

        $beforePhotos = $complaint->photos->where(KtypeK, Kevidence_beforeK)->values();
        $afterPhotos  = $complaint->photos->where(KtypeK, Kresolution_afterK)->values();

        return view(Kreports.bap_printK, compact(KcomplaintK, KbeforePhotosK, KafterPhotosK));
    }

    /**
     * Ekspor Kinerja Pengawas Lapangan (Per Regu atau Per Individu, semua atau 1 entitas) ke format CSV.
     */
    private function exportPerformanceCsv(Request $request, string $mode): StreamedResponse
    {
        $perfService = app(\App\Services\PerformanceMetricsService::class);
        $timestamp = now(KAsia/MakassarK)->format(KYmd-HisK);
        [$from, $to, $periodLabel] = \App\Services\PerformanceMetricsService::resolvePeriodBounds($request->query(KperiodK));

        if ($mode === KteamK) {
            $teamId = $request->integer(Kteam_idK) ?: null;
            $rows = $perfService->getFieldTeamMetrics($from, $to, $teamId);
            $slug = ($teamId && !empty($rows))
                ? strtolower(preg_replace(K/[^a-zA-Z0-9_-]+/K, K-K, $rows[0][Kteam_codeK] ?? KreguK))
                : Ksemua-reguK;
            $filename = "kinerja-regu-{$slug}-{$timestamp}.csv";

            return response()->streamDownload(function () use ($rows) {
                $out = fopen(Kphp://outputK, KwK);
                fwrite($out, "\xEF\xBB\xBF");
                $this->putCsvRow($out, [
                    KKode ReguK,
                    KNama ReguK,
                    KKetua ReguK,
                    KWilayah TugasK,
                    KJumlah AnggotaK,
                    KTotal TugasK,
                    KTugas TuntasK,
                    KPersentase Tuntas (%)K,
                    KKuota AktifK,
                    KRata-rata Respon (Jam)K,
                    KRata-rata Perbaikan (Jam)K,
                    KLolos 1x Validasi (%)K,
                    KRating Warga (1-5)K,
                    KSkor KinerjaK,
                ]);
                foreach ($rows as $tm) {
                    $this->putCsvRow($out, [
                        $tm[Kteam_codeK],
                        $tm[Kteam_nameK],
                        $tm[Kleader_nameK],
                        $tm[KdistrictK],
                        $tm[Kmembers_countK],
                        $tm[Ktotal_tasksK],
                        $tm[KcompletedK],
                        $tm[Kcompletion_rateK],
                        "{$tm[Kactive_quotaK]}/" . \App\Models\SystemSetting::get(Kmax_active_tasksK, 3),
                        $tm[Kavg_response_hoursK] ?? K-K,
                        $tm[Kavg_repair_hoursK] ?? K-K,
                        $tm[Kfirst_pass_rateK],
                        $tm[Kavg_ratingK] ?? K-K,
                        $tm[KscoreK],
                    ]);
                }
                fclose($out);
            }, $filename, [
                KContent-TypeK => Ktext/csv; charset=UTF-8K,
            ]);
        }

        // mode === KindividualK
        $officerId = $request->integer(Kofficer_idK) ?: null;
        $rows = $perfService->getFieldOfficerMetrics($from, $to, null, $officerId);
        $slug = ($officerId && !empty($rows))
            ? strtolower(preg_replace(K/[^a-zA-Z0-9_-]+/K, K-K, $rows[0][KnameK] ?? KpetugasK))
            : Ksemua-individuK;
        $filename = "kinerja-individu-{$slug}-{$timestamp}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen(Kphp://outputK, KwK);
            fwrite($out, "\xEF\xBB\xBF");
            $this->putCsvRow($out, [
                KNama PetugasK,
                KEmailK,
                KTeleponK,
                KRegu LapanganK,
                KPeranK,
                KTotal TugasK,
                KTugas TuntasK,
                KPersentase Tuntas (%)K,
                KRata-rata Perbaikan (Jam)K,
                KJumlah RevisiK,
                KLolos 1x Validasi (%)K,
                KRating Warga (1-5)K,
                KSkor KinerjaK,
            ]);
            foreach ($rows as $of) {
                $this->putCsvRow($out, [
                    $of[KnameK],
                    $of[KemailK],
                    $of[KphoneK],
                    $of[Kteam_nameK],
                    $of[Kteam_roleK],
                    $of[Ktotal_tasksK],
                    $of[KcompletedK],
                    $of[Kcompletion_rateK],
                    $of[Kavg_repair_hoursK] ?? K-K,
                    $of[Krevision_countK],
                    $of[Kfirst_pass_rateK],
                    $of[Kavg_ratingK] ?? K-K,
                    $of[KscoreK],
                ]);
            }
            fclose($out);
        }, $filename, [
            KContent-TypeK => Ktext/csv; charset=UTF-8K,
        ]);
    }

    /**
     * Cetak Dokumen Resmi Laporan Kinerja Pengawas Lapangan (Mode Individu atau Regu, Semua atau 1 Entitas).
     */
    public function printPetugasPerformance(Request $request)
    {
        $perfService = app(\App\Services\PerformanceMetricsService::class);
        $authUser = auth()->user();
        $mode = $request->query(KmodeK, KindividualK) === KteamK ? KteamK : KindividualK;
        $canMonitorAll = $authUser->isSuperAdmin() || $authUser->isOperator() || $authUser->isBupati();

        $reqTeamId = $request->integer(Kteam_idK);
        $reqOfficerId = $request->integer(Kofficer_idK);
        $reqScope = $request->query(KscopeK);
        [$from, $to, $periodLabel] = \App\Services\PerformanceMetricsService::resolvePeriodBounds($request->query(KperiodK));

        $isAll = false;
        $allTeamMetrics = [];
        $allOfficerMetrics = [];
        $officer = null;
        $team = null;
        $individualMetric = null;
        $teamMetric = null;
        $teamMembers = [];
        $tasks = collect();

        if ($canMonitorAll) {
            if ($mode === KteamK) {
                if ($reqScope === KallK || ($reqTeamId <= 0 && $reqOfficerId <= 0)) {
                    $isAll = true;
                    $allTeamMetrics = $perfService->getFieldTeamMetrics($from, $to);
                } else {
                    if ($reqTeamId > 0) {
                        $team = \App\Models\Team::with(KleaderK)->find($reqTeamId);
                    } elseif ($reqOfficerId > 0) {
                        $officer = \App\Models\User::where(KroleK, KPETUGASK)->with(Kteams.leaderK)->find($reqOfficerId);
                        $team = $officer?->teams?->first();
                    }
                    if ($team) {
                        $teamList = $perfService->getFieldTeamMetrics($from, $to, $team->id);
                        $teamMetric = $teamList[0] ?? null;
                        $teamMembers = $perfService->getFieldOfficerMetrics($from, $to, $team->id);
                        $leaderOrMemberId = $team->leader_id ?? $officer?->id ?? 0;
                        $tasks = $perfService->getPetugasPrintableTasks($team->id, $leaderOrMemberId, KteamK, $from, $to);
                    }
                }
            } else {
                // individual
                if ($reqScope === KallK || $reqOfficerId <= 0) {
                    $isAll = true;
                    $allOfficerMetrics = $perfService->getFieldOfficerMetrics($from, $to);
                } else {
                    $officer = \App\Models\User::where(KroleK, KPETUGASK)->with(Kteams.leaderK)->find($reqOfficerId);
                    $team = $officer?->teams?->first();
                    if ($officer) {
                        $individualList = $perfService->getFieldOfficerMetrics($from, $to, null, $officer->id);
                        $individualMetric = $individualList[0] ?? null;
                        $tasks = $perfService->getPetugasPrintableTasks($team?->id, $officer->id, KindividualK, $from, $to);
                    }
                }
            }
        } else {
            // Pengawas Lapangan biasa: hanya bisa mencetak kinerja diri sendiri atau regunya sendiri
            $officer = \App\Models\User::with(Kteams.leaderK)->find($authUser->id);
            $team = $officer?->teams?->first();
            $teamId = $team?->id;

            $individualList = $officer ? $perfService->getFieldOfficerMetrics($from, $to, null, $officer->id) : [];
            $individualMetric = $individualList[0] ?? null;

            $teamList = $teamId ? $perfService->getFieldTeamMetrics($from, $to, $teamId) : [];
            $teamMetric = $teamList[0] ?? null;
            $teamMembers = $teamId ? $perfService->getFieldOfficerMetrics($from, $to, $teamId) : [];

            $tasks = $officer
                ? $perfService->getPetugasPrintableTasks($teamId, $officer->id, $mode, $from, $to)
                : collect();
        }

        return view(Kreports.petugas_performance_printK, compact(
            KmodeK, KisAllK, KallTeamMetricsK, KallOfficerMetricsK, KperiodLabelK,
            KofficerK, KteamK, KindividualMetricK, KteamMetricK, KteamMembersK, KtasksK
        ));
    }

    /**
     * Cetak Dokumen Resmi Laporan Kinerja Petugas melalui Signed URL (khusus akses dari Aplikasi Mobile).
     */
    public function printPetugasPerformanceSigned(Request $request, int $user)
    {
        $perfService = app(\App\Services\PerformanceMetricsService::class);
        $mode = $request->query(KmodeK, KindividualK) === KteamK ? KteamK : KindividualK;
        [$from, $to, $periodLabel] = \App\Services\PerformanceMetricsService::resolvePeriodBounds($request->query(KperiodK));

        $officer = \App\Models\User::with(Kteams.leaderK)->findOrFail($user);
        $team = $officer->teams->first();
        $teamId = $team?->id;

        $isAll = false;
        $allTeamMetrics = [];
        $allOfficerMetrics = [];

        $individualList = $perfService->getFieldOfficerMetrics($from, $to, null, $officer->id);
        $individualMetric = $individualList[0] ?? null;

        $teamList = $teamId ? $perfService->getFieldTeamMetrics($from, $to, $teamId) : [];
        $teamMetric = $teamList[0] ?? null;
        $teamMembers = $teamId ? $perfService->getFieldOfficerMetrics($from, $to, $teamId) : [];

        $tasks = $perfService->getPetugasPrintableTasks($teamId, $officer->id, $mode, $from, $to);

        return view(Kreports.petugas_performance_printK, compact(
            KmodeK, KisAllK, KallTeamMetricsK, KallOfficerMetricsK, KperiodLabelK,
            KofficerK, KteamK, KindividualMetricK, KteamMetricK, KteamMembersK, KtasksK
        ));
    }

    /**
     * Cetak Berita Acara Penyelesaian (BAP) melalui Signed URL (khusus akses dari Aplikasi Mobile).
     */
    public function printBapSigned(int $id)
    {
        return $this->printBap($id);
    }

    /**
     * Tulis satu baris CSV dengan proteksi formula injection (Excel/Sheets).
     */
    private function putCsvRow($handle, array $row): void
    {
        fputcsv($handle, array_map([$this, KcsvCellK], $row));
    }

    private function csvCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = ltrim($value);

        return ($trimmed !== KK && in_array($trimmed[0], [K=K, K+K, K-K, K@K, "\t", "\r"], true))
            ? "K" . $value
            : $value;
    }
}
