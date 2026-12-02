<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only a verified account blocks a phone or email; an abandoned sign-up can be retried.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $taken = fn ($query) => $query->whereNotNull('phone_verified_at')->orWhereNotNull('email_verified_at');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-()]{6,20}$/', Rule::unique('users', 'phone')->where($taken)],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->where($taken)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
