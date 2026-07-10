<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UrlAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image_urls'   => 'required|array|min:1|max:10',
            'image_urls.*' => 'required|url',
            'scenes'       => 'nullable|array',
            'scenes.*'     => 'string|in:porn,terrorism,ad,live,antispam',
        ];
    }

    public function messages(): array
    {
        return [
            'image_urls.required' => '请至少提供一个图片链接',
            'image_urls.*.url'    => '图片链接格式不正确',
        ];
    }
}
