@extends('layouts.app')
@section('title', '审核详情 #' . $task->id)

@push('styles')
<style>
@keyframes spin { to { transform: rotate(360deg); } }
.spinner { animation: spin 1s linear infinite; }
</style>
@endpush

@section('content')
<div class="space-y-6">

    {{-- 面包屑 --}}
    <nav class="flex text-sm text-gray-500">
        <a href="{{ route('image-audit.index') }}" class="hover:text-primary-600">上传审核</a>
        <span class="mx-2">/</span>
        <span class="text-gray-900">审核详情 #{{ $task->id }}</span>
    </nav>

    {{-- 任务概览 --}}
    <div class="card p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-gray-800">
                    审核任务 #{{ $task->id }}
                    <span class="badge {{ \App\Enums\AuditStatus::badgeClass($task->status) }} ml-2">
                        {{ \App\Enums\AuditStatus::icon($task->status) }} {{ \App\Enums\AuditStatus::label($task->status) }}
                    </span>
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    提交时间: {{ $task->created_at->format('Y-m-d H:i:s') }}
                    @if($task->completed_at)
                        &middot; 完成时间: {{ $task->completed_at->format('Y-m-d H:i:s') }}
                        &middot; 耗时: {{ $task->created_at->diffInSeconds($task->completed_at) }}秒
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if(!$task->completed_at)
                    <div id="status-polling" class="flex items-center text-yellow-600 text-sm">
                        <i class="fas fa-spinner spinner mr-2"></i>审核中，请稍候...
                    </div>
                @endif
                <a href="{{ route('image-audit.history') }}" class="btn-secondary">
                    <i class="fas fa-arrow-left mr-1"></i>返回列表
                </a>
            </div>
        </div>

        {{-- 统计摘要 --}}
        @if($task->completed_at)
        <div class="grid grid-cols-4 gap-4 mt-6 pt-6 border-t">
            <div class="text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $task->images->count() }}</p>
                <p class="text-xs text-gray-500">总计</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-green-600">{{ $task->pass_count }}</p>
                <p class="text-xs text-gray-500">通过</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-red-600">{{ $task->block_count }}</p>
                <p class="text-xs text-gray-500">违规</p>
            </div>
            <div class="text-center">
                <p class="text-2xl font-bold text-yellow-600">{{ $task->review_count }}</p>
                <p class="text-xs text-gray-500">待复核</p>
            </div>
        </div>
        @endif
    </div>

    {{-- 图片审核结果列表 --}}
    <div class="card p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-images text-primary-500 mr-2"></i>审核结果 ({{ $task->images->count() }} 张)
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($task->images as $image)
            <div class="border rounded-xl overflow-hidden {{ $image->is_blocked ? 'border-red-300 bg-red-50' : ($image->is_passed ? 'border-green-300 bg-green-50' : 'border-gray-200') }}">
                {{-- 图片 --}}
                <div class="relative">
                    <img src="{{ $image->url }}" alt="{{ $image->original_name }}"
                         class="w-full h-48 object-cover" loading="lazy">
                    <div class="absolute top-2 right-2">
                        <span class="badge {{ \App\Enums\AuditStatus::badgeClass($image->status) }}">
                            {{ \App\Enums\AuditStatus::icon($image->status) }} {{ \App\Enums\AuditStatus::label($image->status) }}
                        </span>
                    </div>
                </div>

                {{-- 信息 --}}
                <div class="p-4 space-y-2">
                    <p class="text-sm font-medium text-gray-700 truncate" title="{{ $image->original_name }}">
                        {{ $image->original_name }}
                    </p>

                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>{{ $image->width }}x{{ $image->height }}</span>
                        <span>{{ $image->size_for_human }}</span>
                    </div>

                    @if($image->label && $image->label !== 'normal')
                    <div class="flex items-center justify-between">
                        <span class="badge {{ $image->label_class }}">
                            {{ $image->label_display }}
                        </span>
                        <span class="text-xs text-gray-500">置信度: {{ $image->rate }}%</span>
                    </div>
                    @endif

                    {{-- 场景详情 --}}
                    @if($image->scene_results)
                    <details class="text-xs">
                        <summary class="cursor-pointer text-gray-500 hover:text-gray-700">查看场景详情</summary>
                        <div class="mt-2 space-y-1 bg-gray-50 rounded-lg p-2">
                            @foreach($image->scene_results as $scene => $result)
                            <div class="flex justify-between">
                                <span>{{ config('image-audit.scenes.' . $scene, $scene) }}</span>
                                <span class="font-medium {{ $result['suggestion'] === 'block' ? 'text-red-600' : ($result['suggestion'] === 'pass' ? 'text-green-600' : 'text-yellow-600') }}">
                                    {{ $result['suggestion'] === 'pass' ? '✓ 通过' : ($result['suggestion'] === 'block' ? '✗ ' . $result['label'] : '? 存疑') }}
                                    ({{ $result['rate'] }}%)
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </details>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- 操作 --}}
    <div class="flex justify-between">
        <form action="{{ route('image-audit.destroy', $task->id) }}" method="POST"
              onsubmit="return confirm('确认删除该审核记录及关联图片？')">
            @csrf @method('DELETE')
            <button type="submit" class="btn-danger">
                <i class="fas fa-trash mr-1"></i>删除记录
            </button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('image-audit.index') }}" class="btn-primary">
                <i class="fas fa-plus mr-1"></i>新建审核
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(!$task->completed_at)
<script>
// 轮询审核结果
let pollCount = 0;
const maxPolls = 60; // 最多轮询2分钟

function pollResult() {
    if (pollCount >= maxPolls) {
        document.getElementById('status-polling').innerHTML = '<span class="text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>审核超时，请刷新页面</span>';
        return;
    }

    fetch('{{ route("image-audit.query", $task->id) }}')
        .then(r => r.json())
        .then(data => {
            if (data.completed) {
                location.reload();
            } else {
                pollCount++;
                document.getElementById('status-polling').innerHTML =
                    `<i class="fas fa-spinner spinner mr-2"></i>审核中 (${pollCount}s)...`;
                setTimeout(pollResult, 2000);
            }
        })
        .catch(() => {
            pollCount++;
            setTimeout(pollResult, 3000);
        });
}

// 启动轮询
setTimeout(pollResult, 2000);
</script>
@endif
@endpush
