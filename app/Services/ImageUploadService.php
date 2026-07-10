<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ImageUploadService
{
    private string $disk;
    private string $path;
    private int $maxSize;
    private array $allowedTypes;
    private int $maxFileCount;

    public function __construct()
    {
        $config = config('image-audit.upload');

        $this->disk         = $config['disk'];
        $this->path         = $config['path'];
        $this->maxSize      = $config['max_size'] * 1024; // 转为字节
        $this->allowedTypes = $config['allowed_types'];
        $this->maxFileCount = $config['max_file_count'];
    }

    /**
     * 批量上传图片
     *
     * @param UploadedFile[] $files
     * @return array 每个元素: ['original_name', 'path', 'url', 'mime_type', 'size', 'width', 'height', 'md5']
     */
    public function uploadMultiple(array $files): array
    {
        if (count($files) > $this->maxFileCount) {
            throw new \InvalidArgumentException("单次最多上传 {$this->maxFileCount} 张图片");
        }

        $results = [];

        foreach ($files as $file) {
            $results[] = $this->uploadSingle($file);
        }

        return $results;
    }

    /**
     * 单张图片上传
     */
    public function uploadSingle(UploadedFile $file): array
    {
        // 验证文件类型
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $this->allowedTypes)) {
            throw new \InvalidArgumentException(
                "不支持的图片类型: {$extension}，允许的类型: " . implode(', ', $this->allowedTypes)
            );
        }

        // 验证文件大小
        if ($file->getSize() > $this->maxSize) {
            $maxMB = $this->maxSize / 1024 / 1024;
            $fileMB = round($file->getSize() / 1024 / 1024, 2);
            throw new \InvalidArgumentException("图片大小 {$fileMB}MB 超过限制 {$maxMB}MB");
        }

        // 生成存储路径
        $datePath = date('Y/m/d');
        $fileName = uniqid() . '_' . time() . '.' . $extension;
        $relativePath = "{$this->path}/{$datePath}/{$fileName}";

        // 存储文件
        $storedPath = Storage::disk($this->disk)->putFileAs(
            "{$this->path}/{$datePath}",
            $file,
            $fileName
        );

        // 获取图片尺寸
        $width = 0;
        $height = 0;
        try {
            $imageInfo = getimagesize($file->getRealPath());
            if ($imageInfo) {
                $width  = $imageInfo[0];
                $height = $imageInfo[1];
            }
        } catch (\Exception $e) {
            // 获取尺寸失败不影响上传
        }

        return [
            'original_name' => $file->getClientOriginalName(),
            'path'          => $storedPath ?: $relativePath,
            'url'           => Storage::disk($this->disk)->url($relativePath),
            'mime_type'     => $file->getMimeType(),
            'size'          => $file->getSize(),
            'width'         => $width,
            'height'        => $height,
            'md5'           => md5_file($file->getRealPath()),
        ];
    }

    /**
     * 删除图片
     */
    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }
}
