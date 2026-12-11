<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\PhoneNumber;
use Propaganistas\LaravelPhone\Rules\Phone;

class CounterLookupRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', (new Phone)->international()->country(JoinRequest::DEFAULT_PHONE_COUNTRY)],
        ];
    }

    /**
     * The phone number typed at the counter, as the staff member typed it.
     */
    public function typedPhone(): ?string
    {
        return $this->filled('phone') ? $this->string('phone')->trim()->value() : null;
    }

    /**
     * The phone number to look up in E.164 format, or null when none was typed.
     */
    public function phoneNumber(): ?string
    {
        $typedPhone = $this->typedPhone();

        return $typedPhone === null
            ? null
            : (new PhoneNumber($typedPhone, JoinRequest::DEFAULT_PHONE_COUNTRY))->formatE164();
    }
}
