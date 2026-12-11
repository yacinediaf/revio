<?php

namespace App\Jobs;

use App\Enums\Wallet;
use App\Models\Enrollment;
use App\Services\Wallet\WalletPassDriver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Bring the customer's wallet pass in line with their card as it is in the database when the job runs,
 * so that it is safe to retry and to run more than once.
 */
class SyncEnrollmentPass implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 5;

    /**
     * The seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 60, 300];

    /**
     * Drop the job when the card was deleted before it ran.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(public Enrollment $enrollment) {}

    /**
     * Execute the job. A card without a wallet has no pass to update.
     */
    public function handle(WalletPassDriver $wallet): void
    {
        if ($this->enrollment->wallet === Wallet::None) {
            return;
        }

        $wallet->syncEnrollment($this->enrollment);
    }
}
