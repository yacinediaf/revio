<?php

namespace App\Jobs;

use App\Models\Program;
use App\Services\Wallet\WalletPassDriver;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Bring the program's wallet pass template in line with the program as it is in the database when the job runs,
 * so that it is safe to retry and to run more than once.
 */
class SyncProgramPass implements ShouldQueueAfterCommit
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
     * Drop the job when the program was deleted before it ran.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(public Program $program) {}

    /**
     * Execute the job.
     */
    public function handle(WalletPassDriver $wallet): void
    {
        $wallet->syncProgram($this->program);
    }
}
