<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengawas lapangan (berasal dari pengawas lapangan) mengelola anggota regunya sendiri.
 * Batas wewenang: hanya regu tempat ia terdaftar. Regu lain tetap 403 (Aturan 3.2).
 */
class WebPengawasController extends Controller
{
    private const MAX_MEMBERS = 15;

    public function index(Request $request): View
    {
        $user = auth()->user();
        $allTeams = $user->isSuperAdmin() ? Team::orderBy('code')->orderBy('id')->get() : collect();
        $team = $user->isSuperAdmin()
            ? ($request->filled('team_id') ? Team::find($request->integer('team_id')) : $allTeams->first())
            : $this->ownTeamOrFail($request);

        $canManage = false;
        if ($team) {
            $canManage = $user->isSuperAdmin() || (int) $team->leader_id === (int) $user->id;
            $team->load(['leader', 'members.user', 'department']);
        }

        $members = $team
            ? $team->users()->orderBy('name')->get()
            : collect();

        // Kandidat hanya dibutuhkan oleh penanggung jawab / Super Admin yang boleh menambah anggota.
        $candidates = $canManage
            ? User::whereIn('role', ['PETUGAS', 'PENGAWAS'])
                ->where('is_active', true)
                ->whereNotIn('id', TeamMember::query()->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        return view('pengawas.team', compact('team', 'members', 'candidates', 'allTeams', 'canManage'));
    }

    public function addMember(Request $request): RedirectResponse
    {
        $team = $this->ownTeamOrFail($request);
        $this->assertMayManage($team);

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ], [
            'user_id.required' => 'Pilih pengawas lapangan yang akan ditambahkan.',
            'user_id.exists'   => 'Akun pengawas lapangan tersebut tidak ditemukan.',
        ]);

        $user = User::findOrFail($validated['user_id']);

        if (! in_array(strtoupper((string) $user->role), ['PETUGAS', 'PENGAWAS'], true)) {
            return back()->with('error', 'Hanya akun pengawas lapangan yang dapat ditambahkan ke regu.');
        }

        if ($team->members()->count() >= self::MAX_MEMBERS) {
            return back()->with('error', 'Regu sudah mencapai batas maksimum personil (' . self::MAX_MEMBERS . ' orang).');
        }

        $existing = TeamMember::with('team')->where('user_id', $user->id)->first();
        if ($existing) {
            $reguName = $existing->team?->name ?? 'lain';

            return back()->with('error', "Petugas ini sudah terdaftar dalam regu '{$reguName}'. Satu petugas hanya dapat bergabung dalam 1 regu.");
        }

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'role'    => 'MEMBER',
        ]);

        AuditLog::create([
            'actor_id'    => auth()->id(),
            'action'      => 'TEAM_MEMBER_ADDED_BY_PENGAWAS',
            'entity_type' => Team::class,
            'entity_id'   => $team->id,
            'before_json' => null,
            'after_json'  => ['user_id' => $user->id, 'team_id' => $team->id],
            'ip'          => $request->ip(),
        ]);

        return back()->with('success', "{$user->name} berhasil ditambahkan ke {$team->name}.");
    }

    public function removeMember(Request $request, int $user): RedirectResponse
    {
        $team = $this->ownTeamOrFail($request);
        $this->assertMayManage($team);
        $member = User::findOrFail($user);

        if ((int) $member->id === (int) auth()->id()) {
            return back()->with('error', 'Anda tidak dapat mengeluarkan diri sendiri dari regu.');
        }

        $deleted = TeamMember::where('team_id', $team->id)->where('user_id', $member->id)->delete();

        if (! $deleted) {
            return back()->with('error', "{$member->name} bukan anggota regu Anda.");
        }

        if ((int) $team->leader_id === (int) $member->id) {
            $team->update(['leader_id' => null]);
        }

        AuditLog::create([
            'actor_id'    => auth()->id(),
            'action'      => 'TEAM_MEMBER_REMOVED_BY_PENGAWAS',
            'entity_type' => Team::class,
            'entity_id'   => $team->id,
            'before_json' => ['user_id' => $member->id, 'team_id' => $team->id],
            'after_json'  => null,
            'ip'          => $request->ip(),
        ]);

        return back()->with('success', "{$member->name} dikeluarkan dari {$team->name}.");
    }

    /**
     * Pengawas tanpa regu tidak boleh mengelola apa pun.
     */
    /**
     * Hanya penanggung jawab regu (team.leader_id) atau Super Admin yang boleh mengubah susunan anggota.
     * Anggota biasa tetap 403.
     */
    private function assertMayManage(Team $team): void
    {
        $user = auth()->user();

        abort_unless(
            $user->isSuperAdmin() || (int) $team->leader_id === (int) $user->id,
            403,
            'Hanya penanggung jawab regu yang dapat mengelola anggota regu.'
        );
    }

    private function ownTeamOrFail(?Request $request = null): Team
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            $teamId = $request?->integer('team_id');
            $team = $teamId ? Team::find($teamId) : Team::orderBy('code')->orderBy('id')->first();
            abort_if(! $team, 404, 'Belum ada regu lapangan yang terbentuk.');
            return $team;
        }

        $team = $user->currentTeam();

        abort_if(! $team, 403, 'Akun Anda belum terdaftar pada regu mana pun. Hubungi Operator untuk penempatan regu.');

        return $team;
    }
}
