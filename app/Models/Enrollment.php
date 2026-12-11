<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\LoyaltyEventType;
use App\Enums\Wallet;
use App\Enums\WalletStatus;
use App\Jobs\SyncEnrollmentPass;
use Carbon\CarbonInterface;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $program_id
 * @property string $pass_token The opaque random token the pass barcode carries, never derived from ids
 * @property int $stamps
 * @property Wallet $wallet
 * @property WalletStatus $wallet_status
 * @property string|null $google_object_id
 * @property CarbonInterface|null $last_stamped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 * @property-read Program $program
 * @property-read Collection<int, LoyaltyEvent> $events
 */
#[Fillable(['program_id', 'wallet'])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * Give every new enrollment an empty card, not yet saved to a wallet, and an unguessable pass token.
     */
    protected static function booted(): void
    {
        static::creating(function (Enrollment $enrollment): void {
            $enrollment->stamps ??= 0;
            $enrollment->wallet_status ??= WalletStatus::NotSaved;
            $enrollment->pass_token ??= Str::random(40);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stamps' => 'integer',
            'wallet' => Wallet::class,
            'wallet_status' => WalletStatus::class,
            'last_stamped_at' => 'datetime',
        ];
    }

    /**
     * The customer holding the card.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The program the card belongs to.
     *
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * The card's history of stamps and redemptions.
     *
     * @return HasMany<LoyaltyEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(LoyaltyEvent::class);
    }

    /**
     * Change the card's balance on behalf of the member of staff, log it in the card's history
     * and queue the update of the pass. Callers lock the card first.
     */
    public function record(LoyaltyEventType $type, int $delta, User $actor): void
    {
        $this->forceFill(['stamps' => $this->stamps + $delta])->save();

        $this->events()->create([
            'user_id' => $actor->id,
            'type' => $type,
            'delta' => $delta,
        ]);

        SyncEnrollmentPass::dispatch($this);
    }

    /**
     * The line the pass shows about the customer's progress, in the given locale.
     */
    public function progressText(Locale $locale): string
    {
        return $this->program->type->strategy()->progressText($this->program, $this->stamps, $locale);
    }

    /**
     * Determine whether the customer has collected enough to claim the reward.
     */
    public function isRewardReady(): bool
    {
        return $this->program->type->strategy()->isRewardReady($this->program, $this->stamps);
    }

    /**
     * When the card can be stamped again, or null when the program's cooldown is already over.
     */
    public function nextStampAvailableAt(): ?CarbonInterface
    {
        $availableAt = $this->last_stamped_at?->addMinutes($this->program->stamp_cooldown_minutes);

        return $availableAt !== null && $availableAt->isFuture() ? $availableAt : null;
    }
}
