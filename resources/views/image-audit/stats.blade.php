@extends('layouts.app')
@section('title', '数据统计')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="space-y-6">

    <h1 class="text-2xl font-bold text-gray-800">
        <i class="fas fa-chart-bar text-primary-500 mr-2"></i>数据统计
    </h1>

    {{-- 核心指标 --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @php
        $cards = [
            ['title' => '累计审核', 'value' => $stats['total']['total'], 'icon' => 'fa-image', 'color' => 'blue'],
            ['title' => '审核通过', 'value' => $stats['total']['pass'], 'icon' => 'fa-check', 'color' => 'green'],
            ['title' => '违规拦截', 'value' => $stats['total']['block'], 'icon' => 'fa-ban', 'color' => 'red'],
            ['title' => '待复核', 'value' => $stats['total']['review'], 'icon' => 'fa-magnifying-glass', 'color' => 'yellow'],
        ];
        @endphp
        @foreach($cards as $card)
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">{{ $card['title'] }}</p>
                    <p class="text-3xl font-bold text-gray-800">{{ $card['value'] }}</p>
                </div>
                <div class="w-12 h-12 rounded-full bg-{{ $card['color'] }}-100 flex items-center justify-center">
                    <i class="fas {{ $card['icon'] }} text-{{ $card['color'] }}-500 text-xl"></i>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- 通过率 --}}
    <div class="card p-5 text-center">
        @php
            $total = $stats['total']['total'];
            $passRate = $total > 0 ? round($stats['total']['pass'] / $total * 100, 1) : 0;
            $blockRate = $total > 0 ? round($stats['total']['block'] / $total * 100, 1) : 0;
        @endphp
        <p class="text-sm text-gray-500 mb-1">审核通过率</p>
        <p class="text-4xl font-bold {{ $passRate >= 80 ? 'text-green-600' : ($passRate >= 50 ? 'text-yellow-600' : 'text-red-600') }}">
            {{ $passRate }}%
        </p>
        <p class="text-xs text-gray-400 mt-1">违规率 {{ $blockRate }}%</p>
    </div>

    {{-- 趋势图 --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="card p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">近30天审核趋势</h3>
            <canvas id="trendChart" height="250"></canvas>
        </div>

        <div class="card p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">违规类型分布</h3>
            @if($labelDist->isNotEmpty())
                <canvas id="labelChart" height="250"></canvas>
            @else
                <div class="flex items-center justify-center h-64 text-gray-400">
                    <i class="fas fa-check-circle mr-2"></i>暂无违规数据
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// 趋势图
const trendData = @json($trendData);
const ctx1 = document.getElementById('trendChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: trendData.map(d => d.date),
        datasets: [
            {
                label: '总数',
                data: trendData.map(d => d.total),
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59,130,246,0.1)',
                fill: true,
                tension: 0.3,
            },
            {
                label: '通过',
                data: trendData.map(d => d.pass_count),
                borderColor: '#22c55e',
                backgroundColor: 'transparent',
                tension: 0.3,
            },
            {
                label: '违规',
                data: trendData.map(d => d.block_count),
                borderColor: '#ef4444',
                backgroundColor: 'transparent',
                tension: 0.3,
            },
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// 违规类型饼图
@if($labelDist->isNotEmpty())
const labelData = @json($labelDist);
const ctx2 = document.getElementById('labelChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: Object.keys(labelData),
        datasets: [{
            data: Object.values(labelData),
            backgroundColor: ['#ef4444', '#f97316', '#eab308', '#8b5cf6', '#ec4899', '#14b8a6'],
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
@endif
</script>
@endpush
