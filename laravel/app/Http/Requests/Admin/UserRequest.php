<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    /** Only Super Admins manage accounts (also enforced by route middleware). */
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAtLeastRole(UserRole::SUPER_ADMIN);
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user)],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ];

        if ($this->isMethod('post')) {
            $rules['password'] = ['required', 'confirmed', Password::defaults()];
        } else {
            $rules['password'] = ['nullable', 'confirmed', Password::defaults()];
        }

        return $rules;
    }
}
