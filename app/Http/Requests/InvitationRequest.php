<?php

namespace App\Http\Requests;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class InvitationRequest extends FormRequest
{
    /**
     * Determine whether the user can invite staff to the business they are working in.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageStaff', $this->business());
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $business = $this->business();
                $email = $this->email();

                if ($business->users()->whereRaw('lower(email) = ?', [$email])->exists()) {
                    $validator->errors()->add('email', __('This person is already a member of the business.'));
                } elseif ($business->invitations()->pending()->where('email', $email)->exists()) {
                    $validator->errors()->add('email', __('This email has already been invited.'));
                }
            },
        ];
    }

    /**
     * The business the user is working in, which the invitation is for.
     */
    public function business(): Business
    {
        return $this->user()->currentBusiness();
    }

    /**
     * The invitee's email address, lowercased.
     */
    public function email(): string
    {
        return $this->string('email')->toString();
    }
}
