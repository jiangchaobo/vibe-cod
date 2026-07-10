<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditConfig extends Model
{
    protected $fillable = [
        'user_id', 'scenes', 'auto_freeze',
        'callback_enabled', 'callback_url', 'callback_seed', 'biz_type',
    ];

    protected function casts(): array
    {
        return [
            'scenes'   => 'array',
            'biz_type' => 'array',
            'auto_freeze'       => 'boolean',
            'callback_enabled'  => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 获取全局默认配置
     */
    public static function getGlobalConfig(): ?self
    {
        return static::whereNull('user_id')->first();
    }

    /**
     * 获取用户配置（带全局兜底）
     */
    public static function getConfigFor(?int $userId): array
    {
        $userConfig = $userId ? static::where('user_id', $userId)->first() : null;
        $globalConfig = static::getGlobalConfig();

        return [
            'scenes'            => $userConfig?->scenes ?? $globalConfig?->scenes ?? ['porn', 'terrorism', 'ad'],
            'auto_freeze'       => $userConfig?->auto_freeze ?? $globalConfig?->auto_freeze ?? false,
            'callback_enabled'  => $userConfig?->callback_enabled ?? $globalConfig?->callback_enabled ?? false,
            'callback_url'      => $userConfig?->callback_url ?? $globalConfig?->callback_url ?? '',
            'callback_seed'     => $userConfig?->callback_seed ?? $globalConfig?->callback_seed ?? '',
        ];
    }
}
