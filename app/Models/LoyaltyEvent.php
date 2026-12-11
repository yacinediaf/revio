<?php

namespace App\Models;

use App\Enums\LoyaltyEventType;
use Database\Factories\LoyaltyEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An entry of a card's append-only history, from which stats are computed.
 *
 * @property int $id
 * @property int $enrollment_id
 * @property int|null $user_id The member of staff who acted, if still known
 * @property LoyaltyEventType $type
 * @property int $delta The change to the card's balance
 * @property Carbon $created_at
 * @property-read Enrollment $enrollment
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'type', 'delta'])]
class LoyaltyEvent extends Model
{
    /** @use HasFactory<LoyaltyEventFactory> */
    use HasFactory;

    /**
     * The name of the "updated at" column: events are never updated.
     *
     * @var string|null
     */
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LoyaltyEventType::class,
            'delta' => 'integer',
        ];
    }

    /**
     * The card the event happened to.
     *
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * The member of staff who acted.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
