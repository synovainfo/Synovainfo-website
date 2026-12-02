<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAtLeastRole(UserRole::EDITOR);
    }

    public function rules(): array
    {
        return [
            'name' => ['required'],
            'location' => ['required'],
            'status' => ['required'],
        ];
    }
}