<?php

namespace App\Console\Commands;

use App\Models\AuditTask;
use App\Enums\AuditStatus;
use App\Services\ImageAuditService;
use Illuminate\Console\Command;

class AuditRetry extends Command
{
    protected $signature = 'audit:retry
                            {--task-id= : 指定任务ID}
                            {--all : 重试所有未完成的任务}';

    protected $description = '重试失败的审核任务';

    public function handle(ImageAuditService $auditService): int
    {
        if ($this->option('task-id')) {
            $task = AuditTask::find($this->option('task-id'));
            if (!$task) {
                $this->error('任务不存在');
                return self::FAILURE;
            }
            $this->retryTask($auditService, $task);
            return self::SUCCESS;
        }

        if ($this->option('all')) {
            $tasks = AuditTask::whereIn('status', [
                AuditStatus::PENDING,
                AuditStatus::ERROR,
            ])->whereNull('completed_at')->get();

            if ($tasks->isEmpty()) {
                $this->info('没有需要重试的任务');
                return self::SUCCESS;
            }

            $this->info("找到 {$tasks->count()} 个待重试任务");
            $bar = $this->output->createProgressBar($tasks->count());
            $bar->start();

            foreach ($tasks as $task) {
                $this->retryTask($auditService, $task);
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info('重试完成');

            return self::SUCCESS;
        }

        $this->error('请指定 --task-id 或 --all');
        return self::FAILURE;
    }

    private function retryTask(ImageAuditService $auditService, AuditTask $task): void
    {
        $this->line("重试任务 #{$task->id}");
        try {
            $auditService->queryAndUpdateResults($task);
        } catch (\Exception $e) {
            $this->warn("  失败: {$e->getMessage()}");
        }
    }
}
