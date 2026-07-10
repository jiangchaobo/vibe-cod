@extends('layouts.app')
@section('title', '上传审核')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- 统计卡片 --}}
    <div class="lg:col-span-3 grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">今日审核</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $stats['today']['total'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-image text-blue-500"></i>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">通过</p>
                    <p class="text-2xl font-bold text-green-600">{{ $stats['today']['pass'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                    <i class="fas fa-check text-green-500"></i>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">违规</p>
                    <p class="text-2xl font-bold text-red-600">{{ $stats['today']['block'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center">
                    <i class="fas fa-ban text-red-500"></i>
                </div>
            </div>
        </div>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">待复核</p>
                    <p class="text-2xl font-bold text-yellow-600">{{ $stats['today']['review'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-yellow-100 flex items-center justify-center">
                    <i class="fas fa-magnifying-glass text-yellow-500"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- 上传区域 --}}
    <div class="lg:col-span-2">
        <div class="card p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-cloud-upload-alt text-primary-500 mr-2"></i>上传图片审核
            </h2>

            <form id="audit-form" action="{{ route('image-audit.submit') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- 上传区 --}}
                <div id="upload-zone" class="upload-zone mb-4" onclick="document.getElementById('file-input').click()">
                    <input type="file" id="file-input" name="images[]" multiple accept="image/*" class="hidden" onchange="handleFiles(this.files)">
                    <div id="upload-placeholder">
                        <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                        <p class="text-gray-500 font-medium">点击或拖拽图片到此处上传</p>
                        <p class="text-gray-400 text-sm mt-1">支持 JPG、PNG、GIF、WebP 格式，单张不超过 10MB</p>
                    </div>
                </div>

                {{-- 预览区 --}}
                <div id="preview-area" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 mb-4 hidden"></div>

                {{-- 审核场景选择 --}}
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">审核场景</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($scenes as $key => $name)
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="scenes[]" value="{{ $key }}"
                                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                   {{ in_array($key, ['porn', 'terrorism', 'ad']) ? 'checked' : '' }}>
                            <span class="ml-2 text-sm text-gray-600">{{ $name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- 提交按钮 --}}
                <button type="submit" id="submit-btn" class="btn-primary w-full" disabled>
                    <i class="fas fa-shield-halved mr-2"></i>提交审核
                </button>
            </form>
        </div>
    </div>

    {{-- 右侧面板 --}}
    <div class="lg:col-span-1 space-y-4">
        {{-- 通过URL审核 --}}
        <div class="card p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-link text-primary-500 mr-2"></i>URL审核
            </h3>
            <form action="{{ route('image-audit.submit-url') }}" method="POST">
                @csrf
                <textarea name="image_urls" rows="4" placeholder="输入图片URL，每行一个&#10;例如：&#10;https://example.com/img1.jpg&#10;https://example.com/img2.jpg"
                          class="w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500 mb-3"></textarea>
                <button type="submit" class="btn-secondary w-full">
                    <i class="fas fa-paper-plane mr-2"></i>提交URL审核
                </button>
            </form>
        </div>

        {{-- 使用说明 --}}
        <div class="card p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-circle-info text-primary-500 mr-2"></i>使用说明
            </h3>
            <div class="text-sm text-gray-600 space-y-2">
                <p><strong>1.</strong> 上传需要审核的图片</p>
                <p><strong>2.</strong> 选择审核场景</p>
                <p><strong>3.</strong> 点击提交审核</p>
                <p><strong>4.</strong> 等待几秒查看结果</p>
                <div class="mt-3 pt-3 border-t">
                    <p class="font-medium text-gray-700 mb-1">审核维度说明：</p>
                    <ul class="space-y-1">
                        <li>🔞 <strong>色情检测</strong> — 识别色情、性感内容</li>
                        <li>⚠️ <strong>暴恐涉政</strong> — 识别暴恐、敏感政治</li>
                        <li>📢 <strong>广告检测</strong> — 识别二维码、广告内容</li>
                        <li>🎬 <strong>不良场景</strong> — 识别吸烟、饮酒等</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let selectedFiles = [];

// 拖拽上传
const dropZone = document.getElementById('upload-zone');
['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, e => { e.preventDefault(); e.stopPropagation(); });
});
['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => dropZone.classList.add('dragover'));
});
['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => dropZone.classList.remove('dragover'));
});
dropZone.addEventListener('drop', e => {
    handleFiles(e.dataTransfer.files);
});

function handleFiles(files) {
    const maxSize = 10 * 1024 * 1024; // 10MB
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];

    for (let file of files) {
        if (!allowedTypes.includes(file.type)) {
            alert(`不支持的图片格式: ${file.name}`);
            continue;
        }
        if (file.size > maxSize) {
            alert(`图片过大 (${(file.size/1024/1024).toFixed(1)}MB): ${file.name}`);
            continue;
        }
        selectedFiles.push(file);
    }

    renderPreview();
}

function renderPreview() {
    const previewArea = document.getElementById('preview-area');
    const placeholder = document.getElementById('upload-placeholder');
    const submitBtn = document.getElementById('submit-btn');
    const fileInput = document.getElementById('file-input');

    // 更新 file input
    const dt = new DataTransfer();
    selectedFiles.forEach(f => dt.items.add(f));
    fileInput.files = dt.files;

    if (selectedFiles.length === 0) {
        previewArea.classList.add('hidden');
        placeholder.classList.remove('hidden');
        submitBtn.disabled = true;
        return;
    }

    placeholder.classList.add('hidden');
    previewArea.classList.remove('hidden');
    submitBtn.disabled = false;
    submitBtn.innerHTML = `<i class="fas fa-shield-halved mr-2"></i>提交审核 (${selectedFiles.length} 张)`;

    previewArea.innerHTML = selectedFiles.map((file, index) => {
        const url = URL.createObjectURL(file);
        const size = (file.size / 1024 / 1024).toFixed(1);
        return `
            <div class="relative group rounded-lg overflow-hidden border border-gray-200 bg-gray-50">
                <img src="${url}" class="w-full h-32 object-cover" alt="preview">
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                    <button type="button" onclick="removeFile(${index})" class="text-white bg-red-500 rounded-full w-8 h-8 flex items-center justify-center hover:bg-red-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-2 text-xs text-gray-500 truncate">
                    ${file.name}<br>${size}MB
                </div>
            </div>
        `;
    }).join('');
}

function removeFile(index) {
    selectedFiles.splice(index, 1);
    renderPreview();
}
</script>
@endpush
