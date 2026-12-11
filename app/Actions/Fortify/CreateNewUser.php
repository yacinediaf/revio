<?php

namespace App\Actions\Fortify;

use App\Actions\AcceptInvitation;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Create a new action instance.
     */
    public function __construct(private AcceptInvitation $acceptInvitation) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'locale' => app()->getLocale(),
            'password' => $input['password'],
        ]);

        $this->acceptFollowedInvitation($user);

        return $user;
    }

    /**
     * Join the business whose invitation the guest followed before registering,
     * when it was sent to the email they registered with.
     */
    private function acceptFollowedInvitation(User $user): void
    {
        $invitation = Invitation::followedInSession();

        if ($invitation === null || ! $user->can('accept', $invitation)) {
            return;
        }

        $this->acceptInvitation->accept($invitation, $user);

        session()->forget([Invitation::SESSION_KEY, 'url.intended']);
    }
}
