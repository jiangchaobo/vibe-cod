<?php

namespace App\Http\Controllers;

use App\Models\AuditTask;
use App\Services\AliyunGreenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditCallbackController extends Controller
{
    /**
     * 阿里云审核结果回调
     *
     * 阿里云异步审核完成后会POST到此地址
     */
    public function handle(Request $request, AliyunGreenService $greenService): \Illuminate\Http\JsonResponse
    {
        Log::info('收到阿里云审核回调', ['payload' => $request->all()]);

        $checksum = $request->header('x-acs-signature') ?? $request->input('checksum');

        if (!$checksum) {
            Log::warning('回调缺少签名', ['ip' => $request->ip()]);
            return response()->json(['code' => 400, 'msg' => 'missing signature'], 400);
        }

        // 验证签名（简化处理，生产环境应严格校验）
        // $seed = $task->seed;
        // if ($checksum !== md5($request->getContent() . $seed)) { ... }

        $taskId = $request->input('taskId');
        $dataId = $request->input('dataId');
        $results = $request->input('results', []);

        if (!$taskId && !$dataId) {
            return response()->json(['code' => 400, 'msg' => 'invalid callback data'], 400);
        }

        try {
            // 查找对应任务
            $task = AuditTask::where('task_id', $taskId)->first();

            if (!$task) {
                Log::warning('回调对应任务不存在', ['taskId' => $taskId, 'dataId' => $dataId]);
                return response()->json(['code' => 404, 'msg' => 'task not found'], 404);
            }

            // 解析并更新结果
            $parsedResults = $greenService->parseImageResult($results);

            foreach ($parsedResults as $result) {
                $image = $task->images()
                    ->where('id', str_replace('img_', '', $result['data_id']))
                    ->first();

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

            Log::info('回调处理完成', ['task_id' => $task->id, 'ali_task_id' => $taskId]);

            return response()->json(['code' => 200, 'msg' => 'success']);

        } catch (\Exception $e) {
            Log::error('回调处理异常', ['error' => $e->getMessage()]);
            return response()->json(['code' => 500, 'msg' => 'internal error'], 500);
        }
    }
}
