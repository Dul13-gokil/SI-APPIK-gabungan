<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\SecurityMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class SendStaffInvitationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60, 180];

    public function __construct(
        public int $userId,
        public string $role,
        public string $encryptedInitialPassword,
    ) {}

    public function handle(SecurityMailService $mailService): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            return;
        }

        $sent = $mailService->sendStaffInvitationEmail(
            $user,
            $this->role,
            Crypt::decryptString($this->encryptedInitialPassword),
        );

        if (!$sent) {
            throw new RuntimeException('Staff invitation email was not sent.');
        }
    }
}
