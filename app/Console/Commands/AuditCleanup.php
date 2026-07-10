<?php

namespace App\Console\Commands;

use App\Models\AuditTask;
use App\Services\ImageUploadService;
use Illuminate\Console\Command;

class AuditCleanup extends Command
{
    protected $signature = 'audit:cleanup
                            {--days=30 : 清理多少天前的记录}
                            {--dry-run : 仅显示将要删除的记录，不实际执行}';

    protected $description = '清理过期的审核记录和图片文件';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $this->info("清理 {$days} 天前的审核记录（截止: {$cutoff->format('Y-m-d')}）");

        $tasks = AuditTask::where('created_at', '<', $cutoff)->with('images')->get();

        if ($tasks->isEmpty()) {
            $this->info('没有需要清理的记录');
            return self::SUCCESS;
        }

        $this->info("找到 {$tasks->count()} 条待清理记录");

        if ($this->option('dry-run')) {
            $this->table(['ID', '状态', '图片数', '创建时间'], $tasks->map(fn($t) => [
                $t->id, $t->status, $t->images->count(), $t->created_at->format('Y-m-d H:i'),
            ]));
            $this->info('[DRY RUN] 未实际删除');
            return self::SUCCESS;
        }

        $uploadService = app(ImageUploadService::class);
        $imageCount = 0;

        $bar = $this->output->createProgressBar($tasks->count());
        $bar->start();

        foreach ($tasks as $task) {
            foreach ($task->images as $image) {
                $uploadService->delete($image->file_path);
                $imageCount++;
            }
            $task->delete();
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("清理完成！删除了 {$tasks->count()} 个任务，{$imageCount} 张图片");

        return self::SUCCESS;
    }
}
