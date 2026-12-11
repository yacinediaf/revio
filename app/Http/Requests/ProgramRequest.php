<?php

namespace App\Http\Requests;

use App\Enums\Locale;
use App\Enums\ProgramType;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use RuntimeException;

class ProgramRequest extends FormRequest
{
    /**
     * Determine whether the user can manage the programs of the business they are working in.
     */
    public function authorize(): bool
    {
        return $this->user()->can('managePrograms', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => $this->isMethod('POST') ? ['required', Rule::enum(ProgramType::class)] : ['prohibited'],
            ...$this->translationRules('name', maxLength: 60),
            ...$this->translationRules('reward_text', maxLength: 120),
            'background_color' => ['required', 'string', 'hex_color', 'size:7'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_hero_image' => ['sometimes', 'boolean'],
            'stamps_required' => ['required', 'integer', 'between:1,50'],
            'stamp_cooldown_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
        ];
    }

    /**
     * The rules of a localized field: a text per supported locale, required only in the fallback locale.
     *
     * @return array<string, array<int, string>>
     */
    private function translationRules(string $field, int $maxLength): array
    {
        $rules = [$field => ['required', 'array:'.implode(',', Locale::values())]];

        foreach (Locale::cases() as $locale) {
            $rules["{$field}.{$locale->value}"] = [
                $locale === Locale::fallback() ? 'required' : 'nullable',
                'string',
                "max:{$maxLength}",
            ];
        }

        return $rules;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name.fr' => __('French name'),
            'name.ar' => __('Arabic name'),
            'name.en' => __('English name'),
            'reward_text.fr' => __('French reward'),
            'reward_text.ar' => __('Arabic reward'),
            'reward_text.en' => __('English reward'),
            'hero_image' => __('hero image'),
        ];
    }

    /**
     * The business the user is working in, which the program belongs to.
     */
    public function business(): Business
    {
        return $this->user()->currentBusiness();
    }

    /**
     * The validated program details to store, with blank optional translations left out.
     *
     * @return array{name: array<string, string>, reward_text: array<string, string>, background_color: string, stamps_required: int, stamp_cooldown_minutes: int}
     */
    public function programDetails(): array
    {
        return [
            'name' => $this->translations('name'),
            'reward_text' => $this->translations('reward_text'),
            'background_color' => mb_strtoupper($this->validated('background_color')),
            'stamps_required' => (int) $this->validated('stamps_required'),
            'stamp_cooldown_minutes' => (int) $this->validated('stamp_cooldown_minutes'),
        ];
    }

    /**
     * Store the uploaded image of the given field on the public disk, where wallet passes can fetch it.
     *
     * @return string|null The stored path, or null when no image was uploaded
     */
    public function storeImage(string $field, string $directory): ?string
    {
        $image = $this->file($field);

        if (! $image instanceof UploadedFile) {
            return null;
        }

        $path = $image->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException("The uploaded {$field} could not be stored.");
        }

        return $path;
    }

    /**
     * The filled-in translations of the given localized field, keyed by locale code.
     *
     * @return array<string, string>
     */
    private function translations(string $field): array
    {
        return array_filter(
            $this->validated($field),
            fn (?string $translation): bool => $translation !== null && trim($translation) !== '',
        );
    }
}
