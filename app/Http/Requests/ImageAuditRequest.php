<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImageAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxSize = config('image-audit.upload.max_size', 10240);
        $maxCount = config('image-audit.upload.max_file_count', 10);
        $allowedTypes = implode(',', config('image-audit.upload.allowed_types', ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']));

        return [
            'images'       => 'required|array|min:1|max:' . $maxCount,
            'images.*'     => 'required|file|image|mimes:' . $allowedTypes . '|max:' . $maxSize,
            'scenes'       => 'nullable|array',
            'scenes.*'     => 'string|in:porn,terrorism,ad,live,antispam',
            'callback_url' => 'nullable|url|max:500',
        ];
    }

    public function messages(): array
    {
        $maxSizeMB = config('image-audit.upload.max_size', 10240);
        $maxCount = config('image-audit.upload.max_file_count', 10);

        return [
            'images.required'  => '请至少上传一张图片',
            'images.max'       => "单次最多上传 {$maxCount} 张图片",
            'images.*.file'    => '上传的文件无效',
            'images.*.image'   => '请上传有效的图片文件',
            'images.*.mimes'   => '不支持的图片格式',
            'images.*.max'     => "图片大小不能超过 {$maxSizeMB}KB",
            'callback_url.url' => '回调地址格式不正确',
        ];
    }

    public function attributes(): array
    {
        return [
            'images'       => '审核图片',
            'scenes'       => '审核场景',
            'callback_url' => '回调地址',
        ];
    }
}
