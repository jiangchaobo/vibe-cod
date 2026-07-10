# 阿里云图片内容审核全栈项目

基于 Trae + DeepSeek 的 Vibe Coding 实践指南（六）— 使用 Laravel 实现阿里云图片内容安全审核。

## 功能特性

- 🖼️ **图片上传审核** — 支持拖拽上传、批量上传、URL审核
- 🔍 **多维度检测** — 色情、暴恐涉政、广告、不良场景等
- ⚡ **同步/异步审核** — 支持实时同步和异步回调两种模式
- 📊 **数据统计** — 审核趋势图、违规分布、通过率分析
- 🔄 **轮询查询** — 异步审核结果自动轮询更新
- 🧹 **定时清理** — 自动清理过期审核记录
- 🎨 **Tailwind CSS** — 现代化响应式UI

## 系统架构

```
┌──────────────────────────────────────────────┐
│                  Frontend (Blade + Tailwind)  │
│  ┌──────────┐ ┌──────────┐ ┌──────────────┐  │
│  │ 上传页面  │ │ 审核详情  │ │ 历史/统计    │  │
│  └────┬─────┘ └────┬─────┘ └──────┬───────┘  │
└───────┼────────────┼──────────────┼──────────┘
        │            │              │
┌───────┴────────────┴──────────────┴──────────┐
│           Controller 层                       │
│  ┌──────────────────────────────────────┐    │
│  │       ImageAuditController            │    │
│  └──────────────────┬───────────────────┘    │
└─────────────────────┼────────────────────────┘
                      │
┌─────────────────────┼────────────────────────┐
│              Service 层                       │
│  ┌──────────────────┴───────────────────┐    │
│  │    ImageAuditService (业务逻辑)       │    │
│  ├──────────────────────────────────────┤    │
│  │    AliyunGreenService (API封装)      │    │
│  ├──────────────────────────────────────┤    │
│  │    ImageUploadService (上传处理)     │    │
│  └──────────────────┬───────────────────┘    │
└─────────────────────┼────────────────────────┘
                      │
         ┌────────────┴────────────┐
         ▼                         ▼
┌─────────────────┐    ┌──────────────────────┐
│   MySQL 数据库   │    │  阿里云内容安全API    │
│  audit_tasks    │    │  green.aliyuncs.com  │
│  audit_images   │    │                      │
│  audit_stats    │    │  同步: ImageSyncScan  │
│  audit_configs  │    │  异步: ImageAsyncScan │
└─────────────────┘    └──────────────────────┘
```

## 数据库设计

| 表名 | 说明 |
|------|------|
| `audit_tasks` | 审核任务 — 每次提交创建一个 |
| `audit_images` | 审核图片 — 每张图片的审核结果 |
| `audit_statistics` | 审核统计 — 按天汇总 |
| `audit_configs` | 审核配置 — 用户级/全局配置 |

## 快速开始

### 1. 环境配置

```bash
cp .env.example .env
# 编辑 .env，填写阿里云 AccessKey
```

### 2. 运行迁移和填充

```bash
php artisan migrate
php artisan db:seed
```

### 3. 配置存储链接

```bash
php artisan storage:link
```

### 4. 启动服务

```bash
php artisan serve
```

访问 http://localhost:8000/audit

## 阿里云配置

1. 登录 [阿里云内容安全控制台](https://yundun.console.aliyun.com/)
2. 开通 **内容安全** 服务
3. 获取 AccessKey ID 和 AccessKey Secret
4. 在 `.env` 中配置：

```
ALIYUN_ACCESS_KEY_ID=your_key
ALIYUN_ACCESS_KEY_SECRET=your_secret
```

## 审核流程

### 同步审核（推荐单张）

```php
use App\Services\AliyunGreenService;

$service = app(AliyunGreenService::class);
$result = $service->imageSyncScan(
    imageUrl: 'https://example.com/image.jpg',
    scenes:   ['porn', 'terrorism', 'ad'],
);

// 返回结果:
// suggestion: pass / block / review
// label: normal / porn / terrorism / ad ...
// rate: 置信度百分比
```

### 异步审核（推荐批量）

```php
$result = $service->imageAsyncScan(
    imageUrls:   ['url1', 'url2', 'url3'],
    scenes:      ['porn', 'terrorism'],
    callbackUrl: 'https://your-site.com/api/audit/callback',
);
// 稍后查询结果
$results = $service->imageAsyncScanResults([$taskId]);
```

## API 接口

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/audit` | 上传审核页面 |
| GET | `/audit/history` | 审核历史 |
| GET | `/audit/stats` | 数据统计 |
| GET | `/audit/{id}` | 审核详情 |
| POST | `/audit/submit` | 提交图片审核 |
| POST | `/audit/submit-url` | 提交URL审核 |
| DELETE | `/audit/{id}` | 删除记录 |
| POST | `/api/audit/callback` | 阿里云回调接收 |

## Artisan 命令

```bash
# 清理30天前的审核记录
php artisan audit:cleanup --days=30

# 清理（预览模式，不实际删除）
php artisan audit:cleanup --days=30 --dry-run

# 重试失败的审核任务
php artisan audit:retry --task-id=1
php artisan audit:retry --all
```

## 项目目录

```
app/
├── Console/Commands/
│   ├── AuditCleanup.php        # 定时清理命令
│   └── AuditRetry.php          # 失败重试命令
├── Enums/
│   ├── AuditStatus.php         # 审核状态枚举
│   └── AuditScene.php          # 审核场景枚举
├── Http/
│   ├── Controllers/
│   │   ├── ImageAuditController.php    # 主控制器
│   │   └── AuditCallbackController.php # 回调控制器
│   ├── Middleware/
│   │   └── CheckAuditRateLimit.php     # 频率限制
│   └── Requests/
│       ├── ImageAuditRequest.php       # 图片上传验证
│       └── UrlAuditRequest.php         # URL审核验证
├── Jobs/
│   └── QueryAuditResultJob.php         # 异步查询Job
├── Models/
│   ├── AuditTask.php
│   ├── AuditImage.php
│   └── AuditConfig.php
├── Services/
│   ├── AliyunGreenService.php          # 阿里云API封装
│   ├── ImageAuditService.php           # 审核业务逻辑
│   └── ImageUploadService.php          # 图片上传处理
config/
└── image-audit.php                     # 审核配置
resources/views/image-audit/
├── index.blade.php                     # 上传页面
├── show.blade.php                      # 审核详情
├── history.blade.php                   # 历史记录
└── stats.blade.php                     # 数据统计
```

## 技术栈

- **Laravel 11** — PHP 全栈框架
- **Tailwind CSS** — 现代化 UI
- **Chart.js** — 统计图表
- **阿里云内容安全** — 图片审核引擎
- **MySQL** — 数据持久化
