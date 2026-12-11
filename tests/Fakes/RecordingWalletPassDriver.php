<?php

namespace Tests\Fakes;

use App\Models\Enrollment;
use App\Models\Program;
use App\Services\Wallet\WalletPassDriver;
use PHPUnit\Framework\Assert;

/**
 * A wallet driver for tests that records what the domain asked of the wallet, as it was at that moment.
 */
class RecordingWalletPassDriver implements WalletPassDriver
{
    /**
     * The operations requested so far, in order.
     *
     * @var list<array{operation: string, id: int, stamps?: int, header?: string, body?: string}>
     */
    public array $requests = [];

    /**
     * Replace the wallet driver in the container with a recording one.
     */
    public static function fake(): self
    {
        $driver = new self;

        app()->instance(WalletPassDriver::class, $driver);

        return $driver;
    }

    public function syncProgram(Program $program): void
    {
        $this->requests[] = ['operation' => 'syncProgram', 'id' => $program->id];
    }

    public function syncEnrollment(Enrollment $enrollment): void
    {
        $this->requests[] = ['operation' => 'syncEnrollment', 'id' => $enrollment->id, 'stamps' => $enrollment->stamps];
    }

    public function saveUrl(Enrollment $enrollment): ?string
    {
        return 'https://wallet.test/save/'.$enrollment->pass_token;
    }

    public function deactivateEnrollment(Enrollment $enrollment): void
    {
        $this->requests[] = ['operation' => 'deactivateEnrollment', 'id' => $enrollment->id];
    }

    public function deactivateProgram(Program $program): void
    {
        $this->requests[] = ['operation' => 'deactivateProgram', 'id' => $program->id];
    }

    public function sendMessage(Enrollment $enrollment, string $header, string $body): void
    {
        $this->requests[] = ['operation' => 'sendMessage', 'id' => $enrollment->id, 'header' => $header, 'body' => $body];
    }

    /**
     * Assert that the enrollment's pass was synced, showing the given balance.
     */
    public function assertEnrollmentSynced(Enrollment $enrollment, int $stamps): void
    {
        Assert::assertContains(
            ['operation' => 'syncEnrollment', 'id' => $enrollment->id, 'stamps' => $stamps],
            $this->requests,
            "The pass of enrollment {$enrollment->id} was not synced with {$stamps} stamps.",
        );
    }

    /**
     * Assert that nothing was asked of the wallet.
     */
    public function assertNothingRequested(): void
    {
        Assert::assertSame([], $this->requests, 'Operations were requested of the wallet.');
    }
}
