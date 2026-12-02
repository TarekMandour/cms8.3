<?php

namespace App\Http\Requests;

use App\Models\Broadcast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BroadcastRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'audience' => ['required', Rule::in(Broadcast::AUDIENCES)],
            'role_names' => ['required_if:audience,'.Broadcast::AUDIENCE_ADMIN_ROLES, 'nullable', 'array'],
            'role_names.*' => [Rule::exists('roles', 'name')->where('guard_name', 'admin')],
            'permission_names' => ['required_if:audience,'.Broadcast::AUDIENCE_ADMIN_PERMISSIONS, 'nullable', 'array'],
            'permission_names.*' => [Rule::exists('permissions', 'name')->where('guard_name', 'admin')],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::in(['mail', 'fcm'])],
        ];
    }
}
