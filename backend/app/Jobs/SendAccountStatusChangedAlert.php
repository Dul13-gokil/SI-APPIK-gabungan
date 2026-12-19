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
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendAccountStatusChangedAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60, 180];

    public function __construct(
        public int $userId,
        public bool $isActive,
        public string $encryptedReason,
    ) {}

    public function handle(SecurityMailService $mailService): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            return;
        }

        $sent = $mailService->sendAccountStatusChangedAlert(
            $user,
            $this->isActive,
            Crypt::decryptString($this->encryptedReason),
        );

        if (!$sent) {
            throw new RuntimeException('Account status email was not sent.');
        }
    }

    public function failed(Throwable $exception): void
    {
        try {
            Log::warning('Account status notification job failed.', [
                'user_id' => $this->userId,
                'is_active' => $this->isActive,
                'error' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            // The account status change is already saved; logging must not undo it.
        }
    }
}
