@extends('layouts.app')
@section('title', '审核历史')

@section('content')
<div class="space-y-6">

    {{-- 页面标题 --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-800">
            <i class="fas fa-history text-primary-500 mr-2"></i>审核历史
        </h1>
        <a href="{{ route('image-audit.index') }}" class="btn-primary">
            <i class="fas fa-plus mr-1"></i>新建审核
        </a>
    </div>

    {{-- 筛选栏 --}}
    <div class="card p-4">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs text-gray-500 mb-1">状态筛选</label>
                <select name="status" class="rounded-lg border-gray-300 text-sm">
                    <option value="">全部状态</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>
                            {{ \App\Enums\AuditStatus::icon($status) }} {{ \App\Enums\AuditStatus::label($status) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">开始日期</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">结束日期</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-gray-300 text-sm">
            </div>
            <button type="submit" class="btn-primary text-sm">
                <i class="fas fa-filter mr-1"></i>筛选
            </button>
            @if(request()->anyFilled(['status', 'date_from', 'date_to']))
                <a href="{{ route('image-audit.history') }}" class="btn-secondary text-sm">
                    <i class="fas fa-times mr-1"></i>清除
                </a>
            @endif
        </form>
    </div>

    {{-- 任务列表 --}}
    @if($tasks->isEmpty())
        <div class="card p-12 text-center">
            <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">暂无审核记录</p>
            <a href="{{ route('image-audit.index') }}" class="btn-primary mt-4 inline-block">开始审核</a>
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">任务ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">图片</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">状态</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">通过/违规</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">审核场景</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">提交时间</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">操作</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($tasks as $task)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <a href="{{ route('image-audit.show', $task->id) }}" class="text-primary-600 hover:underline font-mono text-sm">
                                    #{{ $task->id }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex -space-x-2">
                                    @foreach($task->images->take(4) as $img)
                                        <img src="{{ $img->url }}" class="w-8 h-8 rounded-full border-2 border-white object-cover" title="{{ $img->original_name }}">
                                    @endforeach
                                    @if($task->images->count() > 4)
                                        <span class="w-8 h-8 rounded-full border-2 border-white bg-gray-200 flex items-center justify-center text-xs text-gray-600">
                                            +{{ $task->images->count() - 4 }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge {{ \App\Enums\AuditStatus::badgeClass($task->status) }}">
                                    {{ \App\Enums\AuditStatus::icon($task->status) }} {{ \App\Enums\AuditStatus::label($task->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-green-600 font-medium">{{ $task->pass_count }}</span>
                                <span class="text-gray-400 mx-1">/</span>
                                <span class="text-red-600 font-medium">{{ $task->block_count }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($task->scenes ?? [] as $scene)
                                        <span class="badge badge-info text-xs">{{ $scenes[$scene] ?? $scene }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">
                                {{ $task->created_at->format('m-d H:i') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('image-audit.show', $task->id) }}" class="text-primary-600 hover:text-primary-700" title="查看详情">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form action="{{ route('image-audit.destroy', $task->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('确认删除？')">
                                        @csrf @method('DELETE')
                                        <button class="text-red-500 hover:text-red-700" title="删除">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- 分页 --}}
            @if($tasks->hasPages())
            <div class="px-4 py-3 border-t bg-gray-50">
                {{ $tasks->links() }}
            </div>
            @endif
        </div>
    @endif
</div>
@endsection
