<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user() ?? \App\Http\Controllers\Api\v1\AuthController::resolveUser($request);
        $isInternal = $user && in_array(strtoupper($user->role), ['ADMIN', 'SUPERADMIN', 'OPERATOR', 'DINAS', 'PETUGAS', 'PENGAWAS', 'BUPATI', 'KEPALA_DAERAH'], true);
        $canViewPrivateData = $isInternal || ($user && $user->id === $this->user_id);

        // Masking nomor telepon untuk publik / non-internal (UU Perlindungan Data Pribadi No. 27/2022)
        $displayPhone = null;
        if ($this->user?->phone) {
            if ($canViewPrivateData) {
                $displayPhone = $this->user->phone;
            }
        }

        // Host pengakses dinamis (misal http://192.168.1.5:8000)
        $host = $request->getSchemeAndHttpHost();

        // Ambil data disposisi dan status tenggat waktu / deadline
        $latestDisp = $this->latestDisposition;
        $isOverdue = false;
        $deadlineStr = null;
        $deadlineHuman = null;

        if ($latestDisp && $latestDisp->deadline) {
            $deadlineStr = $latestDisp->deadline->toIso8601String();
            $deadlineHuman = $latestDisp->deadline->diffForHumans();
            if (now()->greaterThan($latestDisp->deadline) && !in_array($this->status, ['COMPLETED', 'CLOSED'], true)) {
                $isOverdue = true;
            }
        }

        return [
            'id' => $this->id,
            'user_id' => $canViewPrivateData ? $this->user_id : null,
            'public_code' => $this->public_code,
            'title' => $this->title,
            'description' => $canViewPrivateData ? $this->description : null,
            'address' => $canViewPrivateData ? $this->address : null,
            'latitude' => $canViewPrivateData ? (float) $this->latitude : round((float) $this->latitude, 3),
            'longitude' => $canViewPrivateData ? (float) $this->longitude : round((float) $this->longitude, 3),
            'status' => $this->status,
            'assigned_to' => $canViewPrivateData ? $latestDisp?->assigned_to : null,
            'assigned_officer_id' => $canViewPrivateData ? $latestDisp?->assigned_to : null,
            'team_id' => $canViewPrivateData ? $latestDisp?->team_id : null,
            'team_name' => $latestDisp?->team?->name,
            'team_code' => $latestDisp?->team?->code,
            'team_leader_name' => $canViewPrivateData ? $latestDisp?->team?->leader?->name : null,
            'team_leader_phone' => $isInternal ? $latestDisp?->team?->leader?->phone : null,
            'team_members_count' => $latestDisp?->team?->members()->count() ?? 0,
            'team' => $latestDisp?->team ? [
                'id' => $canViewPrivateData ? $latestDisp->team->id : null,
                'name' => $latestDisp->team->name,
                'code' => $latestDisp->team->code,
                'district' => $latestDisp->team->district,
                'leader_name' => $canViewPrivateData ? $latestDisp->team->leader?->name : null,
                'leader_phone' => $isInternal ? $latestDisp->team->leader?->phone : null,
                'members_count' => $latestDisp->team->members()->count(),
                'members' => $canViewPrivateData ? $latestDisp->team->users->map(fn($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->pivot?->role ?? 'MEMBER',
                ]) : [],
            ] : null,
            'damage_type' => $this->damage_type ?? 'minor',
            'damage_type_label' => ($this->damage_type === 'major') ? 'Kerusakan Ruas' : 'Kerusakan Titik',
            'road_length' => $this->road_length,
            'road_condition' => $this->road_condition,
            'technical_estimation' => $this->technical_estimation,
            'end_latitude' => $this->end_latitude ? ($canViewPrivateData ? (float) $this->end_latitude : round((float) $this->end_latitude, 3)) : null,
            'end_longitude' => $this->end_longitude ? ($canViewPrivateData ? (float) $this->end_longitude : round((float) $this->end_longitude, 3)) : null,
            'route_coordinates' => $canViewPrivateData ? $this->route_coordinates : null,
            'priority_score' => (float) $this->priority_score,
            'priority_level' => $this->priority_level,
            'ai_category' => $this->ai_category,
            'ai_confidence' => (float) $this->ai_confidence,
            'category_id' => $this->category_id,
            'category_name' => $this->category?->name,
            'category' => [
                'id' => $this->category_id,
                'name' => $this->category?->name,
            ],
            'reporter' => !$canViewPrivateData
                ? ['id' => null, 'name' => 'Warga', 'phone' => null]
                : [
                    'id' => $this->user?->id,
                    'name' => $this->user?->name ?? 'Warga Masyarakat',
                    'phone' => $displayPhone,
                ],
            'reporter_name' => !$canViewPrivateData
                ? 'Warga'
                : ($this->user?->name ?? 'Warga Masyarakat'),
            'reporter_phone' => $displayPhone,
            'is_anonymous' => (bool) $this->is_anonymous,
            'supports_count' => $this->supports()->count(),
            // Mobile memakai ini untuk status tombol dukung; tanpa ini tombol selalu "belum didukung".
            'has_supported'  => $user ? $this->supports()->where('user_id', $user->id)->exists() : false,
            'rating' => $this->rating ? [
                'rating'     => (int) $this->rating->rating,
                'comment'    => $canViewPrivateData ? $this->rating->comment : null,
                'created_at' => $this->rating->created_at?->toIso8601String(),
            ] : null,
            'photos' => $this->photos->where('type', 'evidence_before')->values()->map(function ($p) use ($host) {
                $url = $p->storage_key ? "{$host}/storage/" . ltrim($p->storage_key, '/') : $p->url;
                return [
                    'id'      => $p->id,
                    'url'     => $url,
                    'caption' => $p->caption ?? 'Foto Bukti Kerusakan',
                    'type'    => $p->type,
                ];
            }),
            'completion_photos' => ($canViewPrivateData || in_array($this->status, ['COMPLETED', 'CLOSED'], true))
                ? $this->photos->where('type', 'resolution_after')->values()->map(function ($p) use ($host) {
                    $url = $p->storage_key ? "{$host}/storage/" . ltrim($p->storage_key, '/') : $p->url;
                    return [
                        'id'      => $p->id,
                        'url'     => $url,
                        'caption' => $p->caption ?? 'Foto Hasil Pengerjaan',
                        'type'    => $p->type,
                    ];
                })
                : [],
            'latest_disposition' => $latestDisp ? [
                'id'             => $canViewPrivateData ? $latestDisp->id : null,
                'department_id'  => $canViewPrivateData ? $latestDisp->department_id : null,
                'team_id'        => $canViewPrivateData ? $latestDisp->team_id : null,
                'team_name'      => $latestDisp->team?->name,
                'assigned_to'    => $canViewPrivateData ? $latestDisp->assigned_to : null,
                'assignee_name'  => $canViewPrivateData ? ($latestDisp->assignee?->name ?? ($latestDisp->team ? $latestDisp->team->name : 'Pengawas Lapangan')) : null,
                'assignee_phone' => $isInternal ? $latestDisp->assignee?->phone : null,
                'instruction'    => $isInternal ? $latestDisp->instruction : null,
                'deadline'       => $deadlineStr,
                'deadline_human' => $deadlineHuman,
                'is_overdue'     => $isOverdue,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
