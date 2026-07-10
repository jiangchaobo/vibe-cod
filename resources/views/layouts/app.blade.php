<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '图片内容审核系统') - Vibe Coding</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { 50: '#eff6ff', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8' },
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { @apply bg-white rounded-xl shadow-sm border border-gray-100; }
        .btn-primary { @apply bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition font-medium; }
        .btn-secondary { @apply bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium; }
        .btn-danger { @apply bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition font-medium; }
        .badge { @apply inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold; }
        .badge-success { @apply bg-green-100 text-green-800; }
        .badge-danger { @apply bg-red-100 text-red-800; }
        .badge-warning { @apply bg-yellow-100 text-yellow-800; }
        .badge-info { @apply bg-blue-100 text-blue-800; }
        .badge-secondary { @apply bg-gray-100 text-gray-600; }
        .upload-zone { @apply border-2 border-dashed border-gray-300 rounded-xl p-8 text-center cursor-pointer hover:border-primary-500 transition bg-gray-50; }
        .upload-zone.dragover { @apply border-primary-500 bg-primary-50; }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- 顶部导航 -->
    <nav class="gradient-bg shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="{{ route('image-audit.index') }}" class="flex items-center space-x-2 text-white font-bold text-lg">
                        <i class="fas fa-shield-halved"></i>
                        <span>图片内容审核</span>
                    </a>
                    <div class="hidden md:flex space-x-1">
                        <a href="{{ route('image-audit.index') }}" class="text-white/80 hover:text-white px-3 py-2 rounded-lg hover:bg-white/10 transition {{ request()->routeIs('image-audit.index') ? 'bg-white/20 text-white' : '' }}">
                            <i class="fas fa-upload mr-1"></i>上传审核
                        </a>
                        <a href="{{ route('image-audit.history') }}" class="text-white/80 hover:text-white px-3 py-2 rounded-lg hover:bg-white/10 transition {{ request()->routeIs('image-audit.history') ? 'bg-white/20 text-white' : '' }}">
                            <i class="fas fa-history mr-1"></i>审核历史
                        </a>
                        <a href="{{ route('image-audit.stats') }}" class="text-white/80 hover:text-white px-3 py-2 rounded-lg hover:bg-white/10 transition {{ request()->routeIs('image-audit.stats') ? 'bg-white/20 text-white' : '' }}">
                            <i class="fas fa-chart-bar mr-1"></i>数据统计
                        </a>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    @auth
                        <span class="text-white/80 text-sm">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="text-white/80 hover:text-white text-sm">
                                <i class="fas fa-sign-out-alt mr-1"></i>退出
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-white hover:text-white/80">登录</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- 主内容 -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- 提示消息 --}}
        @if(session('success'))
            <div class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                {{ session('error') }}
            </div>
        @endif
        @if(session('info'))
            <div class="mb-6 bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg flex items-center">
                <i class="fas fa-info-circle mr-2"></i>
                {{ session('info') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- 页脚 -->
    <footer class="bg-white border-t mt-auto py-6">
        <div class="max-w-7xl mx-auto px-4 text-center text-gray-500 text-sm">
            <p>基于 Trae + DeepSeek 的 Vibe Coding 实践 — 阿里云图片内容审核全栈项目</p>
            <p class="mt-1">Powered by Laravel &middot; Aliyun Content Moderation</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
