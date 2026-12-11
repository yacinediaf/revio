<?php

namespace App\Models;

use App\Enums\MembershipRole;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $business_id
 * @property string $email
 * @property MembershipRole $role
 * @property string $token
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Business $business
 */
#[Fillable(['email', 'role', 'expires_at'])]
#[Hidden(['token'])]
class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    /**
     * How many days an invitation can be accepted for.
     */
    public const int LIFETIME_IN_DAYS = 7;

    /**
     * The session key remembering the invitation a guest followed, so it is accepted once they register.
     */
    public const string SESSION_KEY = 'invitation_token';

    /**
     * Give every new invitation an unguessable token.
     */
    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation): void {
            $invitation->token ??= Str::random(64);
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
            'role' => MembershipRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * The business the invitation is for.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Only invitations that can still be accepted.
     *
     * @param  Builder<Invitation>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    /**
     * Determine whether the invitation can still be accepted.
     */
    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    /**
     * The signed link the invitee follows to accept the invitation.
     */
    public function url(): string
    {
        return URL::signedRoute('invitations.show', ['invitation' => $this->token]);
    }

    /**
     * The pending invitation the guest followed during this session, if any.
     */
    public static function followedInSession(): ?self
    {
        $token = session(self::SESSION_KEY);

        return is_string($token) ? self::query()->pending()->where('token', $token)->first() : null;
    }
}
