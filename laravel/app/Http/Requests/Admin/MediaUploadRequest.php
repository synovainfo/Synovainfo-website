<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class MediaUploadRequest extends FormRequest
{
    /** Uploading requires at least the EDITOR role. */
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasAtLeastRole(\App\Enums\UserRole::EDITOR);
    }

    public function rules(): array
    {
        return [
            // SVG removed: an SVG is a script-capable document and would run in
            // this site's origin when opened from /storage. mimes/mimetypes are
            // checked against the file content, not the client-supplied name.
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'collection' => ['nullable', 'string', 'max:100'],
        ];
    }
}
