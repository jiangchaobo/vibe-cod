<?php

namespace App\Services;

use App\Models\AuditTask;
use App\Models\AuditImage;
use App\Enums\AuditStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageAuditService
{
    public function __construct(
        private AliyunGreenService $greenService,
        private ImageUploadService $uploadService,
    ) {}

    /**
     * 提交图片审核（完整流程）
     *
     * @param UploadedFile[] $files      上传的图片文件
     * @param int|null       $userId     用户ID
     * @param array          $scenes     审核场景
     * @param string         $callbackUrl 回调URL
     * @return AuditTask
     */
    public function submitAudit(array $files, ?int $userId = null, array $scenes = ['porn', 'terrorism', 'ad'], string $callbackUrl = ''): AuditTask
    {
        // 1. 上传图片
        $uploadedImages = $this->uploadService->uploadMultiple($files);

        // 2. 创建审核任务
        $task = DB::transaction(function () use ($userId, $scenes, $callbackUrl, $uploadedImages) {
            $task = AuditTask::create([
                'user_id'       => $userId,
                'task_id'       => '',
                'data_id'       => uniqid('task_', true),
                'status'        => AuditStatus::PENDING,
                'scenes'        => $scenes,
                'callback_url'  => $callbackUrl,
                'seed'          => uniqid(),
                'requested_at'  => now(),
            ]);

            // 3. 创建图片记录
            foreach ($uploadedImages as $img) {
                AuditImage::create([
                    'audit_task_id'  => $task->id,
                    'original_name'  => $img['original_name'],
                    'file_path'      => $img['path'],
                    'file_url'       => $img['url'],
                    'mime_type'      => $img['mime_type'],
                    'file_size'      => $img['size'],
                    'width'          => $img['width'] ?? 0,
                    'height'         => $img['height'] ?? 0,
                    'md5'            => $img['md5'] ?? '',
                    'status'         => AuditStatus::PENDING,
                ]);
            }

            return $task->fresh()->load('images');
        });

        // 4. 调用阿里云审核
        try {
            $this->performAudit($task);
        } catch (\Exception $e) {
            Log::error("图片审核执行失败", [
                'task_id'   => $task->id,
                'error'     => $e->getMessage(),
            ]);
            $task->markError($e->getMessage());
        }

        return $task->fresh()->load('images');
    }

    /**
     * 执行审核（调用阿里云API）
     */
    public function performAudit(AuditTask $task): void
    {
        $imageUrls = $task->images->pluck('file_url')->toArray();
        $dataIds   = $task->images->pluck('id')->map(fn($id) => "img_{$id}")->toArray();

        $scenes = $task->scenes ?? ['porn', 'terrorism', 'ad'];

        // 使用异步审核
        $response = $this->greenService->imageAsyncScan(
            imageUrls:  $imageUrls,
            scenes:     $scenes,
            callbackUrl: $task->callback_url ?? '',
            seed:       $task->seed ?? '',
            extras:     ['data_ids' => $dataIds],
        );

        // 保存阿里云返回的 taskId
        $aliTaskId = $response[0]['taskId'] ?? ($response['taskId'] ?? '');

        if ($aliTaskId) {
            $task->update(['task_id' => $aliTaskId]);

            // 短暂等待后查询结果（异步审核通常需要几秒）
            sleep(2);
            $this->queryAndUpdateResults($task);
        }
    }

    /**
     * 查询审核结果并更新
     */
    public function queryAndUpdateResults(AuditTask $task): void
    {
        if (empty($task->task_id)) {
            return;
        }

        try {
            $response = $this->greenService->imageAsyncScanResults([$task->task_id]);

            // 阿里云返回格式: data[0].results[] 包含各图片审核结果
            $taskResults = $response[0]['results'] ?? $response['results'] ?? [];

            if (empty($taskResults)) {
                Log::warning("审核结果为空，稍后重试", ['task_id' => $task->id]);
                return;
            }

            $parsedResults = $this->greenService->parseImageResult($taskResults);

            DB::transaction(function () use ($task, $parsedResults) {
                // 按 dataId 匹配图片记录
                $images = $task->images->keyBy(fn($img) => "img_{$img->id}");

                foreach ($parsedResults as $result) {
                    $dataId = $result['data_id'];
                    $image = $images->get($dataId);

                    if ($image) {
                        $image->markResult(
                            suggestion:   $result['suggestion'],
                            label:        $result['label'],
                            rate:         $result['rate'],
                            sceneResults: $result['scenes'] ?? null,
                        );
                    }
                }

                $task->markCompleted();
            });

        } catch (\Exception $e) {
            Log::error("查询审核结果失败", [
                'task_id'   => $task->id,
                'ali_task_id' => $task->task_id,
                'error'     => $e->getMessage(),
            ]);
            $task->markError($e->getMessage());
        }
    }

    /**
     * 单张图片快速审核
     */
    public function quickAudit(string $imageUrl, array $scenes = ['porn', 'terrorism', 'ad']): array
    {
        $response = $this->greenService->imageSyncScan($imageUrl, $scenes);
        $results  = $response[0]['results'] ?? [];

        $parsed = $this->greenService->parseImageResult([$response[0] ?? []]);
        return $parsed[0] ?? [];
    }

    /**
     * 获取审核统计
     */
    public function getStatistics(?int $userId = null): array
    {
        $query = AuditTask::query();
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return [
            'today' => [
                'total'  => (clone $query)->today()->count(),
                'pass'   => (clone $query)->today()->byStatus(AuditStatus::PASS)->count(),
                'block'  => (clone $query)->today()->byStatus(AuditStatus::BLOCK)->count(),
                'review' => (clone $query)->today()->byStatus(AuditStatus::REVIEW)->count(),
            ],
            'total' => [
                'total'  => $query->count(),
                'pass'   => (clone $query)->byStatus(AuditStatus::PASS)->count(),
                'block'  => (clone $query)->byStatus(AuditStatus::BLOCK)->count(),
                'review' => (clone $query)->byStatus(AuditStatus::REVIEW)->count(),
            ],
        ];
    }
}
