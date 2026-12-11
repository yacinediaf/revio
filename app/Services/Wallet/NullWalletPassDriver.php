<?php

namespace App\Services\Wallet;

use App\Models\Enrollment;
use App\Models\Program;

/**
 * A driver for when no wallet provider is configured: passes are never issued, so there is nothing to update.
 */
class NullWalletPassDriver implements WalletPassDriver
{
    public function syncProgram(Program $program): void {}

    public function syncEnrollment(Enrollment $enrollment): void {}

    public function saveUrl(Enrollment $enrollment): ?string
    {
        return null;
    }

    public function deactivateEnrollment(Enrollment $enrollment): void {}

    public function deactivateProgram(Program $program): void {}

    public function sendMessage(Enrollment $enrollment, string $header, string $body): void {}
}
