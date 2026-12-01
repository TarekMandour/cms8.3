<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    /**
     * @var array<int, string>
     */
    public const MEDIA_KEYS = ['logo', 'logoDark', 'fav', 'breadcrumb'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $available = array_keys(config('app.available_locales'));

        $rules = [
            'data' => ['nullable', 'array'],
            'data.locales' => ['nullable', 'array', 'min:1'],
            'data.locales.*' => ['string', Rule::in($available)],
            'data.default_locale' => ['nullable', Rule::in($available)],
        ];

        foreach (self::MEDIA_KEYS as $key) {
            $rules[$key] = ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp,ico', 'max:2048'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $locales = $this->input('data.locales');
            $default = $this->input('data.default_locale');

            if (is_array($locales) && $default && ! in_array($default, $locales, true)) {
                $validator->errors()->add('data.default_locale', __('lang.default_language_must_be_enabled'));
            }
        });
    }
}
