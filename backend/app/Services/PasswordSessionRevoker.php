<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordSessionRevoker
{
    public function updatePassword(User $user, string $password, ?int $preserveTokenId = null): void
    {
        DB::transaction(function () use ($user, $password, $preserveTokenId): void {
            $lockedUser = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $lockedUser->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            $tokens = $lockedUser->tokens();
            if ($preserveTokenId !== null) {
                $tokens->where('id', '!=', $preserveTokenId);
            }
            $tokens->delete();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->where('user_id', $lockedUser->getKey())
                    ->delete();
            }
        });
    }
}
