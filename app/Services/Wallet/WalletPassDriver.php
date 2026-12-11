<?php

namespace App\Services\Wallet;

use App\Models\Enrollment;
use App\Models\Program;

/**
 * The only boundary between the domain and a wallet provider. The database is the source of truth:
 * every operation pushes the current state, so calling it again is harmless.
 */
interface WalletPassDriver
{
    /**
     * Create or update the pass template of the program: its name, reward and branding.
     */
    public function syncProgram(Program $program): void;

    /**
     * Create or update the customer's pass: balance, localized texts, barcode and state.
     */
    public function syncEnrollment(Enrollment $enrollment): void;

    /**
     * The link that adds the customer's pass to their wallet, or null when the wallet is unavailable.
     */
    public function saveUrl(Enrollment $enrollment): ?string;

    /**
     * Mark the customer's pass as no longer usable.
     */
    public function deactivateEnrollment(Enrollment $enrollment): void;

    /**
     * Mark every pass of the program as no longer usable.
     */
    public function deactivateProgram(Program $program): void;

    /**
     * Show a message on the customer's pass and notify them.
     */
    public function sendMessage(Enrollment $enrollment, string $header, string $body): void;
}
