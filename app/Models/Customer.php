<?php

namespace App\Models;

use App\Enums\Locale;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Normalizer;

/**
 * @property int $id
 * @property int $business_id
 * @property string $full_name
 * @property string $normalized_name The full name lowercased, without accents or diacritics and with whitespace collapsed
 * @property string $phone The phone number in E.164 format, unique within the business
 * @property Locale $locale
 * @property Carbon $consented_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 */
#[Fillable(['full_name', 'phone', 'locale', 'consented_at'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * Keep the normalized name, used to recognize a returning customer, in step with the full name.
     */
    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            $customer->normalized_name = self::normalizeName($customer->full_name);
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
            'locale' => Locale::class,
            'consented_at' => 'datetime',
        ];
    }

    /**
     * The business the customer joined.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * The customer's cards, one per program they joined.
     *
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Determine whether the given name is this customer's, ignoring case, accents, diacritics and spacing.
     */
    public function hasName(string $fullName): bool
    {
        return self::normalizeName($fullName) === $this->normalized_name;
    }

    /**
     * The name lowercased, stripped of accents and diacritics (Latin and Arabic), with whitespace collapsed.
     */
    public static function normalizeName(string $fullName): string
    {
        $decomposed = Normalizer::normalize($fullName, Normalizer::FORM_KD) ?: $fullName;
        $withoutMarks = (string) preg_replace('/[\p{Mn}\x{0640}]/u', '', $decomposed);
        $collapsed = (string) preg_replace('/\s+/u', ' ', $withoutMarks);

        return mb_strtolower(trim($collapsed));
    }
}
