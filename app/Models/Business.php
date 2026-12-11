<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\MembershipRole;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $logo_path
 * @property-read string|null $logo_url
 * @property Locale $default_locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Membership $membership The user's membership, when loaded through a user's businesses
 */
#[Fillable(['name', 'logo_path', 'default_locale'])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    /**
     * Give every new business a unique slug derived from its name.
     */
    protected static function booted(): void
    {
        static::creating(function (Business $business): void {
            $business->slug ??= self::uniqueSlugFor($business->name);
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
            'default_locale' => Locale::class,
        ];
    }

    /**
     * The users who belong to the business, with their role.
     *
     * @return BelongsToMany<User, $this, Membership, 'membership'>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'memberships')
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The memberships of the business.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * The invitations sent to join the business.
     *
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * The loyalty programs the business runs.
     *
     * @return HasMany<Program, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    /**
     * The customers who joined one of the business's programs.
     *
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * The user who owns the business.
     */
    public function owner(): ?User
    {
        return $this->users()->wherePivot('role', MembershipRole::Owner->value)->first();
    }

    /**
     * The public URL of the business's logo.
     *
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo_path === null
            ? null
            : Storage::disk('public')->url($this->logo_path));
    }

    /**
     * A slug for the given name that no other business uses yet.
     */
    private static function uniqueSlugFor(string $name): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(8));
        $slug = $base;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(4));
        }

        return $slug;
    }
}
