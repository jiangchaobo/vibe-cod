<?php

namespace App\Http\Controllers;

use App\Models\AuditTask;
use App\Models\AuditImage;
use App\Services\ImageAuditService;
use App\Http\Requests\ImageAuditRequest;
use App\Http\Requests\UrlAuditRequest;
use App\Enums\AuditStatus;
use Illuminate\Http\Request;

class ImageAuditController extends Controller
{
    public function __construct(
        private ImageAuditService $auditService,
    ) {}

    // ==================== 页面视图 ====================

    /**
     * 图片审核首页（上传页面）
     */
    public function index()
    {
        $scenes = config('image-audit.scenes');
        $stats  = $this->auditService->getStatistics(auth()->id());

        return view('image-audit.index', compact('scenes', 'stats'));
    }

    /**
     * 审核历史列表
     */
    public function history(Request $request)
    {
        $query = AuditTask::with(['images'])
            ->where('user_id', auth()->id())
            ->latest();

        // 按状态筛选
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        // 日期范围筛选
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $tasks = $query->paginate(15)->withQueryString();

        $statuses = AuditStatus::all();
        $scenes = config('image-audit.scenes');

        return view('image-audit.history', compact('tasks', 'statuses', 'scenes'));
    }

    /**
     * 审核任务详情
     */
    public function show(int $id)
    {
        $task = AuditTask::with('images')
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        $labels = config('image-audit.labels');

        return view('image-audit.show', compact('task', 'labels'));
    }

    /**
     * 统计面板
     */
    public function stats()
    {
        $stats = $this->auditService->getStatistics(auth()->id());

        // 近30天趋势数据
        $trendData = AuditTask::selectRaw('DATE(created_at) as date')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'pass' THEN 1 ELSE 0 END) as pass_count")
            ->selectRaw("SUM(CASE WHEN status = 'block' THEN 1 ELSE 0 END) as block_count")
            ->selectRaw("SUM(CASE WHEN status = 'review' THEN 1 ELSE 0 END) as review_count")
            ->where('user_id', auth()->id())
            ->whereDate('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // 违规类型分布
        $labelDist = AuditImage::whereHas('task', fn($q) => $q->where('user_id', auth()->id()))
            ->where('status', 'block')
            ->selectRaw('label, COUNT(*) as count')
            ->groupBy('label')
            ->orderByDesc('count')
            ->get()
            ->mapWithKeys(fn($item) => [
                config('image-audit.labels.' . $item->label . '.label', $item->label) => $item->count
            ]);

        return view('image-audit.stats', compact('stats', 'trendData', 'labelDist'));
    }

    // ==================== API 接口 ====================

    /**
     * 上传图片并提交审核
     */
    public function submitAudit(ImageAuditRequest $request)
    {
        $scenes = $request->input('scenes', ['porn', 'terrorism', 'ad']);
        $callbackUrl = $request->input('callback_url', '');

        $task = $this->auditService->submitAudit(
            files:       $request->file('images'),
            userId:      auth()->id(),
            scenes:      $scenes,
            callbackUrl: $callbackUrl,
        );

        return redirect()
            ->route('image-audit.show', $task->id)
            ->with('success', "审核任务已提交，共 {$task->images->count()} 张图片");
    }

    /**
     * 通过URL提交审核
     */
    public function submitUrlAudit(UrlAuditRequest $request)
    {
        $imageUrls = $request->input('image_urls', []);
        $scenes = $request->input('scenes', ['porn', 'terrorism', 'ad']);

        // 批量下载并保存
        $uploadService = app(\App\Services\ImageUploadService::class);
        $tempFiles = [];

        foreach ($imageUrls as $url) {
            $content = @file_get_contents($url);
            if (!$content) {
                continue;
            }
            $tmpPath = tempnam(sys_get_temp_dir(), 'audit_');
            file_put_contents($tmpPath, $content);
            $tempFiles[] = new \Illuminate\Http\UploadedFile(
                $tmpPath,
                basename(parse_url($url, PHP_URL_PATH)) ?: 'image.jpg',
                mime_content_type($tmpPath) ?: 'image/jpeg',
                null,
                true
            );
        }

        if (empty($tempFiles)) {
            return back()->with('error', '无法获取任何有效的图片链接');
        }

        $task = $this->auditService->submitAudit(
            files:  $tempFiles,
            userId: auth()->id(),
            scenes: $scenes,
        );

        // 清理临时文件
        foreach ($tempFiles as $file) {
            @unlink($file->getRealPath());
        }

        return redirect()
            ->route('image-audit.show', $task->id)
            ->with('success', "URL审核任务已提交，共 {$task->images->count()} 张图片");
    }

    /**
     * 重新审核某张图片
     */
    public function reaudit(int $imageId)
    {
        $image = AuditImage::with('task')->findOrFail($imageId);

        // 重新提交该图片到审核
        $task = $this->auditService->submitAudit(
            files:  [], // 需要从已有文件路径重新构建
            userId: auth()->id(),
            scenes: $image->task->scenes ?? ['porn', 'terrorism', 'ad'],
        );

        return redirect()
            ->route('image-audit.show', $task->id)
            ->with('info', '已重新提交审核');
    }

    /**
     * 查询审核结果（AJAX轮询）
     */
    public function queryResult(int $taskId): \Illuminate\Http\JsonResponse
    {
        $task = AuditTask::with('images')
            ->where('user_id', auth()->id())
            ->findOrFail($taskId);

        $completed = !is_null($task->completed_at);

        return response()->json([
            'completed' => $completed,
            'status'    => $task->status,
            'images'    => $task->images->map(fn($img) => [
                'id'         => $img->id,
                'url'        => $img->url,
                'status'     => $img->status,
                'label'      => $img->label_display,
                'label_class'=> $img->label_class,
                'rate'       => $img->rate,
            ]),
        ]);
    }

    /**
     * 删除审核任务
     */
    public function destroy(int $id): \Illuminate\Http\RedirectResponse
    {
        $task = AuditTask::where('user_id', auth()->id())->findOrFail($id);

        // 删除关联的图片文件
        $uploadService = app(\App\Services\ImageUploadService::class);
        foreach ($task->images as $image) {
            $uploadService->delete($image->file_path);
        }

        $task->delete();

        return redirect()
            ->route('image-audit.history')
            ->with('success', '审核记录已删除');
    }

    /**
     * 批量删除审核任务
     */
    public function batchDestroy(Request $request): \Illuminate\Http\JsonResponse
    {
        $ids = $request->input('ids', []);

        $tasks = AuditTask::where('user_id', auth()->id())
            ->whereIn('id', $ids)
            ->with('images')
            ->get();

        $uploadService = app(\App\Services\ImageUploadService::class);

        foreach ($tasks as $task) {
            foreach ($task->images as $image) {
                $uploadService->delete($image->file_path);
            }
            $task->delete();
        }

        return response()->json(['message' => "已删除 {$tasks->count()} 条记录"]);
    }
}
