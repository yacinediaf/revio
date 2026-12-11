<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\ProgramType;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $business_id
 * @property ProgramType $type
 * @property string $slug
 * @property array<string, string> $name The card name, keyed by locale code; French is always present
 * @property array<string, string> $reward_text The reward, keyed by locale code; French is always present
 * @property string $background_color
 * @property string|null $logo_path
 * @property string|null $hero_image_path
 * @property-read string|null $logo_url The program's own logo, or else the business's logo
 * @property-read string|null $hero_image_url
 * @property int $stamps_required
 * @property int $stamp_cooldown_minutes
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 */
#[Fillable([
    'type',
    'name',
    'reward_text',
    'background_color',
    'logo_path',
    'hero_image_path',
    'stamps_required',
    'stamp_cooldown_minutes',
])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    /**
     * The minutes a customer waits between two stamps unless the owner chooses otherwise.
     */
    public const int DEFAULT_STAMP_COOLDOWN_MINUTES = 60;

    /**
     * Give every new program a unique, hard-to-guess public slug for its join URL.
     */
    protected static function booted(): void
    {
        static::creating(function (Program $program): void {
            $program->slug ??= self::uniqueSlugFor($program->name[Locale::fallback()->value] ?? '');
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
            'type' => ProgramType::class,
            'name' => 'array',
            'reward_text' => 'array',
            'stamps_required' => 'integer',
            'stamp_cooldown_minutes' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * The business that runs the program.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * The customers' cards for the program.
     *
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * The card name in the given locale, falling back to French.
     */
    public function nameIn(Locale $locale): string
    {
        return $this->translationOf($this->name, $locale);
    }

    /**
     * The reward text in the given locale, falling back to French.
     */
    public function rewardTextIn(Locale $locale): string
    {
        return $this->translationOf($this->reward_text, $locale);
    }

    /**
     * Determine whether the program has been archived.
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * The absolute URL customers open, through the join QR, to get the loyalty card.
     *
     * Printed QR codes carry this URL, so the public join route must serve `join/{slug}` and never move.
     */
    public function joinUrl(): string
    {
        return url('join/'.$this->slug);
    }

    /**
     * The public URL of the logo shown on the pass: the program's own, or else the business's.
     *
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo_path === null
            ? $this->business->logo_url
            : Storage::disk('public')->url($this->logo_path));
    }

    /**
     * The public URL of the hero image shown on the pass.
     *
     * @return Attribute<string|null, never>
     */
    protected function heroImageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->hero_image_path === null
            ? null
            : Storage::disk('public')->url($this->hero_image_path));
    }

    /**
     * The text for the given locale out of a locale-keyed set, falling back to French.
     *
     * @param  array<string, string>  $translations
     */
    private function translationOf(array $translations, Locale $locale): string
    {
        $translation = $translations[$locale->value] ?? null;

        return $translation === null || $translation === ''
            ? $translations[Locale::fallback()->value]
            : $translation;
    }

    /**
     * A slug from the given name with a random suffix, which no other program uses yet.
     */
    private static function uniqueSlugFor(string $name): string
    {
        $base = Str::limit(Str::slug($name), 40, '');

        do {
            $slug = ltrim($base.'-'.Str::lower(Str::random(6)), '-');
        } while (static::query()->where('slug', $slug)->exists());

        return $slug;
    }
}
