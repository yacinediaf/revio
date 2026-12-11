<?php

namespace App\Http\Requests;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CurrentBusinessUpdateRequest extends FormRequest
{
    /**
     * Determine whether the user belongs to the business they are switching to.
     * A missing or unknown business is refused the same way, so no business id is revealed.
     */
    public function authorize(): bool
    {
        return $this->business() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The chosen business, when the user belongs to it.
     */
    public function business(): ?Business
    {
        return $this->user()->businesses()->whereKey($this->integer('business_id'))->first();
    }
}
