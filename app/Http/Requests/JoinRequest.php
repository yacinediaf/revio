<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Propaganistas\LaravelPhone\PhoneNumber;
use Propaganistas\LaravelPhone\Rules\Phone;

class JoinRequest extends FormRequest
{
    /**
     * The country a phone number typed without its international prefix belongs to.
     */
    public const string DEFAULT_PHONE_COUNTRY = 'DZ';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', (new Phone)->international()->country(self::DEFAULT_PHONE_COUNTRY)],
            'consent' => ['accepted'],
        ];
    }

    /**
     * The customer's full name, with surrounding spaces trimmed.
     */
    public function fullName(): string
    {
        return $this->string('full_name')->trim()->value();
    }

    /**
     * The customer's phone number in E.164 format.
     */
    public function phoneNumber(): string
    {
        return (new PhoneNumber($this->string('phone')->value(), self::DEFAULT_PHONE_COUNTRY))->formatE164();
    }
}
