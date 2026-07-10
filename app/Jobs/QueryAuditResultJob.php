<?php

namespace App\Jobs;

use App\Models\AuditTask;
use App\Services\ImageAuditService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class QueryAuditResultJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * 每次重试间隔（秒）：5, 10, 20, 40, 80
     */
    public function backoff(): array
    {
        return [5, 10, 20, 40, 80];
    }

    public function __construct(
        public int $taskId,
    ) {}

    public function handle(ImageAuditService $auditService): void
    {
        $task = AuditTask::with('images')->find($this->taskId);

        if (!$task) {
            Log::warning("审核任务不存在", ['task_id' => $this->taskId]);
            return;
        }

        // 如果已完成，跳过
        if ($task->completed_at) {
            return;
        }

        $auditService->queryAndUpdateResults($task);
    }

    /**
     * 任务失败处理
     */
    public function failed(\Throwable $e): void
    {
        Log::error("审核结果查询Job失败", [
            'task_id' => $this->taskId,
            'error'   => $e->getMessage(),
        ]);

        $task = AuditTask::find($this->taskId);
        if ($task && !$task->completed_at) {
            $task->markError("查询超时: {$e->getMessage()}");
        }
    }
}
