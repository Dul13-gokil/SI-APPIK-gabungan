<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\SecurityMailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendPasswordChangedAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60, 180];

    public function __construct(
        public int $userId,
        public ?string $ip,
        public ?string $userAgent,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}

    public function handle(SecurityMailService $mailService): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            return;
        }

        $mailService->sendPasswordChangedAlert(
            $user,
            $this->ip,
            $this->userAgent,
            $this->latitude,
            $this->longitude,
        );
    }

    public function failed(Throwable $exception): void
    {
        try {
            Log::warning('Password-change security email job failed.', [
                'user_id' => $this->userId,
                'error' => $exception->getMessage(),
            ]);
        } catch (Throwable) {
            // Logging failure must not affect the completed password update.
        }
    }
}
