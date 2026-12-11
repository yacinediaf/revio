<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\MembershipRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Locale|null $locale
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'locale', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The session key holding the id of the business the user is working in.
     */
    public const string CURRENT_BUSINESS_SESSION_KEY = 'current_business_id';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'locale' => Locale::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The locale that notifications sent to the user are written in.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale?->value;
    }

    /**
     * The user's memberships in businesses.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * The businesses the user belongs to, with their role in each.
     *
     * @return BelongsToMany<Business, $this, Membership, 'membership'>
     */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'memberships')
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Determine whether the user is a member of the given business.
     */
    public function belongsToBusiness(Business $business): bool
    {
        return $this->memberships()->where('business_id', $business->id)->exists();
    }

    /**
     * Determine whether the user owns the given business.
     */
    public function ownsBusiness(Business $business): bool
    {
        return $this->memberships()
            ->where('business_id', $business->id)
            ->where('role', MembershipRole::Owner)
            ->exists();
    }

    /**
     * The business the user is working in: the one chosen in the session,
     * or their first business when that choice is missing or no longer theirs.
     */
    public function currentBusiness(): ?Business
    {
        $chosenBusinessId = session(self::CURRENT_BUSINESS_SESSION_KEY);

        return ($chosenBusinessId === null ? null : $this->businesses()->whereKey($chosenBusinessId)->first())
            ?? $this->businesses()->oldest('memberships.created_at')->oldest('businesses.id')->first();
    }

    /**
     * Make the given business the one the user is working in.
     */
    public function switchBusiness(Business $business): void
    {
        session()->put(self::CURRENT_BUSINESS_SESSION_KEY, $business->id);
    }
}
