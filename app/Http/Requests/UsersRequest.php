<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A user signs in with a phone or an email, so at least one is required.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($this->id)],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->id)],
            'password' => ['nullable', 'min:8', Rule::requiredIf($this->routeIs('admin.users.store'))],
            'is_active' => ['nullable', 'in:active,inactive,suspended'],
        ];
    }
}
