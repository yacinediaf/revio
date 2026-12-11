<?php

namespace App\Models;

use App\Enums\Wallet;
use App\Enums\WalletStatus;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property Carbon|null $last_stamped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 * @property-read Program $program
 */
#[Fillable(['program_id', 'wallet'])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * The attributes a new enrollment starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stamps' => 0,
        'wallet_status' => 'not_saved',
    ];

    /**
     * Give every new enrollment an unguessable pass token.
     */
    protected static function booted(): void
    {
        static::creating(function (Enrollment $enrollment): void {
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
}
